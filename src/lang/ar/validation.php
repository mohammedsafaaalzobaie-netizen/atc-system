<?php

/*
| Arabic messages for Laravel's built-in validation rules.
| Used when the interface language is Arabic and a form does not give its own message.
*/

return [
    'accepted' => 'يجب قبول حقل :attribute.',
    'array' => 'حقل :attribute يجب أن يكون مصفوفة.',
    'boolean' => 'حقل :attribute يجب أن يكون صحيحاً أو خاطئاً.',
    'confirmed' => 'تأكيد حقل :attribute غير مطابق.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'date' => 'حقل :attribute ليس تاريخاً صحيحاً.',
    'email' => 'حقل :attribute يجب أن يكون بريداً إلكترونياً صحيحاً.',
    'exists' => 'القيمة المختارة في :attribute غير صحيحة.',
    'file' => 'حقل :attribute يجب أن يكون ملفاً.',
    'image' => 'حقل :attribute يجب أن يكون صورة.',
    'in' => 'القيمة المختارة في :attribute غير صحيحة.',
    'integer' => 'حقل :attribute يجب أن يكون رقماً صحيحاً.',
    'ip' => 'حقل :attribute يجب أن يكون عنوان IP صحيحاً.',
    'ipv4' => 'حقل :attribute يجب أن يكون عنوان IPv4 صحيحاً.',
    'mac_address' => 'حقل :attribute ليس عنوان MAC صحيحاً.',
    'max' => [
        'array' => 'حقل :attribute يجب ألا يحتوي أكثر من :max عناصر.',
        'file' => 'حجم :attribute يجب ألا يتجاوز :max كيلوبايت.',
        'numeric' => 'حقل :attribute يجب ألا يكون أكبر من :max.',
        'string' => 'حقل :attribute يجب ألا يتجاوز :max حرفاً.',
    ],
    'mimes' => 'حقل :attribute يجب أن يكون ملفاً من نوع: :values.',
    'min' => [
        'array' => 'حقل :attribute يجب أن يحتوي :min عناصر على الأقل.',
        'file' => 'حجم :attribute يجب أن يكون :min كيلوبايت على الأقل.',
        'numeric' => 'حقل :attribute يجب أن يكون :min على الأقل.',
        'string' => 'حقل :attribute يجب أن يكون :min أحرف على الأقل.',
    ],
    'numeric' => 'حقل :attribute يجب أن يكون رقماً.',
    'password' => [
        'letters' => 'حقل :attribute يجب أن يحتوي حرفاً واحداً على الأقل.',
        'mixed' => 'حقل :attribute يجب أن يحتوي حرفاً كبيراً وحرفاً صغيراً على الأقل.',
        'numbers' => 'حقل :attribute يجب أن يحتوي رقماً واحداً على الأقل.',
        'symbols' => 'حقل :attribute يجب أن يحتوي رمزاً واحداً على الأقل.',
        'uncompromised' => 'كلمة المرور هذه ظهرت في تسريب بيانات. اختر كلمة مرور أخرى.',
    ],
    'regex' => 'صيغة حقل :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_with' => 'حقل :attribute مطلوب عند وجود :values.',
    'required_without' => 'حقل :attribute مطلوب عند عدم وجود :values.',
    'same' => 'حقل :attribute يجب أن يطابق :other.',
    'string' => 'حقل :attribute يجب أن يكون نصاً.',
    'uploaded' => 'تعذّر رفع :attribute. قد يكون الملف أكبر من الحد المسموح.',
    'unique' => 'قيمة :attribute مستخدمة مسبقاً.',
    'url' => 'حقل :attribute يجب أن يكون رابطاً صحيحاً.',

    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'avatar' => 'الصورة الشخصية',
    ],
];
