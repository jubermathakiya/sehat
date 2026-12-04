<?php

namespace App\Rules;

use App\Support\Amount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Reusable whole-rupee amount rule (digits only, no decimals).
 */
class IntegerAmount implements ValidationRule
{
    public function __construct(
        protected int $min = 0,
        protected int $max = Amount::MAX,
        protected bool $required = true,
        protected bool $allowNegative = false,
    ) {}

    public static function required(int $min = 1, ?int $max = null): self
    {
        return new self($min, $max ?? Amount::MAX, true, false);
    }

    public static function optional(int $min = 0, ?int $max = null): self
    {
        return new self($min, $max ?? Amount::MAX, false, false);
    }

    /** Whole number that may be negative (e.g. invoice round_off). */
    public static function optionalSigned(int $min = -Amount::MAX, ?int $max = null): self
    {
        return new self($min, $max ?? Amount::MAX, false, true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            if ($this->required) {
                $fail('The :attribute field is required.');
            }

            return;
        }

        if (is_string($value)) {
            $value = trim(str_replace([',', '₹', ' '], '', $value));
        }

        $pattern = $this->allowNegative ? '/^-?\d+$/' : '/^\d+$/';

        // Reject decimals / floats / scientific notation / other specials.
        if (is_string($value) && ! preg_match($pattern, $value)) {
            $fail('The :attribute must be a whole number (0-9 only). Decimals are not allowed.');

            return;
        }

        if (is_float($value) && floor($value) != $value) {
            $fail('The :attribute must be a whole number (0-9 only). Decimals are not allowed.');

            return;
        }

        if (! is_numeric($value)) {
            $fail('The :attribute must be a whole number (0-9 only). Decimals are not allowed.');

            return;
        }

        $int = (int) $value;

        if ((float) $value != $int) {
            $fail('The :attribute must be a whole number (0-9 only). Decimals are not allowed.');

            return;
        }

        if ($int < $this->min) {
            $fail('The :attribute must be at least '.$this->min.'.');

            return;
        }

        if ($int > $this->max) {
            $fail('The :attribute may not be greater than '.$this->max.'.');
        }
    }
}
