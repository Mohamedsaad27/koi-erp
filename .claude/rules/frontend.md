---
paths:
  - "resources/views/**"
  - "resources/css/**"
  - "resources/js/**"
  - "app/Modules/*/Resources/**"
  - "app/Modules/*/Controllers/**"
  - "app/View/**"
  - "lang/**"
---

# Frontend and localization rules

Detail: `docs/UI_DESIGN_SYSTEM.md` (tokens, shared components, six representative screens, navigation, localization samples).

- JavaScript is UX enhancement only (Alpine.js/vanilla JS proposed); the server stays authoritative for totals, stock and permissions.
- Layout markup: `<html lang="ar" dir="rtl">`. Almarai weights 300/400/700/800, self-hosted from a licensed source, `font-display: swap`. Right-side sidebar.
- Use logical CSS properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, start/end), never hard-coded left/right.
- Isolate LTR data (SKU, phone, amounts, references) with `dir="ltr"` or `<bdi>`.
- All labels, buttons, validation messages, empty states, alerts, accessibility names, emails and printed invoices are Arabic, from module `Resources/Lang/ar` translation files. No raw enum strings, no locale toggle.
- Amounts formatted like `1,250.00 ج.م`; Western digits (proposed); dates `DD/MM/YYYY` in Africa/Cairo.
- Forms keep input after validation errors. Irreversible actions show their impact and require a reason/confirmation. Disable double submit in the UI but rely on server-side idempotency.
- Hide unauthorized navigation, but always enforce Policies on the server. Never render cost data to unauthorized users.
- Reuse shared components (app shell, table, filters, status label, amount field, confirm dialog, audit timeline, print layout) rather than designing each page.
