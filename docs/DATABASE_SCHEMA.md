# Database Schema — Logical Baseline

> **Status:** Logical design, not executable DDL; finalized per phase.
> **Authoritative for:** tables, keys, unique constraints, indexes, migration order.
> **See also:** MODULE_DEPENDENCIES.md (table owners), ACCOUNTING_RULES.md §4 (decimal precision). Index: `docs/README.md`.

This is a migration design specification, not an existing database or executable DDL. Inspect actual Laravel/MySQL versions first. Use bigint unsigned IDs (proposed), matching foreign keys, InnoDB, utf8mb4, UTC timestamps. `qty` integer for unit products; money DECIMAL(18,2), unit cost DECIMAL(18,4). All tables have PK and appropriate timestamps; append-only tables use created_at only as appropriate. FK delete restrict for referenced financial/stock history. Nullable only where absence has meaning. No blanket soft deletes. Unique constraints below must be implemented, not only validated in PHP.

## Tables and key fields
| Owner | Table | Required fields and keys (in addition to id) |
|---|---|---|
| Access | users | name, email unique, password, status, role; timestamps |
| Catalog | brands, categories | name, status; brands.name unique; categories.parent_id nullable, two levels max, name unique per parent (in action) (implemented Phase 2B) |
| Catalog | products | brand_id, category_id, name, status, description nullable (implemented Phase 2B) |
| Catalog | product_variants | product_id, sku unique (auto-generated `KOI-000001`, immutable), barcode nullable unique, variant_name, retail_price, wholesale_price, status, minimum_stock |
| Suppliers | suppliers | name, phone nullable, address nullable, status (implemented Phase 2B) |
| Suppliers | supplier_products | supplier_id, variant_id, supplier_sku nullable, quoted_cost nullable (owner-only), indicative_qty nullable, confirmed_at nullable, status; unique supplier+variant (implemented Phase 2B) |
| Suppliers | supplier_price_history | supplier_product_id, cost, effective_at, actor_id; append-only (implemented Phase 2B) |
| Purchasing | purchase_invoices | supplier_id, number unique, supplier_reference nullable, invoice_date, status, currency, totals, posted_at; unique supplier+reference |
| Purchasing | purchase_items | invoice_id, variant_id, ordered_qty, unit_cost, discount, tax, allocated_cost, line_total |
| Purchasing | purchase_receipts | invoice_id, location_id, receipt_date, ownership_evidence, status, number unique |
| Purchasing | purchase_receipt_items | receipt_id, purchase_item_id, batch_id nullable, qty, landed_unit_cost, total_cost |
| Purchasing | purchase_returns | invoice_id, number unique, business_date, status, reason |
| Purchasing | purchase_return_items | return_id, receipt_item_id, qty, credit_amount, carrying_cost |
| Inventory | stock_locations | supplier_id nullable, name unique, type (supplier/transit/returns/internal), is_system, status; transit/returns seeded as system rows; type and supplier fixed after creation (implemented Phase 2B) |
| Inventory | inventory_batches | variant_id, location_id, supplier_id nullable, lot_number nullable, expiry_date nullable, manufacture_date nullable, status |
| Inventory | stock_balances | variant_id, location_id, batch_id (non-null internal default batch if untracked), on_hand, reserved; unique variant+location+batch |
| Inventory | inventory_cost_pools | variant_id unique, active_qty, active_value, average_cost |
| Inventory | stock_movements | variant_id, location_id, batch_id, signed_qty, signed_value, movement_type, source_type, source_id, operation_key unique, transfer_group nullable, business_date, actor_id, reason |
| Inventory | stock_reservations | sales_item_id, balance_id, qty, status, expires_at nullable, operation_key unique |
| Customers | customers | type (individual/pharmacy), name, normalized_phone nullable unique (Egyptian 01XXXXXXXXX), address nullable, status (implemented Phase 2B) |
| Sales | sales_orders | number unique, channel, external_source nullable, external_order_id nullable, customer_id nullable, contact/address snapshot, status, payment_status, currency, subtotal, discount, shipping, tax, total; unique external_source+external_order_id for imports |
| Sales | sales_items | order_id, variant_id, SKU/name snapshot, qty, unit_price, discount, tax, line_total |
| Sales | order_allocations | sales_item_id, supplier_id nullable, location_id, reservation_id nullable, qty, status |
| Sales | order_status_history | order_id, dimension, old_state, new_state, actor/source, reason |
| Sales | sales_returns | order_id, number unique, status, reason, received_at nullable |
| Sales | sales_return_items | return_id, shipment_item_id, sales_item_id, qty, condition, restock_qty, refund_amount, original_cost |
| Shipping | couriers | name, contact, status |
| Shipping | shipments | order_id, courier_id nullable, tracking_number nullable, status, shipped_at, delivered_at, expected_cod, actual_cod, settlement_status |
| Shipping | shipment_items | shipment_id, sales_item_id, allocation_id, qty, delivered_qty, dispatched_cost, delivered_cost |
| Shipping | shipment_status_history | shipment_id, old_state, new_state, actor, reason |
| Shipping | courier_settlements | courier_id, number unique, external_reference nullable, date, status, expected_total, remitted_total, discrepancy; unique courier+external_reference |
| Shipping | settlement_items | settlement_id, shipment_id nullable, line_type, collected_amount, fee_amount, remitted_allocation, operation_key unique |
| Expenses | expense_categories | name unique, default_account_id, status |
| Expenses | expenses | number unique, category_id, date, amount, beneficiary, description, related_source_type/id nullable, classification, status |
| Finance | financial_accounts | name, type, chart_account_id unique, status |
| Finance | chart_of_accounts | code unique, name_ar, type, normal_balance, parent_id nullable, posting_allowed, is_system, status (implemented Phase 2A; 1100/1200/1300 are non-posting headers) |
| Finance | payments | number unique, direction, financial_account_id, amount, business_date, counterparty_type/id nullable, status, external_reference nullable |
| Finance | payment_allocations | payment_id, document_type/id, amount; unique payment+document_type+document_id |
| Finance | journal_entries | number unique, source_type/id, posting_purpose, posting_version, business_date, currency, status, reversal_of_id nullable unique, description nullable, actor_id nullable, posted_at; unique source+purpose+version (implemented Phase 2A) |
| Finance | journal_lines | journal_entry_id, line_no (unique per entry), account_id, debit, credit, supplier_id/courier_id/customer_id/order_id nullable (FKs added when those tables exist), description; CHECK one positive side (implemented Phase 2A) |
| Finance | accounting_periods | start_date, end_date, status, closed_by nullable, closed_at nullable (deferred to Phase 6, if approved) |
| Integration | webhook_events | source, event_id, payload_hash, sanitized_payload, status, attempts, last_error; unique source+event_id |
| Integration | idempotency_records | operation, scope, key, fingerprint, status, result_reference; unique operation+scope+key |
| Integration | outbox_events | event_type, aggregate_id, payload, status, attempts, next_attempt_at, event_key unique |
| Shared | attachments | owner_type/id, private_path, mime, size, original_name, uploaded_by |
| Shared | audit_logs | actor_id nullable, action, target_type/id, safe_before/after, reason, request_id |
| Shared | settings | key unique, typed_value |
| Shared | number_sequences | key unique, next_value (gap-free document numbers, locked in the business transaction; implemented Phase 2A) |

