<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class Pricing extends Data
{
    public function __construct(
        public ?bool $billable = null,
        public ?string $pricingModel = null,
        public ?string $category = null,
        public ?string $type = null,
    ) {
    }
}
