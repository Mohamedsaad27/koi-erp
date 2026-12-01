# UI Design System — Arabic Only

> **Superseded (2026-12-01):** `docs/DESIGN.md` is the canonical visual specification. Where the two differ (tokens, layout, components), DESIGN.md wins. Keep this file only for navigation labels, representative screen content and status label samples.
> **Status:** Arabic-only/RTL/Almarai/no Livewire confirmed by owner; Tailwind 4 + Alpine.js and self-hosted Almarai confirmed 2026-12-01 (`DECISIONS.md`, Phase 1 decisions); tokens and screens proposed.
> **Authoritative for:** UI rules, tokens, shared components, representative screens, navigation, Arabic status labels.
> **See also:** PROJECT_CONSTITUTION.md §9, PRD.md (Prototype scope), TESTING_STRATEGY.md T29. Index: `docs/README.md`.

## Mandatory
All screens, labels, buttons, validation, empty states, alerts, accessibility names and printed invoices in Arabic. Preserve KOI name, SKU, brand and reference codes as data. `<html lang="ar" dir="rtl">`. Almarai 300/400/700/800, preferably self-hosted from a licensed source; font-display swap. No font binaries bundled in this pack. Right sidebar; logical CSS properties; isolate LTR SKU/phone/amount fields with dir=ltr or bdi where needed. No Livewire. Blade SSR, proposed Tailwind/Alpine/vanilla JS; server remains authoritative. No separate English UI or locale toggle.

## Proposed tokens
Primary #183D38; secondary #38796D; accent #D4B69D; background #F7F8F5; surface #FFFFFF; text #1F2937; success #166534; warning #92400E; danger #B91C1C. Verify contrast before finalizing. Radius 8–12px; spacing 4/8/12/16/24/32; responsive layout, clear focus indicators, accessible labels. EGP formatted e.g. 1,250.00 ج.م; Western digits proposed; dates DD/MM/YYYY in Cairo. Avoid relying on color alone for status.

## Shared components
App shell, right navigation, page title/action bar, KPI cards, paginated table, filters, status labels, invoice line editor, amount field, confirm dialog, inline errors, empty/error/loading state, toast, audit timeline and print layout. Forms retain entered data after validation. Destructive or irreversible actions show impact and require reason/confirmation. Disable duplicate submits in UI but enforce idempotency server-side.

## Representative screens (prototype only)
1. لوحة التحكم: period selector, مبيعات، مجمل الربح، صافي الربح قبل الضريبة، السيولة، مستحقات الشحن والموردين، قيمة المخزون; sales by channel, pending orders, discrepancies. Distinguish revenue from cash.
2. المنتجات والمخزون: SKU/name filters, supplier offers separate from owned/reserved/available/transit quantities; expiry and stock alerts; product detail with supplier costs.
3. فاتورة مشتريات: supplier/date/reference, editable lines, discounts, tax if approved, costs, totals, attachments; separate ownership receipt and payment actions.
4. تفاصيل الطلب: customer/address, channel, line snapshots, allocations, fulfillment/payment/settlement states, status history, valid actions and contribution; hide unauthorized cost data.
5. تسوية شركة الشحن: courier/date, shipment rows, collected amounts, fees, remittance, difference and approval; show outstanding and prevent duplicate allocation.
6. المصروفات: searchable list, category, amount, date, beneficiary, payment status, related document, attachment; distinguish draft and posted.

## Navigation
لوحة التحكم؛ المنتجات؛ الموردون؛ المشتريات؛ المخزون؛ طلبات الموقع؛ مبيعات الجملة؛ العملاء والصيدليات؛ الشحن؛ المرتجعات؛ تسويات الشحن؛ المصروفات؛ الخزينة والحسابات؛ التقارير؛ الإعدادات. Hide unauthorized entries but enforce authorization on server. Mobile drawer, responsive forms, horizontally scrollable wide tables. Do not design every page in advance; reuse these patterns.

## Localization samples
pending=قيد المراجعة; confirmed=مؤكد; shipped=تم الشحن; delivered=تم التسليم; cancelled=ملغى; paid=مدفوع; partially_paid=مدفوع جزئيًا; unpaid=غير مدفوع; outstanding=مستحق; settled=تمت التسوية. Translate according to state dimension; no raw enum strings in UI. Arabic error example: الكمية المتاحة لا تكفي لإتمام العملية.
