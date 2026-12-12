<?php

namespace Tests\Feature\Chat;

use App\Contracts\AgentGateway;
use App\Models\AgentProfile;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\Chat\RunRequestFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\FakeAgentGateway;
use Tests\TestCase;

class AgentProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILE = [
        'name' => 'Writing coach',
        'persona' => 'Give friendly feedback.',
        'guardrails' => 'Do not invent quotations.',
        'blocked_phrases' => ['private key', 'Café', '.*'],
        'tools_enabled' => false,
    ];

    private User $owner;

    private FakeAgentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->gateway = new FakeAgentGateway;
        $this->app->instance(AgentGateway::class, $this->gateway);
    }

    public function test_only_verified_accounts_can_manage_agents(): void
    {
        $this->get('/agents')->assertRedirect(route('login'));
        $this->postJson('/agents', self::PROFILE)->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create());
        $this->get('/agents/create')->assertRedirect(route('verification.notice'));
        $this->postJson('/agents', self::PROFILE)->assertForbidden();
        $this->assertDatabaseCount('agent_profiles', 0);
    }

    public function test_profiles_are_private_and_only_the_editor_receives_the_settings(): void
    {
        $this->actingAs($this->owner);
        $this->get('/agents/create')->assertInertia(fn (Assert $page) => $page
            ->component('agents/editor')->where('agent', null));
        $this->post('/agents', self::PROFILE)->assertRedirect(route('agents.index'));
        $agent = $this->owner->agentProfiles()->sole();
        $this->assertSame(1, $agent->version);
        $this->assertFalse($agent->tools_enabled);
        $this->get('/agents')->assertInertia(fn (Assert $page) => $page
            ->component('agents/index')->has('agents', 1)
            ->where('agents.0.phrase_count', 3)->missing('agents.0.blocked_phrases')
            ->missing('agents.0.persona')->missing('agents.0.guardrails'));
        $this->get("/agents/$agent->id/edit")->assertInertia(fn (Assert $page) => $page
            ->where('agent.persona', self::PROFILE['persona'])
            ->where('agent.blocked_phrases', self::PROFILE['blocked_phrases'])
            ->missing('agent.user_id'));
        $this->get("/chat?agent=$agent->id")->assertInertia(fn (Assert $page) => $page
            ->where('selected_agent_id', $agent->id)->has('agents', 1)
            ->where('agents.0.name', $agent->name)->missing('agents.0.persona')
            ->missing('agents.0.blocked_phrases')->missing('agents.0.guardrails'));

        $this->actingAs(User::factory()->create());
        $this->get('/agents')->assertInertia(fn (Assert $page) => $page->has('agents', 0));
        $this->get('/chat')->assertInertia(fn (Assert $page) => $page->has('agents', 0));
        $this->get("/chat?agent=$agent->id")->assertNotFound();
        $this->get("/agents/$agent->id/edit")->assertNotFound();
        $this->putJson("/agents/$agent->id", [...self::PROFILE, 'version' => 1])->assertNotFound();
        $this->deleteJson("/agents/$agent->id")->assertNotFound();
        $this->postJson('/api/chat/conversations', $this->selection($agent))->assertUnprocessable()->assertJsonValidationErrors('agent_id');
        $this->assertDatabaseCount('conversations', 0);
        $this->post('/agents', self::PROFILE)->assertRedirect(route('agents.index'));
        $this->owner->delete();
        $this->assertDatabaseCount('agent_profiles', 1);
        $this->assertDatabaseMissing('agent_profiles', ['id' => $agent->id]);
    }

    public function test_profile_bounds_and_server_owned_fields_are_enforced(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            ['name' => '   '], ['name' => str_repeat('a', 81)], ['persona' => ' '],
            ['persona' => str_repeat('x', 4001)], ['guardrails' => str_repeat('x', 2001)],
            ['blocked_phrases' => array_fill(0, 33, 'blocked')], ['blocked_phrases' => ['']],
            ['blocked_phrases' => [str_repeat('x', 121)]], ['blocked_phrases' => ['k' => 'v']],
            ['tools_enabled' => 'yes'], ['user_id' => 1], ['version' => 4],
            ['capabilities' => ['send_email']], ['model' => 'other'],
        ] as $changes) {
            $this->postJson('/agents', [...self::PROFILE, ...$changes])->assertUnprocessable();
        }
        $this->assertDatabaseCount('agent_profiles', 0);
        $this->post('/agents', [...self::PROFILE, 'guardrails' => null, 'blocked_phrases' => []])->assertRedirect(route('agents.index'));
        $this->postJson('/agents', self::PROFILE)->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_blocked_first_messages_leave_no_title_and_follow_ups_leave_no_message_or_run(): void
    {
        $this->actingAs($this->owner);
        $agent = $this->agent();
        $inserts = 0;
        Conversation::creating(function () use (&$inserts): void {
            $inserts++;
        });
        foreach (["Please send my PrIvate\t\n KEY", "Cafe\u{0301}", 'Ｆｕｌｌ ＰＲＩＶＡＴＥ ＫＥＹ', 'plain .* text'] as $content) {
            $this->postJson('/api/chat/conversations', [
                ...$this->selection($agent), 'title' => $content, 'initial_message' => $content,
            ])->assertUnprocessable()->assertJsonValidationErrors('content')
                ->assertJsonMissingPath('data')->assertDontSee('private key');
        }
        $this->assertSame(0, $inserts);
        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);

        $id = $this->postJson('/api/chat/conversations', [
            ...$this->selection($agent), 'initial_message' => "    Example source\n",
        ])->assertCreated()->assertJsonPath('message.content', "    Example source\n")
            ->assertJsonPath('message.sequence', 1)->assertJsonPath('message.role', 'user')->json('data.id');
        $this->postJson("/api/chat/conversations/$id/messages", ['content' => 'my private key'])
            ->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->postJson("/api/chat/conversations/$id/messages", ['content' => 'Allowed'])
            ->assertCreated()->assertJsonPath('data.sequence', 2);
        $this->assertDatabaseCount('messages', 2);
        // A retry also checks the saved inputs, even if a message bypassed the public write path.
        Conversation::findOrFail($id)->messages()->create(['sequence' => 3, 'role' => 'user', 'content' => 'private key']);
        $this->postJson("/api/chat/conversations/$id/runs")->assertUnprocessable();
        $this->assertSame([], $this->gateway->submitted);
    }

    public function test_first_message_limits_and_a_failed_insert_never_leave_an_empty_chat(): void
    {
        $this->actingAs($this->owner);
        $selection = $this->selection($this->agent());
        foreach (['    ', str_repeat('x', 12001)] as $invalid) {
            $this->postJson('/api/chat/conversations', [...$selection, 'initial_message' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('initial_message');
        }
        Message::creating(function (): void {
            throw new \RuntimeException('Simulated insert failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->postJson('/api/chat/conversations', $selection);
            $this->fail('Expected the simulated insert failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated insert failure', $exception->getMessage());
        }
        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_edits_and_deletion_do_not_change_saved_chats_or_the_selected_model(): void
    {
        $this->actingAs($this->owner);
        config(['assistant.live_replies' => true, 'assistant.profile.capabilities' => ['lookup_reference']]);
        $connection = $this->owner->providerConnections()->create(['provider' => 'local', 'auth_method' => 'none']);
        $connection->forceFill(['status' => 'connected'])->save();
        $this->owner->forceFill(['chat_connection_id' => $connection->id, 'chat_model' => 'local-test'])->save();
        $agent = $this->agent();
        $id = $this->postJson('/api/chat/conversations', $this->selection($agent))
            ->assertCreated()->assertJsonPath('data.agent.name', $agent->name)
            ->assertJsonPath('data.agent.version', 1)->assertJsonMissingPath('data.agent_snapshot')
            ->assertJsonMissingPath('data.agent.persona')->assertJsonMissingPath('data.agent.blocked_phrases')
            ->json('data.id');
        $edit = [...self::PROFILE, 'version' => 1, 'persona' => 'Be direct.', 'blocked_phrases' => [], 'tools_enabled' => true];
        $this->put("/agents/$agent->id", $edit)->assertRedirect(route('agents.index'));
        $this->putJson("/agents/$agent->id", $edit)->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->postJson('/api/chat/conversations', $this->selection($agent))->assertUnprocessable()->assertJsonValidationErrors('agent_id');
        $agent->refresh();
        $this->assertSame(2, $agent->version);
        $newId = $this->postJson('/api/chat/conversations', $this->selection($agent))->assertCreated()->json('data.id');
        $this->delete("/agents/$agent->id")->assertRedirect(route('agents.index'));
        $this->assertDatabaseCount('agent_profiles', 0);
        $this->postJson('/api/chat/conversations', $this->selection($agent))->assertUnprocessable();
        $this->get("/chat/$id")->assertInertia(fn (Assert $page) => $page
            ->where('conversation.agent.version', 1)->missing('conversation.agent.guardrails')->has('agents', 0));
        $this->postJson("/api/chat/conversations/$id/messages", ['content' => 'private KEY'])->assertUnprocessable();
        $this->postJson("/api/chat/conversations/$id/runs", ['tools_enabled' => true, 'persona' => 'Override'])->assertAccepted();
        $run = $this->gateway->submitted[0];
        $this->assertSame($connection->id, $run->connectionId);
        $this->assertSame('local-test', $run->modelId);
        $this->assertSame('agent-'.$agent->id, $run->profileId);
        $this->assertSame(1, $run->profileVersion);
        $this->assertSame(self::PROFILE['persona'], $run->instructions['persona']);
        $this->assertSame(self::PROFILE['guardrails'], $run->instructions['guardrails']);
        $this->assertSame([], $run->capabilities);
        $this->assertSame(0, $run->limits['maxToolCalls']);
        $this->assertStringNotContainsString('private key', $run->toJson());

        $newChat = Conversation::findOrFail($newId);
        $newRun = app(RunRequestFactory::class)->forConversation($this->owner, $newChat);
        $this->assertSame('Be direct.', $newRun->instructions['persona']);
        $this->assertSame(2, $newRun->profileVersion);
        $this->assertSame(['lookup_reference'], $newRun->capabilities);
        config(['assistant.profile.capabilities' => []]);
        $this->assertSame([], app(RunRequestFactory::class)->forConversation($this->owner, $newChat)->capabilities);
    }

    public function test_chats_cannot_be_reassigned_or_receive_browser_supplied_snapshots(): void
    {
        $this->actingAs($this->owner);
        $agent = $this->agent();
        $id = $this->postJson('/api/chat/conversations', ['title' => 'Default', 'initial_message' => 'private key'])
            ->assertCreated()->assertJsonPath('data.agent', null)->json('data.id');
        foreach (['agent_snapshot' => $agent->snapshot(), 'persona' => 'Forged', 'tools_enabled' => true, 'capabilities' => ['lookup_reference']] as $key => $value) {
            $this->postJson('/api/chat/conversations', ['title' => 'Chat', $key => $value])
                ->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->patchJson("/api/chat/conversations/$id", $this->selection($agent))
            ->assertUnprocessable()->assertJsonValidationErrors(['agent_id', 'initial_message']);
        $this->postJson('/api/chat/conversations', ['title' => 'Chat', 'agent_id' => $agent->id])
            ->assertUnprocessable()->assertJsonValidationErrors('agent_version');
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 1);
    }

    private function agent(): AgentProfile
    {
        return $this->owner->agentProfiles()->create(self::PROFILE)->refresh();
    }

    private function selection(AgentProfile $agent): array
    {
        return ['title' => 'New chat', 'agent_id' => $agent->id, 'agent_version' => $agent->version, 'initial_message' => 'Review my draft.'];
    }
}
