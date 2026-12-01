# KOI ERP — Design System & UI Implementation Specification

**Status:** UI implementation baseline proposed from the owner's visual references. Arabic-only, RTL and Almarai are confirmed requirements. Numeric design tokens below are prescribed implementation defaults, not measurements of the reference screenshots.
**Audience:** Claude Code, Laravel developers and UI reviewers.
**Scope:** Shared application shell and representative screen patterns, not a requirement to build every future page.

## 1. Authority and workflow

This document replaces `docs/UI_DESIGN_SYSTEM.md` as the canonical visual specification once adopted. Update references in `CLAUDE.md` and `.claude/rules/frontend.md` to `docs/DESIGN.md`; do not maintain two conflicting design specifications. The constitution, approved business rules and authorization rules remain authoritative for behavior. Read relevant sections on demand before UI work. Inspect and reuse current components before adding new ones. No changes to business logic, routes, database or permissions merely to implement a visual refresh.

## 2. Visual references and design intent

The first two supplied Your Book screenshots are positive references: full-height dark right sidebar with icons and selected state, clean white top bar, generous but controlled page padding, white bordered cards, dashboard grid, readable data tables, search and filter toolbar, compact status chips and overflow actions. Reproduce the visual hierarchy, alignment, density and proportions, not their brand, logo, blue palette or content. Do not copy their English language switcher.

The third screenshot (current KOI create-user page) is a negative reference. The narrow form occupies roughly half of the available content region and leaves a large unused area on the left. Labels, inputs and footer are stacked without meaningful grouping. Navigation lacks icons, and the top bar exposes logout as a loose text link. Fix the shell and form layout through reusable components, not page-specific hacks.

**Visual direction:** mature, clean Arabic enterprise dashboard; calm neutral surfaces, restrained KOI green, subtle borders, crisp typography, practical density. No gradients, glassmorphism, oversized hero sections, decorative illustrations, excessive shadows, huge rounded cards, or gratuitous animation. The UI should feel designed for daily business work, not a landing page or a raw CRUD scaffold.

## 3. Technology and localization

- Laravel Blade server-rendered MVC; existing Tailwind CSS if installed and approved; Alpine.js or vanilla JS for lightweight interactions. Do not add packages without approval. No Livewire, React, Vue, Angular, Inertia or SPA.
- Root HTML must be `<html lang="ar" dir="rtl">`. All visible headings, labels, errors, statuses, notifications, accessibility labels, pagination and chart legends in Arabic. No language toggle. Original brand names, SKU, email and external identifiers may remain unchanged as data.
- Almarai is the primary font everywhere, including controls, menus, charts, dialogs and printed invoices. Self-host licensed WOFF2 assets where practical; use `font-display: swap`. No font files are supplied by this document.
- Font weights: 400 body, 700 labels/headings, 800 sparingly for main page titles. 300 only for non-essential decorative text, not forms.
- Use CSS logical properties (`padding-inline`, `margin-inline`, `inset-inline-start`, `text-align: start`). In RTL, inline-start is right. Use `bdi` or local `dir="ltr"` for email, phone, SKU, tracking code and numeric sequences. Do not flip semantic icons that should remain unchanged; mirror directional arrows.
- EGP: `1,250.00 ج.م`; Western digits are the existing proposed default. Date display `DD/MM/YYYY` in Cairo; UTC storage remains unchanged. Amounts and dates in tables use stable alignment, tabular numerals when available.

## 4. Design tokens

Use one source of truth in the existing CSS entrypoint/theme. Map to Tailwind tokens if applicable; do not introduce another parallel token system.

| Token | Value | Use |
|---|---|---|
| primary | #183D38 | Sidebar, primary button, key accent |
| primary-hover | #24544C | Button hover |
| secondary | #38796D | Selected accents, charts |
| accent | #D4B69D | Limited secondary chart accents |
| canvas | #F7F8F5 | Main background |
| surface | #FFFFFF | Cards, header, inputs |
| text | #1F2937 | Main text |
| heading | #172C29 | Page and card titles |
| muted | #64748B | Secondary text |
| border | #E3E7E5 | Card and table dividers |
| input-border | #B7C2BE | Form controls |
| focus | #38796D | Visible focus outline |
| success / tint | #166534 / #DCFCE7 | Successful status |
| warning / tint | #92400E / #FEF3C7 | Pending status |
| danger / tint | #B91C1C / #FEE2E2 | Failure/destructive |
| info / tint | #075985 / #E0F2FE | Informational status |
| neutral / tint | #475569 / #F1F5F9 | Draft/inactive |

