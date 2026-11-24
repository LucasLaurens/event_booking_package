# Contributing

Thank you for helping. Issues and pull requests are welcome.

## Setup

```bash
composer install
composer test       # Pest
composer analyse    # Pint, Rector, PHPStan, then the tests
```

## How changes are made

- **Test first.** Write the failing test at a public boundary (an action, a policy, a command), watch it fail, then write the least code that makes it pass. A test that has never failed proves nothing.
- **Tests read in three parts**: `// Arrange`, `// Act`, `// Assert`. Generate data with `fake()`; keep literals for the values the test is about.
- **No mocking library.** Use the real implementation or a concrete in-memory one.
- **Respect the layers** (see [ADR 0002](docs/adr/0002-clean-architecture-layers.md)): the Domain uses nothing outside itself, the Application only the Domain. The architecture tests in `tests/Arch` enforce it.
- **Classes are `final`, and `final readonly` everywhere except entities, whose state changes over their life, and Eloquent records.** Extension points (the policies, the resources, the records) are neither final nor readonly, so a host subclass is free; their properties stay `readonly`. Opening a class later is not a breaking change, closing one is. Architecture tests enforce both lists.
- **Methods start with a verb** (`findPendingBookingIds`, not `pendingBookingIds`); predicates start with `is`, `has` or `can`.
- **No magic values**: name them with an enum or a constant.
- **Update the docs in the same commit** as the code they describe. A test fails when an action, a domain event or an exception is missing from `docs/`.

## Commits and pull requests

- Conventional commit messages: `feat:`, `fix:`, `refactor:`, `docs:`, `test:`, `chore:`, `ci:`.
- One topic per pull request; fill in the checklist of the template.
- The CI must be green on the whole PHP and Laravel matrix.

## Versioning

Semantic Versioning applies to the public surface: actions and their interfaces, request and response models, resources, domain events, exceptions and configuration keys. Anything marked `@internal` may change in a minor release. Deprecations are announced in a minor release and removed in the next major.
