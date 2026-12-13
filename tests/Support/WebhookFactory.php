<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Support;

/**
 * Builds realistic webhook envelopes around a message or status.
 */
final class WebhookFactory
{
    public const PHONE_NUMBER_ID = '106540352242922';

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    public static function message(array $message): array
    {
        return self::envelope([
            'contacts' => [['profile' => ['name' => 'Kerry Fisher'], 'wa_id' => '16315551234']],
            'messages' => [array_merge([
                'from' => '16315551234',
                'id' => 'wamid.HBgLMTYzMTU1NTEyMzQVAgASGBQ',
                'timestamp' => '1700000000',
            ], $message)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array<string, mixed>
     */
    public static function status(array $status): array
    {
        return self::envelope([
            'statuses' => [array_merge([
                'id' => 'wamid.OUTBOUND',
                'timestamp' => '1700000100',
                'recipient_id' => '16315551234',
            ], $status)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    public static function envelope(array $value): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '102290129340398',
                'changes' => [[
                    'field' => 'messages',
                    'value' => array_merge([
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550783881',
                            'phone_number_id' => self::PHONE_NUMBER_ID,
                        ],
                    ], $value),
                ]],
            ]],
        ];
    }
}
