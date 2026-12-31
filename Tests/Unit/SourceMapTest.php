<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Toml\Internal\SourceMap;
use SovereignStack\Core\Toml\Internal\Utf8;

final class SourceMapTest extends TestCase
{
    public function testUtf8OffsetsAndScalarColumns(): void
    {
        $source = SourceMap::create("Aé🙂\tX");

        self::assertSame(1, $source->locationAt(0)->column());
        self::assertSame(2, $source->locationAt(1)->column());
        self::assertSame(3, $source->locationAt(3)->column());
        self::assertSame(4, $source->locationAt(7)->column());
        self::assertSame(5, $source->locationAt(8)->column());
        self::assertSame(6, $source->locationAt(9)->column());
        self::assertSame(5, Utf8::scalarLength("Aé🙂\tX"));
    }

    public function testCombiningCharactersCountIndividually(): void
    {
        $source = SourceMap::create("e\u{0301}X");

        self::assertSame(2, $source->locationAt(1)->column());
        self::assertSame(3, $source->locationAt(3)->column());
        self::assertSame(4, $source->locationAt(4)->column());
    }

    public function testCrLfAndEofLocations(): void
    {
        $source = SourceMap::create("a\r\nb");
        $span = $source->span(1, 3);

        self::assertSame(2, $source->locationAt(3)->line());
        self::assertSame(1, $source->locationAt(3)->column());
        self::assertSame(2, $source->locationAt(4)->line());
        self::assertSame(2, $source->locationAt(4)->column());
        self::assertSame(2, $span->width());
        self::assertSame(1, $span->startLocation()->line());
        self::assertSame(2, $span->endLocation()->line());
        self::assertSame(0, $source->span(4, 4)->width());
    }

    public function testInvalidUtf8ReportsFirstOffendingByte(): void
    {
        $source = SourceMap::create("A\xC3\x28");

        self::assertSame(2, $source->invalidUtf8Offset());
        self::assertSame(2, SourceMap::create("\xE2\x82")->invalidUtf8Offset());
        self::assertNull(SourceMap::create("validé")->invalidUtf8Offset());
    }
}
