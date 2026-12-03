<?php

return [

    'title' => 'القيود اليومية',
    'index_subtitle' => 'سجل القيود المرحّلة في دفتر الأستاذ. القيود المرحّلة لا تُعدَّل ولا تُحذف.',
    'show_title' => 'القيد :number',
    'show_crumb' => 'تفاصيل القيد',
    'reversal_description' => 'عكس القيد :number',

    'search_label' => 'البحث برقم القيد',
    'search_placeholder' => 'ابحث برقم القيد',
    'empty' => 'لا توجد قيود مرحّلة بعد.',
    'empty_filtered' => 'لا توجد قيود مطابقة لبحثك.',
    'view_named' => 'عرض القيد :number',

    'fields' => [
        'number' => 'رقم القيد',
        'business_date' => 'تاريخ القيد',
        'date_from' => 'من تاريخ',
        'date_to' => 'إلى تاريخ',
        'source' => 'المصدر',
        'purpose' => 'الغرض',
        'description' => 'البيان',
        'amount' => 'المبلغ',
        'status' => 'الحالة',
        'posted_at' => 'وقت الترحيل',
        'actor' => 'بواسطة',
        'account' => 'الحساب',
        'debit' => 'مدين',
        'credit' => 'دائن',
        'line_description' => 'بيان السطر',
        'total' => 'الإجمالي',
        'actions' => 'الإجراءات',
    ],

    'statuses' => [
        'draft' => 'مسودة',
        'posted' => 'مرحّل',
    ],

    // Source types and purposes are registered here by each posting module.
    'sources' => [
        'journal_entry' => 'قيد يومية',
        'purchase_invoice' => 'فاتورة شراء',
        'sales_order' => 'فاتورة بيع',
        'other' => 'مصدر آخر',
    ],

    'purposes' => [
        'reversal' => 'عكس قيد',
        'cash_purchase' => 'شراء نقدي',
        'cash_sale' => 'بيع جملة نقدي',
        'other' => 'أخرى',
    ],

    'reversal_badge' => 'قيد عكسي',
    'reversed_badge' => 'تم عكسه',
    'reverses' => 'هذا القيد يعكس القيد',
    'reversed_by' => 'تم عكس هذا القيد بالقيد',
    'system_actor' => 'النظام',
    'summary' => 'بيانات القيد',
    'lines' => 'سطور القيد',

    'errors' => [
        'invalid_source' => 'بيانات مصدر القيد غير صالحة.',
        'invalid_date' => 'تاريخ القيد غير صالح.',
        'too_few_lines' => 'يجب أن يحتوي القيد على سطرين على الأقل.',
        'invalid_amount' => 'مبالغ القيد يجب أن تكون أرقامًا عشرية بحد أقصى خانتين.',
        'one_side' => 'يجب أن يحتوي كل سطر على مبلغ موجب في جانب واحد فقط (مدين أو دائن).',
        'unbalanced' => 'القيد غير متوازن: إجمالي المدين لا يساوي إجمالي الدائن.',
        'account_not_postable' => 'أحد الحسابات غير موجود أو مؤرشف أو لا يقبل الترحيل.',
        'conflict' => 'يوجد قيد مرحّل لنفس المصدر بمحتوى مختلف. يجب عكسه وترحيل قيد بديل.',
        'reason_required' => 'يجب ذكر سبب عكس القيد.',
        'not_posted' => 'لا يمكن عكس قيد غير مرحّل.',
        'reverse_reversal' => 'لا يمكن عكس قيد عكسي؛ يُرحَّل قيد بديل بدلًا من ذلك.',
        'already_reversed' => 'تم عكس هذا القيد من قبل.',
    ],

];
