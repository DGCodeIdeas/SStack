<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class SourceLocation
{
    public function __construct(
        private int $offset,
        private int $line,
        private int $column,
    ) {
        if ($offset < 0 || $line < 1 || $column < 1) {
            throw new \InvalidArgumentException('Invalid source location.');
        }
    }

    public function offset(): int
    {
        return $this->offset;
    }

    public function line(): int
    {
        return $this->line;
    }

    public function column(): int
    {
        return $this->column;
    }
}
