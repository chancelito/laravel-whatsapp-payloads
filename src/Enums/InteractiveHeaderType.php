<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum InteractiveHeaderType: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Document = 'document';
}
