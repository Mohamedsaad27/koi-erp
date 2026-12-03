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
