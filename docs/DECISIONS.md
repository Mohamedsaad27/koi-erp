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

### Phase 1 decisions (confirmed 2026-12-01, Phase 1 planning session)
- Tailwind CSS 4 and Alpine.js (via npm) for the UI; Almarai self-hosted from `resources/fonts/almarai` (OFL), no font CDN.
- Two roles stored as a `role` enum column on `users` (`owner`, `operations`) with Policies/Gates; no permissions package. Only active owners manage users.
- Staff authentication is hand-written on Laravel's built-in `Auth`: email login, no "remember me", no public registration, no self-service/email password reset, no 2FA in Phase 1 (revisit before launch). First owner is created with `php artisan koi:create-owner`; no seeded accounts.
- Security settings: 120-minute idle session; passwords at least 10 characters and not found in known breaches; 5 failed logins per email+IP then a 5-minute lockout; deactivated users are logged out on their next request and their database sessions are deleted.
- Timestamps stored in UTC and displayed in Africa/Cairo (`config('app.display_timezone')`).
- Audit trail is a custom append-only `audit_logs` table with the Shared `RecordAudit` action; no audit package.
- Laravel framework strings are translated by hand in `lang/ar`; no translation package.
- Tests run with PHPUnit on MySQL (`koi_erp_testing`); CI on GitHub Actions runs Pint, PHPUnit on MySQL 8 and the asset build.
- Git: the developer reviews, commits and pushes all changes; the AI agent does not commit or push.

### Phase 2 decisions (confirmed 2026-12-01, Phase 2 planning session)
- Phase 2 is delivered in two reviewed slices: **2A Finance foundations**, then **2B master data** (Catalog, Suppliers, Customers, stock locations).
- Only the journal posting **mechanism** is built (balanced double entry, idempotent source+purpose+version, immutable posted entries, linked reversal). No business posting events until the accountant approves the open Accounting/Tax items.
- The chart of accounts in `ACCOUNTING_RULES.md` §2 is seeded with Arabic names, marked proposed, without tax accounts. Account code and type are fixed; only the Arabic name is editable.
- Accounting periods are deferred to Phase 6.
- Decimal arithmetic uses the `brick/math` package (approved dependency, now a direct requirement). Half-up rounding stays a **proposed** default, configurable in `config/koi.php` (`koi.money.rounding`).
- Product model: product → variants; a single-size product gets a default variant automatically.
- Master data is archive-only (active/archived); no deletes, no soft deletes.
- Operations staff manage products, suppliers, customers and locations. Owner-only: chart of accounts, journals, treasury accounts, supplier `quoted_cost` and price history.
- UI scope: master-data list/search/create/edit/archive; chart of accounts and journals read-only (chart names renamable by the owner); treasury accounts owner CRUD; no manual journal entry (Phase 8).
- Categories are at most two levels deep.
- Supplier stock locations are created manually; transit and returns system locations are seeded. No automatic location per supplier while ownership is open.
- Variant retail/wholesale prices are final list prices; no tax field until the tax decision.
- Customer phone is normalized to Egyptian `01XXXXXXXXX` and unique in the database when present.
- Variant barcode is optional and unique when present.
- Batch/expiry tracking flags are deferred to Phase 3.
- Variant SKU is auto-generated (`KOI-000001`, continuous) and never changes; website SKU mapping is a Phase 7 table.
- Document numbers are yearly gap-free sequences (e.g. `JE-2026-000001`) from a shared counters table locked inside the business transaction.
- Treasury (financial) accounts are built in 2A with owner management; payments come in Phase 3.
- Supplier offers (`supplier_products`, unique supplier+variant) and `supplier_price_history` are in 2B; offered quantity is never owned stock.

Design details recorded with the 2A implementation (2026-12-01):
- 1100 Cash, 1200 Bank and 1300 Wallet are seeded as **non-posting headers**. Each treasury account creates its own postable child account (e.g. 1101, 1201, 1301; up to 99 per header). This deviates from the flat seed list in `ACCOUNTING_RULES.md` §2 and satisfies `financial_accounts.chart_account_id unique`.
- Journal numbers use the business-date year. A reversal is posted with source `journal_entry`/original id and purpose `reversal`; each journal can be reversed once, and a reversal is never reversed (post a replacement instead).
- Repeating a posting with the same source+purpose+version and identical lines returns the original entry; different lines are rejected as a conflict.

Design details recorded with the 2B implementation (2026-12-01):
- Every master-data record (brand, category, product, variant, supplier, supplier offer, customer, stock location) has an active/archived status and an audited archive/restore action; no delete routes. Archived brands, categories, suppliers and variants are hidden from pickers but stay on existing records.
- Product list shows one row per SKU. Creating a product always creates its first variant; the variant name is optional (empty for single-size products).
- Supplier offers are chosen by KOI SKU. A quoted cost from a non-owner is ignored by the form and refused by the action; the audit trail records only that the cost changed, never the amount.
- Stock locations: staff create only "supplier" and "internal" locations; transit and returns are seeded system locations that cannot be archived. Location type and supplier are fixed after creation.
- Customer audit records whether a phone exists, not the number (personal data).

