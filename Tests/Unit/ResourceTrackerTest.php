<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Config\Exception\ConfigurationFileException;
use SovereignStack\Core\Toml\Internal\ResourceTracker;
use SovereignStack\Core\Toml\Internal\SourceMap;
use SovereignStack\Core\Toml\TomlParserLimits;

final class ResourceTrackerTest extends TestCase
{
    public function testBoundaryAcceptanceAndIncrementalRejection(): void
    {
        $tracker = new ResourceTracker(TomlParserLimits::fromOptions([
            'maxInputBytes' => 4,
            'maxDecodedStringBytes' => 5,
            'maxKeyScalars' => 2,
            'maxDepth' => 1,
            'maxArrayElements' => 2,
            'maxTableEntries' => 2,
        ]));
        $span = SourceMap::create('')->span(0, 0);

        $tracker->checkInputSize(4, $span);
        $tracker->checkDecodedStringGrowth(2, 3, $span);
        $tracker->checkDecodedStringGrowth(5, 0, $span);
        $tracker->checkKeyLength(2, $span);
        $tracker->checkDepth(1, $span);
        $tracker->checkArrayCount(2, $span);
        $tracker->checkTableCount(2, $span);

        $this->assertResourceFailure(static fn () => $tracker->checkInputSize(5, $span), 'RESOURCE_INPUT_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkDecodedStringGrowth(4, 2, $span), 'RESOURCE_STRING_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkKeyLength(3, $span), 'RESOURCE_KEY_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkDepth(2, $span), 'RESOURCE_DEPTH_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkArrayCount(3, $span), 'RESOURCE_ARRAY_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkTableCount(3, $span), 'RESOURCE_TABLE_LIMIT');
        $this->assertResourceFailure(static fn () => $tracker->checkKeyLength(-1, $span), 'RESOURCE_INVALID_COUNT');
    }

    private function assertResourceFailure(callable $operation, string $code): void
    {
        try {
            $operation();
            self::fail('Expected resource failure.');
        } catch (ConfigurationFileException $exception) {
            self::assertSame($code, $exception->diagnostic()->code());
            self::assertSame('resource', $exception->diagnostic()->category());
        }
    }
}
