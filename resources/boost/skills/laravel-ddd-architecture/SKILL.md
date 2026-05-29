---
name: laravel-ddd-architecture
description: "Use this skill when designing, creating, reviewing, or refactoring Laravel applications with Domain-Driven Design. Covers modular monolith architecture, pure PHP Domain layers, Application actions/use cases, DTOs, flexible package integration, repositories, Eloquent infrastructure adapters, module service providers, Laravel presentation boundaries, advanced DDD patterns, and Pest architecture tests for layer dependency rules."
license: MIT
metadata:
  author: yunkeweb
---

# Laravel DDD Architecture

Use this skill for Laravel modular monolith DDD work. Pair it with `laravel-best-practices` for Laravel implementation details and `pest-testing` when creating or changing tests.

## Progressive References

Keep this file as the entrypoint. Load references only when the task needs them:

- `references/implementation-patterns.md`: concrete examples for providers, repository bindings, transactions, DTOs, actions, controllers, and HTTP entry points.
- `references/advanced-patterns.md`: boundaries for Command Bus, CQRS, Event Sourcing, and when to keep simple Application Actions.

When adding future guidance, keep high-level decisions here and move examples, templates, package-specific flows, or long checklists into `references/`.

## Dependency Policy

DDD protects boundaries; it does not forbid dependencies. When a mature Laravel or PHP package solves the problem well, prefer integrating it over rebuilding the same capability.

- Put package-specific code in Infrastructure or Presentation adapters, not in Domain.
- Keep Application code depending on module contracts or stable DTOs when the package is an implementation detail.
- If a package is the public interface of an outer layer, such as a Form Request, API Resource, or Data object, keep it out of Domain and document the boundary.
- Before adding a dependency, state what package is being added, why it fits, and what tradeoff it introduces.
- Common examples: Sanctum or Passport for API tokens, Fortify for headless auth flows, `spatie/laravel-data` for rich DTOs, `spatie/laravel-permission` for standard roles and permissions.

## Default Architecture

Use `src/` for business code. The default Composer namespace is:

```json
"Src\\": "src/"
```

Organize each bounded context or business capability as a module:

```text
src/
  Shared/
    Domain/
    Application/
    Infrastructure/
  Billing/
    Domain/
    Application/
    Infrastructure/
    Presentation/
```

Use `Src\Shared` only for stable cross-module concepts such as base value objects, domain exceptions, clocks, IDs, money, common contracts, and cross-cutting abstractions.

## Layer Responsibilities

### Domain

Pure PHP business rules. No Laravel, Eloquent, HTTP, queues, cache, database, facades, jobs, notifications, external SDKs, Application, Infrastructure, Presentation, or `App` dependencies.

Typical contents: `Models`, `ValueObjects`, `Events`, `Contracts`, `Services`, `Exceptions`.

Rules:

- Entities, aggregates, value objects, domain events, domain services, and repository interfaces live here.
- Domain events are plain PHP objects.
- Repository contracts describe business persistence needs, not database queries.
- Throw domain-specific exceptions for business rule violations.
- Prefer immutable value objects and explicit return types.

### Application

Use-case orchestration between entry points and Domain.

Typical contents: `Actions`, `Data`, `Queries`, `Events`.

Rules:

- One Action represents one use case.
- Actions receive DTOs or explicit scalar parameters, not raw `Request` objects.
- Actions call Domain models, Domain services, and Domain contracts.
- Transaction boundaries belong to the use case; express them through an injected transaction contract, with Laravel `DB` kept in Infrastructure.
- Avoid direct Eloquent usage; depend on Domain contracts instead.

### Infrastructure

Adapters for Laravel, databases, queues, cache, packages, filesystems, and external services.

Typical contents: `Persistence/Eloquent/Models`, `Persistence/Eloquent/Repositories`, `Providers`, `ExternalServices`, `Jobs`, `Listeners`.

Rules:

- Eloquent models and repository implementations live here.
- Implement Domain contracts here and bind them in a module service provider.
- Translate between Eloquent records and domain objects deliberately.
- Keep package integrations and database-specific query optimization here unless the project already has a stronger convention.

### Presentation

Delivery mechanisms such as HTTP APIs, web controllers, console commands, Form Requests, and Resources.

Rules:

- Controllers are thin: validate, authorize, map input to DTO, call an Application Action, map output to response.
- Use Form Requests for validation and authorization.
- Use API Resources for API response transformation when building APIs.
- Do not put business rules in controllers, requests, resources, routes, or Blade views.

## Dependency Rules

Allowed direction:

```text
Presentation -> Application -> Domain
Infrastructure -> Domain
Infrastructure -> Application only for adapters that execute application use cases
```

Forbidden:

- `Domain -> Application`
- `Domain -> Infrastructure`
- `Domain -> Presentation`
- `Domain -> App`
- `Domain -> Illuminate`
- `Application -> Presentation`
- `Application -> Eloquent models` unless a project explicitly chooses a lightweight non-DDD shortcut

Preferred HTTP flow:

```text
Route -> Controller -> FormRequest -> DTO -> Action -> Domain -> Repository Contract -> Eloquent Repository
```

## Laravel Integration Defaults

- Interface bindings live in the module's Infrastructure provider.
- Register module providers in `bootstrap/providers.php` by default.
- Do not use Laravel container attributes such as `Illuminate\Container\Attributes\Bind` on Domain contracts.
- Prefer `bind()` for stateless adapters, `singleton()` for expensive clients or shared connections, and `scoped()` for request/job-lifetime state.
- DTOs are Application-layer objects. Use pure PHP DTOs by default; use `spatie/laravel-data` when hydration, validation, nested objects, collections, mapping, API transformation, or TypeScript generation are useful.
- Choose one validation owner per endpoint: Form Request or Data object. Do not duplicate rules unless transport and use-case validation are intentionally separate.

Read `references/implementation-patterns.md` when implementing concrete files.

## Testing Strategy

- Domain tests are pure unit tests and should not boot Laravel.
- Application tests verify use cases with fake repositories and fake transaction managers, or focused database integration.
- Infrastructure tests verify Eloquent mapping, repository behavior, queries, package integrations, and external adapters.
- Presentation tests are Laravel feature tests for validation, authorization, status codes, and response shape.
- Add Pest architecture tests: Domain uses strict types, Domain does not use outer layers or framework namespaces, and Application does not use HTTP or Presentation. Keep exceptions explicit and rare.

## Advanced Patterns

Use simple Application Actions until complexity proves otherwise. Read `references/advanced-patterns.md` before introducing Command Bus, CQRS, or Event Sourcing.

These patterns may be module-specific. Do not force the whole application to adopt them because one bounded context needs them.

## Creation Workflow

1. Name the bounded context using a business capability, not a technical concern.
2. Create the four layer directories only as needed.
3. Start with the use case Action and input DTO.
4. Model domain rules in pure PHP.
5. Define Domain contracts for persistence or external capabilities.
6. Implement adapters in Infrastructure.
7. Add a module service provider for repository, transaction, package, and external service bindings.
8. Add Presentation entry points last.
9. Add focused tests and architecture boundary coverage.

## Practical Defaults

- Prefer explicit, descriptive class names over generic `Service` names.
- Avoid anemic domain objects for complex business rules; put invariants close to the model or value object that owns them.
- For simple CRUD modules, keep the structure lighter but do not break Domain purity.
- Do not introduce CQRS, event sourcing, command buses, or custom replacements for mature packages by default.
- Follow existing project conventions first when they are already established.
