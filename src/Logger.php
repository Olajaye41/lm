<?php

namespace App;

class Logger
{
    private static ?string $logFile = null;

    public static function init(): void
    {
        $path = Config::get('LOG_PATH', __DIR__ . '/../storage/logs/app.log');
        if (!self::isAbsolutePath($path)) {
            $path = __DIR__ . '/../' . $path;
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        self::$logFile = $path;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1
            || str_starts_with($path, '\\\\');
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        if (self::$logFile === null) {
            self::init();
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
        $line = "[{$timestamp}] [{$level}] {$message}{$contextStr}\n";

        // Write to log file
        file_put_contents(self::$logFile, $line, FILE_APPEND | LOCK_EX);

        // Also write to stderr if in CLI or container environment
        if (php_sapi_name() === 'cli' || getenv('DOCKER_CONTAINER')) {
            file_put_contents('php://stderr', $line);
        }
    }

    public static function info(string $msg, array $ctx = []): void { self::log('INFO', $msg, $ctx); }
    public static function debug(string $msg, array $ctx = []): void { self::log('DEBUG', $msg, $ctx); }
    public static function warning(string $msg, array $ctx = []): void { self::log('WARNING', $msg, $ctx); }
    public static function error(string $msg, array $ctx = []): void { self::log('ERROR', $msg, $ctx); }
}
