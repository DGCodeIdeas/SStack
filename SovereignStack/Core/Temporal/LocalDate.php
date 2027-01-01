<?php

declare(strict_types=1);

namespace SovereignStack\Core\Temporal;

use SovereignStack\Core\Temporal\Internal\TemporalMath;

final class LocalDate
{
    private function __construct(
        private int $year,
        private int $month,
        private int $day,
    ) {
    }

    public static function fromComponents(int $year, int $month, int $day): self
    {
        if (!TemporalMath::isValidDate($year, $month, $day)) {
            throw new \InvalidArgumentException('Invalid local date components.');
        }

        return new self($year, $month, $day);
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $matches) !== 1) {
            throw new \InvalidArgumentException('Invalid local date value.');
        }

        return self::fromComponents((int) $matches[1], (int) $matches[2], (int) $matches[3]);
    }

    public function year(): int
    {
        return $this->year;
    }

    public function month(): int
    {
        return $this->month;
    }

    public function day(): int
    {
        return $this->day;
    }

    public function equals(self $other): bool
    {
        return $this->year === $other->year
            && $this->month === $other->month
            && $this->day === $other->day;
    }
}