## Proposed defaults (not owner approvals)
Blade SSR, no SPA (treated as binding; see "Stated as non-negotiable" below); native provider registration without custom module manifest; bigint IDs; English code identifiers; EGP; Western digits; moving weighted average, FEFO, explicit double-entry ledger; manual courier operations in MVP; period closing; local private storage with backups. Confirm as needed before implementation.

Confirmed on 2026-12-01 and moved to "Phase 1 decisions" above: Tailwind, Alpine/vanilla JS, UTC storage/Cairo display, two roles.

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

Moving weighted average, half-up rounding and period closing remain proposed defaults. Tailwind and Alpine.js were confirmed on 2026-12-01 (Phase 1 decisions).

## Documentation contradictions awaiting a decision
| ID | Conflict | Handling until decided |
|---|---|---|
| DC-01 | `ACCOUNTING_RULES.md` AR-VAL-01 puts the moving-average pool "across owned saleable and transit locations", while AR-VAL-06 excludes dispatched, cost-fixed transit units from the active pool. It is not stated whether inbound/other transit units stay in the pool. | Follow AR-VAL-06 for dispatched units (protects historical COGS); ask the accountant before implementing valuation (Phase 3). |
| DC-02 | `ACCOUNTING_RULES.md` §3 posts wholesale cost from "Inventory or transit", while BR-INV-07 routes every dispatch through transit. Whether wholesale deliveries pass through a transit location is not stated. | Decide in Phase 4 (wholesale flow); do not assume either path. |
| DC-03 | `PROJECT_CONSTITUTION.md` §9 and ADR 0001 state Blade as part of the decision, while this register lists "Blade SSR" as a proposed default. | Treated as binding per the 2026-12-01 brief (section above); owner to confirm. |

## Resolved during AI-context optimization (2026-12-01)
- DC-04: `TESTING_STRATEGY.md` allowed "Pest or PHPUnit". Resolved on 2026-12-01 (Phase 1 decisions): PHPUnit 12 on MySQL; adopting Pest would need approval.
- The pack's CLAUDE.md said to "always consult" `TESTING_STRATEGY.md` and the roadmap on every task, which conflicts with on-demand loading. Replaced by the task routing table in root `CLAUDE.md`; testing rules load automatically for test files via `.claude/rules/testing.md`.
- Laravel Boost's generic guidance (default `app/Models`, "no new base folders") versus the approved `app/Modules/{Name}` layout: KOI architecture takes precedence (stated in `.ai/guidelines/koi-project.md`).
- The documentation pack moved from `KOI-ERP-Claude-Documentation/KOI-ERP-docs/docs/` to `docs/`, as its README instructed. The pack's agent instructions were merged into root `CLAUDE.md`; the original is kept as `KOI-ERP-Claude-Documentation/KOI-ERP-docs/CLAUDE.pack-original.md`.

## Repository observations (2026-12-01, facts not decisions)
Installed: PHP 8.3.29, Laravel 13.44.1, Laravel Boost 2.10.4, PHPUnit 12.5.45, Pint 1.32.3, Tailwind CSS 4, Alpine.js 3. Phase 1 foundation committed (`app/Modules/Access`, `app/Shared`, Arabic shell). Phase 2A Finance foundations and Phase 2B master data implemented (uncommitted, awaiting developer review): `app/Modules/Finance`, `app/Modules/Catalog`, `app/Modules/Suppliers`, `app/Modules/Customers`, `app/Modules/Inventory` (stock locations only), `app/Shared/Money/Decimal.php`, `app/Shared/Numbering/NextNumber.php`; `brick/math` 1.0 is a direct dependency. The local app runs on MySQL 8.0.30 (database `koi_erp`); `.env` stores timestamps in UTC with `APP_DISPLAY_TIMEZONE=Africa/Cairo`. The Phase 1 migrations have been run on the development database; the Phase 2A migrations and chart-of-accounts seeder were run on 2026-12-01 with owner approval; the Phase 2B migrations and system-locations seeder have not. Demo data for manual testing lives in `database/seeders/DemoDataSeeder.php` (invented names, prices and 0100000xxxx-range phones; created through the module actions as the first active owner; refused in production; never called by `DatabaseSeeder`; run with `php artisan db:seed --class=DemoDataSeeder`). Tests run on a separate MySQL database `koi_erp_testing` (utf8mb4_unicode_ci) configured in `phpunit.xml`; `tests/Feature/TestDatabaseConfigurationTest.php` fails if tests point anywhere else. The earlier deviations (`APP_LOCALE=en`, Instrument Sans, the English welcome page) were fixed in Phase 1. No MySQL-specific package is installed (the driver is built into Laravel).

Record approval/date and update impacted docs. Do not treat proposed defaults as explicit user decisions. The supplied GLOWI documents were references for engineering practices, not KOI product scope. Conflicts intentionally resolved in favor of simple modular MVC, selective soft deletes, Arabic-only UI and explicit financial invariants. No source code or website implementation inspected.
