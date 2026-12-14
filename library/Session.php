<?php
class Session
{
    public static function put($key, $value) {
        if (!isset($key)) return false;
        return $_SESSION[$key] = $value;
    }

    public static function get($key) {
        if (!isset($key)) return false;
        return self::check($key) ? $_SESSION[$key] : '';
    }

    public static function check($key) {
        return isset($_SESSION[$key]);
    }

    public static function delete($key) {
        if (!isset($key)) return false;
        unset($_SESSION[$key]);
        return true;
    }

    public static function start($name = null) {
        if (session_status() !== PHP_SESSION_NONE) return;
        if ($name) session_name($name);
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function regenerate() {
        session_regenerate_id(true);
        $_SESSION['last_activity'] = time();
    }

    // True if idle longer than $seconds; otherwise refreshes the timer.
    public static function isIdle($seconds) {
        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $seconds) {
            return true;
        }
        $_SESSION['last_activity'] = time();
        return false;
    }

    public static function destroy() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function csrfToken() {
        if (empty($_SESSION['csrf_secure'])) {
            $_SESSION['csrf_secure'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_secure'];
    }

    public static function csrfValid($token) {
        return is_string($token) && !empty($_SESSION['csrf_secure'])
            && hash_equals($_SESSION['csrf_secure'], $token);
    }
}