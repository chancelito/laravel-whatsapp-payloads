<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The `action` object. Only the fields relevant to the interactive type are filled:
 *
 *  - button:        buttons
 *  - list:          button + sections
 *  - product:       catalogId + productRetailerId
 *  - product_list:  catalogId + sections
 *  - cta_url, flow, catalog_message, address_message, location_request_message: name + parameters
 */
#[MapName(SnakeCaseMapper::class)]
class InteractiveAction extends PayloadData
{
    /**
     * @param  array<string, mixed>|null  $parameters
     */
    public function __construct(
        public ?string $name = null,
        public ?string $button = null,
        #[DataCollectionOf(ReplyButton::class)]
        public ?array $buttons = null,
        #[DataCollectionOf(Section::class)]
        public ?array $sections = null,
        public ?array $parameters = null,
        public ?string $catalogId = null,
        public ?string $productRetailerId = null,
    ) {
    }
}
