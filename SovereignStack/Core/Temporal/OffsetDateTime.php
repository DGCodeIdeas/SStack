<?php

declare(strict_types=1);

namespace SovereignStack\Core\Temporal;

use SovereignStack\Core\Temporal\Internal\TemporalMath;

final class OffsetDateTime
{
    private function __construct(
        private LocalDateTime $local,
        private string $offsetDesignation,
    ) {
        if (!TemporalMath::isValidOffset($offsetDesignation)) {
            throw new \InvalidArgumentException('Invalid offset designation.');
        }
    }

    public static function fromComponents(
        int $year,
        int $month,
        int $day,
        int $hour,
        int $minute,
        int $second,
        int $microsecond,
        string $offsetDesignation,
    ): self {
        return new self(
            LocalDateTime::fromComponents($year, $month, $day, $hour, $minute, $second, $microsecond),
            $offsetDesignation,
        );
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[Tt ](\d{2}:\d{2}:\d{2}(?:\.\d+)?)(Z|z|[+-]\d{2}:\d{2})$/D', $value, $matches) !== 1) {
            throw new \InvalidArgumentException('Invalid offset date-time value.');
        }

        return new self(
            LocalDateTime::fromString($matches[1] . 'T' . $matches[2]),
            $matches[3],
        );
    }

    public function local(): LocalDateTime
    {
        return $this->local;
    }

    public function offsetDesignation(): string
    {
        return $this->offsetDesignation;
    }

    public function equals(self $other): bool
    {
        return $this->local->equals($other->local)
            && $this->offsetDesignation === $other->offsetDesignation;
    }

    public function sameInstant(self $other): bool
    {
        $thisSeconds = $this->epochSeconds();
        $otherSeconds = $other->epochSeconds();

        return $thisSeconds === $otherSeconds
            && $this->local->time()->microsecond() === $other->local->time()->microsecond();
    }

    private function epochSeconds(): int
    {
        $date = $this->local->date();
        $time = $this->local->time();

        return TemporalMath::epochSeconds(
            $date->year(),
            $date->month(),
            $date->day(),
            $time->hour(),
            $time->minute(),
            $time->second(),
        ) - TemporalMath::offsetSeconds($this->offsetDesignation);
    }
}
