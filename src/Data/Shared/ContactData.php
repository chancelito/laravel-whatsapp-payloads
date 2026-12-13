<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Shared;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A contact card. Used for outbound "contacts" messages and for inbound contact shares.
 */
class ContactData extends PayloadData
{
    public function __construct(
        public ContactName $name,
        #[DataCollectionOf(ContactAddress::class)]
        public ?array $addresses = null,
        public ?string $birthday = null,
        #[DataCollectionOf(ContactEmail::class)]
        public ?array $emails = null,
        public ?ContactOrg $org = null,
        #[DataCollectionOf(ContactPhone::class)]
        public ?array $phones = null,
        #[DataCollectionOf(ContactUrl::class)]
        public ?array $urls = null,
    ) {
    }
}