## Integrity and indexes
- Quantities positive on documents, stock on_hand >= reserved >= 0 on saleable balances; transit/quarantine cannot reserve. Enforce checks where supported plus transactional validation.
- Separate default batch IDs avoid MySQL nullable unique-key loophole; ensure variant/location match batch. No duplicate external order IDs; enforce non-null source/id for imported records.
- Index orders(channel,status,created_at), invoices(supplier_id,invoice_date), movements(variant_id,location_id,business_date,id), batches(variant_id,location_id,expiry_date), shipments(courier_id,status), journal_entries(status,business_date), journal_lines(account_id,journal_entry_id), payments(financial_account_id,business_date), audit(target_type,target_id,created_at), outbox(status,next_attempt_at).
- For polymorphic source references enforce existence and permitted type in owning actions; use explicit FKs when practical. No cascading delete on posted records. Enforce single reversal per original posting by unique reversal reference or controlled reversal policy.
- Aggregate constraints (journal balance, receipt/return caps, settlement totals, allocation limits, non-overlapping periods) require locking and transaction validation; cannot rely on row CHECK alone.
- Stored balances are transactional projections of movements/journals and must reconcile; never independent editable truth. No cached paid/outstanding value without derivation/reconciliation.

## Migration order
Access/shared reference tables → Catalog → Suppliers → Customers → Finance accounts → stock locations/batches/balances → Purchasing → Sales → reservations/allocations → Shipping → Returns → Expenses → journal/payment links → Integration/audit. Resolve cyclic FKs through subsequent migrations, not disabled FK checks in production. Verify clean migrate, incremental upgrade and rollback strategy. Exact physical schema finalized per implementation phase after unresolved decisions are resolved.
