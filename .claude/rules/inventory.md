---
paths:
  - "app/Modules/Inventory/**"
  - "app/Modules/Purchasing/**"
  - "app/Modules/Sales/**"
  - "app/Modules/Shipping/**"
---

# Inventory rules

Detail: `docs/BUSINESS_RULES.md` §3 Inventory invariants; `docs/ACCOUNTING_RULES.md` §4 Valuation and money; `docs/DATABASE_SCHEMA.md` (Inventory rows).

- Inventory owns quantities, batches, reservations and valuation. Other modules call its public actions (`ReceiveOwnedStock`, `ReverseOwnedReceipt` in Phase 3; `IssueOwnedStock`, `ReverseStockIssue` for the one-step wholesale sale in 4A; `ReserveStock`, `ReleaseStockReservation` in 4B-1; `DispatchStock`, `DeliverStock`, `ReturnTransitStock` (failed delivery received back) in 4B-2; `RestockReturn` for sales returns in 4C: saleable units back at original cost, damaged units written off via the returns location); Inventory never calls Sales or Purchasing.
- Owned stock is received only into an active internal location (KOI's single warehouse, owner decision 2026-12-02). Batch/expiry tracking is deferred: every balance uses the default batch of its variant and location.
- Owned on-hand = physical units by location and batch. Saleable on-hand excludes quarantine, damaged and expired units. Available = saleable on-hand minus active reservations.
- Enforce `on_hand >= reserved >= 0` on saleable balances under row lock; transit and quarantine cannot be reserved.
- Reservations consume availability, not ownership. They are released once (cancellation/expiry) or consumed once (dispatch). Reservation events are not asset movements.
- Dispatch moves stock to a transit location and snapshots carrying cost; delivery removes transit stock and recognizes COGS at that snapshot.
- Transfers balance both locations and never change total value.
- FEFO for physical batch picking; reject expired or quarantined batches. Valuation (proposed moving weighted average per SKU) is independent of FEFO.
- Weighted average: new average = (previous owned value + landed cost) / (previous owned qty + incoming qty). Track quantity and value separately; the last unit consumes residual value. Outbound transit (COD dispatch) leaves the active pool at a fixed cost (Dr 1510 / Cr 1500, approved 2026-12-03, see `docs/DECISIONS.md` and DC-01); there is no inbound transit since 2026-12-02.
- Returns re-enter at original historical cost, only after inspection; damaged units go to quarantine/write-off.
- Adjustments need owner authorization and a reason. Backdated receipts across later cost-affecting movements are rejected by default.
- Lock balance rows in one consistent order (for example variant_id, location_id, batch_id) to avoid deadlocks.
