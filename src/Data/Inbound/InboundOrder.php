<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class InboundOrder extends Data
{
    public function __construct(
        public string $catalogId,
        public ?string $text = null,
        #[DataCollectionOf(OrderProductItem::class)]
        public array $productItems = [],
    ) {
    }
}
