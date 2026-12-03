# KOI ERP — Claude Code instructions

Internal ERP for KOI Cosmetics. The project overview, approved stack, architectural non-negotiables, financial/inventory invariants and security rules live in **"KOI ERP Project Guidelines"** inside the Boost block below. They are generated from `.ai/guidelines/koi-project.md`: edit that file, never the block, then run `php artisan boost:update`. This section holds Claude-specific workflow and routing only.

## How instructions are organized

| Tier | Source | When it applies |
|---|---|---|
| Always loaded | This file: this section + KOI Project Guidelines + Laravel Boost guidelines | Every session |
| Path-scoped | `.claude/rules/*.md` (architecture, database, accounting, inventory, purchasing, sales, shipping, expenses, frontend, security, api, testing, reporting) | Automatically, when a file matching the rule's `paths` is read or edited |
| On demand | `docs/**` and Boost `search-docs` | Only the sections the current task needs (routing below) |

Precedence: explicit owner decisions in `docs/DECISIONS.md` control scope; `docs/PROJECT_CONSTITUTION.md` controls engineering invariants; KOI rules override generic Laravel/Boost defaults. Proposed defaults are not owner approvals.

## Context loading policy

Before implementing a task:
1. Identify the owning module (`docs/MODULE_DEPENDENCIES.md` ownership table) and every affected module.
2. Identify affected invariants. Money or stock effect → read `.claude/rules/accounting.md` and `.claude/rules/inventory.md` even if the edited files are outside those modules (path matching alone misses cross-module effects).
3. Inspect the relevant existing code and the real schema (Boost `database-schema`) before reading design docs.
4. Load only the documents routed below, and only the relevant sections (`grep -n "^#" docs/<FILE>.md` to find them; rule IDs such as `BR-INV-03`, `AR-LED-02` are greppable).
5. Use Boost `search-docs` for Laravel/framework questions instead of memory.
6. Reuse context already read in this session if still accurate; re-read a doc only if it changed or after context compaction lost the needed detail.

Never read all of `docs/` for a routine task. Never skip a relevant financial, inventory, security or architecture rule to save tokens.

## Documentation routing

| Task | Read |
|---|---|
| Scope, priorities, acceptance IDs | `docs/PRD.md` (row by ID), `docs/DEVELOPMENT_ROADMAP.md` (active phase) |
| Open questions / approvals | `docs/DECISIONS.md` |
| Architecture, new module, cross-module call | `docs/MODULE_ARCHITECTURE.md`, `docs/MODULE_DEPENDENCIES.md`, `docs/adr/` |
| Engineering invariants (any doubt) | `docs/PROJECT_CONSTITUTION.md` (relevant §) |
| Catalog, suppliers | `docs/BUSINESS_RULES.md` §1; `docs/DATABASE_SCHEMA.md` Catalog/Suppliers rows |
| Purchasing, receipts, supplier payments | `docs/BUSINESS_RULES.md` §2; `docs/ACCOUNTING_RULES.md` §3, §4; schema Purchasing rows |
| Inventory, reservations, valuation | `docs/BUSINESS_RULES.md` §3, §8; `docs/ACCOUNTING_RULES.md` §4; schema Inventory rows |
| Sales, orders, returns | `docs/BUSINESS_RULES.md` §4, §5, §3; `docs/ACCOUNTING_RULES.md` §3 |
| Shipping, COD settlement | `docs/BUSINESS_RULES.md` §6; `docs/ACCOUNTING_RULES.md` §3, §6; schema Shipping rows |
| Expenses, treasury, capital | `docs/BUSINESS_RULES.md` §7; `docs/ACCOUNTING_RULES.md` §3, §5 |
| Ledger, posting, periods | `docs/ACCOUNTING_RULES.md` §1–§4; schema Finance rows |
| Reports, dashboard | `docs/ACCOUNTING_RULES.md` §5, §6; `docs/PRD.md` REP-01/02 |
| Migrations, models, indexes | `docs/DATABASE_SCHEMA.md` (owning rows + "Integrity and indexes" + "Migration order") |
| UI, Blade, CSS, layouts, components, translations | `docs/DESIGN.md` — **read before every UI change** (canonical; supersedes `docs/UI_DESIGN_SYSTEM.md`) |
| Website API, webhooks, outbox | `docs/API_SPECIFICATION.md` |
| Auth, permissions, attachments, audit | `docs/PROJECT_CONSTITUTION.md` §8; `docs/PRD.md` Roles |
| Tests, acceptance | `docs/TESTING_STRATEGY.md` (relevant T-IDs) |
| Planning a phase | `docs/DEVELOPMENT_ROADMAP.md`, `docs/PRD.md`, `docs/DECISIONS.md` |

Document ownership and status: `docs/README.md`.

## Development workflow

1. Inspect the repository, installed versions, existing patterns and tests; do not assume scaffolding exists (`app/Modules` is created in Phase 1).
2. Apply the context loading policy above.
3. Propose a focused plan: files, owning module, invariants, migrations, affected modules, tests. Flag unresolved decisions from `docs/DECISIONS.md` that affect correctness **before** implementing.
4. Implement the smallest complete vertical slice of the active roadmap phase. No later-phase features, unrelated edits or new packages without justification and approval.
5. Run relevant tests and `vendor/bin/pint --dirty`; inspect changed files and migration safety.
6. Report changed files, actual test results (and DB driver), assumptions, blockers and doc updates.

