<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Webhook;

/**
 * Validates the `X-Hub-Signature-256` header Meta adds to every webhook notification.
 *
 * Always verify against the RAW request body (`$request->getContent()`), never against
 * re-encoded JSON.
 */
final class WebhookSignature
{
    private const PREFIX = 'sha256=';

    public static function compute(string $rawBody, string $appSecret): string
    {
        return self::PREFIX.hash_hmac('sha256', $rawBody, $appSecret);
    }

    public static function verify(string $rawBody, ?string $signatureHeader, string $appSecret): bool
    {
        if ($signatureHeader === null || ! str_starts_with($signatureHeader, self::PREFIX) || $appSecret === '') {
            return false;
        }

        return hash_equals(self::compute($rawBody, $appSecret), $signatureHeader);
    }
}
