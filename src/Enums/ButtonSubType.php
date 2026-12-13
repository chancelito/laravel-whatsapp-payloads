<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum ButtonSubType: string
{
    case QuickReply = 'quick_reply';
    case Url = 'url';
    case CopyCode = 'copy_code';
    case Flow = 'flow';
    case Catalog = 'catalog';
    case Mpm = 'mpm';
}
