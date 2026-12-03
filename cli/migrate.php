<?php

/**
 * CLI Database Migration & Seeding Utility
 * Usage: php cli/migrate.php [--fresh] [--seed]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
    if (file_exists($file)) require $file;
});

use App\Config;
use App\Database;
use App\Logger;

Config::load();
Logger::init();

echo "========================================================\n";
echo "   Mane LMS - Production Migration Tool  \n";
echo "========================================================\n";

$driver = Config::get('DB_CONNECTION', 'sqlite');
echo "Target Driver: [{$driver}]\n";
echo "Host: " . Config::get('DB_HOST') . "\n";
echo "Database: " . Config::get('DB_DATABASE') . "\n\n";

try {
    $startTime = microtime(true);
    echo "Running migrations...\n";
    Database::migrateAndSeed();
    $duration = round((microtime(true) - $startTime) * 1000, 2);
    
    echo "✓ Migration and seeding completed successfully in {$duration}ms.\n";
    Logger::info("Production database migration executed successfully ({$duration}ms).");
    exit(0);
} catch (\Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    Logger::error("Production database migration error: " . $e->getMessage());
    exit(1);
}
