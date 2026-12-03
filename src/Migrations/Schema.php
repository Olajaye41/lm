<?php

namespace App\Migrations;

use PDO;
use App\Config;

class Schema
{
    public static function createTables(PDO $db): void
    {
        $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $autoId = ($driver === 'sqlite') 
            ? "INTEGER PRIMARY KEY AUTOINCREMENT" 
            : (($driver === 'pgsql') ? "SERIAL PRIMARY KEY" : "INT AUTO_INCREMENT PRIMARY KEY");
        $extraDataText = $driver === 'mysql' ? 'MEDIUMTEXT' : 'TEXT';

        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id {$autoId},
                username VARCHAR(100) UNIQUE NOT NULL,
                password_hash VARCHAR(255) DEFAULT '',
                fullname VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                department VARCHAR(100) DEFAULT '',
                cohort_ids TEXT DEFAULT '[]',
                account_source VARCHAR(50) NOT NULL DEFAULT 'local',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS cohorts (
                id {$autoId},
                name VARCHAR(255) NOT NULL,
                idnumber VARCHAR(100) UNIQUE NOT NULL,
                description TEXT DEFAULT ''
            );

            CREATE TABLE IF NOT EXISTS user_cohort_memberships (
                user_id INT NOT NULL,
                cohort_id INT NOT NULL,
                PRIMARY KEY (user_id, cohort_id)
            );

            CREATE TABLE IF NOT EXISTS user_course_enrollments (
                user_id INT NOT NULL,
                course_id INT NOT NULL,
                source VARCHAR(50) NOT NULL DEFAULT 'manual',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, course_id)
            );

