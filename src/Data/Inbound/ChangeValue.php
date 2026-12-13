<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * The `value` of a webhook change. Only the keys relevant to the change `field` are filled.
 */
class ChangeValue extends Data
{
    public function __construct(
        public ?string $messagingProduct = null,
        public ?Metadata $metadata = null,
        #[DataCollectionOf(ContactProfile::class)]
        public array $contacts = [],
        #[DataCollectionOf(InboundMessage::class)]
        public array $messages = [],
        #[DataCollectionOf(MessageStatus::class)]
        public array $statuses = [],
        #[DataCollectionOf(ErrorData::class)]
        public array $errors = [],
    ) {
    }
}
