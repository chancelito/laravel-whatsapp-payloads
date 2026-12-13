<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Webhook;

use Chancelito\WhatsApp\Data\Inbound\WebhookPayload;
use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use JsonException;
use Throwable;

/**
 * Turns a raw webhook body into a typed {@see WebhookPayload}.
 */
final class WebhookParser
{
    /**
     * @param  array<string, mixed>|string  $payload  Decoded array or the raw JSON body
     *
     * @throws InvalidPayloadException
     */
    public static function parse(array|string $payload): WebhookPayload
    {
        $data = is_string($payload) ? self::decode($payload) : $payload;

        if (! isset($data['object']) || ! isset($data['entry']) || ! is_array($data['entry'])) {
            throw new InvalidPayloadException('Not a WhatsApp webhook payload: "object" and "entry" are required.');
        }

        try {
            return WebhookPayload::from($data);
        } catch (Throwable $e) {
            throw new InvalidPayloadException('Unable to parse the WhatsApp webhook payload: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $json): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidPayloadException('The webhook body is not valid JSON: '.$e->getMessage(), 0, $e);
        }

        if (! is_array($data)) {
            throw new InvalidPayloadException('The webhook body must be a JSON object.');
        }

        return $data;
    }
}
