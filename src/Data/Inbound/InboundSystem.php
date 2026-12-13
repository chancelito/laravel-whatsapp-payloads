<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * System messages, e.g. a user changing their phone number.
 */
class InboundSystem extends Data
{
    public function __construct(
        public ?string $body = null,
        public ?string $type = null,
        public ?string $identity = null,
        public ?string $newWaId = null,
        public ?string $waId = null,
        public ?string $customer = null,
    ) {
    }
}
