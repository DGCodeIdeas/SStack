<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Config\Exception\ConfigurationFileException;
use SovereignStack\Core\Toml\Internal\SourceMap;
use SovereignStack\Core\Toml\TomlDiagnostic;

final class TomlDiagnosticTest extends TestCase
{
    public function testDiagnosticAndExceptionPreserveSafeStructure(): void
    {
        $span = SourceMap::create('input')->span(0, 5);
        $diagnostic = TomlDiagnostic::create(
            'TEST_DIAGNOSTIC',
            TomlDiagnostic::CATEGORY_LEXICAL,
            'password=raw-secret',
            $span,
            ['password' => 'raw-secret', 'safe' => 'value', 'object' => new \stdClass()],
        );

        self::assertSame('TEST_DIAGNOSTIC', $diagnostic->code());
        self::assertSame('lexical', $diagnostic->category());
        self::assertStringNotContainsString('raw-secret', $diagnostic->message());
        self::assertSame('[REDACTED]', $diagnostic->context()['password']);
        self::assertSame('value', $diagnostic->context()['safe']);
        self::assertSame('stdClass', $diagnostic->context()['object']);
        self::assertSame(0, $diagnostic->span()->start());
        self::assertSame(5, $diagnostic->span()->end());

        $exception = new ConfigurationFileException($diagnostic);
        self::assertSame($diagnostic, $exception->diagnostic());
    }
}
