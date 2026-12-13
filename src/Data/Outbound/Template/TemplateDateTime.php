<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\MapName;

class TemplateDateTime extends PayloadData
{
    public function __construct(
        #[MapName('fallback_value')]
        public string $fallbackValue,
    ) {
    }
}
