<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveConversationRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'title' => [$creating ? 'required' : 'sometimes', 'required', 'string', 'max:200'],
            'agent_id' => $creating ? ['required_with:agent_version', 'uuid'] : ['missing'],
            'agent_version' => $creating ? ['required_with:agent_id', 'integer', 'between:1,1000000'] : ['missing'],
            'initial_message' => $creating ? ['sometimes', 'required', 'string', 'max:12000'] : ['missing'],
            'agent_snapshot' => ['missing'],
            'capabilities' => ['missing'],
            'persona' => ['missing'],
            'guardrails' => ['missing'],
            'tools_enabled' => ['missing'],
            'blocked_phrases' => ['missing'],
            'provider_connection_id' => [
                'sometimes', 'nullable', 'uuid',
                Rule::exists('provider_connections', 'id')->where('user_id', $this->user()->id),
            ],
            'id' => ['missing'],
            'user_id' => ['missing'],
            'messages' => ['missing'],
            // Copied from the owner's chat choice on creation; never chosen by the browser.
            'model_provider' => ['missing'],
            'model' => ['missing'],
        ];
    }
}
