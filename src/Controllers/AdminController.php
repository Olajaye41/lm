<?php

namespace App\Controllers;

use App\Database;
use App\Models\Course;
use App\Models\Section;
use App\Models\Activity;
use App\Models\User;
use App\Models\ContentItem;
use App\Config;
use App\Validator;
use App\ContentBank\ContentBankManager;
use PDO;

class AdminController extends BaseController
{
    public function index(array $params = []): void
    {
        $adminUser = $this->requireAdmin();
        $courses = Course::all();
        $users = User::all();
        $currentCourse = $courses[0] ?? null;
        $currentUser = $adminUser;

        require __DIR__ . '/../../views/admin.php';
    }

    public function getStats(): void
    {
        $this->requireAdmin();
        $db = Database::getConnection();

        $courseCount = (int)$db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        $sectionCount = (int)$db->query("SELECT COUNT(*) FROM course_sections")->fetchColumn();
        $activityCount = (int)$db->query("SELECT COUNT(*) FROM course_modules")->fetchColumn();
        $userCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $cohortCount = (int)$db->query("SELECT COUNT(*) FROM cohorts")->fetchColumn();
        $cbCount = (int)$db->query("SELECT COUNT(*) FROM content_bank")->fetchColumn();

        $this->jsonResponse([
            'status' => 'success',
            'counts' => [
                'courses' => $courseCount,
                'sections' => $sectionCount,
                'activities' => $activityCount,
                'users' => $userCount,
                'cohorts' => $cohortCount,
                'contentbank' => $cbCount
            ],
            'database' => [
                'driver' => Config::get('DB_CONNECTION', 'sqlite'),
                'host' => Config::get('DB_HOST', '127.0.0.1'),
                'name' => Config::get('DB_DATABASE')
            ]
        ]);
    }

