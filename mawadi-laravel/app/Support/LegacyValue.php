<?php

namespace App\Support;

/**
 * Normalizers for the loosely typed string columns used by the legacy schema.
 */
final class LegacyValue
{
    public static function decimal(mixed $value, ?float $default = null): ?float
    {
        if ($value === null) {
            return $default;
        }

        $normalized = str_replace([',', ' '], '', trim((string) $value));

        return is_numeric($normalized) ? (float) $normalized : $default;
    }

    /**
     * Legacy soft-delete flags are inverted: "Y" means the record is active.
     */
    public static function active(mixed $value): bool
    {
        return strtoupper(trim((string) $value)) === 'Y';
    }

    public static function intOrNull(mixed $value): ?int
    {
        $normalized = trim((string) $value);

        return is_numeric($normalized) ? (int) $normalized : null;
    }

    public static function stringOrNull(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
