<?php

namespace App\Models;

use App\Database;
use PDO;

class Completion
{
    public const STATE_INCOMPLETE = 0;
    public const STATE_COMPLETE = 1;
    public const STATE_COMPLETE_PASS = 2;
    public const STATE_COMPLETE_FAIL = 3;

    public int $id;
    public int $user_id;
    public int $cm_id;
    public int $completion_state;
    public ?float $grade;
    public int $viewed;
    public int $timemodified;

    public function __construct(array $data)
    {
        $this->id = (int)($data['id'] ?? 0);
        $this->user_id = (int)$data['user_id'];
        $this->cm_id = (int)$data['cm_id'];
        $this->completion_state = (int)($data['completion_state'] ?? 0);
        $this->grade = isset($data['grade']) && $data['grade'] !== null ? (float)$data['grade'] : null;
        $this->viewed = (int)($data['viewed'] ?? 0);
        $this->timemodified = (int)($data['timemodified'] ?? time());
    }

    public static function getForUserAndModule(int $userId, int $cmId): ?self
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM course_completions WHERE user_id = ? AND cm_id = ?");
        $stmt->execute([$userId, $cmId]);
        $row = $stmt->fetch();
        return $row ? new self($row) : null;
    }

    public static function isComplete(int $userId, int $cmId): bool
    {
        $record = self::getForUserAndModule($userId, $cmId);
        if (!$record) {
            return false;
        }
        return in_array($record->completion_state, [self::STATE_COMPLETE, self::STATE_COMPLETE_PASS], true);
    }

    public static function getGrade(int $userId, int $cmId): ?float
    {
        $record = self::getForUserAndModule($userId, $cmId);
        return $record?->grade;
    }

    public static function updateState(int $userId, int $cmId, int $state, ?float $grade = null, ?int $viewed = null): self
    {
        $db = Database::getConnection();
        $now = time();

        $existing = self::getForUserAndModule($userId, $cmId);
        if ($existing) {
            $newGrade = $grade !== null ? $grade : $existing->grade;
            $newViewed = $viewed !== null ? $viewed : $existing->viewed;

            $stmt = $db->prepare("
                UPDATE course_completions 
                SET completion_state = ?, grade = ?, viewed = ?, timemodified = ? 
                WHERE user_id = ? AND cm_id = ?
            ");
            $stmt->execute([$state, $newGrade, $newViewed, $now, $userId, $cmId]);
            return self::getForUserAndModule($userId, $cmId);
        } else {
            $stmt = $db->prepare("
                INSERT INTO course_completions (user_id, cm_id, completion_state, grade, viewed, timemodified)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $cmId, $state, $grade, $viewed ?? 0, $now]);
            return self::getForUserAndModule($userId, $cmId);
        }
    }
}
