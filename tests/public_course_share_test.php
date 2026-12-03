<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Config;
use App\Database;
use App\Availability\AvailabilityTree;
use App\Controllers\PublicCourseController;
use App\Migrations\Schema;
use App\Models\Activity;
use App\Models\Course;
use App\Learning\GuestAssessmentGrader;
use App\Middleware\SecurityHeadersMiddleware;
use App\Security\PublicHtmlSanitizer;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

Config::load();
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
Database::setInstance($db);
Schema::createTables($db);
Schema::migrate($db);
Schema::migrate($db);
$publicTokenIndexes = $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = 'courses_public_access_token_unique'")->fetchColumn();
expect((int)$publicTokenIndexes === 1, 'Public sharing migrations should be idempotent and create one token index.');

$db->prepare(
    'INSERT INTO courses (fullname, shortname, format, summary, startdate) VALUES (?, ?, ?, ?, ?)'
)->execute(['Public course fixture', 'PUBLIC-101', 'topics', '', time()]);

$course = Course::find(1);
expect($course !== null, 'The seeded course should be found.');
expect(property_exists($course, 'public_access_enabled'), 'Courses should expose public share state.');
expect($course->public_access_enabled === 0, 'New courses should be private by default.');
expect($course->public_access_token === null, 'New courses should not have a public token.');

$token = Course::createPublicAccessToken();
expect(preg_match('/^[a-f0-9]{64}$/', $token) === 1, 'Public tokens should be 64 lowercase hexadecimal characters.');
expect($token !== Course::createPublicAccessToken(), 'Public tokens should be random.');

$db->prepare('UPDATE courses SET public_access_enabled = 1, public_access_token = ? WHERE id = 1')
    ->execute([$token]);
expect(Course::findByPublicAccessToken($token)?->id === 1, 'An enabled token should resolve its course.');

$db->prepare('UPDATE courses SET public_access_enabled = 0 WHERE id = 1')->execute();
expect(Course::findByPublicAccessToken($token) === null, 'A disabled token should not resolve a course.');

$futureDateRestriction = AvailabilityTree::fromJson(json_encode([
    'op' => '&',
    'c' => [['type' => 'date', 'd' => '>=', 't' => time() + 3600]],
    'showc' => [true],
]));
expect($futureDateRestriction?->evaluateForGuest()->isAvailable === false, 'Guests should respect future date restrictions.');

$cohortRestriction = AvailabilityTree::fromJson(json_encode([
    'op' => '&',
    'c' => [['type' => 'cohort', 'id' => 1]],
    'showc' => [true],
]));
expect($cohortRestriction?->evaluateForGuest()->isAvailable === false, 'Guests should not satisfy cohort restrictions.');

$db->prepare(
    'INSERT INTO courses (fullname, shortname, format, summary, startdate) VALUES (?, ?, ?, ?, ?)'
)->execute(['Other course fixture', 'OTHER-101', 'topics', '', time()]);
$db->prepare(
    'INSERT INTO course_modules (course_id, section_id, modname, name) VALUES (?, ?, ?, ?)'
)->execute([2, 1, 'page', 'Other course activity']);
expect(Activity::findInCourse(1, 1) === null, 'A course token must not resolve an activity from a different course.');

$db->prepare('UPDATE courses SET public_access_enabled = 1, public_access_token = ? WHERE id = 1')->execute([$token]);
$db->prepare('INSERT INTO course_sections (course_id, section_num, name) VALUES (?, ?, ?)')
    ->execute([1, 0, 'Public section']);
$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, intro, extra_data) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([1, 1, 'page', 'Public page', 'Public page intro', json_encode(['content' => '<p>Public page content</p>'])]);
$publicPageActivityId = (int)$db->lastInsertId();

ob_start();
(new PublicCourseController())->index(['token' => $token]);
$publicCourseOutput = ob_get_clean();
expect(str_contains($publicCourseOutput, 'Public course fixture'), 'A valid token should render its course.');
expect(str_contains($publicCourseOutput, 'Guest access'), 'A public course should identify guest access.');
expect(!str_contains($publicCourseOutput, '/api/activity/complete'), 'Guest course pages must not include completion writes.');
expect(substr_count($publicCourseOutput, '<section') === substr_count($publicCourseOutput, '</section>'), 'Public course section markup should be balanced.');

