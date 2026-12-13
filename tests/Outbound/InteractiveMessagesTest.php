<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Outbound;

use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveHeader;
use Chancelito\WhatsApp\Data\Outbound\Interactive\Row;
use Chancelito\WhatsApp\Data\Outbound\Interactive\Section;
use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Message;
use Chancelito\WhatsApp\Tests\TestCase;

final class InteractiveMessagesTest extends TestCase
{
    public function test_reply_buttons(): void
    {
        $payload = Message::interactiveButtons(
            '15551234567',
            'Do you confirm?',
            ['yes' => 'Yes', 'no' => 'No'],
            header: 'Confirmation',
            footer: 'Reply within 24h',
        )->toPayload();

        $this->assertSame('interactive', $payload['type']);
        $this->assertEquals([
            'type' => 'button',
            'header' => ['type' => 'text', 'text' => 'Confirmation'],
            'body' => ['text' => 'Do you confirm?'],
            'footer' => ['text' => 'Reply within 24h'],
            'action' => ['buttons' => [
                ['type' => 'reply', 'reply' => ['id' => 'yes', 'title' => 'Yes']],
                ['type' => 'reply', 'reply' => ['id' => 'no', 'title' => 'No']],
            ]],
        ], $payload['interactive']);
    }

    public function test_reply_buttons_with_image_header(): void
    {
        $payload = Message::interactiveButtons(
            '15551234567',
            'Body',
            ['a' => 'A'],
            header: InteractiveHeader::ofImage(link: 'https://example.com/a.png'),
        )->toPayload();

        $this->assertEquals(
            ['type' => 'image', 'image' => ['link' => 'https://example.com/a.png']],
            $payload['interactive']['header'],
        );
    }

    public function test_numeric_button_ids_are_cast_to_strings(): void
    {
        $payload = Message::interactiveButtons('15551234567', 'Body', [1 => 'One'])->toPayload();

        $this->assertSame('1', $payload['interactive']['action']['buttons'][0]['reply']['id']);
    }

