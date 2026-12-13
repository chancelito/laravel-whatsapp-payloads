<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;

class ContactUrl extends PayloadData
{
    public function __construct(
        public string $url,
        public ?string $type = null,
    ) {
    }
}
