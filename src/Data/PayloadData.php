<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Data;

use Spatie\LaravelData\Data;

/**
 * Base class for every outbound payload object.
 *
 * `toPayload()` returns exactly what the WhatsApp Cloud API expects:
 * snake_case keys and no null values.
 */
abstract class PayloadData extends Data
{
    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return self::withoutNulls($this->toArray());
    }

    public function toPayloadJson(int $flags = 0): string
    {
        return json_encode($this->toPayload(), JSON_THROW_ON_ERROR | $flags);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private static function withoutNulls(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::withoutNulls($value);
            }

            if ($value !== null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
