<?php

declare(strict_types=1);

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

use App\Integrations\CourseRegistrationAccountImporter;
use App\Integrations\CourseRegistrationApiClient;
use App\Migrations\Schema;
use App\Access\CourseAccess;
use App\Auth;
use App\Database;
use App\Models\Course;
use App\Models\User;
use App\Controllers\CourseController;

function expectImport(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

ini_set('session.save_path', sys_get_temp_dir());
$_SERVER['REQUEST_URI'] = '/activity/test/view';
Auth::init();

$requestedUrl = '';
$requestedHeaders = [];
$client = new CourseRegistrationApiClient(
    'https://example.test/api/course-registrations',
    'fixture-token',
    function (string $url, array $headers) use (&$requestedUrl, &$requestedHeaders): array {
        $requestedUrl = $url;
        $requestedHeaders = $headers;
        return [200, json_encode(['registrations' => [
            ['email' => 'ada@example.test', 'full_name' => 'Ada Lovelace'],
        ]])];
    }
);
$fetched = $client->fetchRegistrations('reset 3');
expectImport(count($fetched) === 1, 'The API client should return the registrations array.');
expectImport(str_contains($requestedUrl, 'course=reset%203'), 'The course query must be URL encoded.');
expectImport(in_array('Authorization: Bearer fixture-token', $requestedHeaders, true), 'The API client must send the bearer credential.');

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
Schema::createTables($db);
Database::setInstance($db);
$db->prepare('INSERT INTO courses (fullname, shortname, format, startdate) VALUES (?, ?, ?, ?)')
    ->execute(['Reset course', 'RESET 3', 'topics', time()]);
$resetCourseId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO courses (fullname, shortname, format, startdate) VALUES (?, ?, ?, ?)')
    ->execute(['Other course', 'OTHER', 'topics', time()]);
$otherCourseId = (int)$db->lastInsertId();

$importer = new CourseRegistrationAccountImporter($db, 'Manereset3');
$result = $importer->import([
    ['email' => 'ADA@EXAMPLE.TEST', 'full_name' => 'Ada Lovelace', 'course' => ['name' => 'reset 3']],
    ['user' => ['email_address' => 'grace@example.test', 'first_name' => 'Grace', 'last_name' => 'Hopper'], 'course' => ['code' => 'RESET 3']],
    ['email' => 'not-an-email', 'name' => 'Invalid Email', 'course' => ['name' => 'reset 3']],
    ['email' => 'ada@example.test', 'name' => 'Duplicate Ada', 'course_code' => 'reset 3'],
]);

expectImport($result === ['received' => 4, 'created' => 2, 'existing' => 1, 'invalid' => 1, 'enrolled' => 2, 'unmatched_course' => 0], 'The importer should report account and enrollment results.');

$users = $db->query('SELECT id, username, password_hash, fullname, email, department, account_source FROM users ORDER BY email')->fetchAll();
expectImport(count($users) === 2, 'Only valid, unique registrations should create accounts.');
expectImport($users[0]['username'] === 'ada@example.test', 'Email should be the predictable login username.');
expectImport($users[0]['fullname'] === 'Ada Lovelace', 'The importer should map full_name.');
expectImport(password_verify('Manereset3', $users[0]['password_hash']), 'The required default password must be securely hashed.');
expectImport($users[1]['fullname'] === 'Grace Hopper', 'The importer should combine first and last names from nested user data.');
expectImport($users[1]['department'] === 'Student', 'API-created accounts must always have the student classification.');
expectImport($users[1]['account_source'] === 'course_registration_api', 'Imported students must be distinguishable from local accounts.');
expectImport((int)$db->query('SELECT COUNT(*) FROM user_course_enrollments')->fetchColumn() === 2, 'Imported students should be enrolled in the matching short-name course.');

$secondRun = $importer->import([
    ['email' => 'ada@example.test', 'full_name' => 'Changed Name', 'course' => ['name' => 'reset 3']],
]);
expectImport($secondRun['created'] === 0 && $secondRun['existing'] === 1, 'Repeated synchronization must not reset existing accounts.');
expectImport($secondRun['enrolled'] === 0, 'Repeated synchronization must not duplicate an enrollment.');
$ada = $db->query("SELECT fullname, password_hash FROM users WHERE email = 'ada@example.test'")->fetch();
expectImport($ada['fullname'] === 'Ada Lovelace', 'Existing account details must not be overwritten during synchronization.');
expectImport(password_verify('Manereset3', $ada['password_hash']), 'Existing passwords must remain unchanged.');

$adaUser = User::find((int)$users[0]['id']);
$resetCourse = Course::find($resetCourseId);
$otherCourse = Course::find($otherCourseId);
expectImport(CourseAccess::canAccess($adaUser, $resetCourse), 'An imported student should access their enrolled course.');
expectImport(!CourseAccess::canAccess($adaUser, $otherCourse), 'An imported student must not access another course.');
$visibleCourses = Course::accessibleTo($adaUser);
expectImport(count($visibleCourses) === 1 && $visibleCourses[0]->id === $resetCourseId, 'Imported students should only see enrolled courses.');

$db->prepare('INSERT INTO course_sections (course_id, section_num, name) VALUES (?, ?, ?)')
    ->execute([$otherCourseId, 0, 'Other section']);
$otherSectionId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name) VALUES (?, ?, ?, ?)')
    ->execute([$otherCourseId, $otherSectionId, 'page', 'Forbidden activity']);
