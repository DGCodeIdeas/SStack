<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml;

use SovereignStack\Core\Toml\Internal\SourceSpan;

final class TomlDiagnostic
{
    public const CATEGORY_INPUT = 'input/encoding';
    public const CATEGORY_LEXICAL = 'lexical';
    public const CATEGORY_SYNTACTIC = 'syntactic';
    public const CATEGORY_STRUCTURAL = 'structural/semantic';
    public const CATEGORY_VALUE = 'value conversion';
    public const CATEGORY_RESOURCE = 'resource';

    /**
     * @param array<string, scalar|null> $context
     */
    private function __construct(
        private string $code,
        private string $category,
        private string $message,
        private SourceSpan $span,
        private array $context,
    ) {
    }

    /**
     * @param array<array-key, mixed> $context
     */
    public static function create(
        string $code,
        string $category,
        string $message,
        SourceSpan $span,
        array $context = [],
    ): self {
        $categories = [
            self::CATEGORY_INPUT,
            self::CATEGORY_LEXICAL,
            self::CATEGORY_SYNTACTIC,
            self::CATEGORY_STRUCTURAL,
            self::CATEGORY_VALUE,
            self::CATEGORY_RESOURCE,
        ];

        if (!in_array($category, $categories, true)) {
            throw new \InvalidArgumentException('Invalid diagnostic category.');
        }

        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $code) !== 1) {
            throw new \InvalidArgumentException('Invalid diagnostic code.');
        }

        $message = self::sanitizeMessage($message);
        if ($message === '') {
            throw new \InvalidArgumentException('Diagnostic message cannot be empty.');
        }

        $safeContext = [];
        foreach ($context as $key => $value) {
            if (!is_string($key) || preg_match('/^[A-Za-z][A-Za-z0-9_.-]*$/', $key) !== 1) {
                continue;
            }

            if (preg_match('/password|passwd|secret|token|authorization|cookie|private_key|api_key|secret_key/i', $key) === 1) {
                $value = '[REDACTED]';
            } elseif (!is_scalar($value) && $value !== null) {
                $value = get_debug_type($value);
            }

            $safeContext[$key] = $value;
        }

        return new self($code, $category, $message, $span, $safeContext);
    }

    public function code(): string
    {
        return $this->code;
    }

    public function category(): string
    {
        return $this->category;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function span(): SourceSpan
    {
        return $this->span;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function context(): array
    {
        return $this->context;
    }

    private static function sanitizeMessage(string $message): string
    {
        $sanitized = preg_replace(
            '/(password|passwd|secret|token|authorization|cookie|private_key|api_key|secret_key)\s*[:=]\s*(\"[^\"]*\"|\'[^\']*\'|[^\s,;]+)/i',
            '$1=[REDACTED]',
            $message,
        );

        return $sanitized ?? $message;
    }
}
