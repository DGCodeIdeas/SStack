# Core

Independent local workspace for the SovereignStack Core tier.

This repository has no remote and no inherited implementation history.

## Namespace layout

- `SovereignStack/Core/` is the PSR-4 root for `SovereignStack\Core\`.
- `Tests/` is the development PSR-4 root for `SovereignStack\Core\Tests\`.
- `DECISIONS/` contains non-approved decision proposals.

## Current implementation slice

The slice contains native source-coordinate, resource-limit, diagnostic, temporal, integer, lexer, parser, semantic, and structural foundations. The public parser shape is proposed rather than frozen. Float conversion and official conformance remain pending their decisions.

## Verification

After installing the development tools, run:

```text
vendor/bin/phpunit
vendor/bin/phpstan analyse
```

The project configuration requests PHPStan `max` with `bleedingEdge`.
