# Advanced Patterns

Load this reference before introducing Command Bus, CQRS, or Event Sourcing. These are upgrades for specific complexity, not defaults.

## Command Bus

Introduce when:

- Many entry points trigger the same commands.
- Transactions, authorization, idempotency, auditing, retries, or command middleware need uniform governance.
- The team needs all write operations to pass through a consistent execution pipeline.

Avoid when:

- Controller or job calling a single Application Action is already clear.
- The bus only adds ceremony and no shared behavior.

Boundary: default to Application Actions. Add Command Bus only when command dispatch and middleware need central governance.

## CQRS

Introduce when:

- Read models and write models diverge.
- Queries, reporting, search, or dashboards start polluting aggregates.
- Read and write performance needs differ.
- Writes must update dedicated projections or denormalized views.

Avoid when:

- Eloquent scopes, query objects, or read repositories solve the query cleanly.
- Read and write models are nearly identical.

Boundary: split Command and Query sides only when read-side needs begin to damage the write-side domain model.

## Event Sourcing

Introduce when:

- Event history is the business source of truth.
- The system must explain, replay, or rebuild state from facts.
- Audit, compliance, accounting, inventory movement, approvals, or state transitions require first-class historical facts.

Avoid when:

- Normal current-state persistence plus audit logs is enough.
- The team cannot accept projection delay, replay complexity, or event schema evolution costs.

Boundary: use Event Sourcing only when history is not just metadata but the model of record.

## Scope

Advanced patterns may be module-specific. Do not force the whole application to adopt one because a single bounded context needs it.
