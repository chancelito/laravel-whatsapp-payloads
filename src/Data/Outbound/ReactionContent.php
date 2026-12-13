<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ReactionContent extends PayloadData
{
    public function __construct(
        public string $messageId,
        /** An emoji; an empty string removes a previously sent reaction. */
        public string $emoji,
    ) {
    }
}
