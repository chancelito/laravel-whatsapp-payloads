<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The full body of a WhatsApp Cloud API webhook notification.
 *
 * Meta may batch several messages / statuses in one notification, hence the helpers below.
 */
class WebhookPayload extends Data
{
    public function __construct(
        public string $object,
        #[DataCollectionOf(Entry::class)]
        public array $entry = [],
    ) {
    }

    /**
     * @return Collection<int, Change>
     */
    public function changes(): Collection
    {
        return Collection::make($this->entry)->flatMap(static fn (Entry $entry): array => $entry->changes)->values();
    }

    /**
     * @return Collection<int, ChangeValue>
     */
    public function values(): Collection
    {
        return $this->changes()->map(static fn (Change $change): ChangeValue => $change->value);
    }

    /**
     * @return Collection<int, InboundMessage>
     */
    public function messages(): Collection
    {
        return $this->values()->flatMap(static fn (ChangeValue $value): array => $value->messages)->values();
    }

    /**
     * @return Collection<int, MessageStatus>
     */
    public function statuses(): Collection
    {
        return $this->values()->flatMap(static fn (ChangeValue $value): array => $value->statuses)->values();
    }

    public function hasMessages(): bool
    {
        return $this->messages()->isNotEmpty();
    }

    public function hasStatuses(): bool
    {
        return $this->statuses()->isNotEmpty();
    }
}
