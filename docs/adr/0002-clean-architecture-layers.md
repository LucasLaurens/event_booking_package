---
status: accepted
---

# Clean Architecture layers

The package follows Robert C. Martin's Clean Architecture so its business rules stay testable without a database and its public API survives changes of framework details. Dependencies point inward only: the **Domain** (entities, value objects, states as enums, domain events, exceptions, actors) uses nothing outside itself, not even Laravel or Carbon; the **Application** (actions behind interfaces, plain request and response models, gateway and transaction ports) uses only the Domain; the **Infrastructure** (Eloquent models, data mappers, gateways, policies, the sweep command, configuration) and **Http** (resources) implement the ports at the edge. Architecture tests in `tests/Arch` enforce these rules.

## Consequences

- Eloquent models are an Infrastructure detail reached through data mappers; hosts may still query them and replace them by extension through configuration.
- Every action is told who acts, runs atomically through a transaction port and announces what happened after commit.
- This ADR replaces the former `CLEAN_ARCHITECTURE.md` analysis, whose plan has been carried out.
