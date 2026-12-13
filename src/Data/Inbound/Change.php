<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Data;

class Change extends Data
{
    public function __construct(
        public string $field,
        public ChangeValue $value,
    ) {
    }
}
