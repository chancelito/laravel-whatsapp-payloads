<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Outbound;

use Chancelito\WhatsApp\Builders\TemplateBuilder;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateCard;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateComponent;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateParameter;
use Chancelito\WhatsApp\Enums\ButtonSubType;
use Chancelito\WhatsApp\Message;
use Chancelito\WhatsApp\Tests\TestCase;

final class TemplateMessagesTest extends TestCase
{
    public function test_template_without_components(): void
    {
        $payload = Message::template('15551234567', TemplateBuilder::make('hello_world', 'en_US'))->toPayload();

        $this->assertSame('template', $payload['type']);
        $this->assertEquals(['name' => 'hello_world', 'language' => ['code' => 'en_US']], $payload['template']);
    }

    public function test_language_policy_is_included_when_given(): void
    {
        $payload = Message::template('15551234567', TemplateBuilder::make('t', 'af', 'deterministic'))->toPayload();

        $this->assertEquals(['code' => 'af', 'policy' => 'deterministic'], $payload['template']['language']);
    }

    public function test_template_with_header_body_and_buttons(): void
    {
        $template = TemplateBuilder::make('order_confirmation', 'en_US')
            ->header(TemplateParameter::image(link: 'https://example.com/order.png'))
            ->body(
                TemplateParameter::text('Jessica'),
                TemplateParameter::currency('$100.00', 'USD', 100000),
                TemplateParameter::dateTime('December 9, 2026'),
            )
            ->quickReplyButton(0, 'CONFIRM')
            ->urlButton(1, 'orders/42');

        $this->assertEquals([
            ['type' => 'header', 'parameters' => [
                ['type' => 'image', 'image' => ['link' => 'https://example.com/order.png']],
            ]],
            ['type' => 'body', 'parameters' => [
                ['type' => 'text', 'text' => 'Jessica'],
                ['type' => 'currency', 'currency' => ['fallback_value' => '$100.00', 'code' => 'USD', 'amount_1000' => 100000]],
                ['type' => 'date_time', 'date_time' => ['fallback_value' => 'December 9, 2026']],
            ]],
            ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [
                ['type' => 'payload', 'payload' => 'CONFIRM'],
            ]],
            ['type' => 'button', 'sub_type' => 'url', 'index' => '1', 'parameters' => [
                ['type' => 'text', 'text' => 'orders/42'],
            ]],
        ], Message::template('15551234567', $template)->toPayload()['template']['components']);
    }

    public function test_named_parameters(): void
    {
        $payload = Message::template(
            '15551234567',
            TemplateBuilder::make('welcome')->body(TemplateParameter::text('Jessica', name: 'customer_name')),
        )->toPayload();

        $this->assertEquals(
            ['type' => 'text', 'parameter_name' => 'customer_name', 'text' => 'Jessica'],
            $payload['template']['components'][0]['parameters'][0],
        );
    }

    public function test_video_and_document_header_parameters(): void
    {
        $video = TemplateParameter::video(id: '77')->toPayload();
        $document = TemplateParameter::document(link: 'https://example.com/a.pdf', filename: 'a.pdf')->toPayload();

        $this->assertEquals(['type' => 'video', 'video' => ['id' => '77']], $video);
        $this->assertEquals(['type' => 'document', 'document' => ['link' => 'https://example.com/a.pdf', 'filename' => 'a.pdf']], $document);
    }

    public function test_copy_code_button(): void
    {
        $component = TemplateBuilder::make('promo')->copyCodeButton(0, 'SAVE20')->build()->components[0]->toPayload();

        $this->assertEquals([
            'type' => 'button',
            'sub_type' => 'copy_code',
            'index' => '0',
            'parameters' => [['type' => 'coupon_code', 'coupon_code' => 'SAVE20']],
        ], $component);
    }

    public function test_flow_button(): void
    {
        $component = TemplateBuilder::make('flow_t')
            ->flowButton(0, 'token-1', ['key' => 'value'])
            ->build()->components[0]->toPayload();

        $this->assertEquals([
            'type' => 'button',
            'sub_type' => 'flow',
            'index' => '0',
            'parameters' => [[
                'type' => 'action',
                'action' => ['flow_token' => 'token-1', 'flow_action_data' => ['key' => 'value']],
            ]],
        ], $component);
    }

    public function test_flow_button_without_data_has_no_parameters(): void
    {
        $component = TemplateBuilder::make('flow_t')->flowButton(0)->build()->components[0]->toPayload();

        $this->assertEquals(['type' => 'button', 'sub_type' => 'flow', 'index' => '0'], $component);
    }

    public function test_catalog_button(): void
    {
        $component = TemplateBuilder::make('cat')->catalogButton(0, 'SKU-1')->build()->components[0]->toPayload();

        $this->assertEquals([
            'type' => 'button',
            'sub_type' => 'catalog',
            'index' => '0',
            'parameters' => [['type' => 'action', 'action' => ['thumbnail_product_retailer_id' => 'SKU-1']]],
        ], $component);
    }

    public function test_limited_time_offer(): void
    {
        $component = TemplateBuilder::make('lto')->limitedTimeOffer(1796000000000)->build()->components[0]->toPayload();

        $this->assertEquals([
            'type' => 'limited_time_offer',
            'parameters' => [[
                'type' => 'limited_time_offer',
                'limited_time_offer' => ['expiration_time_ms' => 1796000000000],
            ]],
        ], $component);
    }

    public function test_media_carousel(): void
    {
        $template = TemplateBuilder::make('carousel_t')
            ->body(TemplateParameter::text('Jessica'))
            ->carousel(
                TemplateCard::make(
                    0,
                    TemplateComponent::header(TemplateParameter::image(id: '1')),
                    TemplateComponent::body(TemplateParameter::text('Card one')),
                    TemplateComponent::button(ButtonSubType::QuickReply, 0, TemplateParameter::payload('MORE_1')),
                ),
            );

        $carousel = Message::template('15551234567', $template)->toPayload()['template']['components'][1];

        $this->assertEquals([
            'type' => 'carousel',
            'cards' => [[
                'card_index' => 0,
                'components' => [
                    ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['id' => '1']]]],
                    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'Card one']]],
                    ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => '0', 'parameters' => [
                        ['type' => 'payload', 'payload' => 'MORE_1'],
                    ]],
                ],
            ]],
        ], $carousel);
    }

    public function test_a_built_template_content_can_be_passed_directly(): void
    {
        $content = TemplateBuilder::make('hello_world')->build();

        $this->assertSame('hello_world', Message::template('15551234567', $content)->toPayload()['template']['name']);
    }
}
