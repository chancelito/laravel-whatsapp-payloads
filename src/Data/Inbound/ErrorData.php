<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class ErrorData extends Data
{
    public function __construct(
        public int $code,
        public ?string $title = null,
        public ?string $message = null,
        public ?ErrorDetails $errorData = null,
        public ?string $href = null,
    ) {
    }
}
