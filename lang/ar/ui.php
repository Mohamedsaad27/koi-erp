<?php

/*
| Shared interface strings for the application shell and common components.
| Module-specific strings live in each module's Resources/Lang/ar directory.
*/

return [

    'app_name' => 'KOI ERP',
    'brand' => 'كوي',
    'brand_subtitle' => 'نظام إدارة الأعمال',
    'breadcrumb' => 'مسار التنقل',
    'not_available_yet' => 'غير متاح بعد',
    'currency' => 'ج.م',

    'record_statuses' => [
        'active' => 'نشط',
        'archived' => 'مؤرشف',
    ],

    'record_status' => [
        'title' => 'حالة السجل',
        'archive' => 'أرشفة',
        'restore' => 'إعادة التفعيل',
        'reason' => 'السبب',
        'reason_hint' => 'اختياري، ويُسجَّل في سجل التدقيق.',
        'archive_warning' => 'السجل المؤرشف لا يظهر في القوائم الاختيارية للعمليات الجديدة، وتبقى بياناته وسجلاته السابقة كما هي.',
        'all' => 'كل الحالات',
        'archived_message' => 'تمت الأرشفة.',
        'restored_message' => 'تمت إعادة التفعيل.',
    ],

    'nav' => [
        'label' => 'القائمة الرئيسية',
        'dashboard' => 'لوحة التحكم',
        'users' => 'المستخدمون',
        'products' => 'المنتجات',
        'categories' => 'التصنيفات',
        'brands' => 'الماركات',
        'locations' => 'مواقع المخزون',
        'stock' => 'أرصدة المخزون',
        'purchase_invoices' => 'فواتير الشراء',
        'wholesale_sales' => 'مبيعات الجملة',
        'cod_orders' => 'طلبات الدفع عند الاستلام',
        'sales_returns' => 'مرتجعات المبيعات',
        'shipments' => 'الشحنات',
        'couriers' => 'شركات الشحن',
        'suppliers' => 'الموردون',
        'customers' => 'العملاء',
        'chart_of_accounts' => 'دليل الحسابات',
        'financial_accounts' => 'حسابات الخزينة',
        'journals' => 'القيود اليومية',
        'open_menu' => 'فتح القائمة',
        'close_menu' => 'إغلاق القائمة',
        'collapse_sidebar' => 'طي القائمة الجانبية',
        'expand_sidebar' => 'توسيع القائمة الجانبية',
        'skip_to_content' => 'الانتقال إلى المحتوى',
        'groups' => [
            'overview' => 'نظرة عامة',
            'catalog' => 'الكتالوج والمخزون',
            'purchasing' => 'المشتريات',
            'sales' => 'المبيعات',
            'partners' => 'الموردون والعملاء',
            'finance' => 'المالية',
            'settings' => 'الإعدادات والمستخدمون',
        ],
    ],

    'account' => [
        'logout' => 'تسجيل الخروج',
        'signed_in_as' => 'مسجّل الدخول باسم',
    ],

    'dashboard' => [
        'title' => 'لوحة التحكم',
        'welcome' => 'مرحبًا، :name',
        'subtitle' => 'نظرة عامة على أداء النشاط وحالة النظام.',
        'performance' => 'مؤشرات الأداء',
        'performance_note' => 'تظهر القيم بعد بناء وحدات المبيعات والمخزون والحسابات.',
        'channels' => 'المبيعات حسب القناة',
        'channels_note' => 'يظهر توزيع المبيعات بين الموقع ومبيعات الجملة بعد تفعيل وحدة المبيعات.',
        'quick_links' => 'إجراءات سريعة',
        'manage_users' => 'إدارة المستخدمين',
        'operations_note' => 'ستظهر هنا مهام العمليات اليومية عند بناء وحدات المشتريات والمخزون والطلبات.',
        'kpis' => [
            'sales' => 'إيراد المبيعات',
            'net_profit' => 'صافي الربح قبل الضريبة',
            'cash' => 'السيولة المتاحة',
            'inventory' => 'قيمة المخزون المملوك',
        ],
    ],

    'form' => [
        'show_password' => 'إظهار كلمة المرور',
        'hide_password' => 'إخفاء كلمة المرور',
    ],

    'pagination' => [
        'label' => 'التنقل بين الصفحات',
        'range' => 'عرض :from إلى :to من أصل :total',
        'page' => 'صفحة :current من :last',
        'previous' => 'السابق',
        'next' => 'التالي',
    ],

    'actions' => [
        'save' => 'حفظ',
        'save_changes' => 'حفظ التغييرات',
        'cancel' => 'إلغاء',
        'back' => 'رجوع',
        'edit' => 'تعديل',
        'view' => 'عرض',
        'confirm' => 'تأكيد',
        'apply' => 'تطبيق',
        'reset' => 'إعادة تعيين',
        'print' => 'طباعة',
        'close' => 'إغلاق',
    ],

    'logo_alt' => 'شعار كوي لمستحضرات التجميل',

    // Contact block in the footer of printed documents.
    'print_contact' => [
        'whatsapp' => 'واتساب',
        'website' => 'الموقع',
    ],

    // Searchable item picker of invoice line editors.
    'line_picker' => [
        'search' => 'ابحث بالكود أو اسم الصنف أو الباركود',
        'no_results' => 'لا توجد أصناف مطابقة.',
        'unknown' => 'كود غير موجود في الأصناف المتاحة.',
        'available' => 'المتاح:',
    ],

    'table' => [
        'empty' => 'لا توجد بيانات لعرضها.',
    ],

    'errors' => [
        'back_home' => 'العودة إلى لوحة التحكم',
        '401' => ['title' => 'يلزم تسجيل الدخول', 'message' => 'يجب تسجيل الدخول للوصول إلى هذه الصفحة.'],
        '402' => ['title' => 'الدفع مطلوب', 'message' => 'لا يمكن إتمام هذا الطلب.'],
        '4xx' => ['title' => 'طلب غير صالح', 'message' => 'تعذّر تنفيذ الطلب. يرجى التحقق والمحاولة مرة أخرى.'],
        '5xx' => ['title' => 'خطأ في الخادم', 'message' => 'حدث خطأ غير متوقع. يرجى المحاولة لاحقًا.'],
        '403' => ['title' => 'غير مصرح', 'message' => 'ليست لديك صلاحية للوصول إلى هذه الصفحة.'],
        '404' => ['title' => 'الصفحة غير موجودة', 'message' => 'الصفحة التي تبحث عنها غير موجودة أو تم نقلها.'],
        '419' => ['title' => 'انتهت صلاحية الصفحة', 'message' => 'انتهت صلاحية الجلسة. يرجى تحديث الصفحة والمحاولة مرة أخرى.'],
        '429' => ['title' => 'طلبات كثيرة', 'message' => 'أرسلت طلبات كثيرة خلال وقت قصير. يرجى الانتظار ثم المحاولة مرة أخرى.'],
        '500' => ['title' => 'خطأ في الخادم', 'message' => 'حدث خطأ غير متوقع. يرجى المحاولة لاحقًا.'],
        '503' => ['title' => 'الخدمة غير متاحة', 'message' => 'النظام قيد الصيانة حاليًا. يرجى المحاولة لاحقًا.'],
    ],

];
