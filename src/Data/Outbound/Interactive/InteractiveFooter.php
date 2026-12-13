<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;

class InteractiveFooter extends PayloadData
{
    public function __construct(
        public string $text,
    ) {
    }
}
