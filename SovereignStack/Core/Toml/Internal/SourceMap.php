<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class SourceMap
{
    private array $lineStarts = [0];
    private ?int $invalidUtf8Offset;

    private function __construct(private string $input)
    {
        $this->invalidUtf8Offset = Utf8::firstInvalidOffset($input);
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            if ($input[$i] === "\r") {
                if ($i + 1 < $length && $input[$i + 1] === "\n") {
                    $i++;
                }
                $this->lineStarts[] = $i + 1;
            } elseif ($input[$i] === "\n") {
                $this->lineStarts[] = $i + 1;
            }
        }
    }

    public static function create(string $input): self
    {
        return new self($input);
    }

    public function length(): int
    {
        return strlen($this->input);
    }

    public function invalidUtf8Offset(): ?int
    {
        return $this->invalidUtf8Offset;
    }

    public function locationAt(int $offset): SourceLocation
    {
        if ($offset < 0 || $offset > $this->length()) {
            throw new \InvalidArgumentException('Source offset is out of bounds.');
        }

        $lineIndex = $this->lineIndex($offset);
        $lineStart = $this->lineStarts[$lineIndex];
        assert(is_int($lineStart));
        $column = Utf8::scalarLengthBetween($this->input, $lineStart, $offset) + 1;

        return new SourceLocation($offset, $lineIndex + 1, $column);
    }

    public function byteAt(int $offset): string
    {
        if ($offset < 0 || $offset >= $this->length()) {
            throw new \InvalidArgumentException('Source byte offset is out of bounds.');
        }

        return $this->input[$offset];
    }

    public function substring(int $start, int $length): string
    {
        if ($start < 0 || $length < 0 || $start + $length > $this->length()) {
            throw new \InvalidArgumentException('Source substring is out of bounds.');
        }

        return substr($this->input, $start, $length);
    }

    public function span(int $start, int $end): SourceSpan
    {
        return new SourceSpan($start, $end, $this);
    }

    private function lineIndex(int $offset): int
    {
        $low = 0;
        $high = count($this->lineStarts) - 1;
        $result = 0;

        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            if ($this->lineStarts[$middle] <= $offset) {
                $result = $middle;
                $low = $middle + 1;
            } else {
                $high = $middle - 1;
            }
        }

        return $result;
    }
}