Spacing scale: 4, 8, 12, 16, 20, 24, 32, 40px. Card radius 10px; controls 8px; chips 6px; avatar circular. Card border 1px, subtle optional shadow `0 2px 6px rgba(24,61,56,.04)`. Avoid nested card borders unless meaningful.

| Typography role | Size / line height | Weight |
|---|---|---|
| Page title | 26 / 38px | 800 or 700 |
| Card/section title | 18 / 28px | 700 |
| Body, inputs | 14 / 24px | 400 |
| Field labels, table headers | 14 / 22px | 700 |
| Sidebar | 14 / 24px | 400; active 700 |
| Helper text | 13 / 21px | 400 |
| KPI value | 28–32 / 40px | 700 |

## 5. Application shell

Desktop (>=1280px): right sidebar 264px wide, top bar 72px high, main content fills remaining width. Sidebar spans full viewport height with its own scroll if needed. Top bar spans content area only. Main area uses 32px inline padding and 28–32px top padding, no arbitrary narrow container or `max-w-xl` on operational pages. At very wide screens a centered max width of 1800px is acceptable inside content area. Page/card widths are relative to available content, never full viewport including sidebar.

Sidebar: KOI brand at top with 72–88px brand zone; 12–16px inner padding; 46–48px navigation rows; outline icons 20px on right, label beside icon, chevron on left for groups. Active row light translucent green/white overlay and strong white label; hover subtle. Group dividers and captions where useful. Collapsed width 72px with accessible tooltips and visible active state. Toggle near sidebar boundary, with accessible name. Preserve collapse preference only if practical.

Header: white, subtle bottom border, aligned account block toward left with name, role or email, 36–40px avatar and dropdown. Logout belongs inside dropdown, not a floating red text link. Optional notification icon only when functional. Breadcrumb or sidebar toggle toward right as needed. No language selector. Header should not overlap content or sidebar.

Responsive: at 1024–1279px use reduced padding (24px), collapsible sidebar; below 1024px use overlay drawer closed by default, backdrop, Escape and focus management. Main padding 16px below 768px. No page-level horizontal overflow at 375px. Wide tables scroll inside their own container. Use existing layout conventions; CSS grid/flex with `min-width:0` on content.

Navigation groups: overview; catalog/inventory; purchasing/suppliers; sales/customers; logistics/returns/COD; finance/expenses; reports; settings/users. Show only implemented authorized routes; planned modules are not clickable placeholders. Server-side authorization is mandatory regardless of visibility.

## 6. Page header pattern

All pages use consistent header: optional breadcrumb (e.g. المستخدمون / إضافة مستخدم), title on right, short contextual subtitle below; main action on left aligned with title block. Header-to-card gap 24px. List pages show one clear primary action (إضافة مستخدم / إنشاء فاتورة). Create/edit pages show back navigation if useful and keep submit in form footer; do not duplicate primary submit controls unnecessarily. No redundant headings or decorative banners.

## 7. Forms — mandatory full-content-width pattern

### 7.1 Layout rules

Operational create/edit forms must occupy the available main content width (`width:100%; max-width:none` on the form/card). Do not use centered or right-aligned narrow single-column cards like the rejected screenshot. The form card aligns with page header and other page cards on both edges. The card should fill width, not be stretched artificially to fill viewport height. Use meaningful grouping and responsive columns, not empty filler or excessively long inputs.

Use a 12-column grid or equivalent. For standard records, two equal columns on desktop; gap 24px horizontally and 20px vertically; card padding 24px (32px on wide screens where suitable). Each input fills its own column. At available content width below roughly 760px (or a suitable equivalent responsive breakpoint) use one column. Use 3 columns only for dense short fields such as date, quantity, unit or status when the content permits. Notes, addresses, uploads, line-item editors and section headings span full width. Do not use 3 columns for ordinary identity/password fields. In DOM order, fields follow reading order right-to-left, then next row.

### 7.2 Create user — reference implementation

This is the first required representative form to fix. Retain current field names, validation, role options, authorization and controller behavior. Do not add invented fields just to fill space.

Desktop wireframe (columns shown in visual left/right order):

