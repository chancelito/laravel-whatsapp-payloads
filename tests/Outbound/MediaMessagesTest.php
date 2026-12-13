<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Outbound;

use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Message;
use Chancelito\WhatsApp\Tests\TestCase;

final class MediaMessagesTest extends TestCase
{
    public function test_image_by_uploaded_media_id_with_caption(): void
    {
        $payload = Message::image('15551234567', id: '1037543', caption: 'A photo')->toPayload();

        $this->assertSame('image', $payload['type']);
        $this->assertEquals(['id' => '1037543', 'caption' => 'A photo'], $payload['image']);
    }

    public function test_image_by_link(): void
    {
        $payload = Message::image('15551234567', link: 'https://example.com/a.png')->toPayload();

        $this->assertEquals(['link' => 'https://example.com/a.png'], $payload['image']);
    }

    public function test_audio_payload(): void
    {
        $payload = Message::audio('15551234567', id: '555')->toPayload();

        $this->assertSame('audio', $payload['type']);
        $this->assertEquals(['id' => '555'], $payload['audio']);
    }

    public function test_video_payload(): void
    {
        $payload = Message::video('15551234567', link: 'https://example.com/v.mp4', caption: 'Clip')->toPayload();

        $this->assertSame('video', $payload['type']);
        $this->assertEquals(['link' => 'https://example.com/v.mp4', 'caption' => 'Clip'], $payload['video']);
    }

    public function test_document_payload_with_filename(): void
    {
        $payload = Message::document('15551234567', link: 'https://example.com/i.pdf', caption: 'Invoice', filename: 'invoice.pdf')->toPayload();

        $this->assertSame('document', $payload['type']);
        $this->assertEquals([
            'link' => 'https://example.com/i.pdf',
            'caption' => 'Invoice',
            'filename' => 'invoice.pdf',
        ], $payload['document']);
    }

    public function test_sticker_payload(): void
    {
        $payload = Message::sticker('15551234567', id: '798')->toPayload();

        $this->assertSame('sticker', $payload['type']);
        $this->assertEquals(['id' => '798'], $payload['sticker']);
    }

    public function test_media_without_id_or_link_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::image('15551234567');
    }

    public function test_media_with_both_id_and_link_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::image('15551234567', id: '1', link: 'https://example.com/a.png');
    }

    public function test_caption_longer_than_1024_characters_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::image('15551234567', id: '1', caption: str_repeat('a', 1025));
    }
}
