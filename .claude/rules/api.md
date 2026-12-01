---
paths:
  - "app/Modules/Integration/**"
  - "app/Modules/*/Routes/api.php"
  - "app/Modules/*/Http/Resources/**"
  - "routes/api.php"
---

# API and integration rules

Detail: `docs/API_SPECIFICATION.md` (proposed contract; the real website API is unverified).

- The website integration is a proposed v1 contract: assume no live connection. Manual import fallback stays available. No two-way writes without an agreed field-ownership matrix.
- Inbound webhooks: HMAC-SHA256 over `timestamp + '.' + raw_body` (headers `X-KOI-Timestamp`, `X-KOI-Signature`, `X-KOI-Event-Id`), constant-time compare, proposed 5-minute replay window. Authenticate before logging, sanitize PII, rate-limit and bound body size.
- Idempotency: same event ID + same fingerprint returns the original result; changed fingerprint returns 409. Same external order with a conflicting snapshot goes to review, never a second order.
- Persist the inbox record and import in one transaction. Asynchronous acceptance persists before returning 202.
- Outbound status events use the durable outbox: stable event key, bounded exponential backoff, failure queue, manual replay. Never call out while holding locks.
- GET endpoints use a scoped integration token. Never expose costs, financial data or other customers' data.
- Response envelope and status codes follow the "Responses" section of `API_SPECIFICATION.md`. Machine codes English, messages Arabic.
- Update `API_SPECIFICATION.md` (and OpenAPI/Postman once implemented) with every contract change.
