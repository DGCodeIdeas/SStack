<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Temporal\LocalDate;
use SovereignStack\Core\Temporal\LocalDateTime;
use SovereignStack\Core\Temporal\LocalTime;
use SovereignStack\Core\Temporal\OffsetDateTime;
use SovereignStack\Core\Toml\TomlDiagnostic;

final class ValueConverter
{
    public static function convert(string $value, SourceSpan $span): mixed
    {
        if ($value === 'true') {
            return true;
        }
        if ($value === 'false') {
            return false;
        }

        if (self::isTemporal($value)) {
            return self::temporal($value, $span);
        }

        return self::number($value, $span);
    }

    private static function isTemporal(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/D', $value) === 1
            || preg_match('/^\d{2}:\d{2}:\d{2}/D', $value) === 1;
    }

    private static function temporal(string $value, SourceSpan $span): mixed
    {
        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}[Tt ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|z|[+-]\d{2}:\d{2})$/D', $value) === 1) {
                return OffsetDateTime::fromString($value);
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}[Tt ]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/D', $value) === 1) {
                return LocalDateTime::fromString($value);
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1) {
                return LocalDate::fromString($value);
            }
            if (preg_match('/^\d{2}:\d{2}:\d{2}(?:\.\d+)?$/D', $value) === 1) {
                return LocalTime::fromString($value);
            }
        } catch (\InvalidArgumentException) {
            throw DiagnosticFactory::error(
                'TEMPORAL_INVALID',
                TomlDiagnostic::CATEGORY_VALUE,
                'A temporal value could not be converted.',
                $span,
            );
        }

        throw DiagnosticFactory::error(
            'VALUE_UNSUPPORTED',
            TomlDiagnostic::CATEGORY_VALUE,
            'The value is not supported by this parser foundation.',
            $span,
        );
    }

    private static function number(string $value, SourceSpan $span): int
    {
        $negative = str_starts_with($value, '-');
        $unsigned = ($negative || str_starts_with($value, '+')) ? substr($value, 1) : $value;
        $base = 10;
        $digits = $unsigned;

        if (str_starts_with($unsigned, '0x')) {
            $base = 16;
            $digits = substr($unsigned, 2);
        } elseif (str_starts_with($unsigned, '0o')) {
            $base = 8;
            $digits = substr($unsigned, 2);
        } elseif (str_starts_with($unsigned, '0b')) {
            $base = 2;
            $digits = substr($unsigned, 2);
        } elseif (str_contains($unsigned, '.') || str_contains($unsigned, 'e') || str_contains($unsigned, 'E')
            || in_array(strtolower($unsigned), ['inf', 'nan'], true)
        ) {
            throw DiagnosticFactory::error(
                'FLOAT_PENDING_DECISION',
                TomlDiagnostic::CATEGORY_VALUE,
                'Float conversion is pending C10-DD-016.',
                $span,
            );
        }

        $digits = self::normalizeDigits($digits, $span);

        try {
            return IntegerConverter::fromBased($digits, $base, $negative);
        } catch (IntegerRangeException) {
            throw DiagnosticFactory::error(
                'INTEGER_OUT_OF_RANGE',
                TomlDiagnostic::CATEGORY_VALUE,
                'The integer is outside the signed 64-bit range or has an invalid format.',
                $span,
            );
        }
    }

    private static function normalizeDigits(string $digits, SourceSpan $span): string
    {
        if ($digits === '' || str_starts_with($digits, '_') || str_ends_with($digits, '_') || str_contains($digits, '__')) {
            throw DiagnosticFactory::error(
                'INTEGER_INVALID_FORMAT',
                TomlDiagnostic::CATEGORY_VALUE,
                'An integer contains invalid digit separators.',
                $span,
            );
        }

        return str_replace('_', '', $digits);
    }
}
