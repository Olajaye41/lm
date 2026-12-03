<?php

namespace App;

use App\Models\User;

class Auth
{
    public static function init(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::configureSessionSavePath();
            // Secure session cookie settings
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Store file-based PHP sessions under app storage when writable so shared
     * hosting environments with restrictive or unshared default save paths
     * persist sessions and CSRF tokens reliably across requests.
     */
    private static function configureSessionSavePath(): void
    {
        if (ini_get('session.save_handler') !== 'files') {
            return;
        }

        $storagePath = rtrim((string) Config::get('STORAGE_PATH', __DIR__ . '/../storage'), '/\\');
        $sessionPath = $storagePath . DIRECTORY_SEPARATOR . 'sessions';

        if (!is_dir($sessionPath)) {
            @mkdir($sessionPath, 0770, true);
        }

        if (is_dir($sessionPath) && is_writable($sessionPath)) {
            session_save_path($sessionPath);
        }
    }

    public static function login(User $user): void
    {
        self::init();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        self::init();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '',
                time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public static function user(): ?User
    {
        self::init();
        $userId = $_SESSION['user_id'] ?? null;
        
        if ($userId === null && php_sapi_name() === 'cli') {
            $userId = 1;
        }

        if ($userId === null) {
            return null;
        }

        return User::find((int)$userId);
    }

    public static function isAdmin(?User $user = null): bool
    {
        $user = $user ?: self::user();
        if (!$user) {
            return false;
        }
        if ($user->account_source === 'course_registration_api') {
            return false;
        }
        return str_contains(strtolower($user->username), 'instructor') ||
               str_contains(strtolower($user->username), 'admin') ||
               str_contains(strtolower($user->department), 'teacher') ||
               str_contains(strtolower($user->department), 'admin');
    }

    public static function getCsrfToken(): string
    {
        self::init();
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function verifyCsrfToken(): bool
    {
        self::init();
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (empty($token)) {
            $rawInput = json_decode(file_get_contents('php://input'), true);
            $token = $rawInput['_csrf'] ?? '';
        }

        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
