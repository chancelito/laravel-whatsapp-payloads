<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Webhook;

/**
 * Handles the one-off GET request Meta sends when you subscribe a webhook URL.
 */
final class WebhookVerification
{
    /**
     * Returns the challenge to echo back (with HTTP 200) when the request is a valid
     * subscription request for `$verifyToken`, or null when the request must be rejected (403).
     *
     * Accepts both `hub.mode` and `hub_mode` style keys because PHP converts dots in
     * query parameter names to underscores.
     *
     * @param  array<string, mixed>  $query
     */
    public static function challenge(array $query, string $verifyToken): ?string
    {
        $mode = self::get($query, 'mode');
        $token = self::get($query, 'verify_token');
        $challenge = self::get($query, 'challenge');

        if ($verifyToken === '' || $mode !== 'subscribe' || $token === null || $challenge === null) {
            return null;
        }

        return hash_equals($verifyToken, $token) ? $challenge : null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private static function get(array $query, string $key): ?string
    {
        $value = $query['hub.'.$key] ?? $query['hub_'.$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }
}
