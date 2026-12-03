<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Activity;
use App\Completion\CompletionManager;
use App\Standards\ScormEngine;
use App\ContentBank\H5PPlayer;
use App\Standards\LtiAdvantage\LtiProvider;
use App\Access\CourseAccess;
use App\Models\Course;

class ApiController extends BaseController
{
    public function health(): void
    {
        $start = microtime(true);
        $dbOk = \App\Database::ping();
        $dbLatency = round((microtime(true) - $start) * 1000, 2);

        $storageWritable = is_writable(\App\Config::get('STORAGE_PATH', __DIR__ . '/../../storage'));
        $healthy = $dbOk && $storageWritable;

        $status = $healthy ? 200 : 503;
        $this->jsonResponse([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => time(),
            'datetime' => date('Y-m-d H:i:s T'),
            'environment' => \App\Config::get('APP_ENV', 'production'),
            'checks' => [
                'database' => [
                    'status' => $dbOk ? 'ok' : 'failed',
                    'driver' => \App\Config::get('DB_CONNECTION'),
                    'latency_ms' => $dbLatency
                ],
                'storage' => [
                    'status' => $storageWritable ? 'ok' : 'failed',
                    'path' => \App\Config::get('STORAGE_PATH')
                ]
            ],
            'runtime' => [
                'php_version' => PHP_VERSION,
                'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)
            ]
        ], $status);
    }

    public function toggleCompletion(): void
    {
        $user = $this->requireAuth();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $cmId = (int)($input['cm_id'] ?? 0);

        $activity = Activity::find($cmId);

        if (!$activity) {
            $this->jsonResponse(['error' => 'Activity not found'], 404);
        }
        if (!CourseAccess::canAccessActivity($user, $activity)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }

        try {
            $completion = CompletionManager::toggleManualCompletion($user, $activity);
            $this->jsonResponse([
                'status' => 'success',
                'cm_id' => $cmId,
                'is_complete' => in_array($completion->completion_state, [1, 2], true),
                'state' => $completion->completion_state
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    public function setGrade(): void
    {
        $user = $this->requireAuth();
        $this->verifyCsrf();

        if (!\App\Auth::isAdmin()) {
            $this->jsonResponse(['error' => 'Forbidden: only instructors can assign grades directly'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $targetUserId = (int)($input['user_id'] ?? $user->id);
        $cmId = (int)($input['cm_id'] ?? 0);
        $grade = (float)($input['grade'] ?? 0.0);

        $targetUser = User::find($targetUserId) ?: $user;
        $activity = Activity::find($cmId);

        if (!$activity) {
            $this->jsonResponse(['error' => 'Activity not found'], 404);
        }

        $completion = CompletionManager::recordGrade($targetUser, $activity, $grade);

        $this->jsonResponse([
            'status' => 'success',
            'cm_id' => $cmId,
            'grade' => $grade,
            'state' => $completion->completion_state,
            'is_pass' => ($completion->completion_state === 2)
        ]);
    }

    public function scormCommit(): void
    {
        $user = $this->requireAuth();
        $this->verifyCsrf();

        // I4: Request Body Cap (1MB) & Max 500 element cap
        $rawBody = file_get_contents('php://input', false, null, 0, 1_048_576);
        $input = json_decode($rawBody, true) ?: $_POST;

        $cmId = (int)($input['cm_id'] ?? 0);
        $rawElements = (array)($input['data'] ?? []);

        if (!$cmId || empty($rawElements)) {
            $this->jsonResponse(['error' => 'Invalid SCORM commit parameters'], 400);
        }
        $activity = Activity::find($cmId);
        if (!$activity || !CourseAccess::canAccessActivity($user, $activity)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }

        // Limit to max 500 CMI elements per commit
        $cmiData = array_slice($rawElements, 0, 500, true);

        $result = ScormEngine::commitTracks($user->id, $cmId, $cmiData);
        $this->jsonResponse($result);
    }

    public function h5pXapi(): void
    {
        $user = $this->requireAuth();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $activityId = isset($input['activity_id']) ? (int)$input['activity_id'] : null;
        $statement = $input['statement'] ?? [];

        $activity = $activityId ? Activity::find($activityId) : null;
        if (!CourseAccess::canAccessActivity($user, $activity)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }

        $result = H5PPlayer::handleXapiStatement($statement, $user, $activity);
        $this->jsonResponse($result);
    }

    public function ltiAgsScore(): void
    {
        $user = $this->requireAuth();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $cmId = (int)($input['cm_id'] ?? 0);
        $targetUserId = (int)($input['user_id'] ?? $user->id);
        $scoreGiven = (float)($input['scoreGiven'] ?? 0);
        $scoreMaximum = (float)($input['scoreMaximum'] ?? 100);
        $comment = (string)($input['comment'] ?? '');

        $activity = Activity::find($cmId);
        if (!$activity || !CourseAccess::canAccessActivity($user, $activity)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }

        $result = LtiProvider::handleScoreSubmission($cmId, $targetUserId, $scoreGiven, $scoreMaximum, $comment);
        $this->jsonResponse($result);
    }

    public function quizSubmit(): void
    {
        $user = $this->requireAuth();
        $this->verifyCsrf();

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $cmId = (int)($input['cm_id'] ?? 0);
        $answers = (array)($input['answers'] ?? []);

        $activity = Activity::find($cmId);
        if (!$activity || $activity->modname !== 'quiz') {
            $this->jsonResponse(['error' => 'Quiz activity not found'], 404);
            return;
        }
        if (!CourseAccess::canAccessActivity($user, $activity)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }

        $questions = $activity->extra_data['questions'] ?? [];
        if (empty($questions)) {
            $this->jsonResponse(['error' => 'This quiz has no questions'], 400);
            return;
        }

        $correct = 0;
        $results = [];
        foreach ($questions as $i => $q) {
            $submitted = isset($answers[$i]) ? (int)$answers[$i] : -1;
            $isCorrect = ($submitted === (int)$q['a']);
            if ($isCorrect) $correct++;
            $results[] = [
                'question' => $q['q'],
                'submitted' => $submitted,
                'correct_index' => (int)$q['a'],
                'correct_text' => $q['opts'][$q['a']] ?? '',
                'is_correct' => $isCorrect,
            ];
        }

        $total = count($questions);
        $scorePercent = $total > 0 ? round(($correct / $total) * 100, 1) : 0.0;

        $completion = CompletionManager::recordGrade($user, $activity, $scorePercent);

        $this->jsonResponse([
            'status' => 'success',
            'score_percent' => $scorePercent,
            'correct' => $correct,
            'total' => $total,
            'passed' => ($completion->completion_state === \App\Models\Completion::STATE_COMPLETE_PASS),
            'state' => $completion->completion_state,
            'results' => $results,
        ]);
    }

    public function ltiNrpsMemberships(array $params): void
    {
        $user = $this->requireAuth();
        $courseId = (int)($params['course_id'] ?? 1);
        $course = Course::find($courseId);
        if (!$course || !CourseAccess::canAccess($user, $course)) {
            $this->jsonResponse(['error' => 'Course access denied'], 403);
        }
        $result = LtiProvider::getCourseRoster($courseId);
        $this->jsonResponse($result);
    }
}
