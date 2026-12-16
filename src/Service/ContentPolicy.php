<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Cheap, local gate for public text. Runs even when the AI moderator is down.
 * Returns a short reason, or null when the text is allowed to continue.
 */
final class ContentPolicy
{
    public function violation(string ...$parts): ?string
    {
        $text = trim(implode("\n", $parts));
        if ($text === '') {
            return 'Empty content is not allowed.';
        }

        if (preg_match('/<\s*\/?\s*(script|iframe|object|embed|link|meta)\b/i', $text) === 1) {
            return 'That content is not allowed.';
        }

        if (preg_match('/(.)\1{24,}/u', $text) === 1) {
            return 'That looks like spam.';
        }

        $urlCount = preg_match_all('#https?://#i', $text) ?: 0;
        if ($urlCount > 2) {
            return 'Too many links.';
        }

        if (preg_match('#^\s*https?://\S+\s*$#i', $text) === 1) {
            return 'Link-only posts are not allowed.';
        }

        if (preg_match('/\b(viagra|cialis|crypto airdrop|buy followers|whatsapp \+\d{6,})\b/i', $text) === 1) {
            return 'That content is not allowed here.';
        }

        return null;
    }
}
