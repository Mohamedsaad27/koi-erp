# Business Rules and Workflows

> **Status:** Proposed; open items in DECISIONS.md (ownership, fulfillment, supplier terms, courier).
> **Authoritative for:** operational workflows and invariants, rule IDs BR-*.
> **See also:** ACCOUNTING_RULES.md (financial effect of each workflow), DATABASE_SCHEMA.md, TESTING_STRATEGY.md. Index: `docs/README.md`.

## 1. Catalog and sourcing
- **BR-CAT-01** Every sellable variant has unique SKU.
- **BR-CAT-02** Supplier offer holds quoted price, availability and last confirmed time, not ownership.
- **BR-CAT-03** Do not promise stale supplier availability as guaranteed stock.
- **BR-CAT-04** Allocation may split an order line across suppliers/locations.
- **BR-CAT-05** Purchase-on-demand requires confirmed ownership before dispatch unless accountant-approved alternative fulfillment policy.
- **BR-CAT-06** Preserve supplier and price snapshots.
- **BR-CAT-07** Supplier catalog changes never rewrite past invoices.

## 2. Purchase lifecycle
> **Owner decision 2026-12-02 (DECISIONS.md, Phase 3 decisions):** purchases are cash only; invoice, receipt and payment happen together in one operation into KOI's single warehouse. BR-PUR-01 (multi-step states), BR-PUR-02, BR-PUR-05, BR-PUR-06 and BR-PUR-08 do not apply to the MVP; BR-PUR-04 is reduced to recording the warehouse location. BR-PUR-03 and BR-PUR-07 still apply.

- **BR-PUR-01** Draft → confirmed → partially received → completed; cancellation only for unreceived quantities or explicit reversal/return for posted quantities.
- **BR-PUR-02** Payment state derived independently (unpaid/partial/paid).
- **BR-PUR-03** Supplier invoice reference unique per supplier when present; internal reference always unique.
- **BR-PUR-04** Record ownership evidence and physical location even when goods remain with supplier.
- **BR-PUR-05** Partial receipts cannot exceed ordered quantity.
- **BR-PUR-06** Invoice, receipt and payment may occur at different times.
- **BR-PUR-07** Returns reference original receipt and quantity; block over-return.
- **BR-PUR-08** Accounting treatment for invoice-before-ownership uses clearing/prepayment as appropriate, not owned stock.

## 3. Inventory invariants
- **BR-INV-01** Owned on-hand comprises physical units by location and batch; saleable on-hand excludes quarantine, damaged and expired units.
- **BR-INV-02** Available = saleable on-hand minus active reservations.
- **BR-INV-03** Transit is owned stock at separate transit location until control transfers.
- **BR-INV-04** Supplier available is a separate indicative quantity.
- **BR-INV-05** Reservations consume availability, not ownership; reserve at confirmation where stock exists, otherwise mark awaiting sourcing.
- **BR-INV-06** Release once on cancellation/expiry.
- **BR-INV-07** Dispatch converts reservation to stock transfer into transit; delivery removes transit owned stock and recognizes COGS.
- **BR-INV-08** Transfers balance both locations; no change to total company value.
- **BR-INV-09** Use FEFO for batch picking; weighted average valuation is independent.
- **BR-INV-10** Record movement type, quantity, cost, source, actor, timestamp and reason.
- **BR-INV-11** Adjustments need owner authorization.
- **BR-INV-12** Do not count reservation events as asset movements; record reservation history separately or use zero-value movement type.

## 4. Order lifecycle
- **BR-ORD-01** Separate state dimensions:
- **BR-ORD-02** Order: pending, confirmed, sourcing, ready, completed, cancelled, partially_returned, returned.
- **BR-ORD-03** Fulfillment: unallocated, allocated, shipped, out_for_delivery, delivered, failed, return_in_transit, return_received.
- **BR-ORD-04** Customer payment: unpaid, collected, partially_refunded, refunded.
- **BR-ORD-05** Courier settlement: not_due, outstanding, partially_settled, settled, disputed.
- **BR-ORD-06** These are proposed enum names; maintain per-shipment/line quantities for split and partial operations.
- **BR-ORD-07** Overall order status derives from actual quantities; do not mark fully delivered on first partial shipment.
- **BR-ORD-08** Invalid transitions rejected, status history append-only.

