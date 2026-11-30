<?php
/**
 * Application configuration (NOT web-accessible: protected by .htaccess and
 * kept outside /public). Edit these values for every new customer demo.
 */
return [
    'name'     => 'سامانه مدیریت ارتباط با مشتری',
    'company'  => 'شرکت فناوری نوین‌پارس',

    // Sub-folder URL path when the app is not served from the domain root,
    // e.g. '/crm'. Leave empty ('') for auto-detection / domain root.
    'base_url' => '/service-crm',

    'timezone' => 'Asia/Tehran',
    'debug'    => false,          // true = show error details (development only!)
    'currency' => 'تومان',
    'per_page' => 15,

    'session' => [
        'name'         => 'SVCCRMSESS',
        'idle_timeout' => 7200,   // seconds of inactivity before auto-logout
    ],

    'login_throttle' => [
        'max_attempts' => 5,      // failed attempts ...
        'window'       => 600,    // ... within this many seconds lock the login
    ],
];
