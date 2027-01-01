<?php

declare(strict_types=1);

namespace SovereignStack\Core\Temporal;

final class LocalDateTime
{
    private function __construct(
        private LocalDate $date,
        private LocalTime $time,
    ) {
    }

    public static function fromComponents(
        int $year,
        int $month,
        int $day,
        int $hour,
        int $minute,
        int $second,
        int $microsecond = 0,
    ): self {
        return new self(
            LocalDate::fromComponents($year, $month, $day),
            LocalTime::fromComponents($hour, $minute, $second, $microsecond),
        );
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[Tt ](\d{2}:\d{2}:\d{2}(?:\.\d+)?)$/D', $value, $matches) !== 1) {
            throw new \InvalidArgumentException('Invalid local date-time value.');
        }

        return new self(
            LocalDate::fromString($matches[1]),
            LocalTime::fromString($matches[2]),
        );
    }

    public function date(): LocalDate
    {
        return $this->date;
    }

    public function time(): LocalTime
    {
        return $this->time;
    }

    public function equals(self $other): bool
    {
        return $this->date->equals($other->date) && $this->time->equals($other->time);
    }
}
