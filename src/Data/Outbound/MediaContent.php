<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound;

use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Support\Guard;

/**
 * Shared shape of the image, audio, video, document and sticker objects.
 * A media object is referenced either by an uploaded media `id` or a public `link`.
 */
class MediaContent extends PayloadData
{
    public function __construct(
        public ?string $id = null,
        public ?string $link = null,
        public ?string $caption = null,
        public ?string $filename = null,
    ) {
    }

    public static function make(
        ?string $id = null,
        ?string $link = null,
        ?string $caption = null,
        ?string $filename = null,
    ): self {
        Guard::exactlyOne('A media object needs either an "id" or a "link" (not both).', $id, $link);

        if ($caption !== null) {
            Guard::maxLength('Media caption', $caption, 1024);
        }

        return new self($id, $link, $caption, $filename);
    }
}
