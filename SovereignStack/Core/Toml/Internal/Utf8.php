<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class Utf8
{
    public static function firstInvalidOffset(string $input): ?int
    {
        $length = strlen($input);

        for ($i = 0; $i < $length;) {
            $byte = ord($input[$i]);

            if ($byte <= 0x7F) {
                $i++;
                continue;
            }

            if ($byte >= 0xC2 && $byte <= 0xDF) {
                $needed = 1;
                $codePoint = $byte & 0x1F;
                $minimum = 0x80;
            } elseif ($byte >= 0xE0 && $byte <= 0xEF) {
                $needed = 2;
                $codePoint = $byte & 0x0F;
                $minimum = 0x800;
            } elseif ($byte >= 0xF0 && $byte <= 0xF4) {
                $needed = 3;
                $codePoint = $byte & 0x07;
                $minimum = 0x10000;
            } else {
                return $i;
            }

            for ($j = 1; $j <= $needed; $j++) {
                if ($i + $j >= $length) {
                    return $length;
                }

                $next = ord($input[$i + $j]);
                if (($next & 0xC0) !== 0x80) {
                    return $i + $j;
                }

                $codePoint = ($codePoint << 6) | ($next & 0x3F);
            }

            if ($codePoint < $minimum || $codePoint > 0x10FFFF || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF)) {
                return $i + 1;
            }

            $i += $needed + 1;
        }

        return null;
    }

    public static function scalarLength(string $input): int
    {
        return self::scalarLengthBetween($input, 0, strlen($input));
    }

    public static function scalarLengthBetween(string $input, int $start, int $end): int
    {
        $length = strlen($input);
        if ($start < 0 || $end < $start || $end > $length) {
            throw new \InvalidArgumentException('Invalid UTF-8 range.');
        }

        $count = 0;

        for ($i = $start; $i < $end;) {
            $count++;
            $i += self::sequenceLength(ord($input[$i]));
        }

        return $count;
    }

    private static function sequenceLength(int $byte): int
    {
        if ($byte >= 0xC2 && $byte <= 0xDF) {
            return 2;
        }

        if ($byte >= 0xE0 && $byte <= 0xEF) {
            return 3;
        }

        if ($byte >= 0xF0 && $byte <= 0xF4) {
            return 4;
        }

        return 1;
    }
}
