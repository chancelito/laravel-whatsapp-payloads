<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum TemplateParameterType: string
{
    case Text = 'text';
    case Currency = 'currency';
    case DateTime = 'date_time';
    case Image = 'image';
    case Video = 'video';
    case Document = 'document';
    case Payload = 'payload';
    case Action = 'action';
    case CouponCode = 'coupon_code';
    case LimitedTimeOffer = 'limited_time_offer';
}
