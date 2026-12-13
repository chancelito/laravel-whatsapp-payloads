<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class OrderProductItem extends Data
{
    public function __construct(
        public string $productRetailerId,
        public int $quantity,
        public float $itemPrice,
        public string $currency,
    ) {
    }
}
