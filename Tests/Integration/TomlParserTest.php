<?php

declare(strict_types=1);

namespace SovereignStack\Core\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SovereignStack\Core\Config\Exception\ConfigurationFileException;
use SovereignStack\Core\Temporal\OffsetDateTime;
use SovereignStack\Core\Toml\TomlParser;
use SovereignStack\Core\Toml\TomlParserLimits;

final class TomlParserTest extends TestCase
{
    public function testParserFoundationFixture(): void
    {
        $input = file_get_contents(__DIR__ . '/../Fixtures/Parser/basic.toml');
        self::assertIsString($input);
        $result = (new TomlParser())->parse($input);

        self::assertSame('Core', $result['title']);
        self::assertSame(-42, $result['negative']);
        self::assertTrue($result['enabled']);
        self::assertInstanceOf(OffsetDateTime::class, $result['when']);
        self::assertSame('Z', $result['when']->offsetDesignation());
        self::assertSame([1, 2, 3], $result['values']);
        self::assertSame(['a' => 1, 'b' => 'two'], $result['inline']);
        self::assertSame('SStack', $result['owner']['name']);
        self::assertCount(2, $result['items']);
        self::assertSame('first', $result['items'][0]['name']);
        self::assertSame('second', $result['items'][1]['name']);
    }

    public function testNestedArraysOfTablesUseTheLatestElement(): void
    {
        $input = <<<'TOML'
[[fruits]]
name = "apple"
[fruits.physical]
color = "red"
[[fruits.varieties]]
name = "red delicious"
[[fruits.varieties]]
name = "granny smith"
[[fruits]]
name = "banana"
[[fruits.varieties]]
name = "plantain"
TOML;
        $result = (new TomlParser())->parse($input);

        self::assertCount(2, $result['fruits']);
        self::assertSame('red', $result['fruits'][0]['physical']['color']);
        self::assertCount(2, $result['fruits'][0]['varieties']);
        self::assertSame('plantain', $result['fruits'][1]['varieties'][0]['name']);
    }

    public function testUnicodeEscapesAndCrLf(): void
    {
        $input = "text = \"A\\u00E9\\U0001F642\"\r\nnext = 2\r\n";
        $result = (new TomlParser())->parse($input);

        self::assertSame("Aé🙂", $result['text']);
        self::assertSame(2, $result['next']);
    }

    public function testInvalidUtf8UsesInputDiagnostic(): void
    {
        try {
            (new TomlParser())->parse("A\xC3\x28");
            self::fail('Invalid UTF-8 was accepted.');
        } catch (ConfigurationFileException $exception) {
            self::assertSame('UTF8_INVALID', $exception->diagnostic()->code());
            self::assertSame(2, $exception->diagnostic()->span()->start());
            self::assertSame('input/encoding', $exception->diagnostic()->category());
        }
    }

    public function testIntegerOverflowAndPendingFloatAreStructured(): void
    {
        $this->assertParserDiagnostic('value = 9223372036854775808', 'INTEGER_OUT_OF_RANGE');
        $this->assertParserDiagnostic('value = 1.5', 'FLOAT_PENDING_DECISION');
    }

    public function testResourceAndDuplicateDiagnostics(): void
    {
        $inputLimits = TomlParserLimits::fromOptions(['maxInputBytes' => 4]);
        $keyLimits = TomlParserLimits::fromOptions(['maxKeyScalars' => 2]);
        $this->assertParserDiagnostic('a=123', 'RESOURCE_INPUT_LIMIT', $inputLimits);
        $this->assertParserDiagnostic('abcd=1', 'RESOURCE_KEY_LIMIT', $keyLimits);
        $this->assertParserDiagnostic("a=1\na=2", 'KEY_DUPLICATE');
    }

    public function testNestedResourceAccounting(): void
    {
        $arrayLimits = TomlParserLimits::fromOptions(['maxArrayElements' => 1]);
        $tableLimits = TomlParserLimits::fromOptions(['maxTableEntries' => 1]);
        $depthLimits = TomlParserLimits::fromOptions(['maxDepth' => 1]);

        $this->assertParserDiagnostic('value = [1, 2]', 'RESOURCE_ARRAY_LIMIT', $arrayLimits);
        $this->assertParserDiagnostic('value = {a = 1, b = 2}', 'RESOURCE_TABLE_LIMIT', $tableLimits);
        $this->assertParserDiagnostic('value = [[1]]', 'RESOURCE_DEPTH_LIMIT', $depthLimits);
        $this->assertParserDiagnostic("[[items]]\n[[items]]", 'RESOURCE_ARRAY_LIMIT', $arrayLimits);
        $this->assertParserDiagnostic("[table]\na = 1\nb = 2", 'RESOURCE_TABLE_LIMIT', $tableLimits);
    }

    private function assertParserDiagnostic(string $input, string $code, ?TomlParserLimits $limits = null): void
    {
        try {
            (new TomlParser($limits))->parse($input);
            self::fail('Expected parser diagnostic.');
        } catch (ConfigurationFileException $exception) {
            self::assertSame($code, $exception->diagnostic()->code());
            self::assertNotSame('', $exception->diagnostic()->message());
        }
    }
}
