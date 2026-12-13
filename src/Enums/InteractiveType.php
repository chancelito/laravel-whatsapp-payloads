<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Enums;

enum InteractiveType: string
{
    case Button = 'button';
    case List = 'list';
    case Product = 'product';
    case ProductList = 'product_list';
    case CatalogMessage = 'catalog_message';
    case CtaUrl = 'cta_url';
    case Flow = 'flow';
    case LocationRequest = 'location_request_message';
    case AddressMessage = 'address_message';
}
