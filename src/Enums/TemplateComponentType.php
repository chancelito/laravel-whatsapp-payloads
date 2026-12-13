<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum TemplateComponentType: string
{
    case Header = 'header';
    case Body = 'body';
    case Footer = 'footer';
    case Button = 'button';
    case Carousel = 'carousel';
    case LimitedTimeOffer = 'limited_time_offer';
}
