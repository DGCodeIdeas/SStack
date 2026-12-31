<?php

declare(strict_types=1);

namespace SovereignStack\Core\Temporal\Internal;

final class TemporalMath
{
    public static function isValidDate(int $year, int $month, int $day): bool
    {
        if ($year < 0 || $year > 9999 || $month < 1 || $month > 12 || $day < 1) {
            return false;
        }

        $days = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        if ($month === 2 && self::isLeapYear($year)) {
            $days[1] = 29;
        }

        return $day <= $days[$month - 1];
    }

    public static function isValidTime(int $hour, int $minute, int $second, int $microsecond): bool
    {
        return $hour >= 0 && $hour <= 23
            && $minute >= 0 && $minute <= 59
            && $second >= 0 && $second <= 59
            && $microsecond >= 0 && $microsecond <= 999999;
    }

    public static function normalizeFraction(string $fraction): int
    {
        if ($fraction === '') {
            return 0;
        }

        if (preg_match('/^\d+$/D', $fraction) !== 1) {
            throw new \InvalidArgumentException('Invalid fractional seconds.');
        }

        $fraction = substr($fraction, 0, 6);

        return (int) str_pad($fraction, 6, '0');
    }

    public static function isValidOffset(string $designation): bool
    {
        if ($designation === 'Z' || $designation === 'z') {
            return true;
        }

        if (preg_match('/^([+-])(\d{2}):(\d{2})$/D', $designation, $matches) !== 1) {
            return false;
        }

        return (int) $matches[2] <= 23 && (int) $matches[3] <= 59;
    }

    public static function offsetSeconds(string $designation): int
    {
        if ($designation === 'Z' || $designation === 'z') {
            return 0;
        }

        if (preg_match('/^([+-])(\d{2}):(\d{2})$/D', $designation, $matches) !== 1) {
            throw new \InvalidArgumentException('Invalid offset designation.');
        }

        $hours = (int) $matches[2];
        $minutes = (int) $matches[3];
        if ($hours > 23 || $minutes > 59) {
            throw new \InvalidArgumentException('Invalid offset designation.');
        }

        $seconds = $hours * 3600 + $minutes * 60;

        return $matches[1] === '-' ? -$seconds : $seconds;
    }

    public static function epochSeconds(int $year, int $month, int $day, int $hour, int $minute, int $second): int
    {
        return self::daysFromCivil($year, $month, $day) * 86400
            + $hour * 3600
            + $minute * 60
            + $second;
    }

    private static function isLeapYear(int $year): bool
    {
        return $year % 4 === 0 && ($year % 100 !== 0 || $year % 400 === 0);
    }

    private static function daysFromCivil(int $year, int $month, int $day): int
    {
        $adjustedYear = $year - ($month <= 2 ? 1 : 0);
        $era = intdiv($adjustedYear, 400);
        if ($adjustedYear < 0 && $adjustedYear % 400 !== 0) {
            $era--;
        }

        $yearOfEra = $adjustedYear - $era * 400;
        $monthPrime = $month + ($month > 2 ? -3 : 9);
        $dayOfYear = intdiv(153 * $monthPrime + 2, 5) + $day - 1;
        $dayOfEra = $yearOfEra * 365 + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100) + $dayOfYear;

        return $era * 146097 + $dayOfEra - 719468;
    }
}
