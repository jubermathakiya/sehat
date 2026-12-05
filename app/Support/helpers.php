<?php

use App\Support\SehatDate;

if (! function_exists('sehat_date')) {
    /**
     * Format a date for display (dd-mm-yyyy).
     */
    function sehat_date(mixed $value, string $pattern = SehatDate::DISPLAY): string
    {
        return SehatDate::format($value, $pattern);
    }
}

if (! function_exists('sehat_date_input')) {
    /**
     * Format a date for form inputs (dd-mm-yyyy). Defaults to today.
     */
    function sehat_date_input(mixed $value = null): string
    {
        return SehatDate::input($value);
    }
}

if (! function_exists('sehat_datetime')) {
    /**
     * Format a datetime for display (dd-mm-yyyy HH:mm).
     */
    function sehat_datetime(mixed $value): string
    {
        return SehatDate::format($value, SehatDate::DISPLAY_DATETIME);
    }
}
