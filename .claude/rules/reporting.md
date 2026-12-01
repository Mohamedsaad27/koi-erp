---
paths:
  - "app/Modules/Reporting/**"
  - "app/Modules/*/Queries/**"
---

# Reporting rules

Detail: `docs/ACCOUNTING_RULES.md` §5 Reporting definitions, §6 Worked example; `docs/PRD.md` REP-01, REP-02.

- Reporting is read-only: cross-module joins and projections are allowed; writes are not.
- Reports derive from posted journals and stock movements. No dashboard totals stored as independent truth.
- Use the metric definitions in `ACCOUNTING_RULES.md` §5 exactly (net sales, total revenue, gross profit, order contribution, net profit before tax, cash balance, COD outstanding, supplier outstanding, inventory value). Never include overhead in order contribution and never subtract already-netted discounts again.
- Revenue is not cash: show them separately. Inventory value = owned active + transit + recoverable quarantine; supplier offers are excluded.
- P&L uses posting business date; balance sheet uses an as-of date; cash flow uses actual treasury movements excluding internal transfers.
- Validate against T35: P&L 105, inventory 640, COD outstanding 0, treasury change −535.
- Paginate, filter by date, avoid N+1. Do not cache authoritative financial or stock state.
