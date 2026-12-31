<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class IntegerConverter
{
    public static function fromDecimal(string $digits, bool $negative = false): int
    {
        return self::fromBased($digits, 10, $negative);
    }

    public static function fromBased(string $digits, int $base, bool $negative = false): int
    {
        if (PHP_INT_SIZE !== 8) {
            throw new IntegerRangeException('A 64-bit PHP runtime is required.');
        }

        if ($base < 2 || $base > 36 || $digits === '') {
            throw new IntegerRangeException('Invalid integer input.');
        }

        $result = 0;
        $length = strlen($digits);

        for ($i = 0; $i < $length; $i++) {
            $digit = self::digitValue($digits[$i]);
            if ($digit < 0 || $digit >= $base) {
                throw new IntegerRangeException('Invalid integer digit.');
            }

            if ($negative) {
                $threshold = self::ceilDiv(PHP_INT_MIN + $digit, $base);
                if ($result < $threshold) {
                    throw new IntegerRangeException('Integer is outside the signed 64-bit range.');
                }
                $result = $result * $base - $digit;
            } else {
                $threshold = intdiv(PHP_INT_MAX - $digit, $base);
                if ($result > $threshold) {
                    throw new IntegerRangeException('Integer is outside the signed 64-bit range.');
                }
                $result = $result * $base + $digit;
            }
        }

        return $result;
    }

    private static function digitValue(string $character): int
    {
        $value = ord($character);
        if ($value >= 48 && $value <= 57) {
            return $value - 48;
        }
        if ($value >= 65 && $value <= 90) {
            return $value - 65 + 10;
        }
        if ($value >= 97 && $value <= 122) {
            return $value - 97 + 10;
        }

        return -1;
    }

    private static function ceilDiv(int $numerator, int $denominator): int
    {
        $quotient = intdiv($numerator, $denominator);
        if ($numerator > 0 && $numerator % $denominator !== 0) {
            $quotient++;
        }

        return $quotient;
    }
}
