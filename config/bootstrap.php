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
require_once __DIR__ . '/../app/Observers/ObserverInterface.php';
require_once __DIR__ . '/../app/Core/EventSubject.php';
require_once __DIR__ . '/../app/Models/Model.php';
require_once __DIR__ . '/../app/Models/MaintenanceRequest.php';
require_once __DIR__ . '/../app/Models/FacilityBooking.php';
require_once __DIR__ . '/../app/Models/Notification.php';
require_once __DIR__ . '/../app/Services/NotificationService.php';
require_once __DIR__ . '/../app/Observers/NotificationObserver.php';
require_once __DIR__ . '/../app/Services/MaintenanceService.php';
require_once __DIR__ . '/../app/Services/FacilityService.php';
require_once __DIR__ . '/../app/Services/NoticeService.php';
require_once __DIR__ . '/../app/Services/ParkingService.php';
require_once __DIR__ . '/../app/Services/UploadService.php';
require_once __DIR__ . '/../app/Services/PaymentService.php';
require_once __DIR__ . '/../app/Services/MailService.php';

Auth::start();
Csrf::start();

$conn = Database::getInstance()->getConnection();
