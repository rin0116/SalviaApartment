<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::requireLogin('login.php');

$userType = Auth::type();

if ($userType === 'owner') {
    Response::redirect('owner_dashboard.php');
}

if ($userType === 'admin') {
    Response::redirect('admin_dashboard.php');
}

if ($userType === 'staff') {
    Response::redirect('staff_dashboard.php');
}

Auth::logout();
Response::redirect('login.php');
