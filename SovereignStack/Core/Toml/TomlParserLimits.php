<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml;

final class TomlParserLimits
{
    public const DEFAULT_MAX_INPUT_BYTES = 1048576;
    public const DEFAULT_MAX_DECODED_STRING_BYTES = 65536;
    public const DEFAULT_MAX_KEY_SCALARS = 1024;
    public const DEFAULT_MAX_DEPTH = 100;
    public const DEFAULT_MAX_ARRAY_ELEMENTS = 10000;
    public const DEFAULT_MAX_TABLE_ENTRIES = 10000;

    private function __construct(
        private int $maxInputBytes,
        private int $maxDecodedStringBytes,
        private int $maxKeyScalars,
        private int $maxDepth,
        private int $maxArrayElements,
        private int $maxTableEntries,
    ) {
    }

    public static function defaults(): self
    {
        return new self(
            self::DEFAULT_MAX_INPUT_BYTES,
            self::DEFAULT_MAX_DECODED_STRING_BYTES,
            self::DEFAULT_MAX_KEY_SCALARS,
            self::DEFAULT_MAX_DEPTH,
            self::DEFAULT_MAX_ARRAY_ELEMENTS,
            self::DEFAULT_MAX_TABLE_ENTRIES,
        );
    }

    /**
     * @param array<array-key, mixed> $options
     */
    public static function fromOptions(array $options): self
    {
        $allowed = [
            'maxInputBytes',
            'maxDecodedStringBytes',
            'maxKeyScalars',
            'maxDepth',
            'maxArrayElements',
            'maxTableEntries',
        ];

        foreach ($options as $key => $value) {
            if (!is_string($key) || !in_array($key, $allowed, true)) {
                throw new \InvalidArgumentException('Unknown parser limit option.');
            }
        }

        $values = [
            'maxInputBytes' => self::DEFAULT_MAX_INPUT_BYTES,
            'maxDecodedStringBytes' => self::DEFAULT_MAX_DECODED_STRING_BYTES,
            'maxKeyScalars' => self::DEFAULT_MAX_KEY_SCALARS,
            'maxDepth' => self::DEFAULT_MAX_DEPTH,
            'maxArrayElements' => self::DEFAULT_MAX_ARRAY_ELEMENTS,
            'maxTableEntries' => self::DEFAULT_MAX_TABLE_ENTRIES,
        ];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $options)) {
                $values[$key] = self::positiveInteger($options[$key]);
            }
        }

        return new self(
            $values['maxInputBytes'],
            $values['maxDecodedStringBytes'],
            $values['maxKeyScalars'],
            $values['maxDepth'],
            $values['maxArrayElements'],
            $values['maxTableEntries'],
        );
    }

    public function maxInputBytes(): int
    {
        return $this->maxInputBytes;
    }

    public function maxDecodedStringBytes(): int
    {
        return $this->maxDecodedStringBytes;
    }

    public function maxKeyScalars(): int
    {
        return $this->maxKeyScalars;
    }

    public function maxDepth(): int
    {
        return $this->maxDepth;
    }

    public function maxArrayElements(): int
    {
        return $this->maxArrayElements;
    }

    public function maxTableEntries(): int
    {
        return $this->maxTableEntries;
    }

    private static function positiveInteger(mixed $value): int
    {
        if (!is_int($value) || $value <= 0) {
            throw new \InvalidArgumentException('Parser limit options must be positive integers.');
        }

        return $value;
    }
}
