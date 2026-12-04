<?php

namespace App\Support;

/**
 * Centralized whole-rupee amount helpers (integers only — no decimals).
 */
final class Amount
{
    public const MIN = 0;

    public const MAX = 999999999;

    /**
     * Laravel validation rules for an integer amount field.
     *
     * @return list<string>
     */
    public static function rules(bool $required = true, int $min = 1, ?int $max = null): array
    {
        $max ??= self::MAX;

        return array_values(array_filter([
            $required ? 'required' : 'nullable',
            'integer',
            'min:'.$min,
            'max:'.$max,
        ]));
    }

    /**
     * @return list<string>
     */
    public static function optionalRules(int $min = 0, ?int $max = null): array
    {
        return self::rules(false, $min, $max);
    }

    /**
     * True when value is a whole number (string or numeric), no decimal point.
     */
    public static function isValid(mixed $value, bool $allowEmpty = true): bool
    {
        if ($value === null || $value === '') {
            return $allowEmpty;
        }

        if (is_int($value)) {
            return $value >= self::MIN && $value <= self::MAX;
        }

        if (is_float($value)) {
            return $value == (int) $value
                && $value >= self::MIN
                && $value <= self::MAX;
        }

        $str = trim((string) $value);

        if ($str === '') {
            return $allowEmpty;
        }

        if (! preg_match('/^\d+$/', $str)) {
            return false;
        }

        $int = (int) $str;

        return $int >= self::MIN && $int <= self::MAX;
    }

    /**
     * Cast any numeric/legacy decimal value to a whole-rupee integer.
     */
    public static function cast(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value)) {
            $value = trim(str_replace([',', '₹', ' '], '', $value));
        }

        if (! is_numeric($value)) {
            return 0;
        }

        return (int) round((float) $value);
    }

    /**
     * Keep only digits from user input (frontend sanitize mirror).
     */
    public static function digitsOnly(mixed $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }
}
