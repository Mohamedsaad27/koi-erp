# KOI ERP — Project Constitution

> **Status:** Proposed baseline incorporating confirmed owner requirements.
> **Authoritative for:** engineering invariants (binding; controls over other docs on engineering matters).
> **See also:** MODULE_ARCHITECTURE.md, ACCOUNTING_RULES.md, BUSINESS_RULES.md, DECISIONS.md. Index: `docs/README.md`.

Status: proposed implementation baseline incorporating confirmed owner requirements. Audience: developers, reviewers, AI agents. See DECISIONS.md for unresolved matters.

## 1. Purpose and boundaries
KOI Cosmetics buys from multiple suppliers using separate invoices, sells via an existing custom website (COD) and wholesale to pharmacies (cash). Goods are physically held at suppliers. One or two staff use the internal ERP. Egypt, EGP. The system handles purchasing, owned inventory, order fulfillment, shipping, COD reconciliation, expenses, treasury and management accounting. The existing website owns storefront, cart and checkout. No public registration, guest token, coupon engine, beauty quiz, content system, multi-tenancy or marketplace in ERP. No online payment gateway in MVP. No speculative integrations.

## 2. Architecture
One Laravel application, MySQL/InnoDB, modular monolith, MVC with focused services/actions. Prefer native Laravel. Follow MODULE_ARCHITECTURE.md. Core/Shared is feature-neutral; no hidden pricing, stock or accounting workflows. Modules own writes; explicit contracts or public actions coordinate cross-module operations. Read-only reporting may use documented joins. No circular dependencies, microservices, event sourcing, mandatory DDD layers, generic repositories or empty scaffolding. Use service providers to register module resources once. Adopt existing repo conventions only when consistent with this constitution.

## 3. Product and data integrity
Each sellable variant has one unique SKU, including default variants. Supplier offers are separate from owned stock. Archive referenced master data rather than deleting history. Preserve order item, price, customer, address and cost snapshots. Separate sales, payment, shipment and return statuses; validate transitions and record actor/time/reason. All canonical totals are server-calculated; external commercial snapshots are validated without silently repricing accepted orders. All money is EGP, decimal; no binary float arithmetic. Store timestamps UTC, display Africa/Cairo; business dates are date fields.

## 4. Purchasing and inventory
Distinguish invoice, ownership transfer/receipt and supplier payment. Supplier-owned availability is not an asset. Only confirmed ownership increases owned inventory. Track locations, SKU, batch/expiry where applicable, reservations, transit, quarantine, damaged stock and returns. Use FEFO physical allocation where applicable and moving weighted average valuation as proposed in ACCOUNTING_RULES.md. Every quantity change has an immutable movement and source. Prevent negative stock using row locks or atomic conditions. Reservation release and fulfillment must be idempotent. Do not return goods to saleable stock before inspection. Reject expired or quarantined batches. See BUSINESS_RULES.md for workflows.

## 5. Financial integrity
Double-entry accounting; balanced posted entries; immutable financial history; reversals with reference and reason. Sales recognized at delivery/control transfer subject to approved accounting policy. COD collection by courier is distinct from remittance to KOI. No duplicate revenue on settlement. Wholesale cash receipt and sale are separate facts even when simultaneous. Supplier payments reduce payable, not expenses. Stock purchases are assets until sold or written off. Direct landed costs enter inventory when appropriate; operational expenses must not be counted twice. Capital contributions and drawings are equity movements. Opening balances must reconcile. Tax and statutory invoicing policy require accountant review before production.

## 6. Laravel standards
Controllers authorize, validate, invoke action and return Blade/redirect or API Resource. Never place critical rules in controllers, views, model observers or generic listeners. Form Requests handle input validation; actions enforce business eligibility. Models own relationships, casts and simple scopes; use explicit fillable/validated fields. No request->all persistence. DTOs only where useful. Named business exceptions handled centrally; Arabic safe errors for UI; no suppressed unexpected exceptions. Queries paginate, whitelist filters/sorts, eager-load relationships and select required columns; no unbounded Model::all for tables. Add indexes based on query patterns. Avoid caching authoritative financial or stock state.

## 7. Persistence and concurrency
Use migrations, foreign keys, unique constraints, utf8mb4, decimal columns and explicit indexes. Never edit applied shared migrations. Soft deletes only for reversible master data when appropriate; never for ledger, stock movements, audit logs or posted transaction lines. Transactions short and deterministic; lock rows in consistent order; bounded deadlock retries. No network calls while holding locks. Dispatch external effects after commit; durable outbox/retry when delivery matters. Idempotency keys scoped to operation/source with fingerprint and stored result; same key/different payload is conflict. Database uniqueness is mandatory for critical deduplication.

## 8. Security and audit
Staff-only session authentication, CSRF, rate limiting, secure cookies, HTTPS, server-side Policies, least privilege, no public staff registration. Deactivation revokes access. API integrations use separate scoped credentials and signed requests; protect against replay. Secrets in environment configuration; sanitize logs. Private supplier invoices and financial attachments require authorized downloads; validate MIME/size and generate storage names. Do not store large binaries in DB. Audit sensitive mutations with actor, target, action, time, safe before/after and reason. Audit is append-only. Backup database and attachments; test restoration. No production debug mode.

## 9. Arabic interface
Arabic-only user-facing interface, RTL, Almarai. All labels, validation, errors, statuses, emails and printable documents Arabic; preserve brand names, SKUs and external references. Blade, proposed Tailwind/Alpine; no Livewire or SPA. See UI_DESIGN_SYSTEM.md. Superseded for visual specification by DESIGN.md (2026-12-01).

## 10. Testing and delivery
Test public endpoints and critical operations including authorization, invalid transitions, concurrency, rollback, duplicate processing, return bounds, ledger balance and reconciliation. Use actual MySQL for locking/decimal tests. Factories create valid states; demo data isolated from production. Use one test style and formatter; dependency checks and CI. Update API documentation with contract changes. No destructive migrations or production seed/reset without approval. Review performance and security before release.

## 11. Agent governance
Before coding read mandatory references, inspect current implementation, identify owner module, define invariant and test cases. Reuse existing patterns, not duplicate architecture. Do not introduce undocumented requirements, speculative packages or rewrite unrelated modules. Document decisions and unresolved assumptions. Report actual verification. Definition of done: validated and authorized operation, correct atomic effects, idempotency where necessary, auditability, localized UI, tests, documentation, safe rollout and explicit limitations.

## 12. Source of truth
Catalog: SKU and product identity. Suppliers: offers and supplier identity. Purchasing: invoices, receipt evidence. Inventory: owned quantity, reservations, valuation movements. Sales: execution and immutable sale snapshots; website owns original external order. Shipping: shipment and settlement operational records. Expenses: expense documents. Finance: posted journal, treasury and payable/receivable balances. Reporting: read-only derived views. Access: staff permissions. No dashboard totals maintained as independent truth.
