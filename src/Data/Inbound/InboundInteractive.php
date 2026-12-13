<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Inbound;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Data;

#[MapName(SnakeCaseMapper::class)]
class InboundInteractive extends Data
{
    public function __construct(
        /** button_reply, list_reply or nfm_reply */
        public string $type,
        public ?InteractiveReply $buttonReply = null,
        public ?InteractiveReply $listReply = null,
        public ?FlowResponse $nfmReply = null,
    ) {
    }

    /** The selected button or list row, if any. */
    public function reply(): ?InteractiveReply
    {
        return $this->buttonReply ?? $this->listReply;
    }
}
