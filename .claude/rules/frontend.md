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

**Before any UI change, read the relevant sections of `docs/DESIGN.md`**: the canonical visual specification covering tokens, shell, page header, full-width forms, tables, dashboard, components, accessibility and Definition of Done. Verify UI work with real browser screenshots at the widths in DESIGN.md §13. `docs/UI_DESIGN_SYSTEM.md` is superseded; use it only for content DESIGN.md lacks (navigation labels, screen content, status label samples).

- JavaScript is UX enhancement only (Alpine.js, `resources/js/app.js`); the server stays authoritative for totals, stock and permissions. Add `data-submit-once` to forms to block double submits.
- Pages use `<x-layouts.app>` (authenticated shell, right sidebar) or `<x-layouts.guest>`; both set `<html lang="ar" dir="rtl">`. Almarai is self-hosted in `resources/fonts/almarai` via `resources/css/fonts.css`; never add a font CDN.
- Reuse the existing components in `resources/views/components`: layout `layouts.app`/`layouts.guest`, `page-header` (breadcrumbs, subtitle, actions), `card`, `kpi-card`, `table` (toolbar/head/empty/footer slots), `pagination`, `button` (primary/secondary/tertiary/danger, icon), `status-badge`, `alert`, `flash`, `avatar`, `icon` (outline set), `nav-group`/`nav-link`, and `form.section`/`form.input`/`form.select`/`form.password`/`form.footer`. Use the DESIGN.md §4 tokens defined in `resources/css/app.css` (`bg-primary`, `text-heading`, `text-muted`, `border-line`, `bg-success-tint`, `rounded-card`, `rounded-control`, `text-page-title`, …); never hard-code colours.
- Operational forms are full-width cards with `x-form.section` (two columns via container query at content width ≥ 48rem). Put `relative` on any scroll container that holds `sr-only` or absolutely positioned content, or it escapes clipping and widens the mobile viewport. Shared strings are in `lang/ar/ui.php`; module strings in `app/Modules/*/Resources/Lang/ar`.
- Show timestamps with `App\Shared\Support\DisplayTime` (UTC stored, Cairo displayed).
- Use logical CSS properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, start/end), never hard-coded left/right.
- Isolate LTR data (SKU, phone, amounts, references) with `dir="ltr"` or `<bdi>`.
- All labels, buttons, validation messages, empty states, alerts, accessibility names, emails and printed invoices are Arabic, from module `Resources/Lang/ar` translation files. No raw enum strings, no locale toggle.
- Amounts formatted like `1,250.00 ج.م`; Western digits (proposed); dates `DD/MM/YYYY` in Africa/Cairo.
- Forms keep input after validation errors. Irreversible actions show their impact and require a reason/confirmation. Disable double submit in the UI but rely on server-side idempotency.
- Hide unauthorized navigation, but always enforce Policies on the server. Never render cost data to unauthorized users.
- Build further shared components only when first needed, using the list and naming in DESIGN.md §11.