$db->prepare(
    'INSERT INTO content_bank (user_id, name, contenttype, contenttype_plugin, config_json) VALUES (?, ?, ?, ?, ?)'
)->execute([1, 'Public H5P', 'h5p', 'H5P.Flashcards', json_encode(['cards' => []])]);
$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'h5pactivity', 'Public H5P activity', json_encode(['content_id' => 1])]);
$publicH5pActivityId = (int)$db->lastInsertId();

ob_start();
(new PublicCourseController())->viewH5p(['token' => $token, 'id' => $publicH5pActivityId]);
$publicH5pOutput = ob_get_clean();
expect(str_contains($publicH5pOutput, 'User: <strong>Guest</strong>'), 'Public H5P should render in guest mode.');
expect(str_contains($publicH5pOutput, 'const GUEST_MODE = true'), 'Public H5P must not send xAPI requests in guest mode.');
expect(!preg_match('/\sonclick\s*=/i', $publicH5pOutput), 'Public H5P controls must not depend on CSP-blocked inline event handlers.');

$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'scorm', 'Public SCORM activity', json_encode(['questions' => [[
        'q' => 'SCORM guest question',
        'opts' => ['Wrong', 'Correct'],
        'a' => 1,
    ]]])]);
$publicScormActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewScorm(['token' => $token, 'id' => $publicScormActivityId]);
$publicScormOutput = ob_get_clean();
expect(str_contains($publicScormOutput, 'Guest access'), 'Public SCORM should render in guest mode.');
expect(!str_contains($publicScormOutput, '/api/scorm/commit'), 'Public SCORM must not include commit writes.');
expect(str_contains($publicScormOutput, 'id="guest-scorm-form"'), 'Public SCORM questions should remain interactive for guests.');
expect(!str_contains($publicScormOutput, 'data-correct-index'), 'Public SCORM markup must not disclose answer keys.');

$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'imscp', 'Public IMS activity', json_encode(['chapters' => ['First chapter']])]);
$publicImsActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewImsCp(['token' => $token, 'id' => $publicImsActivityId]);
$publicImsOutput = ob_get_clean();
expect(str_contains($publicImsOutput, 'Guest access'), 'Public IMS content should render in guest mode.');

$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'quiz', 'Public quiz activity', json_encode([
        'questions' => [[
            'q' => 'Which option is correct?',
            'opts' => ['First', 'Second'],
            'a' => 1,
        ]],
    ])]);
$publicQuizActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $publicQuizActivityId]);
$publicQuizOutput = ob_get_clean();
expect(str_contains($publicQuizOutput, 'id="guest-quiz-form"'), 'Guests should be able to submit a quiz locally.');
expect(!str_contains($publicQuizOutput, 'data-correct-index="1"'), 'Guest quiz markup must not disclose answer keys.');
expect(!str_contains($publicQuizOutput, '/api/activity/quiz/submit'), 'Guest quiz submissions must not be persisted.');
expect((bool)preg_match('/<script\s+nonce="[^"]+">/', $publicQuizOutput), 'Guest quiz scripts must carry the CSP nonce.');

$graded = GuestAssessmentGrader::grade($activityQuestions = [[
    'q' => 'Question', 'opts' => ['No', 'Yes'], 'a' => 1,
]], [0 => 1], 70.0);
expect($graded['score_percent'] === 100.0 && $graded['passed'] === true, 'Guest assessment grading should score correct answers without persistence.');

$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, availability) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'page', 'Restricted page', json_encode(['op' => '&', 'c' => [['type' => 'cohort', 'id' => 1]], 'showc' => [true]])]);
$restrictedActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $restrictedActivityId]);
$restrictedActivityOutput = ob_get_clean();
expect($restrictedActivityOutput === 'Not found.', 'A direct public URL must not bypass activity restrictions.');

$db->prepare('INSERT INTO course_sections (course_id, section_num, name, visible) VALUES (?, ?, ?, ?)')
    ->execute([1, 1, 'Hidden ancestor', 0]);
$hiddenAncestorId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO course_sections (course_id, section_num, name, parent_section_id) VALUES (?, ?, ?, ?)')
    ->execute([1, 2, 'Visible child', $hiddenAncestorId]);
$visibleChildId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name) VALUES (?, ?, ?, ?)')
    ->execute([1, $visibleChildId, 'page', 'Nested page']);
$nestedActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $nestedActivityId]);
$nestedActivityOutput = ob_get_clean();
expect($nestedActivityOutput === 'Not found.', 'A direct public URL must respect every ancestor section visibility rule.');

