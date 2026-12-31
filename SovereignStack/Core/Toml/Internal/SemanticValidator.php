<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;

final class SemanticValidator
{
    public static function keyValues(array $tokens): array
    {
        $values = [];

        foreach ($tokens as $token) {
            assert($token instanceof Token);
            if ($token->type() === Token::STRING) {
                $values[] = $token->value();
                continue;
            }

            if ($token->type() !== Token::BARE || preg_match('/^[A-Za-z0-9_-]+$/D', $token->value()) !== 1) {
                throw DiagnosticFactory::error(
                    'KEY_INVALID',
                    TomlDiagnostic::CATEGORY_STRUCTURAL,
                    'A key segment is invalid.',
                    $token->span(),
                );
            }

            $values[] = $token->value();
        }

        return $values;
    }

    public static function putUnique(array &$table, array $keyTokens, mixed $value, SourceSpan $span): void
    {
        $segments = self::keyValues($keyTokens);
        $last = array_pop($segments);
        assert(is_int($last) || is_string($last));
        foreach ($segments as $segment) {
            assert(is_int($segment) || is_string($segment));
        }
        $current = &$table;

        foreach ($segments as $segment) {
            if (!array_key_exists($segment, $current)) {
                $current[$segment] = [];
            }

            if (!is_array($current[$segment])) {
                throw self::structuralError('TABLE_CONFLICT', 'A table conflicts with an existing value.', $span);
            }

            $current = &$current[$segment];
        }

        if (array_key_exists($last, $current)) {
            throw self::structuralError('KEY_DUPLICATE', 'A key is defined more than once.', $span);
        }

        $current[$last] = $value;
    }

    private static function structuralError(string $code, string $message, SourceSpan $span): \Exception
    {
        return DiagnosticFactory::error($code, TomlDiagnostic::CATEGORY_STRUCTURAL, $message, $span);
    }
}
