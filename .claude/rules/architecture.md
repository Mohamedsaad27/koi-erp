---
paths:
  - "app/Modules/**"
  - "app/Shared/**"
  - "app/Providers/**"
  - "bootstrap/providers.php"
  - "routes/**"
---

# Architecture rules

Detail: `docs/MODULE_ARCHITECTURE.md`, `docs/MODULE_DEPENDENCIES.md`, `docs/adr/`.

- Module layout is `app/Modules/{Name}/` with only the subdirectories actually needed (Controllers, Requests, Models, Actions, Services, Queries, Enums, Policies, Database/Migrations, Resources/Views, Resources/Lang/ar, Routes, Providers). Do not create empty folders.
- Register each module through one native Laravel service provider listed explicitly (routes, migrations, views, translations, policies). No custom module scanner, `module.json` or `make:module` unless an ADR approves it.
- Request flow: route + middleware → Form Request + Policy → thin controller → public Action/Service → owned Eloquent models/Query classes.
- Actions own workflow and the transaction boundary. Services hold reusable calculations. Models hold casts, relationships and simple scopes. Views only render prepared data.
- Never put business rules in controllers, Blade views, model observers or generic listeners.
- The orchestrating Action owns the single DB transaction; participating module actions share the connection and never commit independently.
- Allowed dependency direction is defined in `docs/MODULE_DEPENDENCIES.md` ("Directed calls"). A new cross-module dependency requires updating that file and keeping the graph acyclic (Shipping → Sales is allowed; Sales → Shipping is not).
- Domain events only for non-critical post-commit effects; reliable external delivery uses the outbox.
- Namespace views and translations by module (`purchasing::invoices.index`); prefix route names by module.
- Architecture changes need a new ADR in `docs/adr/` and must update every affected document.
