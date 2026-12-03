<?php

namespace App\Standards\LtiAdvantage;

use App\Database;
use App\Models\User;
use App\Models\Course;
use App\Models\Activity;
use App\Completion\CompletionManager;

class LtiProvider
{
    /**
     * Decode and validate an incoming LTI 1.3 id_token.
     */
    public static function decodeLaunchToken(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        $header = json_decode(LtiService::base64UrlDecode($parts[0]), true);
        $payload = json_decode(LtiService::base64UrlDecode($parts[1]), true);

        if (!$header || !$payload) {
            return null;
        }

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return [
            'header' => $header,
            'payload' => $payload
        ];
    }

    /**
     * Handle LTI Assignment and Grade Service (AGS) score publication.
     */
    public static function handleScoreSubmission(int $cmId, int $userId, float $scoreGiven, float $scoreMaximum = 100.0, string $comment = ''): array
    {
        $db = Database::getConnection();
        $now = time();

        $stmt = $db->prepare("
            INSERT INTO lti_grades (cm_id, user_id, score_given, score_maximum, comment, timestamp)
            VALUES (?, ?, ?, ?, ?, ?)
            ON CONFLICT(cm_id, user_id) 
            DO UPDATE SET score_given = excluded.score_given, score_maximum = excluded.score_maximum, comment = excluded.comment, timestamp = excluded.timestamp
        ");
        $stmt->execute([$cmId, $userId, $scoreGiven, $scoreMaximum, $comment, $now]);

        $scorePercent = ($scoreMaximum > 0) ? round(($scoreGiven / $scoreMaximum) * 100, 1) : 0;

        $activity = Activity::find($cmId);
        $user = User::find($userId);

        if ($activity && $user) {
            CompletionManager::recordGrade($user, $activity, $scorePercent);
        }

        return [
            'status' => 'success',
            'cm_id' => $cmId,
            'user_id' => $userId,
            'score_percent' => $scorePercent,
            'timestamp' => $now
        ];
    }

    /**
     * Handle LTI Names and Role Provisioning Service (NRPS) membership roster request.
     */
    public static function getCourseRoster(int $courseId): array
    {
        $course = Course::find($courseId);
        if (!$course) {
            return ['status' => 'error', 'message' => 'Course not found'];
        }

        $db = Database::getConnection();
        $enrolledStmt = $db->prepare("
            SELECT DISTINCT u.* FROM users u
            WHERE EXISTS (
                SELECT 1 FROM course_completions cc
                JOIN course_modules cm ON cm.id = cc.cm_id
                WHERE cc.user_id = u.id AND cm.course_id = ?
            ) OR LOWER(u.username) LIKE '%instructor%' OR LOWER(u.username) LIKE '%admin%'
        ");
        $enrolledStmt->execute([$courseId]);
        $rows = $enrolledStmt->fetchAll(\PDO::FETCH_ASSOC);
        $users = array_map(fn($row) => new User($row), $rows);
        $members = [];

        foreach ($users as $user) {
            $username = strtolower($user->username ?? '');
            $isInstructor = str_contains($username, 'instructor') || str_contains($username, 'admin');
            $role = $isInstructor
                ? 'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor'
                : 'http://purl.imsglobal.org/vocab/lis/v2/membership#Learner';

            $members[] = [
                'status' => 'Active',
                'user_id' => (string)$user->id,
                'roles' => [$role],
                'name' => $user->fullname,
                'email' => $user->email
            ];
        }

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
        $baseUrl = 'http://' . $host;

        return [
            'id' => "{$baseUrl}/api/lti/nrps/courses/{$courseId}/memberships",
            'context' => [
                'id' => (string)$course->id,
                'label' => $course->shortname,
                'title' => $course->fullname
            ],
            'members' => $members
        ];
    }
}
