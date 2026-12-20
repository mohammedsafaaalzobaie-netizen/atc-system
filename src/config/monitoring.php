<?php

return [

    // عدد أيام الاحتفاظ بسجلات الترافيك (يحذف الأقدم أمر model:prune المجدول)
    'log_retention_days' => (int) env('MONITORING_LOG_RETENTION_DAYS', 30),

    // اسم الطابور الذي تُرسل إليه مهام الفحص
    'queue' => env('MONITORING_QUEUE', 'default'),

    // عدد مرات الفشل المتتالية قبل اعتبار الجهاز Offline (قبلها يظهر Warning)
    'failures_before_offline' => 3,

    // حدود التحذير (نسبة مئوية)
    'thresholds' => [
        'cpu'         => 90,
        'memory'      => 90,
        'packet_loss' => 20,
    ],

    'ping' => [
        'count'   => 3,   // عدد الحزم لجهاز ICMP
        'timeout' => 1,   // ثانية لكل حزمة
    ],

    // المنطقة الزمنية لعرض الأوقات في الواجهة والتنبيهات
    'display_timezone' => env('MONITORING_DISPLAY_TIMEZONE', 'Asia/Baghdad'),

    // تنبيهات انقطاع الأجهزة ورجوعها (تبقى معطّلة حتى تُضبط قناة واحدة على الأقل)
    'alerts' => [
        'enabled'  => (bool) env('DEVICE_ALERTS_ENABLED', false),
        // إيميل واحد أو أكثر مفصولة بفواصل (يحتاج إعداد MAIL_* في .env)
        'mail_to'  => env('DEVICE_ALERTS_MAIL_TO'),
        'telegram' => [
            'bot_token' => env('DEVICE_ALERTS_TELEGRAM_BOT_TOKEN'),
            // chat id واحد أو أكثر مفصولة بفواصل
            'chat_id'   => env('DEVICE_ALERTS_TELEGRAM_CHAT_ID'),
        ],
    ],

    'tcp_timeout' => 3,   // ثوانٍ، لفحص ssh و rest_api

    'mikrotik' => [
        'timeout' => 5,
    ],

    'snmp' => [
        'timeout_us'        => 1_500_000, // ميكروثانية
        'retries'           => 1,
        // اجلب CPU والذاكرة (أوامر إضافية؛ أوقفها إن كان الجهاز لا يدعمها لتسريع الفحص)
        'collect_resources' => true,
    ],

];
