<?php

require_once __DIR__ . '/config/bootstrap.php';

Auth::logout();
Response::redirect('login.php');
