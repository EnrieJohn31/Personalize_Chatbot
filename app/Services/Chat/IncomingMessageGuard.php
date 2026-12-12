<?php

namespace App\Services\Chat;

use App\Models\Conversation;
use Illuminate\Validation\ValidationException;
use Normalizer;

/** Literal substring matching. The phrase list stays in Laravel, outside the model prompt. */
final class IncomingMessageGuard
{
    public static function check(Conversation $conversation, string ...$contents): void
    {
        $phrases = $conversation->agent_snapshot['blocked_phrases'] ?? [];
        if ($phrases === []) {
            return;
        }

        $needles = array_map(self::normalize(...), $phrases);
        foreach ($contents as $content) {
            $message = self::normalize($content);
            foreach ($needles as $phrase) {
                if (str_contains($message, $phrase)) {
                    throw ValidationException::withMessages([
                        'content' => 'This message contains a phrase blocked by this agent. Reword it and try again.',
                    ]);
                }
            }
        }
    }

    private static function normalize(string $text): string
    {
        $normalized = Normalizer::normalize($text, Normalizer::FORM_KC);
        $folded = mb_convert_case($normalized === false ? $text : $normalized, MB_CASE_FOLD);

        return trim(preg_replace('/\s+/u', ' ', $folded) ?? $folded);
    }
}
