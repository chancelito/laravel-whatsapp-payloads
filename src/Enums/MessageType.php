<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum MessageType: string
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
    case Template = 'template';
    case Reaction = 'reaction';
}
