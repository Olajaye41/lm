<?php

namespace App;

class Config
{
    private static array $config = [];
    private static bool $loaded = false;

    public static function load(?string $envFile = null): void
    {
        if (self::$loaded && $envFile === null) {
            return;
        }

        $envFile = $envFile ?: __DIR__ . '/../.env';

        // Set baseline defaults
        self::$config = [
            'APP_NAME' => 'Mane LMS',
            'APP_ENV' => 'production', // 'production' or 'development'
            'APP_DEBUG' => false,
            'APP_URL' => 'http://localhost:8080',
            'APP_SECRET' => 'moodle_learning_delivery_secret_key_32_bytes_min',

            // Database
            'DB_CONNECTION' => 'sqlite', // 'sqlite', 'pgsql', 'mysql'
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '5432',
            'DB_DATABASE' => __DIR__ . '/../storage/app.sqlite',
            'DB_USERNAME' => '',
            'DB_PASSWORD' => '',

            // Storage & Logging
            'STORAGE_PATH' => __DIR__ . '/../storage',
            'LOG_PATH' => __DIR__ . '/../storage/logs/app.log',
            'LOG_LEVEL' => 'info', // debug, info, warning, error

            // Cache & Session
            'CACHE_DRIVER' => 'file', // file, redis, memory
            'REDIS_HOST' => '127.0.0.1',
            'REDIS_PORT' => '6379',
            'REDIS_PASSWORD' => null,

            // Standards & Security
            'MAX_UPLOAD_SIZE_MB' => 100,
            'LTI_KEY_FILE' => __DIR__ . '/../storage/lti_keys.json',

            // External course registration account synchronization
            'COURSE_REGISTRATIONS_API_URL' => 'https://mane.barbierandmore.com/api/course-registrations',
            'COURSE_REGISTRATIONS_API_TOKEN' => '',
            'COURSE_REGISTRATIONS_COURSE' => 'reset 3',
            'REGISTRATION_DEFAULT_PASSWORD' => 'Manereset3',
        ];

        // Parse .env if it exists
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || str_starts_with($line, '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    [$key, $val] = explode('=', $line, 2);
                    $key = trim($key);
                    $val = trim($val);
                    // Strip optional quotes
                    $val = trim($val, "\"'");
                    self::$config[$key] = self::castValue($val);
                }
            }
        }

        // Overlay with process environment variables if defined
        foreach (self::$config as $key => $val) {
            $envVal = getenv($key);
            if ($envVal !== false) {
                self::$config[$key] = self::castValue($envVal);
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$loaded) {
            self::load();
        }
        return self::$config[$key] ?? $default;
    }

    public static function isProduction(): bool
    {
        return self::get('APP_ENV') === 'production';
    }

    public static function isDebug(): bool
    {
        return (bool)self::get('APP_DEBUG', false);
    }

    private static function castValue(string $val): mixed
    {
        return match (strtolower($val)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => is_numeric($val) ? ($val + 0) : $val
        };
    }
}
