<?php

declare(strict_types=1);

namespace SovereignStack\Core\Config\Exception;

use SovereignStack\Core\Toml\TomlDiagnostic;

class ConfigurationFileException extends \RuntimeException
{
    public function __construct(private TomlDiagnostic $diagnostic)
    {
        parent::__construct($diagnostic->message());
    }

    public function diagnostic(): TomlDiagnostic
    {
        return $this->diagnostic;
    }
}
