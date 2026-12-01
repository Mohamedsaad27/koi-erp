---
paths:
  - "app/Modules/Expenses/**"
  - "app/Modules/Finance/**"
---

# Expenses and treasury rules

Detail: `docs/BUSINESS_RULES.md` §7 Expenses and treasury; `docs/ACCOUNTING_RULES.md` §3 (expense, treasury, capital rows), §5.

- An expense is general or linked to a purchase, order or shipment. Classify it as exactly one of: inventory landed cost, direct selling expense, overhead, prepayment or another approved account. Never record the same amount as both asset and expense.
- Accrual and payment are recorded independently; paying an accrued expense only clears the payable.
- Shipping/COD fees already accrued through Shipping must not be entered again as an expense.
- Landed costs reach inventory only through Inventory/Finance public actions and only when approved as landed cost.
- General overhead hits business P&L once and is not duplicated in order contribution.
- Treasury transfers move value between financial accounts; never income or expense. Capital contributions and drawings are equity movements.
- Developer/hosting capitalization and prepayment policy are open decisions (`docs/DECISIONS.md`); do not capitalize without approval.
- Corrections to posted items use reversal plus replacement.