- **BR-ORD-09** Website import stores external order ID, source, customer/address, line SKU, quantity, price, discounts, shipping and totals snapshot.
- **BR-ORD-10** Recalculate arithmetic and compare signed external totals; mismatch or unknown SKU enters exception workflow, no partial posting.
- **BR-ORD-11** Do not reprice using current catalog.
- **BR-ORD-12** Confirm customer order manually; allocate or source; ship; record delivery and actual COD collected.
- **BR-ORD-13** Recognize delivered quantities only.
- **BR-ORD-14** Failed delivery creates no sale; return goods remain in transit until received/inspected; shipping costs still recognized.

- **BR-ORD-15** Wholesale: choose pharmacy, create invoice with approved prices/discounts, allocate, deliver and record cash received.
- **BR-ORD-16** MVP no credit terms; unexpected unpaid delivered amount is exception/receivable requiring owner review, not silently marked paid.
- **BR-ORD-17** Print Arabic document.
- **BR-ORD-18** Cancellation before delivery; delivered goods use return process.

## 5. Returns
- **BR-RET-01** Reference original sales item, shipment and quantity.
- **BR-RET-02** Reject return greater than delivered minus prior returns.
- **BR-RET-03** Track requested/approved/received/inspected/refunded separately; failed delivery is not a sales return. MVP (owner decision 2026-12-03, `DECISIONS.md`): received and inspected in one step with dates and actor on the return record; refunds tracked separately.
- **BR-RET-04** Saleable return restores historical original COGS; damaged goods are quarantined and written off according to accounting policy.
- **BR-RET-05** Refund cannot exceed actually collected net refundable value; allow partial.
- **BR-RET-06** No duplicate restock or refund; record reason and actor.

## 6. Shipping and settlement
- **BR-SHP-01** Courier can have multiple shipments and settlement statements.
- **BR-SHP-02** Record expected customer COD, actual collected, shipping fee, return fee, collection fee, remittance and discrepancy.
- **BR-SHP-03** Actual funds received must match treasury posting.
- **BR-SHP-04** Unexplained shortage remains receivable/disputed until approved resolution.
- **BR-SHP-05** Allow partial settlement across statements with cumulative caps; do not duplicate fees or allocations.
- **BR-SHP-06** Fees already accrued clear payable rather than re-expense.
- **BR-SHP-07** Settlements may include return-only fee lines.
- **BR-SHP-08** Use unique external statement reference per courier when supplied.

## 7. Expenses and treasury
- **BR-EXP-01** Expense can be general or linked to purchase/order/shipments.
- **BR-EXP-02** Classify as inventory landed cost, direct selling expense, overhead, prepayment or other approved account; never both asset and expense for same amount.
- **BR-EXP-03** Record accrual and payment independently.
- **BR-EXP-04** General overhead deducted from business P&L, not duplicated in order contribution.
- **BR-EXP-05** Cash transfer is movement between financial accounts, not income/expense.
- **BR-EXP-06** Capital/drawings recorded separately.
- **BR-EXP-07** All corrections to posted items via reversal and replacement.

## 8. Dates and exceptions
- **BR-DAT-01** Use business date for reporting and UTC timestamps for audit.
- **BR-DAT-02** Prevent posting into closed period (if enabled); handle corrections in open period with reference.
- **BR-DAT-03** Backdated inventory receipt that would change historical weighted-average cost requires explicit approved correction policy; default reject backdating across later cost-affecting movements.
- **BR-DAT-04** Record exception queue for unknown SKU, stale supplier availability, courier discrepancies and failed sync.
- **BR-DAT-05** Owner must resolve with audit trail.
