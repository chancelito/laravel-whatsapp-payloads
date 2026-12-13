<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Chancelito\WhatsApp\Enums\StatusType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * A delivery status update for a message sent by the business.
 */
class MessageStatus extends Data
{
    public function __construct(
        public string $id,
        /** sent, delivered, read, failed or deleted */
        public string $status,
        public string|int $timestamp,
        public ?string $recipientId = null,
        public ?Conversation $conversation = null,
        public ?Pricing $pricing = null,
        #[DataCollectionOf(ErrorData::class)]
        public ?array $errors = null,
        public ?string $bizOpaqueCallbackData = null,
    ) {
    }

    public function statusType(): ?StatusType
    {
        return StatusType::tryFrom($this->status);
    }

    public function isFailed(): bool
    {
        return $this->statusType() === StatusType::Failed;
    }

    public function occurredAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampUTC((int) $this->timestamp);
    }
}
