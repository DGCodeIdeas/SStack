<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;

final class Parser
{
    private int $index = 0;
    private StructuralState $state;

    /**
     * @param list<Token> $tokens
     */
    public function __construct(
        private array $tokens,
        private SourceMap $source,
        private ResourceTracker $resources,
    ) {
        $this->state = new StructuralState();
    }

    /**
     * @return array<string, mixed>
     */
    public function parse(): array
    {
        while (true) {
            $this->skipNewlines();
            $token = $this->peek();

            if ($token->type() === Token::EOF) {
                return $this->state->root();
            }

            if ($this->checkSymbol('[')) {
                $this->parseTableHeader();
            } else {
                $this->parseKeyValue();
            }

            $next = $this->peek();
            if ($next->type() !== Token::NEWLINE && $next->type() !== Token::EOF) {
                throw $this->error('SYNTAX_STATEMENT_END', 'A statement must end at a newline or EOF.', $next->span());
            }
        }
    }

    private function parseTableHeader(): void
    {
        $start = $this->consume();
        $arrayTable = false;

        if ($this->checkSymbol('[')) {
            $this->consume();
            $arrayTable = true;
        }

        $keyTokens = $this->parseKeyPath();
        $path = $this->state->normalizePath(SemanticValidator::keyValues($keyTokens));
        $this->expectSymbol(']');

        if ($arrayTable) {
            $this->expectSymbol(']');
        }

        $this->resources->checkDepth(count($path), $start->span());
        if ($arrayTable) {
            $this->resources->checkArrayCount($this->state->arrayItemCount($path) + 1, $start->span());
        }

        $this->state->selectTable($path, $arrayTable, $start->span());
    }

    private function parseKeyValue(): void
    {
        $keyTokens = $this->parseKeyPath();
        $keyPath = SemanticValidator::keyValues($keyTokens);
        $this->expectSymbol('=');
        $fullPath = $this->state->normalizePath([...$this->state->currentPath(), ...$keyPath]);
        $parentPath = array_slice($fullPath, 0, -1);
        $firstKeyToken = $keyTokens[0];
        $this->resources->checkTableCount($this->state->entryCount($parentPath) + 1, $firstKeyToken->span());
        $value = $this->parseValue(count($this->state->currentPath()));
        $this->state->put($fullPath, $value, $firstKeyToken->span());
    }

    /**
     * @return list<Token>
     */
    private function parseKeyPath(): array
    {
        $tokens = [$this->parseKeyToken()];

        while ($this->checkSymbol('.')) {
            $this->consume();
            $tokens[] = $this->parseKeyToken();
        }

        foreach ($tokens as $token) {
            $this->resources->checkKeyLength(Utf8::scalarLength($token->value()), $token->span());
        }

        return $tokens;
    }

    private function parseKeyToken(): Token
    {
        $token = $this->peek();
        if ($token->type() !== Token::BARE && $token->type() !== Token::STRING) {
            throw $this->error('SYNTAX_KEY_EXPECTED', 'A key segment was expected.', $token->span());
        }

        $this->consume();

        return $token;
    }

    private function parseValue(int $depth): mixed
    {
        $token = $this->peek();

        if ($token->type() === Token::BARE) {
            $this->consume();
            $value = $token->value();
            $end = $token->span();

            while ($this->checkSymbol('.') && $this->peek(1)->type() === Token::BARE) {
                $this->consume();
                $part = $this->consume();
                $value .= '.' . $part->value();
                $end = $part->span();
            }

            return ValueConverter::convert(
                $value,
                $this->source->span($token->span()->start(), $end->end()),
            );
        }

        if ($token->type() === Token::STRING) {
            $this->consume();
            return $token->value();
        }

        if ($this->checkSymbol('[')) {
            return $this->parseArray($depth + 1);
        }

        if ($this->checkSymbol('{')) {
            return $this->parseInlineTable($depth + 1);
        }

        throw $this->error('SYNTAX_VALUE_EXPECTED', 'A value was expected.', $token->span());
    }

    /**
     * @return list<mixed>
     */
    private function parseArray(int $depth): array
    {
        $this->resources->checkDepth($depth, $this->peek()->span());
        $this->expectSymbol('[');
        $result = [];
        $this->skipNewlines();

        if ($this->consumeIfSymbol(']')) {
            return $result;
        }

        while (true) {
            $this->resources->checkArrayCount(count($result) + 1, $this->peek()->span());
            $result[] = $this->parseValue($depth);
            $this->skipNewlines();

            if ($this->consumeIfSymbol(']')) {
                return $result;
            }

            $this->expectSymbol(',');
            $this->skipNewlines();

            if ($this->consumeIfSymbol(']')) {
                return $result;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function parseInlineTable(int $depth): array
    {
        $this->resources->checkDepth($depth, $this->peek()->span());
        $this->expectSymbol('{');
        /** @var array<string, mixed> $result */
        $result = [];

        if ($this->consumeIfSymbol('}')) {
            return $result;
        }

        while (true) {
            if ($this->peek()->type() === Token::NEWLINE || $this->peek()->type() === Token::EOF) {
                throw $this->error('SYNTAX_INLINE_TABLE', 'An inline table must remain on one line.', $this->peek()->span());
            }

            $keyTokens = $this->parseKeyPath();
            SemanticValidator::keyValues($keyTokens);
            $firstKeyToken = $keyTokens[0];
            $this->expectSymbol('=');
            $this->resources->checkTableCount(count($result) + 1, $firstKeyToken->span());
            $value = $this->parseValue($depth);
            SemanticValidator::putUnique($result, $keyTokens, $value, $firstKeyToken->span());

            if ($this->checkSymbol('}')) {
                $this->consume();
                return $result;
            }

            $this->expectSymbol(',');
        }
    }

    private function skipNewlines(): void
    {
        while ($this->peek()->type() === Token::NEWLINE) {
            $this->consume();
        }
    }

    private function expectSymbol(string $symbol): Token
    {
        if (!$this->checkSymbol($symbol)) {
            throw $this->error('SYNTAX_SYMBOL_EXPECTED', 'An expected punctuation symbol is missing.', $this->peek()->span());
        }

        return $this->consume();
    }

    private function consumeIfSymbol(string $symbol): bool
    {
        if (!$this->checkSymbol($symbol)) {
            return false;
        }

        $this->consume();
        return true;
    }

    private function checkSymbol(string $symbol): bool
    {
        $token = $this->peek();

        return $token->type() === Token::SYMBOL && $token->value() === $symbol;
    }

    private function peek(int $offset = 0): Token
    {
        $index = $this->index + $offset;

        $token = $this->tokens[$index] ?? $this->tokens[count($this->tokens) - 1];

        return $token;
    }

    private function consume(): Token
    {
        $token = $this->tokens[$this->index];
        if ($token->type() !== Token::EOF) {
            $this->index++;
        }

        return $token;
    }

    private function error(string $code, string $message, SourceSpan $span): \Exception
    {
        return DiagnosticFactory::error($code, TomlDiagnostic::CATEGORY_SYNTACTIC, $message, $span);
    }
}
