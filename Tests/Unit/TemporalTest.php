<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Temporal\LocalDate;
use SovereignStack\Core\Temporal\LocalDateTime;
use SovereignStack\Core\Temporal\LocalTime;
use SovereignStack\Core\Temporal\OffsetDateTime;

final class TemporalTest extends TestCase
{
    public function testDateAndTimeComponentsArePreserved(): void
    {
        $date = LocalDate::fromString('2024-02-29');
        $time = LocalTime::fromString('07:32:00.123456789');
        $short = LocalTime::fromString('07:32:00.1');

        self::assertSame(2024, $date->year());
        self::assertSame(2, $date->month());
        self::assertSame(29, $date->day());
        self::assertSame(123456, $time->microsecond());
        self::assertSame(100000, $short->microsecond());
        self::assertTrue($date->equals(LocalDate::fromComponents(2024, 2, 29)));
    }

    public function testLocalDateTimeEqualityIsComponentBased(): void
    {
        $first = LocalDateTime::fromString('2024-02-29T07:32:00.123456');
        $second = LocalDateTime::fromString('2024-02-29 07:32:00.123456');

        self::assertTrue($first->equals($second));
        self::assertSame(123456, $first->time()->microsecond());
    }

    public function testOffsetDesignationAndSameInstantAreDistinctContracts(): void
    {
        $zulu = OffsetDateTime::fromString('1979-05-27T07:32:00Z');
        $plusZero = OffsetDateTime::fromString('1979-05-27T07:32:00+00:00');
        $plusOne = OffsetDateTime::fromString('1979-05-27T07:32:00+01:00');
        $utc = OffsetDateTime::fromString('1979-05-27T06:32:00Z');

        self::assertFalse($zulu->equals($plusZero));
        self::assertTrue($zulu->sameInstant($plusZero));
        self::assertTrue($plusOne->sameInstant($utc));
        self::assertFalse($plusOne->equals($utc));
        self::assertSame('+01:00', $plusOne->offsetDesignation());
    }

    public function testInvalidComponentsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LocalDate::fromString('2023-02-29');
    }
}
