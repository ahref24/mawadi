<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Parses the mixed date formats found in the legacy Mawadi database.
 *
 * Legacy rows contain both ISO dates (2023-08-01) and Philippine-style dates
 * (05-09-2023), sometimes with a time component. Invalid legacy values return
 * null so they can be reported during import instead of aborting the run.
 */
final class LegacyDate
{
    private const DATE_FORMATS = ['Y-m-d', 'd-m-Y', 'Y/m/d', 'd/m/Y', 'd-M-Y'];

    private const DATETIME_FORMATS = [
        'Y-m-d H:i:s',
        'd-m-Y H:i:s',
        'Y-m-d H:i',
        'd-m-Y H:i',
        'Y-m-d\TH:i:s',
    ];

    public static function toDate(mixed $value): ?string
    {
        return self::parse($value, self::DATE_FORMATS)?->toDateString();
    }

    public static function toDateTime(mixed $value): ?string
    {
        return self::parse($value, [...self::DATETIME_FORMATS, ...self::DATE_FORMATS])?->format('Y-m-d H:i:s');
    }

    public static function isBlank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '' || trim((string) $value) === '0';
    }

    /**
     * @param  array<int, string>  $formats
     */
    private static function parse(mixed $value, array $formats): ?CarbonImmutable
    {
        if (self::isBlank($value)) {
            return null;
        }

        $raw = trim((string) $value);

        foreach ($formats as $format) {
            try {
                $date = CarbonImmutable::createFromFormat($format, $raw);
            } catch (Throwable) {
                continue;
            }

            if ($date !== null && $date->format($format) === $raw) {
                return $date;
            }
        }

        return null;
    }
}
