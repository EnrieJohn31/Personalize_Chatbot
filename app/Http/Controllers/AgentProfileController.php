<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\SaveAgentRequest;
use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AgentProfileController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('agents/index', [
            'agents' => $user->agentProfiles()->orderBy('name')
                ->get(['id', 'name', 'version', 'tools_enabled', 'blocked_phrases'])
                ->map(fn (AgentProfile $agent): array => [
                    ...$agent->only(['id', 'name', 'version', 'tools_enabled']),
                    'phrase_count' => count($agent->blocked_phrases),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agents/editor', ['agent' => null]);
    }

    public function edit(AgentProfile $agent): Response
    {
        return Inertia::render('agents/editor', ['agent' => $agent->snapshot()]);
    }

    public function store(SaveAgentRequest $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(SaveAgentRequest $request, AgentProfile $agent): RedirectResponse
    {
        return $this->save($request, $agent);
    }

    private function save(SaveAgentRequest $request, ?AgentProfile $agent): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->safe()->except('version');

        try {
            DB::transaction(function () use ($request, $user, $agent, $data): void {
                if ($agent === null) {
                    $user->agentProfiles()->create($data);

                    return;
                }

                $current = $user->agentProfiles()->lockForUpdate()->findOrFail($agent->id);
                if ($current->version !== $request->integer('version')) {
                    throw ValidationException::withMessages(['version' => 'This agent changed in another tab. Reload before editing it again.']);
                }
                $current->version++;
                $current->fill($data)->save();
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'You already have an agent with this name.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $agent === null ? 'Agent created.' : 'Agent updated for new chats.']);

        return to_route('agents.index');
    }

    public function destroy(AgentProfile $agent): RedirectResponse
    {
        $agent->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agent deleted. Existing chats keep their settings.']);

        return to_route('agents.index');
    }
}
