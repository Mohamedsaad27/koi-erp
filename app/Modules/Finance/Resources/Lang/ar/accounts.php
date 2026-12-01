<?php

return [

    'title' => 'دليل الحسابات',
    'index_subtitle' => 'الحسابات المعتمدة للترحيل في دفتر الأستاذ.',
    'proposed_notice' => 'هذا الدليل مقترح مبدئي بانتظار اعتماد المحاسب، ولا يتضمن حسابات ضرائب.',
    'edit_title' => 'تعديل اسم الحساب: :code',
    'edit_crumb' => 'تعديل اسم حساب',
    'edit_subtitle' => 'يمكن تعديل الاسم فقط. رمز الحساب ونوعه ثابتان.',
    'edit_named' => 'تعديل اسم الحساب :name',
    'empty' => 'لم يتم إعداد دليل الحسابات بعد.',
    'header_badge' => 'حساب تجميعي',
    'treasury_badge' => 'حساب خزينة',
    'treasury_rename_note' => 'هذا الحساب مرتبط بحساب خزينة، ويُعدَّل اسمه من شاشة حسابات الخزينة.',

    'fields' => [
        'code' => 'رمز الحساب',
        'name' => 'اسم الحساب',
        'type' => 'نوع الحساب',
        'normal_balance' => 'الطبيعة',
        'posting' => 'الترحيل',
        'status' => 'الحالة',
        'actions' => 'الإجراءات',
    ],

    'posting' => [
        'allowed' => 'يقبل الترحيل',
        'not_allowed' => 'لا يقبل الترحيل',
    ],

    'types' => [
        'asset' => 'أصول',
        'liability' => 'التزامات',
        'equity' => 'حقوق ملكية',
        'revenue' => 'إيرادات',
        'expense' => 'مصروفات',
    ],

    'normal_balances' => [
        'debit' => 'مدين',
        'credit' => 'دائن',
        'either' => 'مدين أو دائن',
    ],

    'sections' => [
        'details' => 'بيانات الحساب',
    ],

    'messages' => [
        'renamed' => 'تم حفظ اسم الحساب.',
    ],

    'errors' => [
        'rename_via_financial_account' => 'هذا الحساب مرتبط بحساب خزينة؛ عدّل الاسم من شاشة حسابات الخزينة.',
    ],

];
