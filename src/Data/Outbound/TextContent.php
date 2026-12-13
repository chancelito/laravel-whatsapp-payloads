<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class TextContent extends PayloadData
{
    public function __construct(
        public string $body,
        public ?bool $previewUrl = null,
    ) {
    }
}
