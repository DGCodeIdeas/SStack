<?php

declare(strict_types=1);

namespace SovereignStack\Core\Temporal;

use SovereignStack\Core\Temporal\Internal\TemporalMath;

final class LocalTime
{
    private function __construct(
        private int $hour,
        private int $minute,
        private int $second,
        private int $microsecond,
    ) {
    }

    public static function fromComponents(int $hour, int $minute, int $second, int $microsecond = 0): self
    {
        if (!TemporalMath::isValidTime($hour, $minute, $second, $microsecond)) {
            throw new \InvalidArgumentException('Invalid local time components.');
        }

        return new self($hour, $minute, $second, $microsecond);
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{2}):(\d{2}):(\d{2})(?:\.(\d+))?$/D', $value, $matches) !== 1) {
            throw new \InvalidArgumentException('Invalid local time value.');
        }

        $fraction = $matches[4] ?? '';

        return self::fromComponents(
            (int) $matches[1],
            (int) $matches[2],
            (int) $matches[3],
            TemporalMath::normalizeFraction($fraction),
        );
    }

    public function hour(): int
    {
        return $this->hour;
    }

    public function minute(): int
    {
        return $this->minute;
    }

    public function second(): int
    {
        return $this->second;
    }

    public function microsecond(): int
    {
        return $this->microsecond;
    }

    public function equals(self $other): bool
    {
        return $this->hour === $other->hour
            && $this->minute === $other->minute
            && $this->second === $other->second
            && $this->microsecond === $other->microsecond;
    }
}
