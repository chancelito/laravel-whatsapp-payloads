<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * Present when the message is a reply, a forward, or a product enquiry.
 */
class InboundContext extends Data
{
    public function __construct(
        public ?string $from = null,
        public ?string $id = null,
        public ?bool $forwarded = null,
        public ?bool $frequentlyForwarded = null,
        public ?ReferredProduct $referredProduct = null,
    ) {
    }
}
