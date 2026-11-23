---
status: accepted
---

# Plain request and response models at the public API boundary

The package's public Actions take plain `final readonly` Request Models (Inputs) and return plain `final readonly` Response Models, never `Spatie\LaravelData\Data` objects or Eloquent models, and they reach storage through Gateway interfaces defined in `Application\Gateways` (Robert C. Martin's Clean Architecture). We chose this although `spatie/laravel-data` is already a dependency because the package has no HTTP layer, so laravel-data's validation never runs on its Inputs (it only validates `Request` payloads), and because the public API must survive the post-v1 move from Eloquent entities to plain domain entities without breaking host applications.

## Considered Options

- **Spatie Data Inputs**: rejected; validation silently skipped outside HTTP requests, and the public API would carry a third-party base class.
- **Return Eloquent models**: rejected; host applications would depend on Eloquent, and replacing the entities later would be a breaking change.
