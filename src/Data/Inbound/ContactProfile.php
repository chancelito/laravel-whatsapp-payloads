<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class ContactProfile extends Data
{
    public function __construct(
        public string $waId,
        public ?ProfileName $profile = null,
    ) {
    }
}