            CREATE TABLE IF NOT EXISTS courses (
                id {$autoId},
                fullname VARCHAR(255) NOT NULL,
                shortname VARCHAR(100) UNIQUE NOT NULL,
                format VARCHAR(50) NOT NULL DEFAULT 'topics',
                summary TEXT DEFAULT '',
                startdate BIGINT NOT NULL,
                enddate BIGINT DEFAULT 0,
                coursedisplay INT DEFAULT 0,
                singleactivity_type VARCHAR(50) DEFAULT 'h5pactivity',
                enablecompletion INT DEFAULT 1,
                public_access_enabled INT NOT NULL DEFAULT 0,
                public_access_token VARCHAR(64) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS course_sections (
                id {$autoId},
                course_id INT NOT NULL,
                section_num INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                summary TEXT DEFAULT '',
                parent_section_id INT DEFAULT NULL,
                visible INT DEFAULT 1,
                availability TEXT DEFAULT NULL
            );

            CREATE TABLE IF NOT EXISTS course_modules (
                id {$autoId},
                course_id INT NOT NULL,
                section_id INT NOT NULL,
                modname VARCHAR(50) NOT NULL,
                instance_id INT NOT NULL DEFAULT 0,
                name VARCHAR(255) NOT NULL,
                intro TEXT DEFAULT '',
                visible INT DEFAULT 1,
                completion INT DEFAULT 1,
                completionview INT DEFAULT 0,
                completiongrade INT DEFAULT 0,
                passinggrade REAL DEFAULT 70.0,
                availability TEXT DEFAULT NULL,
                sortorder INT DEFAULT 0,
                extra_data {$extraDataText} DEFAULT '{}'
            );

            CREATE TABLE IF NOT EXISTS course_completions (
                id {$autoId},
                user_id INT NOT NULL,
                cm_id INT NOT NULL,
                completion_state INT NOT NULL DEFAULT 0,
                grade REAL DEFAULT NULL,
                viewed INT DEFAULT 0,
                timemodified BIGINT NOT NULL,
                UNIQUE (user_id, cm_id)
            );

            CREATE TABLE IF NOT EXISTS content_bank (
                id {$autoId},
                user_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                contenttype VARCHAR(50) NOT NULL,
                contenttype_plugin VARCHAR(100) NOT NULL,
                visibility INT DEFAULT 1,
                config_json TEXT NOT NULL,
                version INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS scorm_tracks (
                id {$autoId},
                user_id INT NOT NULL,
                cm_id INT NOT NULL,
                element VARCHAR(255) NOT NULL,
                value TEXT NOT NULL,
                timemodified BIGINT NOT NULL,
                UNIQUE(user_id, cm_id, element)
            );

            CREATE TABLE IF NOT EXISTS lti_registrations (
                id {$autoId},
                name VARCHAR(255) NOT NULL,
                client_id VARCHAR(100) UNIQUE NOT NULL,
                deployment_id VARCHAR(100) NOT NULL,
                platform_id VARCHAR(255) NOT NULL,
                auth_login_url VARCHAR(255) NOT NULL,
                auth_token_url VARCHAR(255) NOT NULL,
                key_set_url VARCHAR(255) NOT NULL,
                tool_url VARCHAR(255) NOT NULL,
                is_provider INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS lti_grades (
                id {$autoId},
                cm_id INT NOT NULL,
                user_id INT NOT NULL,
                score_given REAL NOT NULL,
                score_maximum REAL NOT NULL DEFAULT 100.0,
                comment TEXT DEFAULT '',
                timestamp BIGINT NOT NULL,
                UNIQUE(cm_id, user_id)
            );

            CREATE TABLE IF NOT EXISTS course_discussions (
                id {$autoId},
                course_id INT NOT NULL,
                user_id INT NOT NULL,
                subject VARCHAR(255) NOT NULL,
                body TEXT DEFAULT '',
                reply_count INT DEFAULT 0,
                created_at BIGINT NOT NULL,
                updated_at BIGINT NOT NULL
            );
        ");

        self::ensureCoursePublicAccessColumns($db, $driver);
        self::ensureImportedStudentAccessSchema($db, $driver);
        self::ensureCourseModuleExtraDataCapacity($db, $driver);
    }

    /** Apply lightweight upgrades to an existing installation. */
    public static function migrate(PDO $db): void
    {
        $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
        self::ensureCoursePublicAccessColumns($db, $driver);
        self::ensureImportedStudentAccessSchema($db, $driver);
        self::ensureCourseModuleExtraDataCapacity($db, $driver);
    }

    private static function ensureCourseModuleExtraDataCapacity(PDO $db, string $driver): void
    {
        if ($driver !== 'mysql') return;

        $stmt = $db->query("SELECT DATA_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'course_modules' AND column_name = 'extra_data'");
        $dataType = strtolower((string)$stmt->fetchColumn());
        if ($dataType === 'text' || $dataType === 'tinytext') {
            $db->exec("ALTER TABLE course_modules MODIFY extra_data MEDIUMTEXT DEFAULT '{}'");
        }
    }

    private static function ensureCoursePublicAccessColumns(PDO $db, string $driver): void
    {
        if ($driver === 'sqlite') {
            $columns = $db->query('PRAGMA table_info(courses)')->fetchAll(PDO::FETCH_ASSOC);
            $columnNames = array_column($columns, 'name');
        } elseif ($driver === 'pgsql') {
            $stmt = $db->query("SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'courses'");
            $columnNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $stmt = $db->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'courses'");
            $columnNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        if (!in_array('public_access_enabled', $columnNames, true)) {
            $db->exec('ALTER TABLE courses ADD COLUMN public_access_enabled INT NOT NULL DEFAULT 0');
        }

        if (!in_array('public_access_token', $columnNames, true)) {
            $db->exec('ALTER TABLE courses ADD COLUMN public_access_token VARCHAR(64) DEFAULT NULL');
        }

        if (!self::indexExists($db, $driver, 'courses_public_access_token_unique')) {
            $db->exec('CREATE UNIQUE INDEX courses_public_access_token_unique ON courses (public_access_token)');
        }
    }

    private static function indexExists(PDO $db, string $driver, string $indexName): bool
    {
        if ($driver === 'sqlite') {
            $indexes = $db->query('PRAGMA index_list(courses)')->fetchAll(PDO::FETCH_ASSOC);
            return in_array($indexName, array_column($indexes, 'name'), true);
        }

        if ($driver === 'pgsql') {
            $stmt = $db->prepare('SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?');
            $stmt->execute(['courses', $indexName]);
            return (bool)$stmt->fetchColumn();
        }

        $stmt = $db->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
        $stmt->execute(['courses', $indexName]);
        return (bool)$stmt->fetchColumn();
    }

    private static function ensureImportedStudentAccessSchema(PDO $db, string $driver): void
    {
        if ($driver === 'sqlite') {
            $columns = $db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC);
            $columnNames = array_column($columns, 'name');
        } elseif ($driver === 'pgsql') {
            $stmt = $db->query("SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'users'");
            $columnNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $stmt = $db->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users'");
            $columnNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        if (!in_array('account_source', $columnNames, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN account_source VARCHAR(50) NOT NULL DEFAULT 'local'");
        }

        if (!self::tableExists($db, $driver, 'user_course_enrollments')) {
            $db->exec("CREATE TABLE user_course_enrollments (
                user_id INT NOT NULL,
                course_id INT NOT NULL,
                source VARCHAR(50) NOT NULL DEFAULT 'manual',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, course_id)
            )");
        }
    }

    private static function tableExists(PDO $db, string $driver, string $table): bool
    {
        if ($driver === 'sqlite') {
            $stmt = $db->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        }
        if ($driver === 'pgsql') {
            $stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?');
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        }
        $stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    }
}
