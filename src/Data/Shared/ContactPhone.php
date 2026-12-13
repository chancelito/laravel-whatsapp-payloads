<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Attributes\MapName;

#[MapName(SnakeCaseMapper::class)]
class ContactPhone extends PayloadData
{
    public function __construct(
        public string $phone,
        public ?string $type = null,
        public ?string $waId = null,
    ) {
    }
}