$otherActivityId = (int)$db->lastInsertId();
$_SESSION['user_id'] = $adaUser->id;
http_response_code(200);
ob_start();
(new CourseController())->viewActivity(['id' => $otherActivityId]);
$forbiddenActivityOutput = ob_get_clean();
expectImport(http_response_code() === 403 && $forbiddenActivityOutput === 'Course access denied.', 'Direct activity URLs must reject imported students who are not enrolled.');
expectImport((int)$db->query('SELECT COUNT(*) FROM course_completions')->fetchColumn() === 0, 'Denied activity access must not create completion records.');

$externalAdminLikeUser = new User([
    'id' => 999,
    'username' => 'admin.student@example.test',
    'password_hash' => '',
    'fullname' => 'External Student',
    'email' => 'admin.student@example.test',
    'department' => 'Admin',
    'cohort_ids' => '[]',
    'account_source' => 'course_registration_api',
]);
expectImport(!Auth::isAdmin($externalAdminLikeUser), 'API-created accounts must never gain admin rights from profile text.');

$db->prepare('INSERT INTO users (username, password_hash, fullname, email, department, cohort_ids) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute(['legacy@example.test', password_hash('existing-password', PASSWORD_DEFAULT), 'Legacy Student', 'legacy@example.test', '', '[]']);
$legacyResult = $importer->import([
    ['email' => 'legacy@example.test', 'name' => 'Legacy Student', 'course' => ['name' => 'reset 3']],
]);
$legacy = $db->query("SELECT account_source, department, password_hash FROM users WHERE email = 'legacy@example.test'")->fetch();
expectImport($legacyResult['existing'] === 1 && $legacyResult['enrolled'] === 1, 'An existing non-admin account appearing in the API should receive its course enrollment.');
expectImport($legacy['account_source'] === 'course_registration_api' && $legacy['department'] === 'Student', 'An existing API registration should be classified as an imported student.');
expectImport(password_verify('existing-password', $legacy['password_hash']), 'Classifying an existing student must not reset their password.');

$unmatched = $importer->import([
    ['email' => 'unmatched@example.test', 'name' => 'Unmatched Student', 'course' => ['name' => 'MISSING']],
]);
expectImport($unmatched['created'] === 1 && $unmatched['unmatched_course'] === 1 && $unmatched['enrolled'] === 0, 'Unknown course codes should create no enrollment and be reported.');

echo "Course registration import tests passed.\n";
