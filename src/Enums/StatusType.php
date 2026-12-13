<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum StatusType: string
{
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Deleted = 'deleted';
}
