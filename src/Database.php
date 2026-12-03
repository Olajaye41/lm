<?php

namespace App;

use PDO;
use PDOException;
use App\Migrations\Schema;
use App\Migrations\Seeder;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            Config::load();
            $driver = Config::get('DB_CONNECTION', 'sqlite');

            try {
                if ($driver === 'sqlite') {
                    $dbFile = Config::get('DB_DATABASE', __DIR__ . '/../storage/app.sqlite');
                    if (!self::isAbsolutePath($dbFile)) {
                        $dbFile = __DIR__ . '/../' . $dbFile;
                    }

                    $dir = dirname($dbFile);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0777, true);
                    }

                    $isNew = !file_exists($dbFile) || filesize($dbFile) === 0;
                    self::$instance = new PDO('sqlite:' . $dbFile, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 5,
                    ]);
                    self::$instance->exec('PRAGMA foreign_keys = ON;');

                    if ($isNew) {
                        self::migrateAndSeed();
                    } else {
                        Schema::migrate(self::$instance);
                    }
                } elseif ($driver === 'pgsql') {
                    $host = Config::get('DB_HOST', '127.0.0.1');
                    $port = Config::get('DB_PORT', '5432');
                    $db = Config::get('DB_DATABASE', 'moodle_lms');
                    $user = Config::get('DB_USERNAME', 'postgres');
                    $pass = Config::get('DB_PASSWORD', '');

                    $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode=prefer";
                    self::$instance = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_PERSISTENT => true,
                    ]);
                    self::ensureTablesExist();
                } elseif ($driver === 'mysql') {
                    $host = Config::get('DB_HOST', '127.0.0.1');
                    $port = Config::get('DB_PORT', '3306');
                    $db = Config::get('DB_DATABASE', 'moodle_lms');
                    $user = Config::get('DB_USERNAME', 'root');
                    $pass = Config::get('DB_PASSWORD', '');

                    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
                    self::$instance = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                    ]);
                    self::ensureTablesExist();
                } else {
                    throw new \InvalidArgumentException("Unsupported database driver: {$driver}");
                }
            } catch (PDOException $e) {
                Logger::error("Database connection failure: " . $e->getMessage());
                throw $e;
            }
        }

        return self::$instance;
    }

    public static function setInstance(PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1
            || str_starts_with($path, '\\\\');
    }

    public static function ping(): bool
    {
        try {
            $db = self::getConnection();
            $stmt = $db->query("SELECT 1");
            return $stmt !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    private static function ensureTablesExist(): void
    {
        $db = self::$instance;
        try {
            $stmt = $db->query("SELECT 1 FROM courses LIMIT 1");
            Schema::migrate($db);
        } catch (\Exception $e) {
            self::migrateAndSeed();
        }
    }

    public static function migrateAndSeed(): void
    {
        if (self::$instance === null) {
            self::getConnection();
        }
        $db = self::$instance;
        Schema::createTables($db);
        Seeder::seed($db);
    }
}
