<?php

namespace App\Standards;

use App\Database;
use App\Models\User;
use App\Models\Activity;
use App\Completion\CompletionManager;
use App\Models\Completion;

class ScormEngine
{
    /**
     * Get all SCORM tracking values for a user and activity.
     */
    public static function getTracks(int $userId, int $cmId): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT element, value FROM scorm_tracks WHERE user_id = ? AND cm_id = ?");
        $stmt->execute([$userId, $cmId]);
        $tracks = [];
        while ($row = $stmt->fetch()) {
            $tracks[$row['element']] = $row['value'];
        }
        return $tracks;
    }

    /**
     * Save SCORM tracking data committed from the client SCORM API.
     */
    public static function commitTracks(int $userId, int $cmId, array $cmiData): array
    {
        $db = Database::getConnection();
        $now = time();

        $driver = \App\Config::get('DB_CONNECTION', 'sqlite');
        if ($driver === 'mysql') {
            $stmt = $db->prepare("
                INSERT INTO scorm_tracks (user_id, cm_id, element, value, timemodified)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE value = VALUES(value), timemodified = VALUES(timemodified)
            ");
        } else {
            $stmt = $db->prepare("
                INSERT INTO scorm_tracks (user_id, cm_id, element, value, timemodified)
                VALUES (?, ?, ?, ?, ?)
                ON CONFLICT(user_id, cm_id, element) 
                DO UPDATE SET value = excluded.value, timemodified = excluded.timemodified
            ");
        }

        foreach ($cmiData as $element => $val) {
            $stmt->execute([$userId, $cmId, (string)$element, (string)$val, $now]);
        }

        // Evaluate completion based on SCORM elements
        $activity = Activity::find($cmId);
        $user = User::find($userId);

        if ($activity && $user) {
            self::syncCompletionFromTracks($user, $activity, $cmiData);
        }

        return [
            'status' => 'success',
            'saved_elements' => count($cmiData),
            'timestamp' => $now
        ];
    }

    /**
     * Map SCORM 1.2 and SCORM 2004 CMI data to Moodle course module completion.
     */
    private static function syncCompletionFromTracks(User $user, Activity $activity, array $cmiData): void
    {
        // SCORM 1.2: cmi.core.lesson_status, cmi.core.score.raw
        $status12 = $cmiData['cmi.core.lesson_status'] ?? null;
        $score12 = isset($cmiData['cmi.core.score.raw']) && is_numeric($cmiData['cmi.core.score.raw']) ? (float)$cmiData['cmi.core.score.raw'] : null;

        // SCORM 2004: cmi.completion_status, cmi.success_status, cmi.score.raw, cmi.score.scaled
        $comp2004 = $cmiData['cmi.completion_status'] ?? null;
        $succ2004 = $cmiData['cmi.success_status'] ?? null;
        $score2004 = isset($cmiData['cmi.score.raw']) && is_numeric($cmiData['cmi.score.raw']) ? (float)$cmiData['cmi.score.raw'] : null;

        $rawScore = $score12 ?? $score2004;

        if ($rawScore !== null) {
            CompletionManager::recordGrade($user, $activity, $rawScore);
        } else {
            $isComplete = ($status12 === 'passed' || $status12 === 'completed' || $comp2004 === 'completed' || $succ2004 === 'passed');
            if ($isComplete) {
                Completion::updateState($user->id, $activity->id, Completion::STATE_COMPLETE, null, 1);
            }
        }
    }
}