$db->prepare('UPDATE course_sections SET visible = 1, availability = ? WHERE id = ?')
    ->execute([json_encode(['op' => '&', 'c' => [['type' => 'cohort', 'id' => 1]], 'showc' => [true]]), $hiddenAncestorId]);
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $nestedActivityId]);
$ancestorRestrictedOutput = ob_get_clean();
expect($ancestorRestrictedOutput === 'Not found.', 'A direct public URL must respect every ancestor section availability rule.');
ob_start();
(new PublicCourseController())->index(['token' => $token]);
$restrictedCourseOutput = ob_get_clean();
expect(substr_count($restrictedCourseOutput, '<section') === substr_count($restrictedCourseOutput, '</section>'), 'Restricted public sections must still produce balanced markup.');

$db->prepare('UPDATE course_modules SET extra_data = ? WHERE id = ?')
    ->execute([json_encode(['content' => '<h2 onclick="alert(1)">Visible heading</h2><script>alert(1)</script>']), $publicPageActivityId]);
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $publicPageActivityId]);
$sanitizedPageOutput = ob_get_clean();
expect(str_contains($sanitizedPageOutput, '<h2>Visible heading</h2>'), 'Public pages should retain safe authored HTML.');
expect(!str_contains($sanitizedPageOutput, '<script>alert(1)</script>') && !str_contains($sanitizedPageOutput, 'onclick="alert(1)"'), 'Public pages must sanitize authored HTML.');

$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'resource', 'Public video resource', json_encode(['youtube_url' => 'https://www.youtube.com/embed/example'])]);
$videoResourceId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewActivity(['token' => $token, 'id' => $videoResourceId]);
$videoResourceOutput = ob_get_clean();
expect(str_contains($videoResourceOutput, 'https://www.youtube.com/embed/example'), 'Guest resources should render administrator-configured YouTube videos.');

$db->prepare('INSERT INTO content_bank (user_id, name, contenttype, contenttype_plugin, config_json) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 'Public scenario', 'h5p', 'H5P.BranchingScenario', json_encode(['nodes' => []])]);
$db->prepare('INSERT INTO course_modules (course_id, section_id, modname, name, extra_data) VALUES (?, ?, ?, ?, ?)')
    ->execute([1, 1, 'h5pactivity', 'Public branching scenario', json_encode(['content_id' => 2])]);
$scenarioActivityId = (int)$db->lastInsertId();
ob_start();
(new PublicCourseController())->viewH5p(['token' => $token, 'id' => $scenarioActivityId]);
$scenarioOutput = ob_get_clean();
expect(str_contains($scenarioOutput, 'renderBranchingScenario'), 'Guest H5P should support branching scenarios.');
expect(str_contains($scenarioOutput, 'const GUEST_MODE = true'), 'Guest H5P must run in no-persistence mode.');
expect(!preg_match('/\sonclick\s*=/i', $scenarioOutput), 'All public H5P variants must use nonce-compatible event listeners.');

$policy = SecurityHeadersMiddleware::contentSecurityPolicy('test-nonce');
expect(str_contains($policy, "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com"), 'The CSP must allow configured YouTube embeds.');

$sanitized = PublicHtmlSanitizer::sanitize('<h2 onclick="alert(1)">Safe</h2><script>alert(1)</script><a href="javascript:alert(1)">Link</a><p>Body</p>');
expect(str_contains($sanitized, '<h2>Safe</h2>') && str_contains($sanitized, '<p>Body</p>'), 'Public HTML sanitization should preserve safe course markup.');
expect(!str_contains(strtolower($sanitized), '<script') && !str_contains(strtolower($sanitized), 'onclick') && !str_contains(strtolower($sanitized), 'javascript:'), 'Public HTML sanitization must remove executable content.');

$enabledCourse = Course::updatePublicAccess(1, 'enable');
expect($enabledCourse?->public_access_enabled === 1, 'Enabling sharing should make the course publicly accessible by token.');
expect((bool)preg_match('/^[a-f0-9]{64}$/', $enabledCourse?->public_access_token ?? ''), 'Enabling sharing should create a strong token.');
$firstEnabledToken = $enabledCourse->public_access_token;
$rotatedCourse = Course::updatePublicAccess(1, 'rotate');
expect($rotatedCourse?->public_access_token !== $firstEnabledToken, 'Rotating sharing should invalidate the previous token.');
$disabledCourse = Course::updatePublicAccess(1, 'disable');
expect($disabledCourse?->public_access_enabled === 0, 'Disabling sharing should immediately deactivate the link.');
expect(Course::findByPublicAccessToken($rotatedCourse->public_access_token) === null, 'Disabled links should no longer resolve.');

echo "Public course share tests passed.\n";
