<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a payload cannot be built (outbound) or parsed (inbound).
 */
final class InvalidPayloadException extends InvalidArgumentException
{
}
