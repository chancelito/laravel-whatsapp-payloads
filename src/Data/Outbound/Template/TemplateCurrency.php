<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\MapName;

class TemplateCurrency extends PayloadData
{
    public function __construct(
        #[MapName('fallback_value')]
        public string $fallbackValue,
        public string $code,
        /** The amount multiplied by 1000 (e.g. 12.34 USD => 12340). */
        #[MapName('amount_1000')]
        public int $amount1000,
    ) {
    }
}
