# Decision Register

> **Status:** Living register.
> **Authoritative for:** what is confirmed, proposed or open; documentation contradictions awaiting a decision.
> **See also:** every other document; adr/. Index: `docs/README.md`.

## Confirmed by owner
- Brand KOI Cosmetics; internal custom web ERP.
- Existing custom website; website payment COD; wholesale pharmacies cash.
- Goods physically at suppliers; 1–2 users.
- Laravel, MySQL, Modular Monolith, MVC; Claude-assisted development.
- No Livewire; Arabic-only interface, RTL, Almarai.
- Prototype only representative pages, not all pages.

## Proposed defaults (not owner approvals)
Blade SSR, Tailwind, Alpine/vanilla JS, no SPA; native provider registration without custom module manifest; bigint IDs; English code identifiers; EGP; UTC storage/Cairo display; Western digits; two roles; moving weighted average, FEFO, explicit double-entry ledger; manual courier operations in MVP; period closing; local private storage with backups. Confirm as needed before implementation.

## Open decisions / production gates
| Topic | Question or evidence needed | Default handling until resolved |
|---|---|---|
| Ownership | When does KOI acquire title/control? Is supplier stock segregated? | Separate offers and owned stock; do not recognize unsupported assets |
| Fulfillment | Who picks, packs and dispatches? Multiple suppliers per order? | Allow split allocations; no automatic sourcing promises |
| Supplier terms | Cash/credit/advance and invoice timing? | Support independent invoice, receipt and payment |
| Accounting | Accountant approval of clearing, cost pools, late costs, tax, prepayments, capitalization, refunds and periods | Management examples only; block production posting until policy confirmed |
| Tax | Actual registration, applicable taxes and statutory invoices/receipts? | No assumed rate; legal/accountant review before launch |
| Website | Current stack, API, SKU mapping, event contract, price and stock ownership? | Proposed contract; no live connection assumed |
| Courier | Actual statements, fee timing, partial remittances and refund process? | Manual reconciliation and discrepancy review |
| Opening data | Existing invoices, owned quantity/value, debts and cash? | Verified opening balances, no fabricated records |
| Versions/hosting | PHP/Laravel/MySQL versions, storage, backup/restore and queue setup? | Inspect environment; choose compatible supported versions |
| Permissions | May operations staff see purchase costs or post payments? | Least privilege; owner approves sensitive actions |

## Stated as non-negotiable, awaiting recorded owner confirmation (2026-12-01)
The AI-configuration brief of 2026-12-01 listed the following as non-negotiable project requirements. Some of them appear above only as proposed defaults. The AI instructions (`.ai/guidelines/koi-project.md`) treat them as binding; record the owner's confirmation here and move them to "Confirmed by owner":
- Server-rendered Blade templates; no React, Vue, Angular, Inertia.js or SPA architecture.
- Eloquent ORM; Services and Actions for complex business logic; no unnecessary repositories or abstractions.
- No microservices; no mandatory full DDD or Clean Architecture ceremony.

Tailwind, Alpine.js, moving weighted average, half-up rounding and period closing remain proposed defaults.

## Documentation contradictions awaiting a decision
| ID | Conflict | Handling until decided |
|---|---|---|
| DC-01 | `ACCOUNTING_RULES.md` AR-VAL-01 puts the moving-average pool "across owned saleable and transit locations", while AR-VAL-06 excludes dispatched, cost-fixed transit units from the active pool. It is not stated whether inbound/other transit units stay in the pool. | Follow AR-VAL-06 for dispatched units (protects historical COGS); ask the accountant before implementing valuation (Phase 3). |
| DC-02 | `ACCOUNTING_RULES.md` §3 posts wholesale cost from "Inventory or transit", while BR-INV-07 routes every dispatch through transit. Whether wholesale deliveries pass through a transit location is not stated. | Decide in Phase 4 (wholesale flow); do not assume either path. |
| DC-03 | `PROJECT_CONSTITUTION.md` §9 and ADR 0001 state Blade as part of the decision, while this register lists "Blade SSR" as a proposed default. | Treated as binding per the 2026-12-01 brief (section above); owner to confirm. |
| DC-04 | `TESTING_STRATEGY.md` allows "Pest or PHPUnit"; the installed framework is PHPUnit 12, and the Laravel Boost guidelines are generated for PHPUnit. | Use PHPUnit (installed); adopting Pest would need approval. |

## Resolved during AI-context optimization (2026-12-01)
- The pack's CLAUDE.md said to "always consult" `TESTING_STRATEGY.md` and the roadmap on every task, which conflicts with on-demand loading. Replaced by the task routing table in root `CLAUDE.md`; testing rules load automatically for test files via `.claude/rules/testing.md`.
- Laravel Boost's generic guidance (default `app/Models`, "no new base folders") versus the approved `app/Modules/{Name}` layout: KOI architecture takes precedence (stated in `.ai/guidelines/koi-project.md`).
- The documentation pack moved from `KOI-ERP-Claude-Documentation/KOI-ERP-docs/docs/` to `docs/`, as its README instructed. The pack's agent instructions were merged into root `CLAUDE.md`; the original is kept as `KOI-ERP-Claude-Documentation/KOI-ERP-docs/CLAUDE.pack-original.md`.

## Repository observations (2026-12-01, facts not decisions)
Installed: PHP 8.3.29, Laravel 13.44.1, Laravel Boost 2.10.4, PHPUnit 12.5.45, Pint 1.32.3, Tailwind CSS 4 in `package.json` (skeleton default). The application is still the Laravel skeleton (no `app/Modules` yet). The local app runs on MySQL 8.0.30 (database `koi_erp`, default Laravel tables migrated). Tests run on a separate MySQL database `koi_erp_testing` (utf8mb4_unicode_ci) configured in `phpunit.xml`; `tests/Feature/TestDatabaseConfigurationTest.php` fails if tests point anywhere else. Deviations to fix in Phase 1, not decisions: `APP_LOCALE=en`; `resources/css/app.css` uses Instrument Sans rather than Almarai; `welcome.blade.php` is the English default page. No MySQL-specific package is installed (the driver is built into Laravel).

Record approval/date and update impacted docs. Do not treat proposed defaults as explicit user decisions. The supplied GLOWI documents were references for engineering practices, not KOI product scope. Conflicts intentionally resolved in favor of simple modular MVC, selective soft deletes, Arabic-only UI and explicit financial invariants. No source code or website implementation inspected.
