# Module Ownership and Dependencies

> **Status:** Proposed.
> **Authoritative for:** module ownership, public boundary examples, allowed call direction.
> **See also:** MODULE_ARCHITECTURE.md §4, PROJECT_CONSTITUTION.md §12. Index: `docs/README.md`.

| Module | Owns | Public boundary examples |
|---|---|---|
| Catalog | Products and SKU identity | FindVariant, GetProductSnapshot |
| Suppliers | Suppliers and indicative offers | GetSupplierOffer |
| Customers | Individuals and pharmacies | GetCustomerSnapshot |
| Purchasing | Cash purchase invoices (invoice + receipt + payment together, 2026-12-02); returns later | RecordCashPurchase, CancelCashPurchase |
| Inventory | Owned quantities, batch, reservations, valuation | ReceiveOwnedStock, ReverseOwnedReceipt (Phase 3); ReserveStock, DispatchStock, DeliverStock, Restock (Phase 4) |
| Sales | Orders, items, allocation intent, sales returns, refunds | ImportOrder, ConfirmOrder, RecordDelivery, RecordSalesReturn, PayRefund (4C) |
| Shipping | Shipments and courier settlement documents | CreateShipment, RecordShipmentStatus, ReconcileCourier |
| Expenses | Expense documents and classifications | PostExpense |
| Finance | Ledger, treasury, payment allocation | PostJournal, RegisterPayment, ReverseJournal |
| Integration | External credentials/event inbox/outbox | ReceiveWebsiteEvent, PublishOrderStatus |
| Reporting | Read-only projections | ProfitAndLossQuery, InventoryValuationQuery |
| Access/Shared | Auth, audit, neutral infrastructure | Authorize, RecordAudit |

## Directed calls (proposed)
Catalog, Customers, Finance ledger core and Shared do not depend on feature workflows. Suppliers reads Catalog (implemented through the public `Catalog\Queries\FindVariant`). Inventory reads Catalog and supplier/location identifiers (supplier names and eligibility through the public `Suppliers\Queries\SupplierOptions`); it does not call Sales or Purchasing. Purchasing coordinates Inventory and Finance (Phase 3: Inventory `ReceiveOwnedStock`, `ReverseOwnedReceipt`, `WarehouseOptions`; Finance `PostJournal`, `ReverseJournal`, `TreasuryOptions`, `LedgerAccounts` and the `JournalEntry` it reverses) and reads Catalog (`FindVariant`) and Suppliers (`SupplierOptions`). Sales coordinates Inventory, Customers, Catalog, Suppliers and Finance (Phase 4A wholesale cash sale: Inventory `IssueOwnedStock`, `ReverseStockIssue`, `StockAvailability`, `WarehouseOptions`; Customers `CustomerOptions`; Catalog `FindVariant`; Finance `PostJournal`, `ReverseJournal`, `TreasuryOptions`, `LedgerAccounts`; Phase 4B-1 COD orders: Inventory `ReserveStock`, `ReleaseStockReservation`; Customers `CustomerOptions::individuals`; Catalog `FindVariant::retailOptions`). Phase 4B-2 COD dispatch and delivery outcome: Inventory `DispatchStock`, `DeliverStock`, `ReturnTransitStock`; Finance `PostJournal`, `LedgerAccounts`). Phase 4C sales returns and refunds: Inventory `RestockReturn`; Finance `PostJournal`, `TreasuryOptions`, `LedgerAccounts`; no Shipping facts needed (one whole-order shipment per COD order, delivery state already on the order). Shipping (4B: couriers and shipments) calls Sales `DispatchCodOrder`, `RecordCodDeliveryOutcome` and reads Sales `CodOrderSummaries`; the courier reaches Sales only as an id and name snapshot. The Sales order page links by route name to the Shipping dispatch screen (guarded by `Route::has`); that is a UI link only, Sales code never calls Shipping. Shipping will call Finance for courier settlement (Phase 5); Sales must not call Shipping back in the same dependency graph. Use neutral input snapshots for shipment IDs and delivery facts. Expenses calls Finance and Inventory only for approved landed cost. Integration calls Sales and publishes from committed outbox. Reporting reads across modules without writes. Finance receives posting DTOs with source dimensions; it does not call feature models to calculate postings.

For shipment creation involving sales allocation, use Shipping orchestrator calling Sales read/public actions. For return acceptance requiring physical shipment facts, pass a validated snapshot from Shipping or use a top-level coordinator rather than reverse dependency. Document any new dependency and test no cycles. Cross-module transactions must share the same MySQL connection. Audit/outbox writes for critical facts are inside the transaction; network dispatch after commit.
