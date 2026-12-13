<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class Conversation extends Data
{
    public function __construct(
        public string $id,
        public ?ConversationOrigin $origin = null,
        public string|int|null $expirationTimestamp = null,
    ) {
    }
}
