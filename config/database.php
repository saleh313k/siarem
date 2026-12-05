<?php
/**
 * اتصال پایگاه‌داده. مقدارها از `.env` خوانده می‌شوند (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS).
 * این فایل بیرون از public است و با .htaccess محافظت می‌شود؛ هیچ رمزی را در آن ننویسید.
 */
return [
    'host'     => (string)env('DB_HOST', '127.0.0.1'),
    'port'     => (int)env('DB_PORT', 3306),
    'database' => (string)env('DB_NAME', 'siarem'),
    'username' => (string)env('DB_USER', 'root'),
    'password' => (string)env('DB_PASS', ''),
    'charset'  => 'utf8mb4',
];
