<?php

declare(strict_types=1);

namespace SovereignStack\Core\Toml\Internal;

use SovereignStack\Core\Config\Exception\ConfigurationFileException;
use SovereignStack\Core\Toml\TomlDiagnostic;

final class DiagnosticFactory
{
    /**
     * @param array<array-key, mixed> $context
     */
    public static function error(
        string $code,
        string $category,
        string $message,
        SourceSpan $span,
        array $context = [],
    ): ConfigurationFileException {
        return new ConfigurationFileException(
            TomlDiagnostic::create($code, $category, $message, $span, $context),
        );
    }
}
