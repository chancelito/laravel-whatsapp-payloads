<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * Click-to-WhatsApp ad referral.
 */
class InboundReferral extends Data
{
    public function __construct(
        public ?string $sourceUrl = null,
        public ?string $sourceId = null,
        public ?string $sourceType = null,
        public ?string $headline = null,
        public ?string $body = null,
        public ?string $mediaType = null,
        public ?string $imageUrl = null,
        public ?string $videoUrl = null,
        public ?string $thumbnailUrl = null,
        public ?string $ctwaClid = null,
    ) {
    }
}
