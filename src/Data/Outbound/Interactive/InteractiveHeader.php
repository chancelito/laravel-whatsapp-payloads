<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\Outbound\MediaContent;
use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Enums\InteractiveHeaderType;
use Chancelito\WhatsApp\Support\Guard;

class InteractiveHeader extends PayloadData
{
    public function __construct(
        public InteractiveHeaderType $type,
        public ?string $text = null,
        public ?MediaContent $image = null,
        public ?MediaContent $video = null,
        public ?MediaContent $document = null,
    ) {
    }

    public static function ofText(string $text): self
    {
        Guard::maxLength('Interactive header text', $text, 60);

        return new self(InteractiveHeaderType::Text, text: $text);
    }

    public static function ofImage(?string $id = null, ?string $link = null): self
    {
        return new self(InteractiveHeaderType::Image, image: MediaContent::make($id, $link));
    }

    public static function ofVideo(?string $id = null, ?string $link = null): self
    {
        return new self(InteractiveHeaderType::Video, video: MediaContent::make($id, $link));
    }

    public static function ofDocument(?string $id = null, ?string $link = null, ?string $filename = null): self
    {
        return new self(InteractiveHeaderType::Document, document: MediaContent::make($id, $link, filename: $filename));
    }
}
