<?php

// Pass through static assets when running via built-in PHP server
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/' && file_exists(__DIR__ . $path) && !is_dir(__DIR__ . $path)) {
        return false;
    }
}

// Autoloader for App namespace
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Also include Composer's autoloader if present
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use App\Config;
use App\Logger;
use App\ErrorHandler;
use App\Database;
use App\Router;
use App\Auth;
use App\Middleware\SecurityHeadersMiddleware;
use App\Controllers\CourseController;
use App\Controllers\PublicCourseController;
use App\Controllers\ContentBankController;
use App\Controllers\StandardsController;
use App\Controllers\ApiController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;

// Initialize Production Environment, Session, Logger & Exception Handling
Config::load();
Auth::init();
Logger::init();
ErrorHandler::register();

// Apply HTTP Security Hardening Headers
SecurityHeadersMiddleware::apply();

// Initialize Database Connection
Database::getConnection();

// Router
$router = new Router();

// Authentication Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/logout', [AuthController::class, 'logout']);

// Health Check Endpoints (Kubernetes/ALB Liveness & Readiness Probes)
$router->get('/health', [ApiController::class, 'health']);
$router->get('/api/health', [ApiController::class, 'health']);

// User UI Routes
$router->get('/', [CourseController::class, 'index']);
$router->get('/activity/{id}/view', [CourseController::class, 'viewActivity']);
$router->get('/share/{token}', [PublicCourseController::class, 'index']);
$router->get('/share/{token}/activity/{id}/view', [PublicCourseController::class, 'viewActivity']);
$router->post('/share/{token}/activity/{id}/grade', [PublicCourseController::class, 'gradeQuiz']);
$router->get('/share/{token}/h5p/{id}/view', [PublicCourseController::class, 'viewH5p']);
$router->get('/share/{token}/scorm/{id}/player', [PublicCourseController::class, 'viewScorm']);
$router->post('/share/{token}/scorm/{id}/grade', [PublicCourseController::class, 'gradeScorm']);
$router->get('/share/{token}/imscp/{id}/viewer', [PublicCourseController::class, 'viewImsCp']);

// Content Bank Interactive Player Route
$router->get('/contentbank/{id}/view', [ContentBankController::class, 'view']);

// Standards Compliance Routes
$router->get('/scorm/{id}/player', [StandardsController::class, 'scormPlayer']);
$router->get('/imscp/{id}/viewer', [StandardsController::class, 'imscpViewer']);
$router->get('/lti/launch/{id}', [StandardsController::class, 'ltiLaunch']);
$router->get('/lti/tool-emulator', [StandardsController::class, 'ltiToolEmulator']);
$router->post('/lti/tool-emulator', [StandardsController::class, 'ltiToolEmulator']);
$router->get('/lti/jwks', [StandardsController::class, 'jwks']);

// Admin & Management API Routes
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/contentbank', [ContentBankController::class, 'index']); // Content Bank in Admin UI
$router->get('/api/admin/stats', [AdminController::class, 'getStats']);
$router->get('/api/admin/courses', [AdminController::class, 'getCourses']);
$router->post('/api/admin/courses', [AdminController::class, 'saveCourse']);
$router->post('/api/admin/courses/public-access', [AdminController::class, 'setCoursePublicAccess']);
$router->post('/api/admin/courses/delete', [AdminController::class, 'deleteCourse']);
$router->get('/api/admin/sections', [AdminController::class, 'getSections']);
$router->post('/api/admin/sections', [AdminController::class, 'saveSection']);
$router->post('/api/admin/sections/delete', [AdminController::class, 'deleteSection']);
$router->get('/api/admin/activities', [AdminController::class, 'getActivities']);
$router->post('/api/admin/activities', [AdminController::class, 'saveActivity']);
$router->post('/api/admin/quizzes/import-preview', [AdminController::class, 'previewQuizImport']);
$router->post('/api/admin/activities/delete', [AdminController::class, 'deleteActivity']);
$router->get('/api/admin/contentbank', [AdminController::class, 'getContentBankItems']);
$router->post('/api/admin/contentbank', [AdminController::class, 'saveContentBankItem']);
$router->post('/api/admin/contentbank/delete', [AdminController::class, 'deleteContentBankItem']);
$router->get('/api/admin/users', [AdminController::class, 'getUsers']);
$router->post('/api/admin/users', [AdminController::class, 'saveUser']);
$router->post('/api/admin/users/delete', [AdminController::class, 'deleteUser']);

// AJAX & REST API Endpoints
$router->post('/api/activity/complete', [ApiController::class, 'toggleCompletion']);
$router->post('/api/activity/quiz/submit', [ApiController::class, 'quizSubmit']);
$router->post('/api/activity/grade', [ApiController::class, 'setGrade']);
$router->post('/api/scorm/commit', [ApiController::class, 'scormCommit']);
$router->post('/api/h5p/xapi', [ApiController::class, 'h5pXapi']);
$router->post('/api/lti/ags/scores', [ApiController::class, 'ltiAgsScore']);
$router->get('/api/lti/nrps/courses/{course_id}/memberships', [ApiController::class, 'ltiNrpsMemberships']);

$router->dispatch();
