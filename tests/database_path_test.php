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

use App\Database;

$testDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mane-database-' . bin2hex(random_bytes(6));
$databasePath = $testDir . DIRECTORY_SEPARATOR . 'absolute.sqlite';
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=' . $databasePath);

try {
    $database = Database::getConnection();
    $courseCount = (int)$database->query('SELECT COUNT(*) FROM courses')->fetchColumn();

    if (!is_file($databasePath) || $courseCount < 1) {
        throw new RuntimeException('Database did not initialize at the configured absolute path.');
    }
} finally {
    $instance = new ReflectionProperty(Database::class, 'instance');
    $instance->setAccessible(true);
    $instance->setValue(null, null);
    unset($database);
    gc_collect_cycles();

    if (is_file($databasePath)) {
        unlink($databasePath);
    }
    if (is_dir($testDir)) {
        rmdir($testDir);
    }
}

echo "Database absolute path test passed.\n";
