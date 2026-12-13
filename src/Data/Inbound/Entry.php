<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

class Entry extends Data
{
    public function __construct(
        /** The WhatsApp Business Account id. */
        public string $id,
        #[DataCollectionOf(Change::class)]
        public array $changes = [],
    ) {
    }
}
