<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Support\Guard;

class Row extends PayloadData
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description = null,
    ) {
    }

    public static function make(string $id, string $title, ?string $description = null): self
    {
        Guard::maxLength('List row title', $title, 24);
        Guard::maxLength('List row id', $id, 200);

        if ($description !== null) {
            Guard::maxLength('List row description', $description, 72);
        }

        return new self($id, $title, $description);
    }
}
