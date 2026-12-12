<?php

namespace App\Services\Chat;

use App\Data\Agent\RunRequest;
use App\Data\Agent\RunRequestTooLarge;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Builds the immutable run snapshot from owned history. Ownership is resolved here from the
 * acting user before anything is dispatched; browser input never selects the owner, model,
 * connection or capabilities.
 */
final class RunRequestFactory
{
    /** Needs no provider connection; the engine admits it only when simulation is enabled. */
    public const SIMULATED_PROVIDER = 'simulated';

    /** The only connection status that may back a live model. Task 3.1 defines how a connection reaches it. */
    public const READY_CONNECTION_STATUS = 'connected';

    /**
     * @param  array{id: string, version: int, model: array{provider: string, id: string}, capabilities: list<string>}  $profile
     * @param  array{history_messages: int, max_input_tokens: int, max_output_tokens: int, max_model_rounds: int, max_tool_calls: int, run_deadline_ms: int}  $limits
     */
    public function __construct(
        #[Config('assistant.profile')] private readonly array $profile,
        #[Config('assistant.limits')] private readonly array $limits,
        #[Config('assistant.live_replies')] private readonly bool $liveReplies = false,
        #[Config('assistant.reasoning')] private readonly string $reasoning = 'medium',
    ) {}

    /**
     * @throws AuthorizationException when the user does not own the conversation or its connection
     * @throws RunNotDispatchable when the conversation cannot start a run yet
     */
    public function forConversation(User $user, Conversation $conversation): RunRequest
    {
        $gate = Gate::forUser($user);
        $gate->authorize('update', $conversation);

        // Checked even when the selected model does not use the connection.
        $connection = $conversation->providerConnection;
        if ($connection !== null) {
            $gate->authorize('view', $connection);
        }

        $model = $this->modelFor($conversation);
        $connectionId = null;
        if ($model['provider'] !== self::SIMULATED_PROVIDER) {
            if ($connection === null || $connection->provider !== $model['provider']) {
                throw RunNotDispatchable::connectionRequired($model['provider']);
            }
            if ($connection->status !== self::READY_CONNECTION_STATUS) {
                throw RunNotDispatchable::connectionNotReady($connection->status);
            }
            $connectionId = $connection->id;
        }

        $messages = $conversation->messages()
            ->orderByDesc('sequence')
            ->limit($this->limits['history_messages'])
            ->get(['id', 'role', 'content'])
            ->reverse()
            ->values();

        if ($messages->last()?->role !== 'user') {
            throw RunNotDispatchable::noPendingUserMessage();
        }

        $agent = $conversation->agent_snapshot;
        $capabilities = $this->profile['capabilities'];
        if ($agent !== null) {
            // Recheck saved inputs on retry and keep any future tools opt-in for custom agents.
            IncomingMessageGuard::check($conversation, ...$messages->where('role', 'user')->pluck('content')->all());
            $capabilities = $agent['tools_enabled'] && in_array('lookup_reference', $capabilities, true)
                ? ['lookup_reference'] : [];
        }

        $history = array_values($messages->map(fn (Message $message): array => [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
        ])->all());
        $runId = Str::uuid7()->toString();

        // The signed HTTP body has its own byte limit. Discard oldest messages until the exact
        // encoded snapshot fits; keep the pending question intact or return an explicit error.
        do {
            $request = new RunRequest(
                runId: $runId,
                conversationId: $conversation->id,
                userId: (string) $user->id,
                profileId: $agent === null ? $this->profile['id'] : 'agent-'.$agent['id'],
                profileVersion: $agent['version'] ?? $this->profile['version'],
                modelProvider: $model['provider'],
                modelId: $model['id'],
                connectionId: $connectionId,
                capabilities: $capabilities,
                messages: $history,
                limits: [
                    'maxInputTokens' => $this->limits['max_input_tokens'],
                    'maxOutputTokens' => $this->limits['max_output_tokens'],
                    'maxModelRounds' => $this->limits['max_model_rounds'],
                    'maxToolCalls' => $agent !== null && $capabilities === [] ? 0 : $this->limits['max_tool_calls'],
                    'runDeadlineMs' => $this->limits['run_deadline_ms'],
                ],
                modelReasoning: $connectionId === null ? null : $this->reasoning,
                instructions: $agent === null ? null : [
                    'name' => $agent['name'],
                    'persona' => $agent['persona'],
                    'guardrails' => $agent['guardrails'],
                ],
            );
            try {
                $request->toJson();

                return $request;
            } catch (RunRequestTooLarge) {
                if (count($history) === 1) {
                    throw RunNotDispatchable::contextTooLarge();
                }
                array_shift($history);
            }
        } while (true);
    }

    /**
     * The model a conversation's replies use: the one it was started with once live replies are
     * enabled, otherwise the default profile.
     *
     * @return array{provider: string, id: string}
     */
    public function modelFor(Conversation $conversation): array
    {
        if ($this->liveReplies && $conversation->model_provider !== null && $conversation->model !== null) {
            return ['provider' => $conversation->model_provider, 'id' => $conversation->model];
        }

        return $this->profile['model'];
    }
}
