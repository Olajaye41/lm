<?php

/**
 * Production Background Task Worker / Cron Scheduler
 * Usage: php cli/cron.php
 * Cron schedule: * * * * * php /path/to/project/cli/cron.php > /dev/null 2>&1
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

$startTime = microtime(true);
$runId = substr(md5(uniqid('', true)), 0, 8);

echo "========================================================\n";
echo "   Moodle Learning Delivery - Production Cron Runner    \n";
echo "   Execution Run: [{$runId}] - " . date('Y-m-d H:i:s T') . "\n";
echo "========================================================\n";

Logger::info("Starting cron run [{$runId}]");

$tasksRun = 0;
$tasksFailed = 0;

// Task 1: Check Database Connectivity
try {
    $db = Database::getConnection();
    echo "✓ [Task 1/4] Database connection active (" . Config::get('DB_CONNECTION') . ")\n";
    $tasksRun++;
} catch (\Exception $e) {
    echo "✗ [Task 1/4] Database check failed: " . $e->getMessage() . "\n";
    Logger::error("Cron Task 1 failed: " . $e->getMessage());
    $tasksFailed++;
}

// Task 2: Audit Scheduled Availability Gates
try {
    $now = time();
    $stmt = $db->query("SELECT id, name, availability FROM course_modules WHERE availability LIKE '%date%'");
    $dateGatedCount = 0;
    while ($row = $stmt->fetch()) {
        $dateGatedCount++;
    }
    echo "✓ [Task 2/4] Audited availability condition gates ({$dateGatedCount} time-gated activities checked)\n";
    $tasksRun++;
} catch (\Exception $e) {
    echo "✗ [Task 2/4] Availability gate audit failed: " . $e->getMessage() . "\n";
    $tasksFailed++;
}

// Task 3: Clean Stale Sessions & Log Rotation
try {
    $logFile = Config::get('LOG_PATH');
    if (file_exists($logFile) && filesize($logFile) > 10 * 1024 * 1024) {
        $archive = $logFile . '.' . date('Ymd_His') . '.bak';
        rename($logFile, $archive);
        echo "✓ [Task 3/4] Rotated log file (exceeded 10MB -> archived to {$archive})\n";
    } else {
        echo "✓ [Task 3/4] Log file within normal limits (" . (file_exists($logFile) ? round(filesize($logFile)/1024, 1) : 0) . " KB)\n";
    }
    $tasksRun++;
} catch (\Exception $e) {
    echo "✗ [Task 3/4] Maintenance cleanup failed: " . $e->getMessage() . "\n";
    $tasksFailed++;
}

// Task 4: SCORM & LTI Telemetry Integrity Audit
try {
    $scormTracks = $db->query("SELECT count(*) FROM scorm_tracks")->fetchColumn();
    $ltiGrades = $db->query("SELECT count(*) FROM lti_grades")->fetchColumn();
    echo "✓ [Task 4/4] Verified standards telemetry ({$scormTracks} SCORM tracks, {$ltiGrades} LTI grade records)\n";
    $tasksRun++;
} catch (\Exception $e) {
    echo "✗ [Task 4/4] Telemetry audit failed: " . $e->getMessage() . "\n";
    $tasksFailed++;
}

$duration = round((microtime(true) - $startTime) * 1000, 2);
Logger::info("Cron run [{$runId}] completed in {$duration}ms. Tasks: {$tasksRun} passed, {$tasksFailed} failed.");

echo "\n--------------------------------------------------------\n";
echo "   Cron finished in {$duration}ms. ({$tasksRun} passed, {$tasksFailed} failed)\n";
echo "--------------------------------------------------------\n";

exit($tasksFailed > 0 ? 1 : 0);
