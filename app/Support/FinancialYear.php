<?php

namespace App\Support;

use App\Models\Tenant\ClinicSetting;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class FinancialYear
{
    public const EARLIEST = 2000;

    protected static ?int $cached = null;

    public static function currentStartYear(): int
    {
        return self::startYearForDate(now());
    }

    public static function startYearForDate(Carbon $date): int
    {
        return $date->month >= 4 ? (int) $date->year : (int) $date->year - 1;
    }

    public static function label(int $startYear): string
    {
        return $startYear.'-'.substr((string) ($startYear + 1), -2);
    }

    public static function periodText(int $startYear): string
    {
        [$start, $end] = self::period($startYear);

        return $start->format(SehatDate::DISPLAY).' – '.$end->format(SehatDate::DISPLAY);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function period(int $startYear): array
    {
        return [
            Carbon::create($startYear, 4, 1)->startOfDay(),
            Carbon::create($startYear + 1, 3, 31)->endOfDay(),
        ];
    }

    public static function calendarYearForMonth(int $startYear, int $month): int
    {
        $month = max(1, min(12, $month));

        return $month >= 4 ? $startYear : $startYear + 1;
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];
        for ($year = self::currentStartYear(); $year >= self::EARLIEST; $year--) {
            $options[$year] = self::label($year).' ('.self::periodText($year).')';
        }

        return $options;
    }

    public static function selected(): int
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $current = self::currentStartYear();

        try {
            $row = ClinicSetting::query()->first();
            if (! $row) {
                $row = ClinicSetting::query()->create(['financial_year' => $current]);
            }

            $year = (int) $row->financial_year;
            if ($year > $current || $year < self::EARLIEST) {
                $year = $year > $current ? $current : self::EARLIEST;
                $row->update(['financial_year' => $year]);
            }

            return self::$cached = $year;
        } catch (\Throwable) {
            return self::$cached = $current;
        }
    }

    public static function set(int $year): void
    {
        $current = self::currentStartYear();
        if ($year < self::EARLIEST || $year > $current) {
            throw ValidationException::withMessages([
                'financial_year' => 'Select the current financial year or a previous one.',
            ]);
        }

        $row = ClinicSetting::query()->first();
        if ($row) {
            $row->update(['financial_year' => $year]);
        } else {
            ClinicSetting::query()->create(['financial_year' => $year]);
        }

        self::$cached = $year;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function defaultRangeForFilters(): array
    {
        [$start, $end] = self::period(self::selected());
        $today = now()->startOfDay();

        if ($today->between($start, $end)) {
            $from = now()->copy()->startOfMonth();
            if ($from->lt($start)) {
                $from = $start->copy();
            }
            $to = now()->copy()->startOfDay();
            if ($to->gt($end)) {
                $to = $end->copy()->startOfDay();
            }

            return [$from->toDateString(), $to->toDateString()];
        }

        return [$start->toDateString(), $end->toDateString()];
    }

    public static function forget(): void
    {
        self::$cached = null;
    }
}