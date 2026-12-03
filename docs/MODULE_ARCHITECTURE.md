# Module Architecture — Modular MVC

> **Status:** Architecture confirmed in principle (ADR 0001); layout and registration details proposed.
> **Authoritative for:** module layout, layer responsibilities, registration, cross-module boundaries, conventions.
> **See also:** MODULE_DEPENDENCIES.md, adr/0001-modular-mvc.md, PROJECT_CONSTITUTION.md §2. Index: `docs/README.md`.

## 1. Layout
Use `app/Modules/{Name}` with only needed directories. Proposed provider registration: explicit native Laravel provider list compatible with installed version; no custom scanner or make:module command unless deliberately implemented and tested. No module.json required in MVP. Shared framework configuration, base layouts and assets stay conventional.

```text
app/Modules/Purchasing/
  Controllers/
  Requests/
  Models/
  Actions/
  Services/
  DTOs/
  Enums/
  Exceptions/
  Policies/
  Queries/
  Events/
  Jobs/
  Database/Migrations/
  Database/Factories/
  Database/Seeders/
  Resources/Views/
  Resources/Lang/ar/
  Routes/web.php
  Routes/api.php
  Providers/PurchasingServiceProvider.php
app/Shared/
resources/views/layouts/
resources/views/components/
resources/css/
resources/js/
tests/Feature/
tests/Unit/
```

## 2. Responsibility and direction
HTTP route/middleware → Form Request + Policy → thin Controller → public Action/Service → owned Eloquent models / query classes → MySQL. Controllers may use simple read queries for CRUD; complex queries belong in Queries. Actions own workflow and transaction boundaries; services hold reusable cohesive calculations. Models hold casts, relationships, scopes. Views render prepared data; JavaScript only UX. API Resources shape external JSON. Exceptions are named and handled centrally. DTOs when multi-field boundaries warrant them; no mandatory repository, entity, interface or DTO per CRUD.

## 3. Module registration
Provider registers owned routes, migrations, views, translations, policies and bindings once. Route names prefixed by module; web routes under staff auth and CSRF; API under separate integration auth. Namespace views/translations, e.g. `purchasing::invoices.index`. Use installed Laravel conventions and verify route:list, migrations, view rendering and test discovery. Avoid relying on commands/macros from GLOWI that are absent here.

## 4. Cross-module boundaries
Each module exposes narrow public actions/services or read contracts. No direct writes to another module's tables or internal models. One orchestration action owns the transaction, participating actions share connection and do not independently commit. Cross-module read projections allowed for reporting; never use them to mutate records. Foreign keys across modules permitted and documented. Shared must never depend on modules. No circular service dependencies. Use events only for non-critical post-commit effects; use durable outbox for reliable external delivery.

## 5. Naming and conventions
PascalCase classes, snake_case tables/columns, plural tables, singular models, descriptive action verbs. Proposed bigint unsigned auto-increment internal keys; external IDs scoped and unique. No binary UUID macro or bilingual columns by default. Prefer explicit statuses as backed enums and validated transitions. Use Laravel Pint and one chosen test framework. Migrations owned by module; cross-module migration ordering must be verified on fresh install. Use Arabic translations for visible output, English source identifiers.

## 6. New feature checklist
Identify owner and invariants; inspect existing code; design schema/constraints; implement action and reads; add request/policy/controller/routes; render reusable Blade views; test success, failures, authorization and atomicity; update docs; verify no N+1, no unsafe migration, no duplicate side effects. For simple CRUD do not add empty layers. For complex financial flows keep explicit action and test all participating module effects.

## 7. Example workflow
`Purchasing/Actions/RecordCashPurchase.php` validates the cash purchase, computes totals server-side, saves the invoice and lines, invokes the Inventory public `ReceiveOwnedStock` action per line (locks balances and cost pools, writes movements), invokes the Finance `PostJournal` action (inventory debit, treasury credit), records audit and commits. Failure rolls all effects back. Notifications or website sync occur after commit. The invoice-before-ownership treatment in ACCOUNTING_RULES.md does not arise while purchases are cash-and-carry (owner decision 2026-12-02).