```text
+-----------------------------------------------------------+
|                              المستخدمون / إضافة مستخدم    |
|                                         إضافة مستخدم      |
|                         أدخل بيانات المستخدم وصلاحياته    |
+-----------------------------------------------------------+
|                                         البيانات الأساسية |
| البريد الإلكتروني               | الاسم                  |
| [ email input                 ] | [ text input         ] |
|                                  | الدور                  |
|                                  | [ role select        ] |
|-----------------------------------------------------------|
|                                         بيانات تسجيل الدخول|
| تأكيد كلمة المرور                | كلمة المرور            |
| [ password / eye              ] | [ password / eye     ] |
|                                  | تعليمات كلمة المرور    |
|-----------------------------------------------------------|
| [ إلغاء ] [ حفظ المستخدم ]                                 |
+-----------------------------------------------------------+
```

Use a full-width role row only if existing role semantics justify it; otherwise role remains half-width and the other cell stays intentionally empty, rather than creating an unrelated field. The form footer is left-aligned in RTL (inline-end): primary action at the far left or consistent first action per established tab order; cancel beside it. On mobile stack inputs in semantic order and allow buttons to wrap or span width. Optional small section description only where useful. Password reveal control must not submit the form and must have Arabic accessible label. Never repopulate passwords after validation.

### 7.3 Field components

- Label above control, gap 6–8px. Required marker plus accessible required semantics; no placeholder as sole label.
- Standard control height 44px, padding 12px, radius 8px, neutral border, white surface, 14px Almarai. Textarea min-height 104px. Select arrow on left in RTL. Search and password icons must not overlap input text.
- Hover slightly stronger border; focus visible 2px ring with offset; disabled muted but readable; readonly clearly distinguished; invalid border and inline Arabic error message. Link errors with `aria-describedby`, set `aria-invalid`. Preserve old input on validation except secrets.
- Use localized helper text and specific error messages. On failed submit focus error summary or first invalid field. Do not rely on color alone.
- Primary action solid green, secondary outlined white, tertiary text, danger reserved for destructive actions. Minimum height 44px; consistent horizontal padding 16–20px. Use icon+text where helpful, not icon-only save/cancel. Disable repeated submit while request is pending; server remains authoritative.
- Footer separated by subtle top border, margin-top 24px, padding-top 20px. For long invoice forms use sticky action bar only if it does not cover fields or errors.

### 7.4 Complex transaction forms

Purchase/sales invoice and COD settlement: use full-width document header card (supplier/customer, date, reference, status); full-width editable line table; bottom totals and notes/attachments in a 2:1 grid where space allows. Totals panel shows subtotal, discount, applicable tax, shipping, grand total, paid/outstanding as relevant. No financial fields fabricated. Keep amounts server-authoritative; client previews are not final. Narrow screens stack sections and keep line-item table scrollable or use accessible row editors. Separate draft save from posting/approval; confirmation states explain consequences. Posted records are read-only with authorized reversal actions, not normal delete/edit.

## 8. Tables and list pages

Follow reference screenshot 2: one full-width white card, toolbar on top, divider, header row, data rows, pagination footer. Page title and primary action outside the table card. Toolbar right: search with icon and clear action (width 280–340px desktop); left: filter button with active-count indicator, optional export only if implemented. Filters appear in a popover or expandable region with apply/reset. On mobile stack search and filters. Keep filter state in query parameters where suitable.

Table headers 44–48px, rows 60–68px standard or 48–56px compact. Padding 12–16px. Text start-aligned; numbers consistently aligned; action column at left. Header muted neutral background or white, strong labels. Subtle horizontal dividers, no heavy vertical borders or zebra striping by default. Hover subtle. Product/user avatar 36–44px if real image exists; otherwise initials or neutral icon. Status badges small, text+color; do not use massive pills. Overflow menu (عرض، تعديل، ...) only for authorized valid actions; destructive actions require confirmation. Menus must work near scroll container boundaries and with keyboard.

Use server-side pagination, search and sort as applicable; default page size 25 proposed, use existing approved query policy. Show total and range, Arabic previous/next. Empty state explains absence and offers permitted action; filtered-empty state provides reset. Keep sorting indicators and keyboard-accessible controls. No fake pagination or inactive buttons.

## 9. Dashboard

Reference screenshot 1 supplies the layout model: welcome header, two large bordered cards in first row, KPI grid inside main card and donut chart inside secondary card. For KOI use a 12-column responsive grid: main performance card 7 columns (right), sales channel chart 5 (left), gap 24px. KPI group may be 2x2 or 2x3 based on actual metrics. Below: sales trend (7) and operational alerts/summary (5); recent transactions full width where useful. At <1024px or constrained content stack cards. No excessive blank chart space.

