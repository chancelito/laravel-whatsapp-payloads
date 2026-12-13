<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class InboundReaction extends Data
{
    public function __construct(
        public string $messageId,
        /** Null when the user removed their reaction. */
        public ?string $emoji = null,
    ) {
    }
}
