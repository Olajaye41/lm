<?php

/**
 * Create LMS accounts from the configured external course registrations.
 * Usage: COURSE_REGISTRATIONS_API_TOKEN=... php cli/sync_course_registrations.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI execution only.\n";
    exit(1);
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Config;
use App\Database;
use App\Integrations\CourseRegistrationAccountImporter;
use App\Integrations\CourseRegistrationApiClient;
use App\Logger;

Config::load();
Logger::init();

try {
    $client = new CourseRegistrationApiClient(
        (string)Config::get('COURSE_REGISTRATIONS_API_URL'),
        (string)Config::get('COURSE_REGISTRATIONS_API_TOKEN')
    );
    $course = (string)Config::get('COURSE_REGISTRATIONS_COURSE', 'reset 3');
    $registrations = $client->fetchRegistrations($course);

    $importer = new CourseRegistrationAccountImporter(
        Database::getConnection(),
        (string)Config::get('REGISTRATION_DEFAULT_PASSWORD', 'Manereset3')
    );
    $result = $importer->import($registrations);

    echo "Course registration synchronization completed.\n";
    echo "Received: {$result['received']}\n";
    echo "Created: {$result['created']}\n";
    echo "Already existed: {$result['existing']}\n";
    echo "Invalid: {$result['invalid']}\n";
    echo "Enrolled: {$result['enrolled']}\n";
    echo "Unmatched course codes: {$result['unmatched_course']}\n";
    Logger::info(
        "Course registration synchronization completed for {$course}: "
        . json_encode($result, JSON_UNESCAPED_SLASHES)
    );
    exit(0);
} catch (Throwable $exception) {
    $message = $exception->getMessage();
    echo "Course registration synchronization failed: {$message}\n";
    Logger::error('Course registration synchronization failed: ' . $message);
    exit(1);
}
