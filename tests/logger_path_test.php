<?php
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Logger;

$testDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mane-logger-' . bin2hex(random_bytes(6));
$logPath = $testDir . DIRECTORY_SEPARATOR . 'absolute.log';
putenv('LOG_PATH=' . $logPath);

try {
    Logger::init();
    Logger::info('Absolute path regression test');

    if (!is_file($logPath)) {
        throw new RuntimeException('Logger did not create the configured absolute log file: ' . $logPath);
    }
} finally {
    if (is_file($logPath)) {
        unlink($logPath);
    }
    if (is_dir($testDir)) {
        rmdir($testDir);
    }
}

echo "Logger absolute path test passed.\n";
