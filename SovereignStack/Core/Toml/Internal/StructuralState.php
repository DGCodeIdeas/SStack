<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Toml\TomlDiagnostic;

final class StructuralState
{
    /** @var array<string, mixed> */
    private array $root = [];

    /** @var list<int|string> */
    private array $currentPath = [];

    /** @var array<string, true> */
    private array $tablePaths = [];

    /** @var array<string, true> */
    private array $arrayTablePaths = [];

    /** @var array<string, true> */
    private array $valuePaths = [];

    /** @var array<string, int> */
    private array $entryCounts = [];

    /** @var array<string, int> */
    private array $arrayCounts = [];

    /**
     * @return list<int|string>
     */
    public function currentPath(): array
    {
        return $this->currentPath;
    }

    /**
     * @return array<string, mixed>
     */
    public function root(): array
    {
        return $this->root;
    }

    /**
     * @param list<int|string> $path
     * @return list<int|string>
     */
    public function normalizePath(array $path): array
    {
        $current = &$this->root;
        $normalized = [];
        $count = count($path);

        for ($i = 0; $i < $count; $i++) {
            $segment = $path[$i];
            $key = $this->pathKey($normalized);

            if (isset($this->arrayTablePaths[$key]) && is_string($segment) && $this->isList($current) && count($current) > 0) {
                $index = count($current) - 1;
                $current = &$current[$index];
                $normalized[] = $index;
            }

            $normalized[] = $segment;
            assert(is_array($current));

            if (!array_key_exists($segment, $current) || !is_array($current[$segment])) {
                return [...$normalized, ...array_slice($path, $i + 1)];
            }

            $current = &$current[$segment];
        }

        return $normalized;
    }

    /**
     * @param list<int|string> $path
     */
    public function entryCount(array $path): int
    {
        $count = $this->entryCounts[$this->pathKey($this->normalizePath($path))] ?? 0;

        return $count;
    }

    /**
     * @param list<int|string> $path
     */
    public function arrayItemCount(array $path): int
    {
        $count = $this->arrayCounts[$this->pathKey($this->normalizePath($path))] ?? 0;

        return $count;
    }

    /**
     * @param list<int|string> $path
     */
    public function selectTable(array $path, bool $arrayTable, SourceSpan $span): void
    {
        $path = $this->normalizePath($path);
        $key = $this->pathKey($path);

        if ($arrayTable) {
            if (isset($this->valuePaths[$key]) || (isset($this->tablePaths[$key]) && !isset($this->arrayTablePaths[$key]))) {
                throw $this->error('TABLE_CONFLICT', 'An array table conflicts with an existing table or value.', $span);
            }

            $parent = $path;
            $last = array_pop($parent);
            assert(is_int($last) || is_string($last));
            $current = &$this->access($parent, true, $span);

            if (!array_key_exists($last, $current)) {
                $current[$last] = [];
            }
            if (!is_array($current[$last])) {
                throw $this->error('TABLE_CONFLICT', 'An array table conflicts with an existing value.', $span);
            }

            $index = count($current[$last]);
            $current[$last][] = [];
            $this->arrayTablePaths[$key] = true;
            $this->arrayCounts[$key] = $index + 1;
            $this->currentPath = [...$path, $index];
            $this->tablePaths[$this->pathKey($this->currentPath)] = true;
            $this->entryCounts[$this->pathKey($this->currentPath)] ??= 0;
            return;
        }

        if (isset($this->valuePaths[$key]) || isset($this->arrayTablePaths[$key])) {
            throw $this->error('TABLE_CONFLICT', 'A table conflicts with an existing array table or value.', $span);
        }

        $this->access($path, true, $span);
        $this->tablePaths[$key] = true;
        $this->currentPath = $path;
        $this->entryCounts[$key] ??= 0;
    }

    /**
     * @param list<int|string> $path
     */
    public function put(array $path, mixed $value, SourceSpan $span): void
    {
        $path = $this->normalizePath($path);
        $parent = array_slice($path, 0, -1);
        $last = end($path);
        assert(is_int($last) || is_string($last));
        $current = &$this->access($parent, true, $span);

        if (array_key_exists($last, $current)) {
            throw $this->error('KEY_DUPLICATE', 'A key is defined more than once.', $span);
        }

        $current[$last] = $value;
        $this->valuePaths[$this->pathKey($path)] = true;
        $parentKey = $this->pathKey($parent);
        $count = $this->entryCounts[$parentKey] ?? 0;
        $this->entryCounts[$parentKey] = $count + 1;
    }

    /**
     * @param list<int|string> $path
     * @return array<array-key, mixed>
     */
    private function &access(array $path, bool $create, SourceSpan $span): array
    {
        $path = $this->normalizePath($path);
        $current = &$this->root;
        $traversed = [];

        foreach ($path as $segment) {
            $traversed[] = $segment;
            $key = $this->pathKey($traversed);

            if (isset($this->valuePaths[$key])) {
                throw $this->error('TABLE_CONFLICT', 'A table path conflicts with an existing value.', $span);
            }

            if (!array_key_exists($segment, $current)) {
                if (!$create) {
                    throw $this->error('TABLE_MISSING', 'A required table is missing.', $span);
                }
                $current[$segment] = [];
            }

            if (!is_array($current[$segment])) {
                throw $this->error('TABLE_CONFLICT', 'A table path conflicts with an existing value.', $span);
            }

            if (!isset($this->arrayTablePaths[$key])) {
                $this->tablePaths[$key] = true;
            }

            $current = &$current[$segment];
        }

        return $current;
    }

    /**
     * @param array<array-key, mixed> $value
     */
    private function isList(array $value): bool
    {
        $expected = 0;
        foreach ($value as $key => $item) {
            if ($key !== $expected) {
                return false;
            }
            $expected++;
        }

        return true;
    }

    /**
     * @param list<int|string> $path
     */
    private function pathKey(array $path): string
    {
        return json_encode($path, JSON_THROW_ON_ERROR);
    }

    private function error(string $code, string $message, SourceSpan $span): \Exception
    {
        return DiagnosticFactory::error($code, TomlDiagnostic::CATEGORY_STRUCTURAL, $message, $span);
    }
}
