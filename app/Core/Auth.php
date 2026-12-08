<?php

final class Auth
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function attempt($username, $password)
    {
        $username = trim((string) $username);
        $password = (string) $password;

        if ($username === '' || $password === '') {
            return null;
        }

        $conn = Database::getInstance()->getConnection();
        $stmt = $conn->prepare('SELECT id, username, password, user_type, full_name, house_unit FROM users WHERE username = ? LIMIT 1');

        if (!$stmt) {
            error_log('Login prepare failed: ' . $conn->error);
            throw new RuntimeException('Login is temporarily unavailable.');
        }

        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$user) {
            return null;
        }

        $verified = self::verifyPassword($user['password'], $password, function ($hash) use ($conn, $user) {
            $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            if (!$update) {
                return;
            }

            $id = (int) $user['id'];
            $update->bind_param('si', $hash, $id);
            $update->execute();
            $update->close();
        });

        if (!$verified) {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    public static function verifyPassword($stored, $plain, $onRehash = null)
    {
        $stored = (string) $stored;
        $plain = (string) $plain;
        $info = password_get_info($stored);

        if (!empty($info['algo'])) {
            if (!password_verify($plain, $stored)) {
                return false;
            }

            if (password_needs_rehash($stored, PASSWORD_DEFAULT) && is_callable($onRehash)) {
                $onRehash(password_hash($plain, PASSWORD_DEFAULT));
            }

            return true;
        }

        if (!hash_equals($stored, $plain)) {
            return false;
        }

        if (is_callable($onRehash)) {
            $onRehash(password_hash($plain, PASSWORD_DEFAULT));
        }

        return true;
    }

    public static function hashPassword($plain)
    {
        return password_hash((string) $plain, PASSWORD_DEFAULT);
    }

    public static function login(array $user)
    {
        self::start();
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['username'] = $user['username'];

        if (isset($user['full_name'])) {
            $_SESSION['full_name'] = $user['full_name'];
        }

        if (isset($user['house_unit'])) {
            $_SESSION['house_unit'] = $user['house_unit'];
        }
    }

    public static function check()
    {
        self::start();

        return isset($_SESSION['user_id'], $_SESSION['user_type']);
    }

    public static function id()
    {
        self::start();

        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function type()
    {
        self::start();

        return isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
    }

    public static function is($roles)
    {
        return self::check() && in_array(self::type(), (array) $roles, true);
    }

    public static function requireLogin($loginUrl = 'login.php')
    {
        if (!self::check()) {
            Response::redirect($loginUrl);
        }
    }

    public static function requireRole($roles, $loginUrl = 'login.php')
    {
        if (!self::check()) {
            Response::redirect($loginUrl);
        }

        if (!self::is($roles)) {
            Response::redirect($loginUrl);
        }
    }

    public static function logout()
    {
        self::start();

        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );

        $_SESSION = [];
        session_destroy();
    }
}
