<?php

namespace App\CourseFormats;

use App\Database;
use App\Models\Course;
use App\Models\User;
use App\Hierarchy\CourseTreeBuilder;

class SocialFormat implements CourseFormatInterface
{
    public function getName(): string
    {
        return 'social';
    }

    public function getDisplayName(): string
    {
        return 'Social format';
    }

    public function getDescription(): string
    {
        return 'This course is oriented around an active community feed and discussion forum, ideal for non-traditional open learning communities.';
    }

    public function formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array
    {
        $tree = CourseTreeBuilder::buildTree($course, $user, null, $guestAccess);
        $tree['is_social'] = true;

        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT d.id, d.subject, d.reply_count, d.updated_at, u.fullname AS author
            FROM course_discussions d
            JOIN users u ON u.id = d.user_id
            WHERE d.course_id = ?
            ORDER BY d.updated_at DESC
        ");
        $stmt->execute([$course->id]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $tree['social_discussions'] = array_map(function ($row) {
            return [
                'id'        => (int)$row['id'],
                'subject'   => $row['subject'],
                'author'    => $row['author'],
                'replies'   => (int)$row['reply_count'],
                'last_post' => self::relativeTime((int)$row['updated_at']),
            ];
        }, $rows);

        return $tree;
    }

    private static function relativeTime(int $timestamp): string
    {
        $diff = time() - $timestamp;
        if ($diff < 60)        return 'Just now';
        if ($diff < 3600)      return (int)($diff / 60) . ' minutes ago';
        if ($diff < 7200)      return '1 hour ago';
        if ($diff < 86400)     return (int)($diff / 3600) . ' hours ago';
        if ($diff < 172800)    return 'Yesterday';
        if ($diff < 604800)    return (int)($diff / 86400) . ' days ago';
        return date('M j, Y', $timestamp);
    }
}
