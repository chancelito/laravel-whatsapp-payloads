<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;

class ContactEmail extends PayloadData
{
    public function __construct(
        public string $email,
        public ?string $type = null,
    ) {
    }
}