If documents conflict: stop the affected implementation, describe the conflict and ask for a decision. Never silently rewrite authoritative docs or promote a proposed default to approved. Record new approvals with date in `docs/DECISIONS.md` and update impacted docs; architecture changes get an ADR.

## Definition of Done

- Validated input and server-side authorization on every entry point.
- Correct, atomic stock and financial effects in one transaction; balanced journals; no duplicates on retry (idempotency + DB constraints).
- Audit records for sensitive mutations; posted records never edited or deleted.
- Arabic-only RTL UI text, Almarai, no English labels; no Livewire/SPA.
- Tests for success, failure, authorization, rollback and duplicates actually run and passing (MySQL for locking/decimal cases, or the gap reported).
- Docs updated for any contract, schema, rule or decision change; limitations stated explicitly.
- Never claim something works unless it was verified.

<laravel-boost-guidelines>
=== .ai/koi-project rules ===

# KOI ERP Project Guidelines

KOI ERP is an internal ERP for KOI Cosmetics (Egypt, EGP, 1–2 staff). It is not a storefront. The existing custom website owns storefront, cart and checkout and sells COD; pharmacies buy wholesale for cash; KOI buys from suppliers for cash and keeps the goods in its single own warehouse (owner decision 2026-12-02). The ERP handles purchasing, owned inventory, fulfillment, shipping, COD reconciliation, expenses, treasury and management accounting.

These KOI rules take precedence over generic Laravel defaults elsewhere in this file (for example default `app/Models` locations or "no new base folders"): the approved module layout is `app/Modules/{Name}` per `docs/MODULE_ARCHITECTURE.md`.

## Approved stack and architecture (non-negotiable)

- Laravel + PHP, MySQL (InnoDB, utf8mb4), one application: Modular Monolith with Modular MVC.
- Eloquent ORM. Thin controllers, Form Requests, Policies; explicit Actions/Services for complex business logic.
- Server-rendered Blade. Arabic-only UI, full RTL (`lang="ar" dir="rtl"`), Almarai font.
- Forbidden: Livewire, React, Vue, Angular, Inertia.js, any SPA, microservices, event sourcing.
- No mandatory full DDD/Clean Architecture layers, no generic or per-model repositories, no empty scaffolding, no speculative packages.
- UI tooling (confirmed 2026-12-01): Tailwind CSS 4 and Alpine.js/vanilla JS, Almarai self-hosted (no font CDN). PHPUnit on MySQL for tests.
- Modules own their writes. Cross-module work goes through public Actions/Services; never write another module's tables or internal models. Shared/Core never depends on feature modules. No circular dependencies.
- Technical identifiers, code and docs are English. Every user-facing string is Arabic: labels, validation, notifications, errors, statuses, emails and printed documents.

## Critical financial invariants

- Double-entry only: every posted journal has at least two lines, each line exactly one positive side, total debit equals total credit.
- Money uses fixed-point decimals (DECIMAL columns, decimal strings/BCMath) with explicit rounding. Never PHP floats. Never trust client-supplied totals, prices or stock: all totals and availability are server-calculated.
- Posted journals, posted transaction lines, stock movements and audit logs are immutable: never edit, delete or soft-delete them. Correct via linked reversal plus replacement.
- Revenue is recognized on delivery/transfer of control, for delivered quantities only. Failed delivery creates no sale.
- COD: courier collection, fee deduction and remittance never create new revenue. Settlement is reconciled against the courier receivable once.
- No duplicate revenue, COGS, expense, fee, settlement allocation or ledger posting. Supplier payments reduce payables, not expenses. Treasury transfers, capital and drawings never touch P&L.
- Unresolved accounting policies (tax, clearing, cost pools, late landed costs, periods) are open decisions: do not invent them.

## Critical inventory invariants

- Supplier-offered availability is not owned stock and never an asset. Only confirmed ownership increases owned inventory.
- Every quantity change writes an immutable stock movement with type, quantity, cost, source, actor, business date and reason.
- No negative owned stock. Stock and financial effects of one operation commit in a single MySQL transaction with consistent row locking and bounded retries. No network calls while holding locks; external effects run after commit.
- COGS uses the historical carrying cost snapshotted at dispatch; saleable returns restore the original cost. Moving weighted average per SKU is the proposed valuation method; FEFO is the physical batch allocation.
- Reservations, releases, receipts, dispatches, deliveries, restocks, settlements and webhook imports are idempotent (operation keys plus database unique constraints).

## Security and audit

- Staff-only session auth, CSRF, server-side Policies on every action and private download. Hidden UI is never authorization.
- No mass assignment from `request->all()`; validated fields only.
- Integrations use separate scoped credentials, signed requests and replay protection.
- Secrets live only in environment config. Never log secrets or unsanitized PII.
- Sensitive mutations are audited (actor, target, action, time, safe before/after, reason). Audit is append-only.
- Never run destructive production commands, migrations or seeders without explicit owner approval.

## Cross-module trigger

Any change with a monetary or stock effect must apply the accounting and inventory rules even when the edited file is outside Finance or Inventory. This covers Purchasing, Sales, Shipping, Expenses, Integration and Reporting code, as well as migrations, jobs, commands and tests.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
