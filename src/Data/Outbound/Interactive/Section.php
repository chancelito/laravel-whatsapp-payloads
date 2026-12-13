<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A section of a list message (rows) or a multi-product message (product items).
 */
#[MapName(SnakeCaseMapper::class)]
class Section extends PayloadData
{
    public function __construct(
        public ?string $title = null,
        #[DataCollectionOf(Row::class)]
        public ?array $rows = null,
        #[DataCollectionOf(ProductItem::class)]
        public ?array $productItems = null,
    ) {
    }

    public static function make(string $title, Row ...$rows): self
    {
        return new self(title: $title, rows: array_values($rows));
    }

    public static function ofProducts(string $title, string ...$productRetailerIds): self
    {
        return new self(
            title: $title,
            productItems: array_map(
                static fn (string $id): ProductItem => new ProductItem($id),
                array_values($productRetailerIds),
            ),
        );
    }
}