    // --- COURSES (With Pagination W5) ---
    public function getCourses(): void
    {
        $this->requireAdmin();
        $db = Database::getConnection();

        $limit = min((int)($_GET['limit'] ?? 50), 200);
        $offset = max((int)($_GET['offset'] ?? 0), 0);

        $total = (int)$db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        $stmt = $db->prepare("SELECT * FROM courses ORDER BY id ASC LIMIT ? OFFSET ?");
        $stmt->execute([$limit, $offset]);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'status' => 'success',
            'data' => $courses,
            'meta' => [
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ]
        ]);
    }

    public function saveCourse(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $validator = Validator::make($input);
        if (!$validator->validate([
            'fullname' => 'required|max:255',
            'shortname' => 'required|max:100',
            'format' => 'required'
        ])) {
            $this->jsonResponse(['error' => $validator->getFirstError(), 'errors' => $validator->getErrors()], 400);
        }

        $id = (int)($input['id'] ?? 0);
        $fullname = trim($input['fullname']);
        $shortname = trim($input['shortname']);
        $format = trim($input['format'] ?? 'topics');
        $summary = trim($input['summary'] ?? '');
        $startdate = !empty($input['startdate']) ? strtotime($input['startdate']) : time();
        $enablecompletion = isset($input['enablecompletion']) ? (int)$input['enablecompletion'] : 1;
        $publicAccessProvided = array_key_exists('public_access_enabled', $input);
        $publicAccessEnabled = !empty($input['public_access_enabled']);

        $db = Database::getConnection();

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE courses SET fullname=?, shortname=?, format=?, summary=?, startdate=?, enablecompletion=? WHERE id=?");
            $stmt->execute([$fullname, $shortname, $format, $summary, $startdate, $enablecompletion, $id]);
            $msg = 'Course updated successfully';
        } else {
            $stmt = $db->prepare("INSERT INTO courses (fullname, shortname, format, summary, startdate, enablecompletion) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$fullname, $shortname, $format, $summary, $startdate, $enablecompletion]);
            $id = (int)$db->lastInsertId();

            $secStmt = $db->prepare("INSERT INTO course_sections (course_id, section_num, name, summary) VALUES (?, 0, 'General & Course Orientation', 'Welcome section')");
            $secStmt->execute([$id]);

            $msg = 'Course created successfully';
        }

        if ($publicAccessProvided) {
            Course::updatePublicAccess($id, $publicAccessEnabled ? 'enable' : 'disable');
        }

        $this->jsonResponse(['status' => 'success', 'message' => $msg, 'id' => $id, 'data' => Course::find($id)]);
    }

    public function setCoursePublicAccess(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);
        $action = (string)($input['action'] ?? '');
        if ($id <= 0 || !in_array($action, ['enable', 'rotate', 'disable'], true)) {
            $this->jsonResponse(['error' => 'Invalid public access request'], 400);
        }

        $course = Course::updatePublicAccess($id, $action);
        if (!$course) {
            $this->jsonResponse(['error' => 'Course not found'], 404);
        }

        $this->jsonResponse(['status' => 'success', 'message' => 'Public share link updated', 'data' => $course]);
    }

    // --- Transactional Course Delete (W1) ---
    public function deleteCourse(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            $this->jsonResponse(['error' => 'Invalid course ID'], 400);
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $db->prepare("DELETE FROM course_completions WHERE cm_id IN (SELECT id FROM course_modules WHERE course_id = ?)")->execute([$id]);
            $db->prepare("DELETE FROM course_modules WHERE course_id=?")->execute([$id]);
            $db->prepare("DELETE FROM course_sections WHERE course_id=?")->execute([$id]);
            $db->prepare("DELETE FROM courses WHERE id=?")->execute([$id]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->jsonResponse(['error' => 'Failed to delete course: ' . $e->getMessage()], 500);
        }

        $this->jsonResponse(['status' => 'success', 'message' => 'Course deleted successfully with full cascade cleanup']);
    }

    // --- SECTIONS (With Pagination W5) ---
    public function getSections(): void
    {
        $this->requireAdmin();
        $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
        $limit = min((int)($_GET['limit'] ?? 100), 500);
        $offset = max((int)($_GET['offset'] ?? 0), 0);

        $db = Database::getConnection();

        if ($courseId > 0) {
            $cntStmt = $db->prepare("SELECT COUNT(*) FROM course_sections WHERE course_id = ?");
            $cntStmt->execute([$courseId]);
            $total = (int)$cntStmt->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM course_sections WHERE course_id = ? ORDER BY section_num ASC LIMIT ? OFFSET ?");
            $stmt->execute([$courseId, $limit, $offset]);
        } else {
            $total = (int)$db->query("SELECT COUNT(*) FROM course_sections")->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM course_sections ORDER BY course_id ASC, section_num ASC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
        }

        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->jsonResponse([
            'status' => 'success',
            'data' => $sections,
            'meta' => ['total' => $total, 'limit' => $limit, 'offset' => $offset]
        ]);
    }

    public function saveSection(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $validator = Validator::make($input);
        if (!$validator->validate([
            'name' => 'required|max:255',
            'course_id' => 'required|numeric',
            'availability' => 'json'
        ])) {
            $this->jsonResponse(['error' => $validator->getFirstError(), 'errors' => $validator->getErrors()], 400);
        }

        $id = (int)($input['id'] ?? 0);
        $courseId = (int)$input['course_id'];
        $name = trim($input['name']);
        $summary = trim($input['summary'] ?? '');
        $parentId = !empty($input['parent_section_id']) ? (int)$input['parent_section_id'] : null;
        $availability = !empty($input['availability']) ? trim($input['availability']) : null;

        $db = Database::getConnection();

        if ($id > 0) {
            $sectionNum = (int)($input['section_num'] ?? 1);
            $stmt = $db->prepare("UPDATE course_sections SET course_id=?, section_num=?, name=?, summary=?, parent_section_id=?, availability=? WHERE id=?");
            $stmt->execute([$courseId, $sectionNum, $name, $summary, $parentId, $availability, $id]);
            $msg = 'Section updated successfully';
        } else {
            $maxStmt = $db->prepare("SELECT COALESCE(MAX(section_num), 0) FROM course_sections WHERE course_id = ?");
            $maxStmt->execute([$courseId]);
            $sectionNum = (int)$maxStmt->fetchColumn() + 1;
            $stmt = $db->prepare("INSERT INTO course_sections (course_id, section_num, name, summary, parent_section_id, availability) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$courseId, $sectionNum, $name, $summary, $parentId, $availability]);
            $id = (int)$db->lastInsertId();
            $msg = 'Section created successfully';
        }

        $this->jsonResponse(['status' => 'success', 'message' => $msg, 'id' => $id]);
    }

    // --- Transactional Section Delete (W1) ---
    public function deleteSection(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            $this->jsonResponse(['error' => 'Invalid section ID'], 400);
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            // Collect all section IDs to delete: the target plus all descendant subsections
            $toDelete = [$id];
            $queue = [$id];
            while (!empty($queue)) {
                $parentId = array_shift($queue);
                $childStmt = $db->prepare("SELECT id FROM course_sections WHERE parent_section_id = ?");
                $childStmt->execute([$parentId]);
                foreach ($childStmt->fetchAll(\PDO::FETCH_COLUMN) as $childId) {
                    $toDelete[] = (int)$childId;
                    $queue[] = (int)$childId;
                }
            }

            $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
            $db->prepare("DELETE FROM course_completions WHERE cm_id IN (SELECT id FROM course_modules WHERE section_id IN ({$placeholders}))")->execute($toDelete);
            $db->prepare("DELETE FROM course_modules WHERE section_id IN ({$placeholders})")->execute($toDelete);
            $db->prepare("DELETE FROM course_sections WHERE id IN ({$placeholders})")->execute($toDelete);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->jsonResponse(['error' => 'Failed to delete section: ' . $e->getMessage()], 500);
        }

        $this->jsonResponse(['status' => 'success', 'message' => 'Section deleted successfully with full cascade cleanup']);
    }

    // --- ACTIVITIES (With Pagination W5) ---
    public function getActivities(): void
    {
        $this->requireAdmin();
        $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
        $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;
        $limit = min((int)($_GET['limit'] ?? 100), 500);
        $offset = max((int)($_GET['offset'] ?? 0), 0);

        $db = Database::getConnection();

        if ($sectionId > 0) {
            $cntStmt = $db->prepare("SELECT COUNT(*) FROM course_modules WHERE section_id = ?");
            $cntStmt->execute([$sectionId]);
            $total = (int)$cntStmt->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM course_modules WHERE section_id = ? ORDER BY sortorder ASC, id ASC LIMIT ? OFFSET ?");
            $stmt->execute([$sectionId, $limit, $offset]);
        } elseif ($courseId > 0) {
            $cntStmt = $db->prepare("SELECT COUNT(*) FROM course_modules WHERE course_id = ?");
            $cntStmt->execute([$courseId]);
            $total = (int)$cntStmt->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM course_modules WHERE course_id = ? ORDER BY section_id ASC, sortorder ASC LIMIT ? OFFSET ?");
            $stmt->execute([$courseId, $limit, $offset]);
        } else {
            $total = (int)$db->query("SELECT COUNT(*) FROM course_modules")->fetchColumn();
            $stmt = $db->prepare("SELECT * FROM course_modules ORDER BY course_id ASC, section_id ASC, sortorder ASC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
        }

        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->jsonResponse([
            'status' => 'success',
            'data' => $activities,
            'meta' => ['total' => $total, 'limit' => $limit, 'offset' => $offset]
        ]);
    }

    public function previewQuizImport(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        header('Cache-Control: no-store');
        $content = file_get_contents('php://input', false, null, 0, \App\Learning\QuizImport::MAX_BYTES + 1);
        try {
            $questions = \App\Learning\QuizImport::parse((string)$content, (string)($_GET['format'] ?? ''));
            $this->jsonResponse(['questions' => $questions, 'count' => count($questions)]);
        } catch (\InvalidArgumentException $error) {
            $this->jsonResponse(['error' => $error->getMessage()], 422);
        }
    }

    public function saveActivity(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $validator = Validator::make($input);
        if (!$validator->validate([
            'name' => 'required|max:255',
            'modname' => 'required',
            'course_id' => 'required|numeric',
            'section_id' => 'required|numeric',
            'availability' => 'json'
        ])) {
            $this->jsonResponse(['error' => $validator->getFirstError(), 'errors' => $validator->getErrors()], 400);
        }

        $id = (int)($input['id'] ?? 0);
        $courseId = (int)$input['course_id'];
        $sectionId = (int)$input['section_id'];
        $modname = trim($input['modname']);
        $name = trim($input['name']);
        $intro = trim($input['intro'] ?? '');
        $visible = isset($input['visible']) ? ((int)$input['visible'] === 1 ? 1 : 0) : null;
        $completion = (int)($input['completion'] ?? 1);
        $completionview = (int)($input['completionview'] ?? 0);
        $completiongrade = (int)($input['completiongrade'] ?? 0);
        $passinggrade = (float)($input['passinggrade'] ?? 70.0);
        $availability = !empty($input['availability']) ? trim($input['availability']) : null;
        $extraData = !empty($input['extra_data']) ? (is_array($input['extra_data']) ? json_encode($input['extra_data']) : trim($input['extra_data'])) : '{}';
        $requestKey = trim((string)($input['request_key'] ?? ''));
        if ($requestKey !== '' && !preg_match('/^[A-Za-z0-9_-]{16,128}$/', $requestKey)) {
            $this->jsonResponse(['error' => 'Invalid activity request key.'], 400);
        }

        if ($modname === 'quiz') {
            try {
                $quizData = json_decode($extraData, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($quizData)) throw new \InvalidArgumentException('Quiz data must be an object.');
                // Empty drafts are allowed; nonempty quizzes use the same validation as imports.
                if (array_key_exists('questions', $quizData) && $quizData['questions'] !== []) {
                    $quizData['questions'] = \App\Learning\QuizImport::validate($quizData['questions']);
                }
                $extraData = json_encode($quizData, JSON_THROW_ON_ERROR);
            } catch (\InvalidArgumentException | \JsonException $error) {
                $this->jsonResponse(['error' => $error->getMessage()], 422);
            }
        }

        $db = Database::getConnection();

        $requestFingerprint = hash('sha256', json_encode([
            $courseId, $sectionId, $modname, $name, $intro, $visible, $completion,
            $completionview, $completiongrade, $passinggrade, $availability, $extraData
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        if ($id === 0 && $requestKey !== '') {
            $requests = $_SESSION['admin_activity_create_requests'] ?? [];
            if (isset($requests[$requestKey])) {
                if (!hash_equals((string)$requests[$requestKey]['fingerprint'], $requestFingerprint)) {
                    $this->jsonResponse(['error' => 'This activity request key was already used for different data.'], 409);
                }
                $this->jsonResponse([
                    'status' => 'success',
                    'message' => 'Activity already created successfully',
                    'id' => (int)$requests[$requestKey]['id'],
                    'replayed' => true
                ]);
            }
        }

        if ($id > 0) {
            if ($visible === null) {
                $visibleStmt = $db->prepare('SELECT visible FROM course_modules WHERE id = ?');
                $visibleStmt->execute([$id]);
                $existingVisible = $visibleStmt->fetchColumn();
                if ($existingVisible === false) $this->jsonResponse(['error' => 'Activity not found.'], 404);
                $visible = (int)$existingVisible;
            }
            $stmt = $db->prepare("UPDATE course_modules SET course_id=?, section_id=?, modname=?, name=?, intro=?, visible=?, completion=?, completionview=?, completiongrade=?, passinggrade=?, availability=?, extra_data=? WHERE id=?");
            $stmt->execute([$courseId, $sectionId, $modname, $name, $intro, $visible, $completion, $completionview, $completiongrade, $passinggrade, $availability, $extraData, $id]);
            $msg = 'Activity updated successfully';
        } else {
            $visible ??= 1;
            $stmt = $db->prepare("INSERT INTO course_modules (course_id, section_id, modname, name, intro, visible, completion, completionview, completiongrade, passinggrade, availability, extra_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$courseId, $sectionId, $modname, $name, $intro, $visible, $completion, $completionview, $completiongrade, $passinggrade, $availability, $extraData]);
            $id = (int)$db->lastInsertId();
            $msg = 'Activity created successfully';
            if ($requestKey !== '') {
                $requests = $_SESSION['admin_activity_create_requests'] ?? [];
                $requests[$requestKey] = ['id' => $id, 'fingerprint' => $requestFingerprint];
                if (count($requests) > 50) $requests = array_slice($requests, -50, null, true);
                $_SESSION['admin_activity_create_requests'] = $requests;
            }
        }

        $this->jsonResponse(['status' => 'success', 'message' => $msg, 'id' => $id]);
    }

    public function deleteActivity(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            $this->jsonResponse(['error' => 'Invalid activity ID'], 400);
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $db->prepare("DELETE FROM course_completions WHERE cm_id=?")->execute([$id]);
            $db->prepare("DELETE FROM course_modules WHERE id=?")->execute([$id]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->jsonResponse(['error' => 'Failed to delete activity: ' . $e->getMessage()], 500);
        }

        $this->jsonResponse(['status' => 'success', 'message' => 'Activity deleted successfully']);
    }

    // --- CONTENT BANK (Admin UI Integration) ---
    public function getContentBankItems(): void
    {
        $this->requireAdmin();
        $items = ContentBankManager::getAllItems();
        $this->jsonResponse(['status' => 'success', 'data' => $items]);
    }

    public function saveContentBankItem(): void
    {
        $adminUser = $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $validator = Validator::make($input);

        if (!$validator->validate([
            'name' => 'required|max:255',
            'contenttype_plugin' => 'required'
        ])) {
            $this->jsonResponse(['error' => $validator->getFirstError()], 400);
        }

        $id = (int)($input['id'] ?? 0);
        $name = trim($input['name']);
        $plugin = trim($input['contenttype_plugin']);
        $config = is_array($input['config_json'] ?? null) ? $input['config_json'] : (json_decode($input['config_json'] ?? '{}', true) ?: []);

        if ($id > 0) {
            $item = ContentBankManager::updateItem($id, $name, $config);
            $msg = 'Content Bank item updated successfully';
        } else {
            $item = ContentBankManager::createItem($adminUser->id, $name, $plugin, $config);
            $msg = 'Content Bank item created successfully';
        }

        $this->jsonResponse(['status' => 'success', 'message' => $msg, 'data' => $item]);
    }

    public function deleteContentBankItem(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            $this->jsonResponse(['error' => 'Invalid content bank item ID'], 400);
        }

        $db = Database::getConnection();
        $db->prepare("DELETE FROM content_bank WHERE id = ?")->execute([$id]);

        $this->jsonResponse(['status' => 'success', 'message' => 'Content Bank item deleted successfully']);
    }

    // --- USERS & COHORTS (With Pagination W5) ---
    public function getUsers(): void
    {
        $this->requireAdmin();
        $limit = min((int)($_GET['limit'] ?? 50), 200);
        $offset = max((int)($_GET['offset'] ?? 0), 0);

        $db = Database::getConnection();
        $total = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $stmt = $db->prepare("SELECT id, username, fullname, email, department, cohort_ids, created_at FROM users ORDER BY id ASC LIMIT ? OFFSET ?");
        $stmt->execute([$limit, $offset]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cohorts = $db->query("SELECT * FROM cohorts ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'status' => 'success',
            'users' => $users,
            'cohorts' => $cohorts,
            'meta' => ['total' => $total, 'limit' => $limit, 'offset' => $offset]
        ]);
    }

    public function saveUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $validator = Validator::make($input);
        if (!$validator->validate([
            'username' => 'required|max:100',
            'fullname' => 'required|max:255',
            'email' => 'required|email|max:255'
        ])) {
            $this->jsonResponse(['error' => $validator->getFirstError(), 'errors' => $validator->getErrors()], 400);
        }

        $id = (int)($input['id'] ?? 0);
        $username = trim($input['username']);
        $fullname = trim($input['fullname']);
        $email = trim($input['email']);
        $department = trim($input['department'] ?? '');
        $cohortIdsArray = is_array($input['cohort_ids'] ?? null) ? $input['cohort_ids'] : (json_decode($input['cohort_ids'] ?? '[]', true) ?: []);
        $cohortIdsJson = json_encode(array_values(array_map('intval', $cohortIdsArray)));

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            if ($id > 0) {
                $stmt = $db->prepare("UPDATE users SET username=?, fullname=?, email=?, department=?, cohort_ids=? WHERE id=?");
                $stmt->execute([$username, $fullname, $email, $department, $cohortIdsJson, $id]);
                $msg = 'User updated successfully';
            } else {
                $defaultHash = password_hash('password', PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, password_hash, fullname, email, department, cohort_ids) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $defaultHash, $fullname, $email, $department, $cohortIdsJson]);
                $id = (int)$db->lastInsertId();
                $msg = 'User created successfully';
            }

            // Sync user_cohort_memberships junction table (W4)
            $db->prepare("DELETE FROM user_cohort_memberships WHERE user_id = ?")->execute([$id]);
            $memStmt = $db->prepare("INSERT INTO user_cohort_memberships (user_id, cohort_id) VALUES (?, ?)");
            foreach ($cohortIdsArray as $cId) {
                $memStmt->execute([$id, (int)$cId]);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->jsonResponse(['error' => 'Failed to save user: ' . $e->getMessage()], 500);
        }

        $this->jsonResponse(['status' => 'success', 'message' => $msg, 'id' => $id]);
    }

    // --- Transactional User Delete (W1) ---
    public function deleteUser(): void
    {
        $adminUser = $this->requireAdmin();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            $this->jsonResponse(['error' => 'Invalid user ID'], 400);
        }

        if ($id === $adminUser->id) {
            $this->jsonResponse(['error' => 'You cannot delete your own account'], 400);
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $db->prepare("DELETE FROM course_completions WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM scorm_tracks WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM lti_grades WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM user_cohort_memberships WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->jsonResponse(['error' => 'Failed to delete user: ' . $e->getMessage()], 500);
        }

        $this->jsonResponse(['status' => 'success', 'message' => 'User deleted successfully with full cascade cleanup']);
    }
}
