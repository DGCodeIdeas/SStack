<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;

final class Lexer
{
    private int $position = 0;
    private int $length;

    public function __construct(
        private SourceMap $source,
        private ResourceTracker $resources,
    ) {
        $this->length = $source->length();
    }

    /**
     * @return list<Token>
     */
    public function tokenize(): array
    {
        $tokens = [];

        while ($this->position < $this->length) {
            $character = $this->source->byteAt($this->position);

            if ($character === ' ' || $character === "\t") {
                $this->position++;
                continue;
            }

            if ($character === "\n" || $character === "\r") {
                $tokens[] = $this->newline();
                continue;
            }

            if ($character === '#') {
                $this->skipComment();
                continue;
            }

            if ($character === '"' || $character === "'") {
                $tokens[] = $this->string();
                continue;
            }

            if (str_contains('=[]{}.,', $character)) {
                $start = $this->position;
                $this->position++;
                $tokens[] = Token::of(
                    Token::SYMBOL,
                    $character,
                    $this->source->span($start, $this->position),
                );
                continue;
            }

            $tokens[] = $this->bare();
        }

        $tokens[] = Token::of(Token::EOF, '', $this->source->span($this->length, $this->length));

        return $tokens;
    }

    private function newline(): Token
    {
        $start = $this->position;
        if ($this->source->byteAt($this->position) === "\r"
            && $this->position + 1 < $this->length
            && $this->source->byteAt($this->position + 1) === "\n"
        ) {
            $this->position += 2;
        } else {
            $this->position++;
        }

        return Token::of(
            Token::NEWLINE,
            $this->source->substring($start, $this->position - $start),
            $this->source->span($start, $this->position),
        );
    }

    private function skipComment(): void
    {
        while ($this->position < $this->length) {
            $character = $this->source->byteAt($this->position);
            if ($character === "\n" || $character === "\r") {
                return;
            }
            $this->position++;
        }
    }

    private function bare(): Token
    {
        $start = $this->position;

        while ($this->position < $this->length) {
            $character = $this->source->byteAt($this->position);
            if ($this->isDelimiter($character)) {
                break;
            }
            if (ord($character) < 0x20 && $character !== "\t") {
                throw $this->error('LEX_INVALID_CONTROL', 'A control character is not valid here.', $start);
            }
            $this->position++;
        }

        if ($start === $this->position) {
            throw $this->error('LEX_UNEXPECTED_CHARACTER', 'An unexpected character was encountered.', $start);
        }

        return Token::of(
            Token::BARE,
            $this->source->substring($start, $this->position - $start),
            $this->source->span($start, $this->position),
        );
    }

    private function string(): Token
    {
        $start = $this->position;
        $quote = $this->source->byteAt($this->position);
        $delimiter = $quote . $quote . $quote;
        $multiline = $this->startsWith($delimiter);
        $this->position += $multiline ? 3 : 1;

        if ($multiline) {
            $this->skipInitialNewline();
        }

        $result = '';

        while ($this->position < $this->length) {
            if ($multiline && $this->startsWith($delimiter)) {
                $this->position += 3;
                for ($i = 0; $i < 2 && $this->position < $this->length; $i++) {
                    if ($this->source->byteAt($this->position) !== $quote) {
                        break;
                    }
                    $this->append($result, $quote, $start);
                    $this->position++;
                }

                return Token::of(Token::STRING, $result, $this->source->span($start, $this->position));
            }

            $character = $this->source->byteAt($this->position);

            if (!$multiline && $character === $quote) {
                $this->position++;
                return Token::of(Token::STRING, $result, $this->source->span($start, $this->position));
            }

            if (!$multiline && ($character === "\n" || $character === "\r")) {
                throw $this->error('LEX_UNTERMINATED_STRING', 'A single-line string was not terminated.', $start);
            }

            if ($character === '\\' && $quote === '"') {
                $this->escape($result, $multiline, $start);
                continue;
            }

            if (ord($character) < 0x20 && $character !== "\t" && !($multiline && ($character === "\n" || $character === "\r"))) {
                throw $this->error('LEX_INVALID_CONTROL', 'A control character is not valid in this string.', $start);
            }

            $this->append($result, $character, $start);
            $this->position++;
        }

        throw $this->error('LEX_UNTERMINATED_STRING', 'A string was not terminated.', $start);
    }

