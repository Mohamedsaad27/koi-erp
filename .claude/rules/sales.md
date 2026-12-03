---
paths:
  - "app/Modules/Sales/**"
  - "app/Modules/Customers/**"
---

# Sales and returns rules

Detail: `docs/BUSINESS_RULES.md` §4 Order lifecycle, §5 Returns; `docs/ACCOUNTING_RULES.md` §3; `docs/DATABASE_SCHEMA.md` (Customers and Sales rows).

- Keep separate state dimensions: order, fulfillment, customer payment and courier settlement (proposed enum names in `BUSINESS_RULES.md` §4). Validate transitions; status history is append-only with actor, source and reason.
- Overall order status derives from per-line/per-shipment quantities. Never mark an order delivered on the first partial shipment.
- Website imports store an immutable snapshot (external ID, source, customer/address, SKU, qty, price, discounts, shipping, totals). Recompute arithmetic. Unknown SKU or total mismatch goes to the exception queue with no partial posting. Never reprice from the current catalog.
- A duplicate import (same source + external order ID) never creates a second order.
- Wholesale (pharmacy) is a cash sale; delivery and cash receipt are separate facts. No credit terms in MVP. An unpaid delivered amount is an owner-reviewed exception, never silently marked paid. Print an Arabic document.
- Cancellation is before delivery; delivered goods use the return process.
- Returns reference the original sales item (shipments are whole-order); reject quantity greater than delivered minus prior returns, under the order row lock. Returns are received and inspected in one step (owner decision 2026-12-03); refunds are tracked separately (`sales_refunds`). A wholesale sale with any return is never cancelled.
- Failed delivery is not a sales return and creates no sale.
- Refunds are capped at the net amount actually collected; partial refunds allowed. No duplicate restock or refund.
- Sales must not call Shipping (Shipping calls Sales). Return acceptance needing shipment facts receives a validated snapshot from Shipping or uses a top-level coordinator.
