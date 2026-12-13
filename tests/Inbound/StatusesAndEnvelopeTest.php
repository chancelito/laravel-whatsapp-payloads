<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Inbound;

use Chancelito\WhatsApp\Enums\StatusType;
use Chancelito\WhatsApp\Tests\Support\WebhookFactory;
use Chancelito\WhatsApp\Tests\TestCase;
use Chancelito\WhatsApp\Webhook\WebhookParser;

final class StatusesAndEnvelopeTest extends TestCase
{
    public function test_envelope_metadata_and_contact_profile(): void
    {
        $payload = WebhookParser::parse(WebhookFactory::message(['type' => 'text', 'text' => ['body' => 'Hi']]));
        $value = $payload->entry[0]->changes[0]->value;

        $this->assertSame('whatsapp_business_account', $payload->object);
        $this->assertSame('102290129340398', $payload->entry[0]->id);
        $this->assertSame('messages', $payload->entry[0]->changes[0]->field);
        $this->assertSame('whatsapp', $value->messagingProduct);
        $this->assertSame('15550783881', $value->metadata->displayPhoneNumber);
        $this->assertSame(WebhookFactory::PHONE_NUMBER_ID, $value->metadata->phoneNumberId);
        $this->assertSame('Kerry Fisher', $value->contacts[0]->profile->name);
        $this->assertSame('16315551234', $value->contacts[0]->waId);
    }

    public function test_parses_a_raw_json_string(): void
    {
        $json = json_encode(WebhookFactory::message(['type' => 'text', 'text' => ['body' => 'From JSON']]));

        $this->assertSame('From JSON', WebhookParser::parse($json)->messages()->first()->text->body);
    }

    public function test_sent_status(): void
    {
        $status = WebhookParser::parse(WebhookFactory::status([
            'status' => 'sent',
            'conversation' => ['id' => 'conv-1', 'expiration_timestamp' => '1700086400', 'origin' => ['type' => 'service']],
            'pricing' => ['billable' => true, 'pricing_model' => 'CBP', 'category' => 'service'],
            'biz_opaque_callback_data' => 'order-42',
        ]))->statuses()->firstOrFail();

        $this->assertSame('wamid.OUTBOUND', $status->id);
        $this->assertSame(StatusType::Sent, $status->statusType());
        $this->assertSame('16315551234', $status->recipientId);
        $this->assertSame('conv-1', $status->conversation->id);
        $this->assertSame('service', $status->conversation->origin->type);
        $this->assertSame('1700086400', $status->conversation->expirationTimestamp);
        $this->assertTrue($status->pricing->billable);
        $this->assertSame('CBP', $status->pricing->pricingModel);
        $this->assertSame('order-42', $status->bizOpaqueCallbackData);
        $this->assertSame(1700000100, $status->occurredAt()->getTimestamp());
        $this->assertFalse($status->isFailed());
    }

    public function test_delivered_and_read_statuses(): void
    {
        $delivered = WebhookParser::parse(WebhookFactory::status(['status' => 'delivered']))->statuses()->first();
        $read = WebhookParser::parse(WebhookFactory::status(['status' => 'read']))->statuses()->first();

        $this->assertSame(StatusType::Delivered, $delivered->statusType());
        $this->assertSame(StatusType::Read, $read->statusType());
    }

    public function test_failed_status_exposes_errors(): void
    {
        $status = WebhookParser::parse(WebhookFactory::status([
            'status' => 'failed',
            'errors' => [[
                'code' => 131047,
                'title' => 'Re-engagement message',
                'message' => 'Re-engagement message',
                'error_data' => ['details' => 'More than 24 hours have passed'],
                'href' => 'https://developers.facebook.com/docs/whatsapp/cloud-api/support/error-codes/',
            ]],
        ]))->statuses()->firstOrFail();

        $this->assertTrue($status->isFailed());
        $this->assertSame(131047, $status->errors[0]->code);
        $this->assertSame('More than 24 hours have passed', $status->errors[0]->errorData->details);
    }

    public function test_unknown_status_values_do_not_break_parsing(): void
    {
        $status = WebhookParser::parse(WebhookFactory::status(['status' => 'teleported']))->statuses()->firstOrFail();

        $this->assertNull($status->statusType());
        $this->assertSame('teleported', $status->status);
    }

    public function test_helpers_aggregate_batched_notifications(): void
    {
        $payload = WebhookParser::parse([
            'object' => 'whatsapp_business_account',
            'entry' => [
                WebhookFactory::message(['type' => 'text', 'text' => ['body' => 'one']])['entry'][0],
                WebhookFactory::envelope([
                    'messages' => [
                        ['from' => '1', 'id' => 'm2', 'timestamp' => '1', 'type' => 'text', 'text' => ['body' => 'two']],
                        ['from' => '1', 'id' => 'm3', 'timestamp' => '2', 'type' => 'text', 'text' => ['body' => 'three']],
                    ],
                    'statuses' => [['id' => 's1', 'status' => 'read', 'timestamp' => '3']],
                ])['entry'][0],
            ],
        ]);

        $this->assertCount(2, $payload->changes());
        $this->assertSame(['one', 'two', 'three'], $payload->messages()->map->textBody()->all());
        $this->assertCount(1, $payload->statuses());
        $this->assertTrue($payload->hasMessages());
        $this->assertTrue($payload->hasStatuses());
    }

    public function test_status_only_notification_has_no_messages(): void
    {
        $payload = WebhookParser::parse(WebhookFactory::status(['status' => 'read']));

        $this->assertFalse($payload->hasMessages());
        $this->assertTrue($payload->hasStatuses());
    }

    public function test_non_message_fields_are_parsed_without_messages_or_statuses(): void
    {
        $payload = WebhookParser::parse([
            'object' => 'whatsapp_business_account',
            'entry' => [['id' => '1', 'changes' => [[
                'field' => 'account_update',
                'value' => ['event' => 'VERIFIED_ACCOUNT'],
            ]]]],
        ]);

        $this->assertSame('account_update', $payload->changes()->first()->field);
        $this->assertFalse($payload->hasMessages());
        $this->assertFalse($payload->hasStatuses());
    }
}
