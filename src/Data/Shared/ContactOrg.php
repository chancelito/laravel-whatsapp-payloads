<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;

class ContactOrg extends PayloadData
{
    public function __construct(
        public ?string $company = null,
        public ?string $department = null,
        public ?string $title = null,
    ) {
    }
}
