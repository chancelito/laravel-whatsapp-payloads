<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Support;

use Chancelito\WhatsApp\Exceptions\InvalidPayloadException;

/**
 * Small guard clauses enforcing the documented WhatsApp Cloud API limits.
 *
 * @internal
 */
final class Guard
{
    public static function maxLength(string $label, string $value, int $max): void
    {
        if (mb_strlen($value) > $max) {
            throw new InvalidPayloadException(
                sprintf('%s must not exceed %d characters (%d given).', $label, $max, mb_strlen($value))
            );
        }
    }

    public static function between(string $label, int $count, int $min, int $max): void
    {
        if ($count >= $min && $count <= $max) {
            return;
        }

        throw new InvalidPayloadException(
            $max === PHP_INT_MAX
                ? sprintf('%s must contain at least %d item(s) (%d given).', $label, $min, $count)
                : sprintf('%s must contain between %d and %d items (%d given).', $label, $min, $max, $count)
        );
    }

    public static function exactlyOne(string $message, mixed ...$values): void
    {
        $filled = count(array_filter($values, static fn (mixed $value): bool => $value !== null && $value !== ''));

        if ($filled !== 1) {
            throw new InvalidPayloadException($message);
        }
    }
}
