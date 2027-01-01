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
        $owner = $result['owner'];
        self::assertIsArray($owner);
        self::assertSame('SStack', $owner['name']);
        $items = $result['items'];
        self::assertIsArray($items);
        self::assertCount(2, $items);
        $firstItem = $items[0];
        $secondItem = $items[1];
        self::assertIsArray($firstItem);
        self::assertIsArray($secondItem);
        self::assertSame('first', $firstItem['name']);
        self::assertSame('second', $secondItem['name']);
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

        $fruits = $result['fruits'];
        self::assertIsArray($fruits);
        self::assertCount(2, $fruits);
        $firstFruit = $fruits[0];
        $secondFruit = $fruits[1];
        self::assertIsArray($firstFruit);
        self::assertIsArray($secondFruit);
        $physical = $firstFruit['physical'];
        self::assertIsArray($physical);
        self::assertSame('red', $physical['color']);
        $varieties = $firstFruit['varieties'];
        self::assertIsArray($varieties);
        self::assertCount(2, $varieties);
        $secondVarieties = $secondFruit['varieties'];
        self::assertIsArray($secondVarieties);
        $plantain = $secondVarieties[0];
        self::assertIsArray($plantain);
        self::assertSame('plantain', $plantain['name']);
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

    public function testDefaultDepthBoundary(): void
    {
        $accepted = 'value = ' . str_repeat('[', 100) . '0' . str_repeat(']', 100);
        $result = (new TomlParser())->parse($accepted);

        self::assertIsArray($result['value']);
        $this->assertParserDiagnostic(
            'value = ' . str_repeat('[', 101) . '0' . str_repeat(']', 101),
            'RESOURCE_DEPTH_LIMIT',
        );
    }

    public function testDefaultArrayElementBoundary(): void
    {
        $input = static fn (int $count): string => 'value = [' . implode(',', array_fill(0, $count, '0')) . ']';
        $result = (new TomlParser())->parse($input(10000));

        $values = $result['value'];
        self::assertIsArray($values);
        self::assertCount(10000, $values);
        $this->assertParserDiagnostic($input(10001), 'RESOURCE_ARRAY_LIMIT');
    }

    public function testDefaultTableEntryBoundary(): void
    {
        $input = static function (int $count): string {
            $lines = [];
            for ($index = 0; $index < $count; $index++) {
                $lines[] = 'key' . $index . ' = 0';
            }

            return implode("\n", $lines);
        };
        $result = (new TomlParser())->parse($input(10000));

        self::assertCount(10000, $result);
        $this->assertParserDiagnostic($input(10001), 'RESOURCE_TABLE_LIMIT');
    }

    public function testNestedArrayAndTableCountsAreIndependent(): void
    {
        $limits = TomlParserLimits::fromOptions([
            'maxDepth' => 3,
            'maxArrayElements' => 2,
            'maxTableEntries' => 2,
        ]);
        $input = "root = [[1, 2], [3, 4]]\n[one]\na = 1\nb = 2\n[two]\na = 1\nb = 2";
        $result = (new TomlParser($limits))->parse($input);

        $root = $result['root'];
        $one = $result['one'];
        $two = $result['two'];
        self::assertIsArray($root);
        self::assertIsArray($one);
        self::assertIsArray($two);
        self::assertCount(2, $root);
        self::assertCount(2, $one);
        self::assertCount(2, $two);
        $this->assertParserDiagnostic('root = [[1, 2], [3, 4], [5, 6]]', 'RESOURCE_ARRAY_LIMIT', $limits);
        $this->assertParserDiagnostic("[one]\na = 1\nb = 2\nc = 3", 'RESOURCE_TABLE_LIMIT', $limits);
    }

    public function testInlineTableBoundaryAndDuplicateAccounting(): void
    {
        $limits = TomlParserLimits::fromOptions(['maxTableEntries' => 2]);
        $result = (new TomlParser($limits))->parse('value = {a = 1, b = 2}');

        self::assertSame(['a' => 1, 'b' => 2], $result['value']);
        $this->assertParserDiagnostic('value = {a = 1, b = 2, c = 3}', 'RESOURCE_TABLE_LIMIT', $limits);

        $duplicateLimits = TomlParserLimits::fromOptions(['maxTableEntries' => 1]);
        $this->assertParserDiagnostic('value = {a = 1, a = 2}', 'RESOURCE_TABLE_LIMIT', $duplicateLimits);
        $this->assertParserDiagnostic("a = 1\na = 2", 'RESOURCE_TABLE_LIMIT', $duplicateLimits);
    }

    public function testArraysOfTablesCountItemsAndEntriesSeparately(): void
    {
        $limits = TomlParserLimits::fromOptions([
            'maxArrayElements' => 2,
            'maxTableEntries' => 1,
        ]);
        $input = "[[items]]\na = 1\n[[items]]\nb = 2";
        $result = (new TomlParser($limits))->parse($input);

        $items = $result['items'];
        self::assertIsArray($items);
        self::assertCount(2, $items);
        $this->assertParserDiagnostic($input . "\n[[items]]", 'RESOURCE_ARRAY_LIMIT', $limits);
        $this->assertParserDiagnostic("[[items]]\na = 1\nb = 2", 'RESOURCE_TABLE_LIMIT', $limits);
    }

    public function testInvalidArrayEntryCannotBypassResourceAccounting(): void
    {
        $limits = TomlParserLimits::fromOptions(['maxArrayElements' => 1]);

        $this->assertParserDiagnostic('value = [1, 1.5]', 'RESOURCE_ARRAY_LIMIT', $limits);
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
