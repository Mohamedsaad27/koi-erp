# Decision Register

> **Status:** Living register.
> **Authoritative for:** what is confirmed, proposed or open; documentation contradictions awaiting a decision.
> **See also:** every other document; adr/. Index: `docs/README.md`.

## Confirmed by owner
- Brand KOI Cosmetics; internal custom web ERP.
- Existing custom website; website payment COD; wholesale pharmacies cash.
- ~~Goods physically at suppliers~~ (superseded 2026-12-02: goods are bought and kept in KOI's single own warehouse; see Phase 3 decisions); 1–2 users.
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
- Only the journal posting **mechanism** is built (balanced double entry, idempotent source+purpose+version, immutable posted entries, linked reversal). No business posting events until the accountant approves the open Accounting/Tax items (lifted for cash purchases by the owner on 2026-12-02; see Phase 3 decisions).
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

### Phase 3 decisions (confirmed by owner 2026-12-02, Phase 3 decision session)
Owner's operating model: go to the supplier, take the invoice, pay it in cash, then keep the goods in KOI's own warehouse or sell them straight on to pharmacies. Keep it simple.
- **Purchase flow:** one cash purchase invoice. Invoice, receipt of goods and full payment happen together in one operation. No purchase orders, no partial receipts, no credit terms, no supplier advances, no supplier payables balance.
- **Ownership:** KOI owns the goods when the supplier invoice is paid and the goods are received. Goods do not stay at the supplier.
- **Locations:** one KOI warehouse (an "internal" stock location). Supplier stock locations are not used for owned stock.
- **Direct sale to pharmacies:** goods sold right after purchase still go through stock (purchase into the warehouse, then sale), so cost of goods sold stays correct.
- **Transport and other purchase costs:** recorded as a separate expense, not added to item cost (no landed-cost allocation).
  - *Shipping cost on the purchase invoice (confirmed 2026-12-04):* each cash purchase invoice may carry an optional shipping cost (blank = 0). It is a separate expense on a new account **6130 Purchase shipping** (مصروفات شحن المشتريات), paid in cash with the invoice from the same treasury account, in the same journal: Dr 1500 goods total, Dr 6130 shipping, Cr treasury goods + shipping. Item cost and the weighted average are unchanged. Cancelling the invoice reverses the shipping with it.
- **Batch/expiry tracking:** not now; may be added later.
- **Tax:** no tax on supplier invoices and KOI is not tax-registered; the invoice total is the cost. Revisit before launch if this changes.
- **Permissions:** operations staff may see purchase costs and enter cash purchase invoices.
- Duplicate protection stays: the supplier invoice reference is unique per supplier.

- **Journal posting (confirmed 2026-12-02):** a cash purchase posts its journal entry at once, in the same transaction as the stock movement: debit Owned inventory 1500, credit the chosen treasury account (its postable child account). This lifts the Phase 2 rule "no business posting events until the accountant approves" for cash purchases. Posting events of later phases (sales, expenses) are decided when those phases are planned. Accountant review before launch stays on the launch checklist; any correction is made by linked reversal plus replacement.
- Moving weighted average and half-up rounding remain proposed defaults.

Phase 3 plan approvals (confirmed by owner 2026-12-02, Phase 3 planning session):
- Phase 3 is delivered in two slices: **3A inventory ledger** (batches, balances, cost pools, stock movements, `ReceiveOwnedStock`), then **3B cash purchase invoice** (`RecordCashPurchase`, cancellation, screens).
- **Discount:** optional discount per invoice line (an amount for the whole line). The line net (quantity × unit price − discount) is the cost entering stock. No whole-invoice discount for now.
- **Correction:** posted purchase invoices are never edited. The owner (only) may cancel an invoice: stock quantity and value of that invoice are removed and the journal is reversed, then a correct invoice is entered. Cancellation is allowed only while no outflow (sale, transfer out, write-off) of any of its variants exists after the invoice and the warehouse still holds the invoice quantities. Correcting an invoice whose goods were already sold needs a later decision.
- **Reservations** move from Phase 3 to Phase 4 (they belong to sales orders).
- **Invoice photo/attachment:** later; private attachments are not built yet.
- **Treasury balance:** a cash purchase may exceed the treasury ledger balance for now (no opening balances before Phase 8); revisit with opening balances.
- Quantities are whole units (integers).
- Development database: Phase 3 migrations may be run on `koi_erp` (development only).

### Phase 4 decisions (confirmed by owner 2026-12-03, Phase 4 planning session)
- **Sales posting:** journals are posted automatically, in the same transaction as the stock effect: revenue and cost of goods sold when the goods reach the customer (delivery). This lifts the Phase 2 rule "no business posting events until the accountant approves" for sales, returns and damaged-return write-offs. Accountant review before launch stays on the launch checklist; corrections by linked reversal plus replacement.
- **Wholesale (pharmacies):** one cash sale invoice in one operation: invoice, issue of the goods from the KOI warehouse and cash received into the chosen treasury account together (mirror of the cash purchase). No reservation, no shipment and no transit location for wholesale. This resolves DC-02 for wholesale: cost goes directly from Owned inventory.
- **Website COD orders in Phase 4:** entered manually by staff (website integration stays Phase 7). Flow: enter order → confirm (reserve stock) → hand over to a courier chosen from a simple courier list → delivered or failed. Courier settlement, fees and remittances stay Phase 5.
- **Out of stock at confirmation:** allowed. The order is confirmed as "awaiting purchase" (BR-INV-05) and appears in a needs-purchase list; stock can be reserved for it after a purchase invoice brings the goods in. It cannot be handed to a courier before it is fully reserved.
- **COD delivery is all or nothing:** a shipment is either delivered in full or failed in full (goods come back). Partial refusal after delivery is handled as a return. No partial-delivery quantities in Phase 4.
- **Returns:** a saleable returned item goes back to stock at its original cost (BR-RET-04, AR-VAL-07). A damaged returned item is written off immediately as a loss (Inventory write-offs 5100), with a recorded reason.
- **Permissions:** operations staff and the owner have the same sales permissions: enter, confirm, ship, cancel orders, accept returns, pay refunds and write off damaged returns. Actions stay audited.
- **Tax and printing:** no tax on sales (KOI not tax-registered). The sales document prints as a plain Arabic receipt, not an e-invoice. Revisit with the accountant before launch if registration changes.
- **Correcting a wholesale sale (2026-12-03, slice 4A start):** a recorded wholesale cash sale is never edited. Staff (owner or operations) may cancel it with a reason: its units return to the warehouse at the cost they left at, its journal is reversed (cash out, revenue and COGS undone), and the sale stays in the register as "cancelled"; then the correct sale is entered again. Returns of delivered goods after the fact use the return process (Phase 4C).
- **COD orders, details (2026-12-03, slice 4B start):**
  - *Shipping charge:* a manually entered COD order may carry a shipping charge paid by the customer with the COD total. It is part of the order total and is recognized as Shipping income (4300) at delivery, separate from Website sales (4100).
  - *Failed delivery is two steps:* marking a shipment failed keeps its goods in transit ("returning with the courier"); they re-enter the warehouse, at the cost they left at, only when staff record that they were physically received back (BR-ORD-14).
  - *Reservation is all or nothing per order:* confirming reserves every line in full when all of it is available; otherwise nothing is held and the whole order waits as "awaiting purchase" until it can be reserved in full.
  - *Dispatch posting approved:* handing an order to the courier posts Inventory in transit 1510 / Owned inventory 1500 at the issued cost; delivery then posts COGS 5000 / 1510 at that same cost (AR-VAL-05/06). This resolves DC-01 for outbound transit: dispatched units leave the active averaging pool.
- **COD delivery outcome (2026-12-03, slice 4B-2):**
  - *After goods of a failed delivery are received back* the order is closed with its own status "delivery failed" and no revenue; it is never shipped again. If the customer still wants the goods, staff enter a new order.
  - *A failed shipment may still be delivered* while its goods are with the courier (not yet received back); delivery then recognizes the sale normally. Once the goods are received back, delivery is refused.
- **Returns and refunds (2026-12-03, slice 4C planning):**
  - *One step:* staff record a return when the goods physically reach the warehouse and inspect them in the same step, choosing a condition per line: saleable units go back to stock at their original cost, damaged units are written off (5100) with a reason. Requested, received and inspected facts (dates, actor) are kept on the one return record (satisfies BR-RET-03 for MVP); there are no separate request/approval screens.
  - *Refund timing, both allowed:* when recording a return, staff either pay the refund at once from a chosen treasury account or record it as owed to the customer (Refund liabilities 2300) and pay it later in a separate step. Partial refunds allowed; refunds never exceed what was actually collected less earlier refunds.
  - *COD partial refusal at the door:* recorded as a return with "customer did not pay for these items". Their value reduces the courier receivable (1400) instead of creating a refund owed, so Phase 5 settlement matches what the courier actually collected.
  - *Shipping charge never refunded:* a return refunds goods only; Shipping income (4300) is never reversed by a return.

## Proposed defaults (not owner approvals)
Blade SSR, no SPA (treated as binding; see "Stated as non-negotiable" below); native provider registration without custom module manifest; bigint IDs; English code identifiers; EGP; Western digits; moving weighted average, FEFO, explicit double-entry ledger; manual courier operations in MVP; period closing; local private storage with backups. Confirm as needed before implementation.

Confirmed on 2026-12-01 and moved to "Phase 1 decisions" above: Tailwind, Alpine/vanilla JS, UTC storage/Cairo display, two roles.

## Open decisions / production gates
| Topic | Question or evidence needed | Default handling until resolved |
|---|---|---|
| Ownership | Resolved 2026-12-02: KOI owns goods on paid cash purchase and receipt into its own warehouse (Phase 3 decisions) | — |
| Fulfillment | Who picks, packs and dispatches? Multiple suppliers per order? | Allow split allocations; no automatic sourcing promises |
| Supplier terms | Resolved 2026-12-02: cash only, invoice + receipt + payment together | — |
| Accounting | Accountant approval of clearing, cost pools, late costs, tax, prepayments, capitalization, refunds and periods | Management examples only; block production posting until policy confirmed |
| Tax | Owner 2026-12-02: no tax on supplier invoices, KOI not registered. Sales-side statutory invoices/receipts still to confirm | Legal/accountant review before launch |
| Website | Current stack, API, SKU mapping, event contract, price and stock ownership? | Proposed contract; no live connection assumed |
| Courier | Actual statements, fee timing, partial remittances and refund process? | Manual reconciliation and discrepancy review |
| Opening data | Existing invoices, owned quantity/value, debts and cash? | Verified opening balances, no fabricated records |
| Versions/hosting | PHP/Laravel/MySQL versions, storage, backup/restore and queue setup? | Inspect environment; choose compatible supported versions |
| Permissions | Owner 2026-12-02: operations staff may see purchase costs and enter cash purchases. Other sensitive actions still least privilege | Owner approves sensitive actions |

## Stated as non-negotiable, awaiting recorded owner confirmation (2026-12-01)
The AI-configuration brief of 2026-12-01 listed the following as non-negotiable project requirements. Some of them appear above only as proposed defaults. The AI instructions (`.ai/guidelines/koi-project.md`) treat them as binding; record the owner's confirmation here and move them to "Confirmed by owner":
- Server-rendered Blade templates; no React, Vue, Angular, Inertia.js or SPA architecture.
- Eloquent ORM; Services and Actions for complex business logic; no unnecessary repositories or abstractions.
- No microservices; no mandatory full DDD or Clean Architecture ceremony.

Moving weighted average, half-up rounding and period closing remain proposed defaults. Tailwind and Alpine.js were confirmed on 2026-12-01 (Phase 1 decisions).

## Documentation contradictions awaiting a decision
| ID | Conflict | Handling until decided |
|---|---|---|
| DC-01 | `ACCOUNTING_RULES.md` AR-VAL-01 puts the moving-average pool "across owned saleable and transit locations", while AR-VAL-06 excludes dispatched, cost-fixed transit units from the active pool. It is not stated whether inbound/other transit units stay in the pool. | Follow AR-VAL-06 for dispatched units (protects historical COGS); ask the accountant before implementing valuation (Phase 3). Since 2026-12-02 purchases go straight into the KOI warehouse, so there is no inbound transit; only dispatched outbound transit (AR-VAL-06) remains. |
| DC-02 | `ACCOUNTING_RULES.md` §3 posts wholesale cost from "Inventory or transit", while BR-INV-07 routes every dispatch through transit. Whether wholesale deliveries pass through a transit location is not stated. | Resolved 2026-12-03: wholesale is a one-step cash sale straight from Owned inventory, no transit (Phase 4 decisions). COD dispatch still goes through transit. |
| DC-03 | `PROJECT_CONSTITUTION.md` §9 and ADR 0001 state Blade as part of the decision, while this register lists "Blade SSR" as a proposed default. | Treated as binding per the 2026-12-01 brief (section above); owner to confirm. |

## Resolved during AI-context optimization (2026-12-01)
- DC-04: `TESTING_STRATEGY.md` allowed "Pest or PHPUnit". Resolved on 2026-12-01 (Phase 1 decisions): PHPUnit 12 on MySQL; adopting Pest would need approval.
- The pack's CLAUDE.md said to "always consult" `TESTING_STRATEGY.md` and the roadmap on every task, which conflicts with on-demand loading. Replaced by the task routing table in root `CLAUDE.md`; testing rules load automatically for test files via `.claude/rules/testing.md`.
- Laravel Boost's generic guidance (default `app/Models`, "no new base folders") versus the approved `app/Modules/{Name}` layout: KOI architecture takes precedence (stated in `.ai/guidelines/koi-project.md`).
- The documentation pack moved from `KOI-ERP-Claude-Documentation/KOI-ERP-docs/docs/` to `docs/`, as its README instructed. The pack's agent instructions were merged into root `CLAUDE.md`; the original is kept as `KOI-ERP-Claude-Documentation/KOI-ERP-docs/CLAUDE.pack-original.md`.

## Repository observations (2026-12-01, facts not decisions)
Installed: PHP 8.3.29, Laravel 13.44.1, Laravel Boost 2.10.4, PHPUnit 12.5.45, Pint 1.32.3, Tailwind CSS 4, Alpine.js 3. Phase 1 foundation committed (`app/Modules/Access`, `app/Shared`, Arabic shell). Phase 2A Finance foundations and Phase 2B master data committed (`fce46d4`): `app/Modules/Finance`, `app/Modules/Catalog`, `app/Modules/Suppliers`, `app/Modules/Customers`, `app/Modules/Inventory` (stock locations only), `app/Shared/Money/Decimal.php`, `app/Shared/Numbering/NextNumber.php`; `brick/math` 1.0 is a direct dependency. The local app runs on MySQL 8.0.30 (database `koi_erp`); `.env` stores timestamps in UTC with `APP_DISPLAY_TIMEZONE=Africa/Cairo`. The Phase 1 migrations have been run on the development database; the Phase 2A migrations and chart-of-accounts seeder were run on 2026-12-01 with owner approval; the Phase 2B migrations have since been run as well (`migrate:status`, 2026-12-02). Phase 3A (inventory ledger) and 3B (cash purchase invoices, `app/Modules/Purchasing`) implemented on 2026-12-02, uncommitted, awaiting developer review; their migrations were run on `koi_erp` the same day with owner approval. Phase 4A (wholesale cash sales, `app/Modules/Sales`; Inventory `IssueOwnedStock`, `ReverseStockIssue`, `StockAvailability`) implemented on 2026-12-03, uncommitted; its migration `2026_12_05_000100_create_sales_tables` was run on `koi_erp` the same day with owner approval. Phase 4B-1 (couriers list in `app/Modules/Shipping`; Inventory `ReserveStock`, `ReleaseStockReservation`; manual COD order entry, confirm with all-or-nothing reservation or "awaiting purchase", needs-purchase list, cancel before dispatch; no ledger effect) implemented on 2026-12-03, uncommitted; its migrations `2026_12_06_000100_create_couriers_table`, `2026_12_06_000200_create_stock_reservations_table` and `2026_12_06_000300_add_cod_orders_to_sales_tables` were run on `koi_erp` the same day with owner approval. Phase 4B-2 (shipments in `app/Modules/Shipping`: dispatch to transit with Dr 1510 / Cr 1500, delivery in full with Dr 1400 / Cr 4100 + 4300 and Dr 5000 / Cr 1510, failure without posting, failed goods received back with Dr 1500 / Cr 1510; Inventory `DispatchStock`, `DeliverStock`, `ReturnTransitStock`) implemented on 2026-12-03, uncommitted; its migrations `2026_12_07_000100_add_cod_delivery_to_sales_orders` and `2026_12_07_000200_create_shipments_table` were run on `koi_erp` the same day with owner approval. Courier fees, collection and remittance (settlement) are not in 4B-2. Phase 4C (sales returns received and inspected in one step: saleable units back at original cost via Inventory `RestockReturn`, damaged units written off through the returns location; journal 4400 / 2300, or 4400 / 1400 for COD goods refused at the door, with 1500 / 5000 and 5100 / 5000; refunds paid at once or later, 2300 / treasury; a wholesale sale with returns cannot be cancelled) implemented on 2026-12-03, uncommitted; its migration `2026_12_08_000100_create_sales_returns_tables` was run on `koi_erp` the same day with owner approval. Purchase invoice shipping cost (6130, owner decision 2026-12-04) implemented on 2026-12-04, uncommitted; its migration `2026_12_09_000100_add_shipping_cost_to_purchase_invoices` and a re-run of `ChartOfAccountsSeeder` (adds 6130 only) have not been run on `koi_erp` yet (need owner approval). Return shipping cost (6120) stays Phase 5; correcting a recorded return by reversal is not built yet. Phase 5 note: `shipments.expected_cod` keeps the full amount at dispatch; after a "not paid" (door refusal) return, courier settlement must expect the courier receivable 1400 balance (expected_cod minus not-paid return values), not expected_cod alone, or it will report a false shortage. Demo data for manual testing lives in `database/seeders/DemoDataSeeder.php` (invented names, prices and 0100000xxxx-range phones; created through the module actions as the first active owner; refused in production; never called by `DatabaseSeeder`; run with `php artisan db:seed --class=DemoDataSeeder`). Tests run on a separate MySQL database `koi_erp_testing` (utf8mb4_unicode_ci) configured in `phpunit.xml`; `tests/Feature/TestDatabaseConfigurationTest.php` fails if tests point anywhere else. The earlier deviations (`APP_LOCALE=en`, Instrument Sans, the English welcome page) were fixed in Phase 1. No MySQL-specific package is installed (the driver is built into Laravel).

Record approval/date and update impacted docs. Do not treat proposed defaults as explicit user decisions. The supplied GLOWI documents were references for engineering practices, not KOI product scope. Conflicts intentionally resolved in favor of simple modular MVC, selective soft deletes, Arabic-only UI and explicit financial invariants. No source code or website implementation inspected.
