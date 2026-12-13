<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound;

use Chancelito\WhatsApp\Data\Outbound\Interactive\InteractiveContent;
use Chancelito\WhatsApp\Data\Outbound\Template\TemplateContent;
use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Data\Shared\ContactData;
use Chancelito\WhatsApp\Enums\MessageType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The body of a `POST /{phone-number-id}/messages` request.
 *
 * Exactly one of the type specific properties (text, image, ...) is expected to be
 * filled, matching `$type`. Prefer the {@see \Chancelito\WhatsApp\Message} factory.
 */
#[MapName(SnakeCaseMapper::class)]
class OutboundMessage extends PayloadData
{
    public function __construct(
        public string $to,
        public MessageType $type,
        public string $messagingProduct = 'whatsapp',
        public string $recipientType = 'individual',
        public ?ReplyContext $context = null,
        public ?string $bizOpaqueCallbackData = null,
        public ?TextContent $text = null,
        public ?MediaContent $image = null,
        public ?MediaContent $audio = null,
        public ?MediaContent $video = null,
        public ?MediaContent $document = null,
        public ?MediaContent $sticker = null,
        public ?LocationContent $location = null,
        #[DataCollectionOf(ContactData::class)]
        public ?array $contacts = null,
        public ?InteractiveContent $interactive = null,
        public ?TemplateContent $template = null,
        public ?ReactionContent $reaction = null,
    ) {
    }

    /** Returns a copy of the message sent as a reply (quoted) to an existing message. */
    public function replyTo(string $messageId): static
    {
        $copy = clone $this;
        $copy->context = new ReplyContext($messageId);

        return $copy;
    }

    /** Returns a copy carrying opaque data that is echoed back in status webhooks. */
    public function withCallbackData(string $data): static
    {
        $copy = clone $this;
        $copy->bizOpaqueCallbackData = $data;

        return $copy;
    }
}
