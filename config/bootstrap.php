<?php

$salviaEnvFile = dirname(__DIR__) . '/.env';

if (is_file($salviaEnvFile) && is_readable($salviaEnvFile)) {
    foreach (file($salviaEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $salviaLine) {
        $salviaLine = trim($salviaLine);

        if ($salviaLine === '' || $salviaLine[0] === '#' || strpos($salviaLine, '=') === false) {
            continue;
        }

        list($salviaKey, $salviaValue) = explode('=', $salviaLine, 2);
        $salviaKey = trim($salviaKey);
        $salviaValue = trim($salviaValue);

        if (strlen($salviaValue) >= 2) {
            $salviaFirst = $salviaValue[0];
            $salviaLast = substr($salviaValue, -1);

            if (($salviaFirst === '"' && $salviaLast === '"') || ($salviaFirst === "'" && $salviaLast === "'")) {
                $salviaValue = substr($salviaValue, 1, -1);
            }
        }

        if ($salviaKey !== '' && getenv($salviaKey) === false) {
            putenv($salviaKey . '=' . $salviaValue);
            $_ENV[$salviaKey] = $salviaValue;
        }
    }
}

$salviaConfig = require __DIR__ . '/app.php';
date_default_timezone_set($salviaConfig['app']['timezone']);

require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Response.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Csrf.php';
require_once __DIR__ . '/../app/Core/Validator.php';
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Models/Model.php';
require_once __DIR__ . '/../app/Models/MaintenanceRequest.php';
require_once __DIR__ . '/../app/Models/FacilityBooking.php';
require_once __DIR__ . '/../app/Services/MaintenanceService.php';
require_once __DIR__ . '/../app/Services/FacilityService.php';
require_once __DIR__ . '/../app/Services/NoticeService.php';
require_once __DIR__ . '/../app/Services/ParkingService.php';
require_once __DIR__ . '/../app/Services/UploadService.php';
require_once __DIR__ . '/../app/Services/PaymentService.php';
require_once __DIR__ . '/../app/Services/MailService.php';

Auth::start();
Csrf::start();

try {
    $conn = Database::getInstance()->getConnection();
} catch (Throwable $e) {
    error_log('Application database startup failed: ' . $e->getMessage());
    http_response_code(500);

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Service Temporarily Unavailable</title><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:Arial,sans-serif;background:#eef4fb;color:#1f2937}.card{max-width:520px;background:#fff;border-radius:16px;padding:32px;box-shadow:0 16px 40px rgba(13,71,161,.18)}h1{margin:0 0 12px;color:#0d47a1;font-size:24px}p{margin:0;line-height:1.6;color:#607082}</style></head><body><div class="card"><h1>Service Temporarily Unavailable</h1><p>The apartment system cannot connect to its database right now. Please try again shortly. If the problem continues, contact the administrator.</p></div></body></html>';
    exit;
}
