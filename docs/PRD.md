# Product Requirements — KOI ERP v1

> **Status:** Proposed v1 scope; priorities owner-confirmed only where DECISIONS.md says so.
> **Authoritative for:** scope, roles, capability IDs (CAT-01 … ADM-01), nonfunctional targets.
> **See also:** DEVELOPMENT_ROADMAP.md, TESTING_STRATEGY.md, DECISIONS.md. Index: `docs/README.md`.

## Context
Internal web application for 1–2 staff. Existing custom website sells COD; pharmacies buy wholesale cash. Multiple suppliers issue separate invoices; since 2026-12-02 goods are bought for cash and kept in KOI's single warehouse (DECISIONS.md, Phase 3 decisions). Expenses include shipping, hosting and developer costs. Ownership timing not yet confirmed; support separate owned stock and supplier availability. Arabic-only RTL Almarai. EGP.

## Roles
Owner: all operations, financial reports, approval/reversal, configuration. Operations: master data, draft purchases, fulfillment, shipment and expense entry; proposed restriction on financial posting/report access. Owner-only deployment/administration. No public account registration.

## Functional baseline
| ID | Capability | Acceptance |
|---|---|---|
| CAT-01 | Products, categories, brands, variants, SKU, retail/wholesale price, archive | Unique SKU; historical orders unchanged |
| SUP-01 | Supplier profile, offers, cost/availability timestamp, statement | Multiple suppliers per SKU; balances derive from postings |
| PUR-01 | Invoice with lines, supplier reference, discounts, taxes, attachments | Duplicate supplier/reference blocked; totals computed server-side |
| PUR-02 | Partial receipts/ownership, supplier payments, purchase returns | Invoice, receipt and payment independent; no over-receipt without approved adjustment |
| INV-01 | Supplier locations, owned stock, availability, reservations, transit | No supplier-owned stock in valuation; no negative owned stock |
| INV-02 | Batch/expiry, transfers, adjustments, damage and sample issue | Audited movements; blocked expired/quarantined units |
| SAL-01 | Website order import and manual entry, immutable external snapshots | Duplicate import no second order; unknown SKU flagged |
| SAL-02 | Wholesale cash invoice, pharmacy history, print | Delivery and cash receipt tracked; no automatic credit terms |
| SAL-03 | Confirmation, allocation, sourcing, dispatch, delivery, cancellation | Valid transitions; reserved stock released or consumed once |
| SAL-04 | Partial/full returns, failed delivery, refund | Inspect before restock; refund capped; historical costs restored correctly |
| SHP-01 | Courier, tracking, shipment costs/status | Manual operations in v1; separate payment/fulfillment states |
| SHP-02 | COD expected vs remitted, fees, returns, differences | Multiple shipments per settlement; no duplicate allocation; outstanding preserved |
| EXP-01 | Expense categories, amounts, evidence, beneficiary, payment, links | Paid/unpaid separated; no duplicate shipping expense |
| FIN-01 | Cash/bank/wallet, supplier liabilities, courier receivables, opening balances | Every posted entry balanced; transfers not income |
| FIN-02 | Capital, drawings, reversals, accounting periods | Audit trail and no destructive edits; period controls proposed |
| REP-01 | Dashboard, P&L, cash flow, balance sheet, inventory valuation, sales by channel | Reconcile to journals/movements; date filters |
| REP-02 | Product/order contribution, supplier statement, COD outstanding, returns, expenses | Clear metric definitions and no double counting |
| INT-01 | Website API/webhooks, SKU mapping, retries, status sync | Authenticated/idempotent; retryable failure visible |
| ADM-01 | Staff auth, permissions, logs, backup/restore | Unauthorized routes denied; restoration verified |

## Scope priorities
P0: all above core workflows with minimal UI and reports; manual courier settlement. P1: Excel import/export, expiry alerts, recurring expense reminders, advanced analytics, courier APIs only after approval. P2: branches, CRM, credit/instalments, forecasts, marketplace channels, mobile app. Statutory invoice/tax integration must be evaluated before launch, not automatically deferred if legally required.

## Nonfunctional
Responsive desktop/mobile; Arabic UI including errors/print. HTTPS, authorization, CSRF, protected attachments. Daily backup and tested restoration; proposed RPO 24h/RTO 4h subject to hosting. Page load target p95 under 2s for agreed representative data and environment; measure, do not claim without tests. Paginated lists. UTC storage and Cairo display. Audit critical actions. Source code and hosting ownership with KOI; API docs and migration/restore runbook delivered.

## Prototype scope
Six representative screens only: dashboard, product/inventory list, purchase invoice form, order detail, COD settlement, expenses. Other screens built using shared patterns; not excluded from functional implementation.

## Success criteria
A supplier purchase through delivery and settlement reconciles inventory, payables, cash and profit. Wholesale cash sales and general expenses reconcile independently. Staff can answer current owned stock, supplier debt, pending COD, available cash and period profit without duplicate data entry.
