<?php

namespace App;

use Throwable;

class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        Logger::warning("PHP Notice/Warning: {$message} in {$file}:{$line}");
        return true;
    }

    public static function handleException(Throwable $e): void
    {
        $incidentId = substr(md5(uniqid('', true)), 0, 8);
        Logger::error("Uncaught Exception [{$incidentId}]: " . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        if (php_sapi_name() === 'cli') {
            echo "\n[ERROR] An error occurred: {$e->getMessage()} (Incident ID: {$incidentId})\n";
            exit(1);
        }

        http_response_code(500);

        if (Config::isDebug()) {
            echo "<h1>Application Error (Debug Mode)</h1>";
            echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><strong>Location:</strong> " . htmlspecialchars($e->getFile()) . ":" . $e->getLine() . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        } else {
            echo "<!DOCTYPE html><html lang='en'><head><title>System Error | Mane LMS</title><link rel='stylesheet' href='/css/app.css'></head><body>";
            echo "<div class='container my-5 text-center p-5 bg-white border rounded shadow-sm' style='max-width: 600px; margin: 5rem auto;'>";
            echo "<h1 class='text-danger mb-3'>System Error (500)</h1>";
            echo "<p class='text-muted mb-4'>An unexpected error occurred while processing your request. The incident has been recorded.</p>";
            echo "<p class='small text-muted'>Incident Reference: <code>{$incidentId}</code></p>";
            echo "<a href='/' class='btn btn-primary mt-3'>Return to Dashboard</a>";
            echo "</div></body></html>";
        }
        exit(1);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $incidentId = substr(md5(uniqid('', true)), 0, 8);
            Logger::error("Fatal Error [{$incidentId}]: {$error['message']} in {$error['file']}:{$error['line']}");
        }
    }
}
