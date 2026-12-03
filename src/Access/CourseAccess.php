<?php

namespace App\Access;

use App\Auth;
use App\Database;
use App\Models\Activity;
use App\Models\Course;
use App\Models\User;

final class CourseAccess
{
    public static function canAccess(User $user, Course $course): bool
    {
        if (Auth::isAdmin($user) || $user->account_source !== 'course_registration_api') {
            return true;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM user_course_enrollments WHERE user_id = ? AND course_id = ? LIMIT 1'
        );
        $stmt->execute([$user->id, $course->id]);
        return (bool)$stmt->fetchColumn();
    }

    public static function canAccessActivity(User $user, ?Activity $activity): bool
    {
        if (!$activity) {
            return $user->account_source !== 'course_registration_api';
        }
        $course = Course::find($activity->course_id);
        return $course !== null && self::canAccess($user, $course);
    }
}
