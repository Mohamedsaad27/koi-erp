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
| Purchasing | purchase_invoices | supplier_id, number unique (`PI-YYYY-000001`), supplier_reference, invoice_date, financial_account_id, location_id, currency, total (goods = stock value), shipping_cost (default 0, ≥ 0; expense 6130, owner decision 2026-12-04; paid = total + shipping_cost), status (posted/cancelled), notes, operation_key unique, journal_entry_id, cancellation fields + cancellation_journal_id; supplier+reference unique among posted invoices (generated `active_reference`). Cash purchase = invoice + receipt + payment (implemented Phase 3B, owner decision 2026-12-02) |
| Purchasing | purchase_items | invoice_id, line_no, variant_id (unique per invoice), quantity (integer), unit_price, discount (line amount), line_total = qty × price − discount, unit_cost (4 dp, display) (implemented Phase 3B) |
| Purchasing | purchase_receipts | Not used while purchases are cash-and-carry (2026-12-02): the invoice is the receipt |
| Purchasing | purchase_receipt_items | Not used while purchases are cash-and-carry (2026-12-02) |
| Purchasing | purchase_returns | Later; purchase returns to suppliers are not yet decided (2026-12-02). Corrections use owner cancellation |
| Purchasing | purchase_return_items | Later (see purchase_returns) |
| Inventory | stock_locations | supplier_id nullable, name unique, type (supplier/transit/returns/internal), is_system, status; transit/returns seeded as system rows; type and supplier fixed after creation (implemented Phase 2B) |
| Inventory | inventory_batches | variant_id, location_id, batch_key (`default` while batch/expiry tracking is deferred), lot_number nullable, expiry_date nullable; unique variant+location+batch_key (implemented Phase 3A) |
| Inventory | stock_balances | variant_id, location_id, batch_id (default batch while untracked), on_hand, reserved; unique variant+location+batch; CHECK reserved <= on_hand (implemented Phase 3A) |
| Inventory | inventory_cost_pools | variant_id unique, active_qty, active_value DECIMAL(18,4), average_cost DECIMAL(18,4) (implemented Phase 3A) |
| Inventory | stock_movements | variant_id, location_id, batch_id, signed_qty, signed_value, unit_cost, movement_type, source_type, source_id, source_reference, operation_key unique, business_date, actor_id, reason, created_at; immutable (implemented Phase 3A; transfer_group arrives with transfers) |
| Inventory | stock_reservations | sales_item_id, balance_id, qty, status, expires_at nullable, operation_key unique (Phase 4, moved 2026-12-02) |
| Customers | customers | type (individual/pharmacy), name, normalized_phone nullable unique (Egyptian 01XXXXXXXXX), address nullable, status (implemented Phase 2B) |
| Sales | sales_orders | number unique, channel, external_source nullable, external_order_id nullable, customer_id nullable, contact/address snapshot, status, payment_status, currency, subtotal, discount, shipping, tax, total; unique external_source+external_order_id for imports |
| Sales | sales_items | order_id, variant_id, SKU/name snapshot, qty, unit_price, discount, tax, line_total |
| Sales (implemented 4A, 2026-12-03) | sales_orders | number unique (SO-YYYY-NNNNNN), channel (wholesale), customer_id FK + customer_name snapshot, sale_date, financial_account_id, location_id, currency, total, cost_total, status (completed/cancelled), notes, operation_key unique, journal_entry_id unique, created_by, posted_at, cancelled_at/by, cancellation_reason, cancellation_journal_id; CHECK total > 0, cost_total >= 0. Website/COD columns (external IDs, address, payment status, shipping) are added in 4B |
| Sales (implemented 4A) | sales_items | sales_order_id, line_no, variant_id, sku/name snapshot, quantity, unit_price, discount, line_total, unit_cost (18,4), cost_total (issued value snapshot); unique (order, line_no) and (order, variant); immutable |
| Sales | order_allocations | sales_item_id, supplier_id nullable, location_id, reservation_id nullable, qty, status |
| Sales | order_status_history | order_id, dimension, old_state, new_state, actor/source, reason |
| Sales (implemented 4C) | sales_returns | number unique (RT-YYYY-NNNNNN), sales_order_id FK, order_number/channel/customer snapshots, return_date (received and inspected in one step, 2026-12-03), settlement (refund_now/refund_later/not_paid), location_id (warehouse restocked into), total (sale value returned), cost_total, restocked_cost, written_off_cost, refund_due (0 for not_paid), refunded_total (only grows, ≤ refund_due; CHECK), reason, operation_key unique, journal_entry_id unique FK; never edited or deleted. No separate request/approve statuses (owner decision 2026-12-03) |
| Sales (implemented 4C) | sales_return_items | sales_return_id, sales_item_id FK, variant/sku/name snapshot, condition (saleable/damaged), quantity, amount and cost_total pro rata from the sales line (remainder on the line's last return), unit_cost, damage_reason; unique (return, sales item, condition). No shipment_item_id: shipments are whole-order (4B-2) |
| Sales (implemented 4C) | sales_refunds | number unique (RF-YYYY-NNNNNN), sales_return_id FK, sales_order_id FK, customer_id, refund_date, financial_account_id FK, amount (CHECK > 0), notes, operation_key unique, journal_entry_id unique FK; immutable |
| Sales (implemented 4C) | sales_orders statuses | status adds partially_returned / returned (derived from returned vs sold units) |
| Inventory (implemented 4C) | stock_movements types | sales_return_restock (warehouse, pool inflow at original cost; refused when dated before a later pool outflow), sales_return_damaged_in + sales_return_write_off (system returns location, net zero, outside the pool); source is the return document |
| Shipping | couriers | name, contact, status |
| Shipping (implemented 4B-1, 2026-12-03) | couriers | name unique (150), normalized_phone nullable, notes, status (active/archived); never deleted |
| Inventory (implemented 4B-1) | stock_reservations | variant_id, location_id, batch_id, quantity (CHECK > 0), source_type, source_id, source_reference, status (active/released/consumed), created_by, released_at/by, release_reason, consumed_at; unique (source_type, source_id, variant_id); reserving increments stock_balances.reserved under lock, all lines or none |
| Sales (implemented 4B-1) | sales_orders (COD additions) | order_date NOT NULL, customer_phone, delivery_address, shipping_fee (CHECK >= 0 and < total), fulfillment_status (unallocated/awaiting_stock/allocated), confirmed_at/by; sale_date and financial_account_id nullable (set at delivery/sale); channel website numbered WO-YYYY-NNNNNN; statuses pending/confirmed/completed/cancelled; sales_items unit_cost/cost_total nullable until dispatch |
| Sales (implemented 4B-2) | sales_orders (delivery additions) | courier_id + courier_name snapshot from Shipping (no FK across modules), dispatched_on, dispatch_journal_id unique FK, return_journal_id unique FK; journal_entry_id is the delivery (revenue) journal; sale_date = delivery date; status adds delivery_failed (closed); fulfillment adds shipped/delivered/failed/returned; sales_items cost set once at dispatch |
| Shipping (implemented 4B-2) | shipments | number unique (SH-YYYY-NNNNNN), sales_order_id unique FK (one shipment per order, whole order), order_number snapshot, courier_id FK, tracking_number nullable, status (in_transit/delivered/failed/returned), expected_cod (CHECK > 0), dispatched_on/by, delivered_on/at/by, failed_at/by, failure_reason, returned_at/by, operation_key unique; never deleted. No shipment_items or shipment_status_history yet: whole-order shipments, history in sales_order_events and the audit log |
| Inventory (implemented 4B-2) | stock_movements types | dispatch_out (warehouse, pool outflow at average), dispatch_in (system transit location, fixed cost), delivery_issue (transit out, COGS), return_out / return_in (failed goods back to the warehouse at dispatch cost); operation_key = source:variant:type |
| Sales (implemented 4B-1) | sales_order_events | sales_order_id, event, from/to status, from/to fulfillment, reason, actor_id, created_at; append-only |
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
