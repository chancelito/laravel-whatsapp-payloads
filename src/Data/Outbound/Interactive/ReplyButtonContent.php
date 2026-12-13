<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;

class ReplyButtonContent extends PayloadData
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }
}
