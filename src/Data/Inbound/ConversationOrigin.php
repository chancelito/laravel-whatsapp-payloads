<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Data;

class ConversationOrigin extends Data
{
    public function __construct(
        public ?string $type = null,
    ) {
    }
}
