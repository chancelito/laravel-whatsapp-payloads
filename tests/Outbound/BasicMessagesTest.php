<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Outbound;

use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Message;
use Chancelito\WhatsApp\Tests\TestCase;

final class BasicMessagesTest extends TestCase
{
    public function test_text_message_payload(): void
    {
        $payload = Message::text('15551234567', 'Hello there')->toPayload();

        $this->assertEquals([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '15551234567',
            'type' => 'text',
            'text' => ['body' => 'Hello there'],
        ], $payload);
    }

    public function test_text_message_with_link_preview(): void
    {
        $payload = Message::text('15551234567', 'https://example.com', previewUrl: true)->toPayload();

        $this->assertTrue($payload['text']['preview_url']);
    }

    public function test_null_values_are_never_part_of_the_payload(): void
    {
        $payload = Message::text('15551234567', 'Hi')->toPayload();

        $this->assertArrayNotHasKey('context', $payload);
        $this->assertArrayNotHasKey('image', $payload);
        $this->assertArrayNotHasKey('preview_url', $payload['text']);
    }

    public function test_reply_context_is_added_without_mutating_the_original(): void
    {
        $original = Message::text('15551234567', 'Hi');
        $reply = $original->replyTo('wamid.ORIGINAL');

        $this->assertEquals(['message_id' => 'wamid.ORIGINAL'], $reply->toPayload()['context']);
        $this->assertArrayNotHasKey('context', $original->toPayload());
    }

    public function test_callback_data_is_added(): void
    {
        $payload = Message::text('15551234567', 'Hi')->withCallbackData('order-42')->toPayload();

        $this->assertSame('order-42', $payload['biz_opaque_callback_data']);
    }

    public function test_location_message_payload(): void
    {
        $payload = Message::location('15551234567', -26.2041, 28.0473, 'Johannesburg', 'Gauteng, South Africa')->toPayload();

        $this->assertSame('location', $payload['type']);
        $this->assertEquals([
            'latitude' => -26.2041,
            'longitude' => 28.0473,
            'name' => 'Johannesburg',
            'address' => 'Gauteng, South Africa',
        ], $payload['location']);
    }

    public function test_reaction_message_payload(): void
    {
        $payload = Message::reaction('15551234567', 'wamid.ABC', "\u{1F600}")->toPayload();

        $this->assertSame('reaction', $payload['type']);
        $this->assertEquals(['message_id' => 'wamid.ABC', 'emoji' => "\u{1F600}"], $payload['reaction']);
    }

    public function test_empty_emoji_is_kept_so_a_reaction_can_be_removed(): void
    {
        $payload = Message::reaction('15551234567', 'wamid.ABC', '')->toPayload();

        $this->assertSame('', $payload['reaction']['emoji']);
    }

    public function test_text_body_longer_than_4096_characters_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::text('15551234567', str_repeat('a', 4097));
    }

    public function test_payload_can_be_encoded_to_json(): void
    {
        $json = Message::text('15551234567', 'Hi')->toPayloadJson();

        $this->assertJson($json);
        $this->assertSame('Hi', json_decode($json, true)['text']['body']);
    }

    public function test_mark_as_read_payload(): void
    {
        $this->assertEquals([
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => 'wamid.ABC',
        ], Message::markAsRead('wamid.ABC')->toPayload());
    }

    public function test_mark_as_read_with_typing_indicator(): void
    {
        $this->assertEquals(
            ['type' => 'text'],
            Message::markAsRead('wamid.ABC', typing: true)->toPayload()['typing_indicator'],
        );
    }
}
