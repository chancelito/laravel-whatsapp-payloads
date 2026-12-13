<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Template;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

class TemplateContent extends PayloadData
{
    public function __construct(
        public string $name,
        public TemplateLanguage $language,
        #[DataCollectionOf(TemplateComponent::class)]
        public ?array $components = null,
    ) {
    }
}
