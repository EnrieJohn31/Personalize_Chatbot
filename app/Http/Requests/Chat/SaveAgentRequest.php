<?php

namespace App\Http\Requests\Chat;

use App\Data\Agent\RunRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAgentRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:'.RunRequest::MAX_AGENT_NAME, 'not_regex:/\R/u',
                Rule::unique('agent_profiles')->where('user_id', $this->user()->id)->ignore($this->route('agent')),
            ],
            'persona' => ['required', 'string', 'max:'.RunRequest::MAX_PERSONA],
            'guardrails' => ['present', 'nullable', 'string', 'max:'.RunRequest::MAX_GUARDRAILS],
            'blocked_phrases' => ['present', 'array', 'list', 'max:32'],
            'blocked_phrases.*' => ['required', 'string', 'max:120', 'not_regex:/\R/u'],
            'tools_enabled' => ['required', 'boolean'],
            'version' => $this->isMethod('post') ? ['missing'] : ['required', 'integer', 'min:1', 'max:999999'],
            'user_id' => ['missing'],
            'id' => ['missing'],
            'capabilities' => ['missing'],
            'model' => ['missing'],
        ];
    }
}
