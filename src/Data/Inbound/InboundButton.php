<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Data;

/**
 * Quick-reply button tapped on a template message.
 */
class InboundButton extends Data
{
    public function __construct(
        public ?string $payload = null,
        public ?string $text = null,
    ) {
    }
}
