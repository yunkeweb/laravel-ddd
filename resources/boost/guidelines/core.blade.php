# Laravel DDD

Use this package's DDD architecture when creating or refactoring Laravel business code.

## Architecture

- Use `src/` for business modules with the `Src\` namespace.
- Organize modules by bounded context or business capability.
- Default module layers are `Domain`, `Application`, `Infrastructure`, and `Presentation`.
- Keep `Domain` pure PHP: no Laravel, Eloquent, HTTP, queues, cache, database, facades, jobs, notifications, external SDKs, `App`, or outer layers.
- Use `Application` for use-case Actions and DTOs.
- Use `Infrastructure` for Eloquent models, repositories, providers, package integrations, queues, cache, and external services.
- Use `Presentation` for controllers, Form Requests, API Resources, routes, and console entry points.

## Dependencies

DDD protects boundaries; it does not forbid dependencies. Prefer mature Laravel or PHP packages over rebuilding solved infrastructure.

- Put package-specific code in Infrastructure or Presentation.
- Keep Domain package-free.
- Keep Application depending on module contracts when a package is an implementation detail.
- If a package is the public interface of an outer layer, such as a Form Request, API Resource, or Data object, keep it out of Domain and document the boundary.

## Implementation

- Bind Domain contracts to Infrastructure implementations in module service providers.
- Register module service providers in `bootstrap/providers.php`.
- Do not use Laravel container attributes on Domain contracts.
- Use Form Requests or Data objects as the validation owner for an endpoint, not both by default.
- Add Pest architecture tests for Domain purity and layer direction.

For detailed examples, use the `laravel-ddd-architecture` skill installed by Laravel Boost.
