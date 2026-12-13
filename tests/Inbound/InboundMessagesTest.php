<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Inbound;

use Chancelito\WhatsApp\Data\Inbound\InboundMessage;
use Chancelito\WhatsApp\Enums\InboundMessageType;
use Chancelito\WhatsApp\Tests\Support\WebhookFactory;
use Chancelito\WhatsApp\Tests\TestCase;
use Chancelito\WhatsApp\Webhook\WebhookParser;

final class InboundMessagesTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $message
     */
    private function parse(array $message): InboundMessage
    {
        return WebhookParser::parse(WebhookFactory::message($message))->messages()->firstOrFail();
    }

    public function test_text_message(): void
    {
        $message = $this->parse(['type' => 'text', 'text' => ['body' => 'Hello!']]);

        $this->assertSame('16315551234', $message->from);
        $this->assertSame('wamid.HBgLMTYzMTU1NTEyMzQVAgASGBQ', $message->id);
        $this->assertSame(InboundMessageType::Text, $message->messageType());
        $this->assertSame('Hello!', $message->text->body);
        $this->assertSame('Hello!', $message->textBody());
        $this->assertSame($message->text, $message->content());
        $this->assertNull($message->replyId());
        $this->assertSame(1700000000, $message->sentAt()->getTimestamp());
    }

    public function test_integer_timestamps_are_accepted(): void
    {
        $message = $this->parse(['type' => 'text', 'text' => ['body' => 'Hi'], 'timestamp' => 1700000000]);

        $this->assertSame(1700000000, $message->sentAt()->getTimestamp());
    }

    public function test_image_message(): void
    {
        $message = $this->parse(['type' => 'image', 'image' => [
            'id' => '1234', 'mime_type' => 'image/jpeg', 'sha256' => 'abc', 'caption' => 'Look at this',
        ]]);

        $this->assertSame('1234', $message->image->id);
        $this->assertSame('image/jpeg', $message->image->mimeType);
        $this->assertSame('abc', $message->image->sha256);
        $this->assertSame('Look at this', $message->textBody());
    }

    public function test_voice_note(): void
    {
        $message = $this->parse(['type' => 'audio', 'audio' => ['id' => '9', 'mime_type' => 'audio/ogg; codecs=opus', 'voice' => true]]);

        $this->assertTrue($message->audio->voice);
        $this->assertNull($message->textBody());
    }

    public function test_video_document_and_sticker(): void
    {
        $video = $this->parse(['type' => 'video', 'video' => ['id' => '1', 'mime_type' => 'video/mp4']]);
        $document = $this->parse(['type' => 'document', 'document' => ['id' => '2', 'mime_type' => 'application/pdf', 'filename' => 'a.pdf']]);
        $sticker = $this->parse(['type' => 'sticker', 'sticker' => ['id' => '3', 'mime_type' => 'image/webp', 'animated' => false]]);

        $this->assertSame('1', $video->video->id);
        $this->assertSame('a.pdf', $document->document->filename);
        $this->assertFalse($sticker->sticker->animated);
    }

    public function test_location_message(): void
    {
        $message = $this->parse(['type' => 'location', 'location' => [
            'latitude' => -26.2041, 'longitude' => 28.0473, 'name' => 'Joburg', 'address' => 'Gauteng',
        ]]);

        $this->assertSame(-26.2041, $message->location->latitude);
        $this->assertSame(28.0473, $message->location->longitude);
        $this->assertSame('Joburg', $message->location->name);
    }

    public function test_contacts_message(): void
    {
        $message = $this->parse(['type' => 'contacts', 'contacts' => [[
            'name' => ['formatted_name' => 'Jane Doe', 'first_name' => 'Jane'],
            'phones' => [['phone' => '+1 555 123 4567', 'wa_id' => '15551234567', 'type' => 'CELL']],
        ]]]);

        $this->assertCount(1, $message->contacts);
        $this->assertSame('Jane Doe', $message->contacts[0]->name->formattedName);
        $this->assertSame('15551234567', $message->contacts[0]->phones[0]->waId);
    }

    public function test_button_reply(): void
    {
        $message = $this->parse(['type' => 'interactive', 'interactive' => [
            'type' => 'button_reply',
            'button_reply' => ['id' => 'yes', 'title' => 'Yes'],
        ]]);

        $this->assertSame('button_reply', $message->interactive->type);
        $this->assertSame('yes', $message->replyId());
        $this->assertSame('Yes', $message->textBody());
    }

    public function test_list_reply(): void
    {
        $message = $this->parse(['type' => 'interactive', 'interactive' => [
            'type' => 'list_reply',
            'list_reply' => ['id' => 'm1', 'title' => 'Basic', 'description' => 'R99 per month'],
        ]]);

        $this->assertSame('m1', $message->replyId());
        $this->assertSame('R99 per month', $message->interactive->listReply->description);
    }

    public function test_flow_response(): void
    {
        $message = $this->parse(['type' => 'interactive', 'interactive' => [
            'type' => 'nfm_reply',
            'nfm_reply' => [
                'name' => 'flow',
                'body' => 'Sent',
                'response_json' => '{"flow_token":"token-1","name":"Jane"}',
            ],
        ]]);

        $this->assertSame(['flow_token' => 'token-1', 'name' => 'Jane'], $message->interactive->nfmReply->responseData());
        $this->assertNull($message->replyId());
    }

    public function test_flow_response_with_invalid_json_yields_empty_data(): void
    {
        $message = $this->parse(['type' => 'interactive', 'interactive' => [
            'type' => 'nfm_reply',
            'nfm_reply' => ['response_json' => 'not json'],
        ]]);

        $this->assertSame([], $message->interactive->nfmReply->responseData());
    }

    public function test_template_quick_reply_button(): void
    {
        $message = $this->parse(['type' => 'button', 'button' => ['payload' => 'CONFIRM', 'text' => 'Confirm']]);

        $this->assertSame(InboundMessageType::Button, $message->messageType());
        $this->assertSame('CONFIRM', $message->replyId());
        $this->assertSame('Confirm', $message->textBody());
    }

    public function test_reaction(): void
    {
        $message = $this->parse(['type' => 'reaction', 'reaction' => ['message_id' => 'wamid.ABC', 'emoji' => "\u{1F44D}"]]);

        $this->assertSame('wamid.ABC', $message->reaction->messageId);
        $this->assertSame("\u{1F44D}", $message->reaction->emoji);
    }

    public function test_removed_reaction_has_no_emoji(): void
    {
        $message = $this->parse(['type' => 'reaction', 'reaction' => ['message_id' => 'wamid.ABC']]);

        $this->assertNull($message->reaction->emoji);
    }

    public function test_order_message(): void
    {
        $message = $this->parse(['type' => 'order', 'order' => [
            'catalog_id' => 'CAT-1',
            'text' => 'Please deliver on Friday',
            'product_items' => [
                ['product_retailer_id' => 'SKU-1', 'quantity' => 2, 'item_price' => 99.5, 'currency' => 'ZAR'],
                ['product_retailer_id' => 'SKU-2', 'quantity' => 1, 'item_price' => 10, 'currency' => 'ZAR'],
            ],
        ]]);

        $this->assertSame('CAT-1', $message->order->catalogId);
        $this->assertCount(2, $message->order->productItems);
        $this->assertSame('SKU-1', $message->order->productItems[0]->productRetailerId);
        $this->assertSame(2, $message->order->productItems[0]->quantity);
        $this->assertSame(10.0, $message->order->productItems[1]->itemPrice);
    }

    public function test_reply_context(): void
    {
        $message = $this->parse([
            'type' => 'text',
            'text' => ['body' => 'Replying'],
            'context' => ['from' => '15550783881', 'id' => 'wamid.QUOTED', 'forwarded' => true],
        ]);

        $this->assertSame('wamid.QUOTED', $message->repliedToId());
        $this->assertTrue($message->context->forwarded);
    }

    public function test_product_enquiry_context(): void
    {
        $message = $this->parse([
            'type' => 'text',
            'text' => ['body' => 'Is this available?'],
            'context' => ['from' => '15550783881', 'id' => 'wamid.X', 'referred_product' => ['catalog_id' => 'CAT-1', 'product_retailer_id' => 'SKU-1']],
        ]);

        $this->assertSame('SKU-1', $message->context->referredProduct->productRetailerId);
    }

    public function test_click_to_whatsapp_referral(): void
    {
        $message = $this->parse([
            'type' => 'text',
            'text' => ['body' => 'Hi'],
            'referral' => ['source_url' => 'https://fb.me/ad', 'source_id' => '123', 'source_type' => 'ad', 'headline' => 'Sale', 'ctwa_clid' => 'clid'],
        ]);

        $this->assertSame('ad', $message->referral->sourceType);
        $this->assertSame('clid', $message->referral->ctwaClid);
    }

    public function test_system_message(): void
    {
        $message = $this->parse(['type' => 'system', 'system' => [
            'body' => 'User changed from 111 to 222', 'type' => 'user_changed_number', 'wa_id' => '222',
        ]]);

        $this->assertSame('user_changed_number', $message->system->type);
        $this->assertSame('222', $message->system->waId);
    }

    public function test_unsupported_message_exposes_errors(): void
    {
        $message = $this->parse(['type' => 'unsupported', 'errors' => [[
            'code' => 131051, 'title' => 'Message type is not supported', 'error_data' => ['details' => 'Unsupported'],
        ]]]);

        $this->assertSame(131051, $message->errors[0]->code);
        $this->assertSame('Unsupported', $message->errors[0]->errorData->details);
        $this->assertNull($message->content());
    }

    public function test_unknown_future_message_types_do_not_break_parsing(): void
    {
        $message = $this->parse(['type' => 'quantum_hologram', 'quantum_hologram' => ['id' => '1']]);

        $this->assertSame('quantum_hologram', $message->type);
        $this->assertNull($message->messageType());
        $this->assertNull($message->content());
        $this->assertNull($message->textBody());
    }
}
