<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;

class TemplateLanguage extends PayloadData
{
    public function __construct(
        public string $code,
        public ?string $policy = null,
    ) {
    }
}
