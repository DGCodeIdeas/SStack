<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;
use SovereignStack\Core\Toml\TomlParserLimits;

final class ResourceTracker
{
    public function __construct(private TomlParserLimits $limits)
    {
    }

    public function checkInputSize(int $actual, SourceSpan $span): void
    {
        $this->assertWithin($this->limits->maxInputBytes(), $actual, 'RESOURCE_INPUT_LIMIT', $span);
    }

    public function checkDecodedStringGrowth(int $current, int $additional, SourceSpan $span): void
    {
        $limit = $this->limits->maxDecodedStringBytes();
        $this->assertNonNegative($current, $span);
        $this->assertNonNegative($additional, $span);

        if ($current > $limit || $additional > $limit - $current) {
            throw DiagnosticFactory::error(
                'RESOURCE_STRING_LIMIT',
                TomlDiagnostic::CATEGORY_RESOURCE,
                'The decoded string resource limit was exceeded.',
                $span,
                ['limit' => $limit, 'current' => $current, 'additional' => $additional],
            );
        }
    }

    public function checkKeyLength(int $actual, SourceSpan $span): void
    {
        $this->assertWithin($this->limits->maxKeyScalars(), $actual, 'RESOURCE_KEY_LIMIT', $span);
    }

    public function checkDepth(int $actual, SourceSpan $span): void
    {
        $this->assertWithin($this->limits->maxDepth(), $actual, 'RESOURCE_DEPTH_LIMIT', $span);
    }

    public function checkArrayCount(int $actual, SourceSpan $span): void
    {
        $this->assertWithin($this->limits->maxArrayElements(), $actual, 'RESOURCE_ARRAY_LIMIT', $span);
    }

    public function checkTableCount(int $actual, SourceSpan $span): void
    {
        $this->assertWithin($this->limits->maxTableEntries(), $actual, 'RESOURCE_TABLE_LIMIT', $span);
    }

    private function assertWithin(?int $limit, int $actual, string $code, SourceSpan $span): void
    {
        $this->assertNonNegative($actual, $span);
        if ($limit !== null && $actual > $limit) {
            throw DiagnosticFactory::error(
                $code,
                TomlDiagnostic::CATEGORY_RESOURCE,
                'A parser resource limit was exceeded.',
                $span,
                ['limit' => $limit, 'actual' => $actual],
            );
        }
    }

    private function assertNonNegative(int $actual, SourceSpan $span): void
    {
        if ($actual < 0) {
            throw DiagnosticFactory::error(
                'RESOURCE_INVALID_COUNT',
                TomlDiagnostic::CATEGORY_RESOURCE,
                'A parser resource count is invalid.',
                $span,
                ['actual' => $actual],
            );
        }
    }
}
