<?php

declare(strict_types=1);

return [

    'accepted' => 'يجب قبول :attribute.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'boolean' => 'يجب أن تكون قيمة :attribute صحيحة أو خاطئة.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'date' => 'يجب أن يكون :attribute تاريخًا صحيحًا.',
    'declined' => 'يجب رفض :attribute.',
    'different' => 'يجب أن يكون :attribute و :other مختلفين.',
    'email' => 'يجب أن يكون :attribute بريدًا إلكترونيًا صحيحًا.',
    'exists' => ':attribute المحدد غير موجود.',
    'in' => ':attribute المحدد غير صحيح.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'max' => [
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عنصر.',
        'file' => 'يجب ألا يزيد حجم :attribute على :max كيلوبايت.',
        'numeric' => 'يجب ألا يزيد :attribute على :max.',
        'string' => 'يجب ألا يزيد :attribute على :max حرفًا.',
    ],
    'min' => [
        'array' => 'يجب أن يحتوي :attribute على :min عنصر على الأقل.',
        'file' => 'يجب ألا يقل حجم :attribute عن :min كيلوبايت.',
        'numeric' => 'يجب أن يكون :attribute :min على الأقل.',
        'string' => 'يجب ألا يقل :attribute عن :min أحرف.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'same' => 'يجب أن يتطابق :attribute مع :other.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'unique' => ':attribute مستخدم من قبل.',
    'lowercase' => 'يجب أن يكون :attribute بأحرف صغيرة.',
    'not_in' => ':attribute المحدد غير صحيح.',

    'custom' => [
        'email' => [
            'unique' => 'هذا البريد الإلكتروني مسجل بالفعل.',
        ],
    ],

    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'role' => 'نوع الحساب',
        'pharmacy_name' => 'اسم الصيدلية',
        'address' => 'العنوان',
        'phone' => 'رقم الهاتف',
        'active' => 'المادة الفعالة',
        'quantity' => 'الكمية',
        'price' => 'السعر',
        'medicine_id' => 'الدواء',
        'status' => 'الحالة',
        'pharmacy_id' => 'الصيدلية',
        'remember' => 'تذكرني',
    ],

];
