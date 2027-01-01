<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class SourceSpan
{
    public function __construct(
        private int $start,
        private int $end,
        private SourceMap $source,
    ) {
        if ($start < 0 || $end < $start || $end > $source->length()) {
            throw new \InvalidArgumentException('Invalid source span.');
        }
    }

    public function start(): int
    {
        return $this->start;
    }

    public function end(): int
    {
        return $this->end;
    }

    public function width(): int
    {
        return $this->end - $this->start;
    }

    public function startLocation(): SourceLocation
    {
        return $this->source->locationAt($this->start);
    }

    public function endLocation(): SourceLocation
    {
        return $this->source->locationAt($this->end);
    }
}
