<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

final class Token
{
    public const BARE = 'bare';
    public const STRING = 'string';
    public const SYMBOL = 'symbol';
    public const NEWLINE = 'newline';
    public const EOF = 'eof';

    private function __construct(
        private string $type,
        private string $value,
        private SourceSpan $span,
    ) {
    }

    public static function of(string $type, string $value, SourceSpan $span): self
    {
        return new self($type, $value, $span);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function span(): SourceSpan
    {
        return $this->span;
    }
}
