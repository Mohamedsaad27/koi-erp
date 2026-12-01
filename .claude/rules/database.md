---
paths:
  - "app/Modules/*/Database/**"
  - "app/Modules/*/Models/**"
  - "app/Modules/*/Queries/**"
  - "database/**"
  - "config/database.php"
---

# Database rules

Detail: `docs/DATABASE_SCHEMA.md`. Read only the owning module's table rows plus "Integrity and indexes" and "Migration order".

- Inspect the real schema first (Boost `database-schema` tool) and the installed MySQL version. `DATABASE_SCHEMA.md` is a logical design, not existing DDL.
- Money columns `DECIMAL(18,2)`; unit cost and intermediate persisted amounts `DECIMAL(18,4)`; unit quantities integer. Cast to decimal strings in models, never `float`.
- Implement every unique constraint in the schema doc in the database, not only in PHP validation (SKU, supplier+reference, external_source+external_order_id, operation_key, source+purpose+version, webhook source+event_id, idempotency operation+scope+key).
- Untracked stock uses a non-null default batch so `variant+location+batch` uniqueness cannot be bypassed by NULLs.
- Foreign keys restrict deletes of financial/stock history; never cascade-delete posted records. No blanket soft deletes; never soft-delete ledger, stock movements, audit logs or posted lines.
- Stored balances (`stock_balances`, `inventory_cost_pools`, payment status) are transactional projections of movements/journals and must reconcile; never independent editable truth.
- Aggregate constraints (journal balance, receipt/return caps, settlement totals, non-overlapping periods) need row locks plus transactional validation; a CHECK constraint alone is not enough.
- Migrations live with their module; verify fresh-install ordering. Never edit an applied shared migration. Resolve cyclic FKs with a later migration, never by disabling FK checks.
- Paginate lists, whitelist filters/sorts, eager-load relations, select needed columns; no unbounded `Model::all()`. Add indexes from real query patterns (index list in the schema doc).
- Do not run migrations, seeders, `migrate:fresh` or other destructive commands without explicit approval.
