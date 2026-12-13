<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
/**
 * Shared shape of inbound image, audio, video, document and sticker objects.
 * Use the media `id` with the media endpoint to get a download URL.
 */
class InboundMedia extends Data
{
    public function __construct(
        public string $id,
        public ?string $mimeType = null,
        public ?string $sha256 = null,
        public ?string $caption = null,
        public ?string $filename = null,
        /** Audio only: true when the audio was recorded as a voice note. */
        public ?bool $voice = null,
        /** Sticker only. */
        public ?bool $animated = null,
    ) {
    }
}
