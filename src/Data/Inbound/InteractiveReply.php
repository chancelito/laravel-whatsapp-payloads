<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Data;

/**
 * The selected option of a button_reply or list_reply.
 */
class InteractiveReply extends Data
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description = null,
    ) {
    }
}
