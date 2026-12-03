---
paths:
  - "app/Modules/Purchasing/**"
  - "app/Modules/Suppliers/**"
---

# Purchasing rules

Detail: `docs/DECISIONS.md` "Phase 3 decisions" (owner, 2026-12-02) control the MVP; `docs/BUSINESS_RULES.md` §1 Catalog and sourcing, §2 Purchase lifecycle (read its 2026-12-02 note first); `docs/ACCOUNTING_RULES.md` §3; `docs/DATABASE_SCHEMA.md` (Suppliers and Purchasing rows).

- MVP purchase = one **cash purchase invoice**: invoice, receipt into KOI's single warehouse and full cash payment happen together in one operation. No purchase orders, drafts, partial receipts, credit terms, supplier advances or supplier payables.
- `RecordCashPurchase` validates input, computes every total server-side, saves the invoice and lines, calls `Inventory\Actions\ReceiveOwnedStock` per line and `Finance\Actions\PostJournal` (debit Owned inventory 1500, credit the chosen treasury account's own ledger account, supplier dimension on every line), and records audit — all in one transaction. Retries with the same operation key return the original invoice.
- Line cost = quantity × unit price − optional line discount; integer quantities; no whole-invoice discount, no tax, no landed-cost allocation (transport is a separate expense). An optional invoice shipping cost (owner decision 2026-12-04) posts Dr 6130 in the invoice's own journal, paid from the same treasury account; `total` stays the goods total and item cost ignores it.
- Supplier invoice reference is unique per supplier; the internal number is always unique.
- Posted invoices are never edited. Correction = owner-only cancellation (stock removed at the invoice's own value, journal reversed) while no outflow of its variants exists after it and the warehouse still holds its quantities; then enter a new invoice.
- Supplier offers (price, indicative qty, confirmed_at) are not ownership and must not be promised as guaranteed stock. Supplier catalog changes never rewrite past invoices.
- Purchase returns to supplier, landed costs and supplier payments on credit are out of MVP scope until the owner decides them.
