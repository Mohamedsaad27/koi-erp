---
paths:
  - "app/Modules/Purchasing/**"
  - "app/Modules/Suppliers/**"
---

# Purchasing rules

Detail: `docs/BUSINESS_RULES.md` §1 Catalog and sourcing, §2 Purchase lifecycle; `docs/ACCOUNTING_RULES.md` §3 (purchase rows and purchase-return paragraph); `docs/DATABASE_SCHEMA.md` (Suppliers and Purchasing rows).

- Purchase status: draft → confirmed → partially received → completed. Payment state (unpaid/partial/paid) is derived independently.
- Cancellation applies only to unreceived quantities; posted quantities need an explicit reversal or purchase return.
- Supplier invoice reference is unique per supplier when present; the internal number is always unique.
- Receipts record ownership evidence and physical location even when goods stay at the supplier. Cumulative receipts cannot exceed ordered quantity.
- `ReceivePurchase` locks purchase lines, validates remaining quantity, calls the Inventory receipt and Finance posting inside one transaction, and records audit (`docs/MODULE_ARCHITECTURE.md` §7).
- Purchase returns reference the original receipt item; block over-return. Remove inventory at carrying cost and post any approved variance.
- Invoice/receipt mismatches go to reconciliation; never force purchase clearing to zero.
- Supplier offers (price, indicative qty, confirmed_at) are not ownership and must not be promised as guaranteed stock. Supplier catalog changes never rewrite past invoices.
- Landed costs use the approved allocation driver (proposed: line net purchase value) with the residual on the final eligible line. Late landed costs need an approved allocation policy.
- Supplier payments reduce payables; advances before ownership go to supplier advances.
