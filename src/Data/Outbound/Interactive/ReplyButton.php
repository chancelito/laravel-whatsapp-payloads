<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data\Outbound\Interactive;

use Chancelito\WhatsApp\Data\PayloadData;
use Chancelito\WhatsApp\Support\Guard;

class ReplyButton extends PayloadData
{
    public function __construct(
        public ReplyButtonContent $reply,
        public string $type = 'reply',
    ) {
    }

    public static function make(string $id, string $title): self
    {
        Guard::maxLength('Reply button title', $title, 20);
        Guard::maxLength('Reply button id', $id, 256);

        return new self(new ReplyButtonContent($id, $title));
    }
}