    private function escape(string &$result, bool $multiline, int $start): void
    {
        $this->position++;

        if ($multiline && $this->position < $this->length) {
            $character = $this->source->byteAt($this->position);
            if ($character === "\n" || $character === "\r") {
                $this->skipMultilineWhitespace();
                return;
            }
        }

        if ($this->position >= $this->length) {
            throw $this->error('LEX_UNTERMINATED_ESCAPE', 'An escape sequence was not terminated.', $start);
        }

        $escape = $this->source->byteAt($this->position);
        $this->position++;
        $simple = [
            'n' => "\n",
            't' => "\t",
            'r' => "\r",
            '"' => '"',
            '\\' => '\\',
            'b' => "\x08",
            'f' => "\x0C",
        ];

        if (array_key_exists($escape, $simple)) {
            $this->append($result, $simple[$escape], $start);
            return;
        }

        if ($escape === 'u' || $escape === 'U') {
            $length = $escape === 'u' ? 4 : 8;
            $hex = $this->readHex($length, $start);
            $codePoint = (int) hexdec($hex);
            $this->append($result, $this->codePointToUtf8($codePoint, $start), $start);
            return;
        }

        throw $this->error('LEX_INVALID_ESCAPE', 'An invalid string escape was encountered.', $start);
    }

    private function readHex(int $length, int $start): string
    {
        if ($this->position + $length > $this->length) {
            throw $this->error('LEX_UNTERMINATED_ESCAPE', 'A Unicode escape was not terminated.', $start);
        }

        $hex = $this->source->substring($this->position, $length);
        if (preg_match('/^[0-9A-Fa-f]+$/D', $hex) !== 1) {
            throw $this->error('LEX_INVALID_ESCAPE', 'A Unicode escape contains invalid digits.', $start);
        }

        $this->position += $length;

        return $hex;
    }

    private function codePointToUtf8(int $codePoint, int $start): string
    {
        if ($codePoint < 0 || $codePoint > 0x10FFFF || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF)) {
            throw $this->error('LEX_INVALID_UNICODE', 'A Unicode escape is outside the valid scalar range.', $start);
        }

        if ($codePoint <= 0x7F) {
            return chr($codePoint);
        }
        if ($codePoint <= 0x7FF) {
            return chr(0xC0 | ($codePoint >> 6))
                . chr(0x80 | ($codePoint & 0x3F));
        }
        if ($codePoint <= 0xFFFF) {
            return chr(0xE0 | ($codePoint >> 12))
                . chr(0x80 | (($codePoint >> 6) & 0x3F))
                . chr(0x80 | ($codePoint & 0x3F));
        }

        return chr(0xF0 | ($codePoint >> 18))
            . chr(0x80 | (($codePoint >> 12) & 0x3F))
            . chr(0x80 | (($codePoint >> 6) & 0x3F))
            . chr(0x80 | ($codePoint & 0x3F));
    }

    private function append(string &$result, string $segment, int $start): void
    {
        $span = $this->source->span($start, $this->position);
        $this->resources->checkDecodedStringGrowth(strlen($result), strlen($segment), $span);
        $result .= $segment;
    }

    private function skipInitialNewline(): void
    {
        if ($this->startsWith("\r\n")) {
            $this->position += 2;
        } elseif ($this->position < $this->length) {
            $character = $this->source->byteAt($this->position);
            if ($character === "\n" || $character === "\r") {
                $this->position++;
            }
        }
    }

    private function skipMultilineWhitespace(): void
    {
        while ($this->position < $this->length) {
            $character = $this->source->byteAt($this->position);
            if ($character !== ' ' && $character !== "\t" && $character !== "\n" && $character !== "\r") {
                return;
            }
            $this->position++;
        }
    }

    private function startsWith(string $value): bool
    {
        $length = strlen($value);
        if ($this->position + $length > $this->length) {
            return false;
        }

        return $this->source->substring($this->position, $length) === $value;
    }

    private function isDelimiter(string $character): bool
    {
        return $character === ' '
            || $character === "\t"
            || $character === "\n"
            || $character === "\r"
            || $character === '#'
            || $character === '"'
            || $character === "'"
            || str_contains('=[]{}.,', $character);
    }

    private function error(string $code, string $message, int $start): \Exception
    {
        $end = max($start, $this->position);

        return DiagnosticFactory::error(
            $code,
            TomlDiagnostic::CATEGORY_LEXICAL,
            $message,
            $this->source->span($start, $end),
        );
    }
}
