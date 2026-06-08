<?php

namespace App\Services\Payroll;

use Carbon\Carbon;
use InvalidArgumentException;

class PayrollMonthYearHelper
{
    public static function toFirstDate(string $monthYear): string
    {
        $parsed = self::parse($monthYear);
        if (!$parsed) {
            throw new InvalidArgumentException(__('Invalid month-year format. Use format like May-2026.'));
        }

        return $parsed->copy()->startOfMonth()->format('Y-m-d');
    }

    public static function toLastDateOfMonth(string $monthYear): string
    {
        $parsed = self::parse($monthYear);
        if (!$parsed) {
            throw new InvalidArgumentException(__('Invalid month-year format. Use format like May-2026.'));
        }

        return $parsed->copy()->endOfMonth()->format('Y-m-d');
    }

    public static function parse(?string $monthYear): ?Carbon
    {
        if ($monthYear === null || trim($monthYear) === '') {
            return null;
        }

        $monthYear = trim($monthYear);

        foreach (['!Y-m', '!m-Y', '!n-Y', '!F-Y', '!M-Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $monthYear);
                $errors = Carbon::getLastErrors();

                if ($parsed && !($errors['warning_count'] ?? 0) && !($errors['error_count'] ?? 0)) {
                    return $parsed->startOfMonth();
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    public static function formatFromDate($date): string
    {
        if (!$date) {
            return '';
        }

        return Carbon::parse($date)->format('F-Y');
    }

    public static function isValid(?string $monthYear): bool
    {
        return self::parse($monthYear) !== null;
    }

    public static function fromNotAfterTo(?string $from, ?string $to): bool
    {
        $fromDate = self::parse($from);
        $toDate = self::parse($to);
        if (!$fromDate || !$toDate) {
            return false;
        }

        return $fromDate->lte($toDate);
    }
}
