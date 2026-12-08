<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::requireRole('owner', 'login.php');
Response::redirect('select_datetime.php');
