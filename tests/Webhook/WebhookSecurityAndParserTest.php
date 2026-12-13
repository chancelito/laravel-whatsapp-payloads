<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests\Webhook;

use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;
use Chancelito\WhatsApp\Tests\TestCase;
use Chancelito\WhatsApp\Webhook\WebhookParser;
use Chancelito\WhatsApp\Webhook\WebhookSignature;
use Chancelito\WhatsApp\Webhook\WebhookVerification;

final class WebhookSecurityAndParserTest extends TestCase
{
    private const SECRET = 'app-secret';

    private const BODY = '{"object":"whatsapp_business_account","entry":[]}';

    public function test_valid_signature_is_accepted(): void
    {
        $header = 'sha256='.hash_hmac('sha256', self::BODY, self::SECRET);

        $this->assertTrue(WebhookSignature::verify(self::BODY, $header, self::SECRET));
        $this->assertSame($header, WebhookSignature::compute(self::BODY, self::SECRET));
    }

    public function test_tampered_body_is_rejected(): void
    {
        $header = WebhookSignature::compute(self::BODY, self::SECRET);

        $this->assertFalse(WebhookSignature::verify(self::BODY.' ', $header, self::SECRET));
    }

    public function test_wrong_secret_is_rejected(): void
    {
        $header = WebhookSignature::compute(self::BODY, 'other-secret');

        $this->assertFalse(WebhookSignature::verify(self::BODY, $header, self::SECRET));
    }

    public function test_missing_or_malformed_header_is_rejected(): void
    {
        $this->assertFalse(WebhookSignature::verify(self::BODY, null, self::SECRET));
        $this->assertFalse(WebhookSignature::verify(self::BODY, hash_hmac('sha256', self::BODY, self::SECRET), self::SECRET));
        $this->assertFalse(WebhookSignature::verify(self::BODY, 'sha1=abc', self::SECRET));
    }

    public function test_empty_secret_never_validates(): void
    {
        $this->assertFalse(WebhookSignature::verify(self::BODY, WebhookSignature::compute(self::BODY, ''), ''));
    }

    public function test_verification_challenge_is_returned_for_a_valid_request(): void
    {
        $query = ['hub.mode' => 'subscribe', 'hub.verify_token' => 'secret', 'hub.challenge' => '1158201444'];

        $this->assertSame('1158201444', WebhookVerification::challenge($query, 'secret'));
    }

    public function test_verification_accepts_underscore_style_keys(): void
    {
        $query = ['hub_mode' => 'subscribe', 'hub_verify_token' => 'secret', 'hub_challenge' => '42'];

        $this->assertSame('42', WebhookVerification::challenge($query, 'secret'));
    }

    public function test_verification_rejects_wrong_token_mode_or_missing_values(): void
    {
        $this->assertNull(WebhookVerification::challenge(['hub.mode' => 'subscribe', 'hub.verify_token' => 'nope', 'hub.challenge' => '1'], 'secret'));
        $this->assertNull(WebhookVerification::challenge(['hub.mode' => 'unsubscribe', 'hub.verify_token' => 'secret', 'hub.challenge' => '1'], 'secret'));
        $this->assertNull(WebhookVerification::challenge(['hub.mode' => 'subscribe', 'hub.verify_token' => 'secret'], 'secret'));
        $this->assertNull(WebhookVerification::challenge([], 'secret'));
        $this->assertNull(WebhookVerification::challenge(['hub.mode' => 'subscribe', 'hub.verify_token' => '', 'hub.challenge' => '1'], ''));
    }

    public function test_invalid_json_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        WebhookParser::parse('{not json');
    }

    public function test_json_that_is_not_an_object_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        WebhookParser::parse('"just a string"');
    }

    public function test_payload_without_entry_is_rejected(): void
    {
        $this->expectException(InvalidPayloadException::class);

        WebhookParser::parse(['object' => 'whatsapp_business_account']);
    }

    public function test_payload_with_malformed_message_is_wrapped_in_an_invalid_payload_exception(): void
    {
        $this->expectException(InvalidPayloadException::class);

        WebhookParser::parse([
            'object' => 'whatsapp_business_account',
            'entry' => [['id' => '1', 'changes' => [['field' => 'messages', 'value' => [
                'messages' => [['type' => 'text']],
            ]]]]],
        ]);
    }
}