    public function test_more_than_three_buttons_are_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::interactiveButtons('15551234567', 'Body', ['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D']);
    }

    public function test_button_title_longer_than_20_characters_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::interactiveButtons('15551234567', 'Body', ['a' => str_repeat('x', 21)]);
    }

    public function test_list_message(): void
    {
        $payload = Message::interactiveList(
            '15551234567',
            'Pick a plan',
            'View plans',
            [
                Section::make('Monthly', Row::make('m1', 'Basic', 'R99 per month'), Row::make('m2', 'Pro')),
                Section::make('Yearly', Row::make('y1', 'Basic yearly')),
            ],
            footer: 'Prices incl. VAT',
        )->toPayload();

        $this->assertEquals([
            'type' => 'list',
            'body' => ['text' => 'Pick a plan'],
            'footer' => ['text' => 'Prices incl. VAT'],
            'action' => [
                'button' => 'View plans',
                'sections' => [
                    ['title' => 'Monthly', 'rows' => [
                        ['id' => 'm1', 'title' => 'Basic', 'description' => 'R99 per month'],
                        ['id' => 'm2', 'title' => 'Pro'],
                    ]],
                    ['title' => 'Yearly', 'rows' => [['id' => 'y1', 'title' => 'Basic yearly']]],
                ],
            ],
        ], $payload['interactive']);
    }

    public function test_list_with_more_than_ten_rows_is_rejected(): void
    {
        $rows = array_map(static fn (int $i): Row => Row::make("r{$i}", "Row {$i}"), range(1, 11));

        $this->expectException(InvalidPayloadException::class);

        Message::interactiveList('15551234567', 'Body', 'Open', [Section::make('All', ...$rows)]);
    }

    public function test_list_row_title_longer_than_24_characters_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Row::make('r1', str_repeat('x', 25));
    }

    public function test_cta_url_message(): void
    {
        $payload = Message::ctaUrl('15551234567', 'Track your order', 'Track', 'https://example.com/track/42')->toPayload();

        $this->assertEquals([
            'type' => 'cta_url',
            'body' => ['text' => 'Track your order'],
            'action' => [
                'name' => 'cta_url',
                'parameters' => ['display_text' => 'Track', 'url' => 'https://example.com/track/42'],
            ],
        ], $payload['interactive']);
    }

    public function test_flow_message(): void
    {
        $payload = Message::flow(
            '15551234567',
            'Book an appointment',
            'Book now',
            flowId: '1234567890',
            flowToken: 'token-1',
            screen: 'WELCOME',
            data: ['name' => 'Jane'],
        )->toPayload();

        $this->assertSame('flow', $payload['interactive']['type']);
        $this->assertEquals([
            'name' => 'flow',
            'parameters' => [
                'flow_message_version' => '3',
                'flow_token' => 'token-1',
                'flow_id' => '1234567890',
                'flow_cta' => 'Book now',
                'flow_action' => 'navigate',
                'flow_action_payload' => ['screen' => 'WELCOME', 'data' => ['name' => 'Jane']],
            ],
        ], $payload['interactive']['action']);
    }

    public function test_flow_message_needs_exactly_one_of_id_or_name(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::flow('15551234567', 'Body', 'Open');
    }

    public function test_location_request_message(): void
    {
        $payload = Message::locationRequest('15551234567', 'Where are you?')->toPayload();

        $this->assertEquals([
            'type' => 'location_request_message',
            'body' => ['text' => 'Where are you?'],
            'action' => ['name' => 'send_location'],
        ], $payload['interactive']);
    }

    public function test_address_message(): void
    {
        $payload = Message::addressMessage(
            '15551234567',
            'Where should we deliver?',
            'ZA',
            values: ['name' => 'Jane', 'city' => 'Johannesburg'],
            validationErrors: ['in_pin_code' => 'Invalid code'],
        )->toPayload();

        $this->assertEquals([
            'name' => 'address_message',
            'parameters' => [
                'country' => 'ZA',
                'values' => ['name' => 'Jane', 'city' => 'Johannesburg'],
                'validation_errors' => ['in_pin_code' => 'Invalid code'],
            ],
        ], $payload['interactive']['action']);
    }

    public function test_single_product_message(): void
    {
        $payload = Message::product('15551234567', 'CAT-1', 'SKU-9', body: 'Our bestseller', footer: 'While stocks last')->toPayload();

        $this->assertEquals([
            'type' => 'product',
            'body' => ['text' => 'Our bestseller'],
            'footer' => ['text' => 'While stocks last'],
            'action' => ['catalog_id' => 'CAT-1', 'product_retailer_id' => 'SKU-9'],
        ], $payload['interactive']);
    }

    public function test_product_list_message(): void
    {
        $payload = Message::productList(
            '15551234567',
            'CAT-1',
            'Our picks',
            'Have a look',
            [Section::ofProducts('Shoes', 'SKU-1', 'SKU-2'), Section::ofProducts('Hats', 'SKU-3')],
        )->toPayload();

        $this->assertEquals([
            'type' => 'product_list',
            'header' => ['type' => 'text', 'text' => 'Our picks'],
            'body' => ['text' => 'Have a look'],
            'action' => [
                'catalog_id' => 'CAT-1',
                'sections' => [
                    ['title' => 'Shoes', 'product_items' => [['product_retailer_id' => 'SKU-1'], ['product_retailer_id' => 'SKU-2']]],
                    ['title' => 'Hats', 'product_items' => [['product_retailer_id' => 'SKU-3']]],
                ],
            ],
        ], $payload['interactive']);
    }

    public function test_catalog_message(): void
    {
        $payload = Message::catalog('15551234567', 'Browse our catalog', 'SKU-1')->toPayload();

        $this->assertEquals([
            'type' => 'catalog_message',
            'body' => ['text' => 'Browse our catalog'],
            'action' => [
                'name' => 'catalog_message',
                'parameters' => ['thumbnail_product_retailer_id' => 'SKU-1'],
            ],
        ], $payload['interactive']);
    }

    public function test_body_longer_than_1024_characters_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        Message::interactiveButtons('15551234567', str_repeat('x', 1025), ['a' => 'A']);
    }

    public function test_interactive_message_can_be_a_reply(): void
    {
        $payload = Message::interactiveButtons('15551234567', 'Body', ['a' => 'A'])->replyTo('wamid.X')->toPayload();

        $this->assertEquals(['message_id' => 'wamid.X'], $payload['context']);
    }
}
