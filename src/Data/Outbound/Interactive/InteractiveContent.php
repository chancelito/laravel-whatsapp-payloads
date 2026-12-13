<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Enums\InteractiveType;

class InteractiveContent extends PayloadData
{
    public function __construct(
        public InteractiveType $type,
        public ?InteractiveHeader $header = null,
        public ?InteractiveBody $body = null,
        public ?InteractiveFooter $footer = null,
        public ?InteractiveAction $action = null,
    ) {
    }
}
