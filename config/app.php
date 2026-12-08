<?php

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'database' => getenv('DB_NAME') ?: 'salviaapartment',
        'charset' => 'utf8mb4',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
    ],
    'app' => [
        'name' => 'SALVIA MANAGEMENT SYSTEM 2.0',
        'timezone' => 'Asia/Kuala_Lumpur',
        'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    ],
    'mail' => [
        'host' => getenv('SMTP_HOST') ?: '',
        'username' => getenv('SMTP_USER') ?: '',
        'password' => getenv('SMTP_PASS') ?: '',
        'port' => (int) (getenv('SMTP_PORT') ?: 587),
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
        'from_email' => getenv('MAIL_FROM_EMAIL') ?: '',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'Salvia Apartment Management System',
    ],
];
