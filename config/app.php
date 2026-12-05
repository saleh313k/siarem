<?php
/**
 * پیکربندی برنامه. مقدارها از فایل `.env` (در ریشه‌ی پروژه، بیرون از public) خوانده می‌شوند؛
 * فایل `.env.example` را کپی کنید و مقدارها را تنظیم کنید. این فایل را برای هر مشتری تغییر ندهید.
 */
return [
    'name'     => env('APP_NAME', 'Siarem CRM'),
    'company'  => env('APP_COMPANY', 'سیارم'),
    'env'      => env('APP_ENV', 'production'),        // production | development | testing
    'debug'    => (bool)env('APP_DEBUG', false),       // در تولید حتماً false

    // نشانی برنامه. نمونه: https://siarem.ir  یا (نصب در زیرپوشه) /crm  . خالی = تشخیص خودکار
    'base_url' => (string)env('APP_URL', ''),

    // saas = چندمستأجری مشترک | dedicated = نصب اختصاصی یک شرکت
    'deployment' => (string)env('DEPLOYMENT_MODE', 'dedicated'),

    'timezone' => env('APP_TIMEZONE', 'Asia/Tehran'),
    'currency' => env('APP_CURRENCY', 'تومان'),
    'per_page' => (int)env('PER_PAGE', 15),

    // ثبت‌نام عمومی شرکت‌ها (فقط وقتی deployment=saas)
    'registration_enabled' => (bool)env('REGISTRATION_ENABLED', false),

    // فقط پشت پراکسی/لودبالانسر مورد اعتماد true شود (در غیر این صورت هدرهای X-Forwarded-* نادیده گرفته می‌شوند)
    'trust_proxy' => (bool)env('TRUST_PROXY', false),

    'session' => [
        'name'             => env('SESSION_NAME', 'SIAREMSESS'),
        'idle_timeout'     => (int)env('SESSION_IDLE_TIMEOUT', 7200),       // ثانیه بی‌فعالیتی
        'absolute_timeout' => (int)env('SESSION_ABSOLUTE_TIMEOUT', 43200),  // سقف مطلق عمر نشست
    ],

    'login_throttle' => [
        'max_attempts' => (int)env('LOGIN_MAX_ATTEMPTS', 5),
        'window'       => (int)env('LOGIN_WINDOW', 600),
    ],
];