KPI cards have clear Arabic label, large value, unit, optional real trend/sparkline only when comparison data exists. Suggested actual metrics: sales revenue, gross profit, net profit before tax, available cash, owned inventory value, pending COD, supplier liabilities. Respect permissions; do not show fake values or misleading zero for unimplemented metrics. Use `غير متاح بعد` or omit unavailable metrics. Charts have Arabic legends, meaningful units, period selector and accessible text summary. Donut shows sales by channel only when denominator is positive. Distinguish revenue from collections and cash. Use existing chart library if available, no new dependency solely for decorative charts.

## 10. Details, status and feedback

Detail screen: header with document reference and status, contextual permitted actions, grouped summary cards, full-width line items, financial summary and chronological activity/status history if implemented. Never conflate order fulfillment, payment and settlement states. Use Arabic mapping by dimension: قيد المراجعة، مؤكد، تم الشحن، تم التسليم، ملغى، مدفوع، مدفوع جزئيًا، غير مدفوع، مستحق، تمت التسوية. Never render raw enums. Show warnings with text and icon. Empty, loading, failure, success and unauthorized states must be designed. Toasts concise and non-blocking; form errors inline; confirmation dialogs for irreversible actions with specific Arabic consequence and cancel as safe default. Dialogs keyboard accessible, focus trapped/restored, Escape when safe.

## 11. Shared Blade components

Use existing naming/path conventions and module ownership. Suggested shared components (create only as used): app layout, auth layout, sidebar, nav item/group, header/account dropdown, page header, breadcrumb, card, section heading, button, icon button, field wrapper, input, select, textarea, password input, validation message, status badge, table shell, toolbar, pagination, dropdown, modal, alert, toast, empty state, KPI card, money display, invoice totals, print layout. Use slots for labels/actions/content; pass semantic variants, not arbitrary page-specific styles. Avoid giant generic CRUD components or duplicate markup across modules. Icons consistent outline family (existing set preferred; 18–20px navigation, 16–18px inline). No mixing emoji with functional icons.

## 12. Login and print

Login is an intentional exception to full-width operational forms: centered 400–440px card with KOI branding, Arabic labels, clear validation and no public registration. No decorative split panel required. Print invoices: Arabic RTL, Almarai, white paper, black text, A4-friendly margins, hide navigation/buttons, repeat table headers when supported, avoid clipping totals. Do not claim a tax-compliant invoice unless approved requirements are implemented.

## 13. Accessibility and responsive acceptance

Target WCAG 2.2 AA practices: contrast at least 4.5:1 for normal text and 3:1 for large text and meaningful non-text control boundaries where applicable; verify actual foreground/background combinations. Keyboard navigation, visible focus, semantic headings, labels, buttons, table headers, ARIA only where necessary, reduced-motion support. Interactive targets typically 44px. Verify at 1920x912 (reference), 1440x900, 1280x800, 1024x768, 768px and 375px widths. Check long Arabic labels, mixed Arabic/Latin data, validation errors, dropdown edges, scroll, empty and populated tables. Screenshots should be captured from actual rendered pages when browser tooling is available, not claimed from source inspection alone.

## 14. Implementation scope and priority

First refresh the existing shell (sidebar/header), dashboard, users list and create/edit user forms. These represent the reference patterns and address the immediate complaint. Reuse components across existing screens without changing behavior. Future representative patterns: products/inventory list; purchase invoice editor; order detail; COD settlement; expenses. Do not scaffold or design all future pages now. Keep Laravel Boost-generated instructions intact; add a concise path-specific frontend rule referencing this document rather than auto-importing the full file.

## 15. Definition of Done

- Existing screens use consistent Arabic Almarai typography, RTL, KOI green and shared shell.
- Create/edit user cards fill the content region and use grouped two-column desktop fields, single-column mobile layout.
- Dashboard and tables follow reference hierarchy, spacing and useful density; no copied Your Book branding or language switcher.
- No horizontal page overflow; no clipped menus, overlapping controls, broken routes or fake metrics.
- All existing forms retain validation, CSRF, authorization and submission behavior; no secret values repopulated.
- Review actual browser screenshots at representative sizes and compare with reference intent; run relevant tests. Report unavailable verification honestly.
- Record changed files, component reuse, deviations, unresolved choices and test results. Do not claim implementation or visual verification before it occurs.
