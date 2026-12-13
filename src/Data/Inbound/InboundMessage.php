<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Chancelito\WhatsApp\Data\Shared\ContactData;
use Chancelito\WhatsApp\Enums\InboundMessageType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * A message received from a user.
 *
 * `$type` is kept as a plain string so that message types introduced by Meta in the future
 * never break parsing; use {@see messageType()} for the typed enum (null when unknown).
 * Exactly one of the type specific properties is filled, named after the type.
 */
class InboundMessage extends Data
{
    public function __construct(
        public string $from,
        public string $id,
        public string|int $timestamp,
        public string $type,
        public ?InboundContext $context = null,
        public ?InboundText $text = null,
        public ?InboundMedia $image = null,
        public ?InboundMedia $audio = null,
        public ?InboundMedia $video = null,
        public ?InboundMedia $document = null,
        public ?InboundMedia $sticker = null,
        public ?InboundLocation $location = null,
        #[DataCollectionOf(ContactData::class)]
        public ?array $contacts = null,
        public ?InboundInteractive $interactive = null,
        public ?InboundButton $button = null,
        public ?InboundReaction $reaction = null,
        public ?InboundOrder $order = null,
        public ?InboundSystem $system = null,
        public ?InboundReferral $referral = null,
        #[DataCollectionOf(ErrorData::class)]
        public ?array $errors = null,
    ) {
    }

    public function messageType(): ?InboundMessageType
    {
        return InboundMessageType::tryFrom($this->type);
    }

    /** The type specific object (text, image, location, ...), or null for unknown types. */
    public function content(): mixed
    {
        $type = $this->messageType();

        return $type !== null && property_exists($this, $type->value) ? $this->{$type->value} : null;
    }

    /**
     * The most relevant human readable text: the text body, the tapped button / list row title
     * or the media caption.
     */
    public function textBody(): ?string
    {
        return $this->text?->body
            ?? $this->button?->text
            ?? $this->interactive?->reply()?->title
            ?? $this->image?->caption
            ?? $this->video?->caption
            ?? $this->document?->caption;
    }

    /** The id of the tapped reply button / list row, or the payload of a template quick-reply button. */
    public function replyId(): ?string
    {
        return $this->interactive?->reply()?->id ?? $this->button?->payload;
    }

    /** The id of the message this one replies to, if any. */
    public function repliedToId(): ?string
    {
        return $this->context?->id;
    }

    public function sentAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampUTC((int) $this->timestamp);
    }
}
