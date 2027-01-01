<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml;

use SovereignStack\Core\Toml\Internal\DiagnosticFactory;
use SovereignStack\Core\Toml\Internal\Lexer;
use SovereignStack\Core\Toml\Internal\Parser;
use SovereignStack\Core\Toml\Internal\ResourceTracker;
use SovereignStack\Core\Toml\Internal\SourceMap;

final class TomlParser
{
    private TomlParserLimits $limits;

    public function __construct(?TomlParserLimits $limits = null)
    {
        $this->limits = $limits ?? TomlParserLimits::defaults();
    }

    /**
     * @return array<string, mixed>
     */
    public function parse(string $input): array
    {
        $source = SourceMap::create($input);
        $invalidOffset = $source->invalidUtf8Offset();

        if ($invalidOffset !== null) {
            throw DiagnosticFactory::error(
                'UTF8_INVALID',
                TomlDiagnostic::CATEGORY_INPUT,
                'Invalid UTF-8 input.',
                $source->span($invalidOffset, $invalidOffset),
                ['offset' => $invalidOffset],
            );
        }

        if (PHP_INT_SIZE !== 8) {
            throw DiagnosticFactory::error(
                'INTEGER_PLATFORM_UNSUPPORTED',
                TomlDiagnostic::CATEGORY_VALUE,
                'A 64-bit PHP runtime is required.',
                $source->span(0, 0),
            );
        }

        $resources = new ResourceTracker($this->limits);
        $resources->checkInputSize(strlen($input), $source->span(0, 0));
        $lexer = new Lexer($source, $resources);
        $parser = new Parser($lexer->tokenize(), $source, $resources);

        return $parser->parse();
    }
}
