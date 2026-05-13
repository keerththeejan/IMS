<?php
/**
 * Session Manager Class
 */

class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => SESSION_TIMEOUT,
                'path' => '/',
                'secure' => (APP_ENV === 'production'),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
    }

    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    public static function has($key) {
        return isset($_SESSION[$key]);
    }

    public static function remove($key) {
        unset($_SESSION[$key]);
    }

    public static function destroy() {
        session_destroy();
        $_SESSION = [];
    }

    public static function regenerate() {
        session_regenerate_id(true);
    }

    public static function setTimeout() {
        if (isset($_SESSION['last_activity'])) {
            $elapsed = time() - $_SESSION['last_activity'];
            if ($elapsed > SESSION_TIMEOUT) {
                self::destroy();
                return false;
            }
        }
        $_SESSION['last_activity'] = time();
        return true;
    }

    // Backward-compatible alias used by entrypoint.
    public static function validateSessionTimeout() {
        return self::setTimeout();
    }

    public static function getUser() {
        return self::get('user', null);
    }

    public static function setUser($user) {
        self::set('user', $user);
        self::set('user_id', $user['id'] ?? null);
    }

    public static function isLoggedIn() {
        if (self::has('user') && self::get('user') !== null) {
            return true;
        }
        return !empty(self::get('user_id'));
    }

    public static function generateCSRFToken() {
        if (!self::has('csrf_token')) {
            self::set('csrf_token', bin2hex(random_bytes(CSRF_TOKEN_LENGTH / 2)));
        }
        return self::get('csrf_token');
    }

    public static function verifyCSRFToken($token) {
        return hash_equals(self::get('csrf_token', ''), $token);
    }
}
