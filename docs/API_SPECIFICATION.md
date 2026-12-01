# Website Integration — Proposed v1 Contract

> **Status:** Proposed contract; website API not yet verified.
> **Authoritative for:** website integration endpoints, envelope, signing, idempotency, response codes.
> **See also:** BUSINESS_RULES.md §4 (import rules), DATABASE_SCHEMA.md (Integration rows), TESTING_STRATEGY.md T24–T27, T33. Index: `docs/README.md`.

Actual website API, authentication and data ownership must be verified with its developer. No access to website source was provided. Existing custom site owns storefront/cart/checkout and original order commercial snapshot. ERP owns fulfillment, owned inventory, cost and ledger. Manual import fallback remains available. Do not activate two-way writes without an agreed field ownership matrix.

## Endpoints (proposed)
| Method | Path | Purpose |
|---|---|---|
| POST | /api/v1/webhooks/orders | Receive signed website order event |
| POST | /api/v1/webhooks/cancellations | Request cancellation, subject to ERP eligibility |
| GET | /api/v1/orders/{externalId} | Authorized source-specific order status |
| GET | /api/v1/inventory/{sku} | Confirmed owned availability and optional sourcing indicator |
| GET | /api/v1/products | Optional SKU mapping feed, paginated |

Outbound ERP status event to agreed website URL uses stable event ID, order external ID, status dimension, version, occurred_at, shipment references. Never expose costs, financial data or other customers. No public unauthenticated order lookup from ERP.

## Example order envelope
```json
{
  "event_id": "evt_001",
  "event_type": "order.created",
  "occurred_at": "2026-01-01T12:00:00Z",
  "order": {
    "external_order_id": "WEB-125",
    "currency": "EGP",
    "payment_method": "COD",
    "customer": {"name": "عميل", "phone": "01000000000", "address": "عنوان التوصيل"},
    "items": [{"sku": "KOI-LG-001", "quantity": 2, "unit_price": "150.00", "discount": "0.00", "tax": "0.00"}],
    "subtotal": "300.00", "discount": "20.00", "shipping_fee": "50.00", "tax": "0.00", "total": "330.00"
  }
}
```
Sample only. Tax zero is illustrative, not a tax determination. Define line vs order discounts and tax-inclusive/exclusive semantics with website before implementation. No float in authoritative calculations. Validate schema, allowed SKU, quantities, currency and arithmetic; unknown SKU or total mismatch quarantined for review. Never silently reprice historical orders.

## Security and retries
Proposed HMAC-SHA256 signature over `timestamp + '.' + raw_body` with headers X-KOI-Timestamp, X-KOI-Signature, X-KOI-Event-Id; constant-time comparison, HTTPS, scoped secret, proposed 5-minute replay window, rotate secrets. Retry uses fresh timestamp/signature and same event ID/payload. GET endpoints use scoped integration token. Authenticate before logging payload; sanitize PII. Rate limit and bound body size. Unique event/source and external order/source constraints. Same event ID and fingerprint returns original result; changed fingerprint returns 409. Same external order with conflicting snapshot goes to review, never creates second order. Use transaction for inbox result and import. If asynchronous acceptance, persist inbox before 202 and expose processing status. Outbox retry with bounded exponential backoff, failure queue and manual replay. Do not hold locks over network calls.

## Responses
201 created; 200 duplicate or read; 202 durable queued; 400 malformed; 401 invalid credentials; 403 unauthorized scope; 404 absent; 409 conflict/invalid transition; 422 invalid data; 429 rate limited; 5xx retryable. JSON `{ "success": true, "data": {}, "message": "..." }` or `{ "success": false, "code": "INVALID_SKU", "message": "...", "errors": {} }`. Stable machine codes English, user-facing messages Arabic. Pagination metadata on list. Record request ID. Document actual endpoints in OpenAPI/Postman when implemented; this file is not proof of working integration.
