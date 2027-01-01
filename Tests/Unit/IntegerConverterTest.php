<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Toml\Internal\IntegerConverter;
use SovereignStack\Core\Toml\Internal\IntegerRangeException;

final class IntegerConverterTest extends TestCase
{
    public function testSignedBoundariesAndBaseConversion(): void
    {
        self::assertSame(PHP_INT_MAX, IntegerConverter::fromDecimal('9223372036854775807'));
        self::assertSame(PHP_INT_MIN, IntegerConverter::fromDecimal('9223372036854775808', true));
        self::assertSame(-42, IntegerConverter::fromDecimal('42', true));
        self::assertSame(255, IntegerConverter::fromBased('ff', 16));
        self::assertSame(-255, IntegerConverter::fromBased('ff', 16, true));
        self::assertSame(10, IntegerConverter::fromBased('1010', 2));
        self::assertSame(PHP_INT_MIN, IntegerConverter::fromBased('8000000000000000', 16, true));
    }

    public function testOutOfRangeAndInvalidValuesAreRejected(): void
    {
        foreach ([
            static fn () => IntegerConverter::fromDecimal('9223372036854775808'),
            static fn () => IntegerConverter::fromDecimal('9223372036854775809', true),
            static fn () => IntegerConverter::fromBased('8000000000000000', 16),
            static fn () => IntegerConverter::fromBased('8000000000000001', 16, true),
            static fn () => IntegerConverter::fromDecimal('12x'),
        ] as $operation) {
            try {
                $operation();
                self::fail('Expected integer conversion failure.');
            } catch (IntegerRangeException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }
}
