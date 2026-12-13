<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A single card of a media-carousel template.
 */
#[MapName(SnakeCaseMapper::class)]
class TemplateCard extends PayloadData
{
    public function __construct(
        public int $cardIndex,
        #[DataCollectionOf(TemplateComponent::class)]
        public array $components = [],
    ) {
    }

    public static function make(int $cardIndex, TemplateComponent ...$components): self
    {
        return new self($cardIndex, array_values($components));
    }
}
