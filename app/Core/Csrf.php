<?php

final class Csrf
{
    public static function start()
    {
        Auth::start();

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function token()
    {
        self::start();

        return $_SESSION['csrf_token'];
    }

    public static function field()
    {
        return '<input type="hidden" name="csrf_token" value="' . Response::e(self::token()) . '">';
    }

    public static function validate($token)
    {
        self::start();

        if (!is_string($token)) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireValid()
    {
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : (isset($_GET['csrf_token']) ? $_GET['csrf_token'] : null);

        if (!self::validate($token)) {
            http_response_code(419);
            exit('Your session has expired or the form token is invalid. Please refresh the page and try again.');
        }
    }
}
