<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;

class SehatDate
{
    public const DISPLAY = 'd-m-Y';

    public const DISPLAY_DATETIME = 'd-m-Y H:i';

    public const DISPLAY_DATETIME_AMPM = 'd-m-Y, h:i A';

    public const STORAGE = 'Y-m-d';

    public static function format(mixed $value, string $pattern = self::DISPLAY): string
    {
        $date = self::carbon($value);
        if (! $date) {
            return '—';
        }

        return $date->format($pattern);
    }

    public static function input(mixed $value = null): string
    {
        $date = self::carbon($value) ?: now();

        return $date->format(self::DISPLAY);
    }

    /**
     * Convert a user-facing date (dd-mm-yyyy) to storage format (Y-m-d).
     * Leaves Y-m-d values unchanged. Returns null for empty/invalid values.
     */
    public static function toStorage(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
            try {
                return Carbon::createFromFormat(self::DISPLAY, $value)->format(self::STORAGE);
            } catch (\Throwable) {
                return $value;
            }
        }

        try {
            return Carbon::parse($value)->format(self::STORAGE);
        } catch (\Throwable) {
            return $value;
        }
    }

    /**
     * Recursively normalize date-looking strings in request payload to Y-m-d.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizeRequestDates(array $input): array
    {
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                $input[$key] = self::normalizeRequestDates($value);
                continue;
            }

            if (! is_string($value)) {
                continue;
            }

            if (! preg_match('/^\d{2}-\d{2}-\d{4}$/', trim($value))) {
                continue;
            }

            $converted = self::toStorage($value);
            if ($converted !== null) {
                $input[$key] = $converted;
            }
        }

        return $input;
    }

    public static function carbon(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        try {
            $string = trim((string) $value);
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $string)) {
                return Carbon::createFromFormat(self::DISPLAY, $string)->startOfDay();
            }

            return Carbon::parse($string);
        } catch (\Throwable) {
            return null;
        }
    }
}
