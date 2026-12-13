<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum InboundMessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Audio = 'audio';
    case Video = 'video';
    case Document = 'document';
    case Sticker = 'sticker';
    case Location = 'location';
    case Contacts = 'contacts';
    case Interactive = 'interactive';
    case Button = 'button';
    case Reaction = 'reaction';
    case Order = 'order';
    case System = 'system';
    case Unsupported = 'unsupported';
    case RequestWelcome = 'request_welcome';
}
