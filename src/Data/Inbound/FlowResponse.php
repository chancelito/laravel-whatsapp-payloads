<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * The nfm_reply sent when a user submits a WhatsApp Flow.
 */
class FlowResponse extends Data
{
    public function __construct(
        public ?string $name = null,
        public ?string $body = null,
        public ?string $responseJson = null,
    ) {
    }

    /**
     * The decoded `response_json` (empty array when missing or invalid).
     *
     * @return array<string, mixed>
     */
    public function responseData(): array
    {
        if ($this->responseJson === null) {
            return [];
        }

        $decoded = json_decode($this->responseJson, true);

        return is_array($decoded) ? $decoded : [];
    }
}
