<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Attributes\MapName;

#[MapName(SnakeCaseMapper::class)]
class ContactName extends PayloadData
{
    public function __construct(
        public string $formattedName,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?string $middleName = null,
        public ?string $prefix = null,
        public ?string $suffix = null,
    ) {
    }
}
