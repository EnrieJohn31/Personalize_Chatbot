<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<string> $blocked_phrases
 *
 * @phpstan-type AgentSnapshot array{id: string, version: int, name: string, persona: string, guardrails: string|null, blocked_phrases: list<string>, tools_enabled: bool}
 */
#[Fillable(['name', 'persona', 'guardrails', 'blocked_phrases', 'tools_enabled'])]
#[Hidden(['user_id', 'persona', 'guardrails', 'blocked_phrases'])]
class AgentProfile extends Model
{
    use HasUuids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'blocked_phrases' => 'array',
            'tools_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return AgentSnapshot */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'name' => $this->name,
            'persona' => $this->persona,
            'guardrails' => $this->guardrails,
            'blocked_phrases' => $this->blocked_phrases,
            'tools_enabled' => $this->tools_enabled,
        ];
    }
}
