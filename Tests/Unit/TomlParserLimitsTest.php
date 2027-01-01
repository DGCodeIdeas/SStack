<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Toml\TomlParserLimits;

final class TomlParserLimitsTest extends TestCase
{
    public function testDefaultsAndTrustedOverrides(): void
    {
        $defaults = TomlParserLimits::defaults();
        self::assertSame(1048576, $defaults->maxInputBytes());
        self::assertSame(65536, $defaults->maxDecodedStringBytes());
        self::assertSame(1024, $defaults->maxKeyScalars());
        self::assertSame(100, $defaults->maxDepth());
        self::assertSame(10000, $defaults->maxArrayElements());
        self::assertSame(10000, $defaults->maxTableEntries());

        $limits = TomlParserLimits::fromOptions([
            'maxInputBytes' => 10,
            'maxDecodedStringBytes' => 20,
            'maxKeyScalars' => 2,
            'maxDepth' => 3,
            'maxArrayElements' => 4,
            'maxTableEntries' => 5,
        ]);

        self::assertSame(10, $limits->maxInputBytes());
        self::assertSame(20, $limits->maxDecodedStringBytes());
        self::assertSame(2, $limits->maxKeyScalars());
        self::assertSame(3, $limits->maxDepth());
        self::assertSame(4, $limits->maxArrayElements());
        self::assertSame(5, $limits->maxTableEntries());
        self::assertSame(1048576, $defaults->maxInputBytes());
    }

    public function testInvalidOptionsFailBeforeParsing(): void
    {
        foreach ([0, -1, 1.5, '10', null, true, []] as $value) {
            try {
                TomlParserLimits::fromOptions(['maxInputBytes' => $value]);
                self::fail('Invalid limit option was accepted.');
            } catch (\InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }

        $this->expectException(\InvalidArgumentException::class);
        TomlParserLimits::fromOptions(['unknown' => 1]);
    }
}
