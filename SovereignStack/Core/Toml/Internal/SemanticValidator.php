<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;

final class SemanticValidator
{
    /**
     * @param list<Token> $tokens
     * @return list<string>
     */
    public static function keyValues(array $tokens): array
    {
        $values = [];

        foreach ($tokens as $token) {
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

    /**
     * @param array<string, mixed> $table
     * @param list<Token> $keyTokens
     */
    public static function putUnique(array &$table, array $keyTokens, mixed $value, SourceSpan $span): void
    {
        $segments = self::keyValues($keyTokens);
        $last = array_pop($segments);
        if ($last === null) {
            throw self::structuralError('KEY_INVALID', 'A key segment is required.', $span);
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
