<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound;

use Chancelito\WhatsApp\Data\PayloadData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Request body that marks an inbound message as read and, optionally, shows the typing indicator.
 */
#[MapName(SnakeCaseMapper::class)]
class MarkAsRead extends PayloadData
{
    /**
     * @param  array{type: string}|null  $typingIndicator
     */
    public function __construct(
        public string $messageId,
        public string $messagingProduct = 'whatsapp',
        public string $status = 'read',
        public ?array $typingIndicator = null,
    ) {
    }
}
