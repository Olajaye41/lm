<?php

namespace App\Controllers;

use App\Auth;
use App\Models\Course;
use App\Models\User;
use App\Models\Activity;
use App\Models\Section;
use App\CourseFormats\TopicsFormat;
use App\CourseFormats\WeeksFormat;
use App\CourseFormats\SocialFormat;
use App\CourseFormats\SingleActivityFormat;
use App\Completion\CompletionManager;
use App\Access\CourseAccess;

class CourseController extends BaseController
{
    public function index(array $params = []): void
    {
        $currentUser = $this->requireAuth();
        $courses = Course::accessibleTo($currentUser);
        $currentCourse = $courses[0] ?? null;
        if (isset($_GET['course_id'])) {
            $requestedCourse = Course::find((int)$_GET['course_id']);
            if ($requestedCourse && !CourseAccess::canAccess($currentUser, $requestedCourse)) {
                http_response_code(403);
                echo 'Course access denied.';
                return;
            }
            $currentCourse = $requestedCourse;
        }

        if (!$currentCourse) {
            http_response_code($currentUser->account_source === 'course_registration_api' ? 403 : 404);
            echo $currentUser->account_source === 'course_registration_api' ? 'No course enrollment found.' : 'No courses found.';
            return;
        }

        $format = match ($currentCourse->format) {
            'weeks' => new WeeksFormat(),
            'social' => new SocialFormat(),
            'singleactivity' => new SingleActivityFormat(),
            default => new TopicsFormat()
        };

        $focusedSection = isset($_GET['section']) ? (int)$_GET['section'] : null;
        $courseData = $format->formatCourse($currentCourse, $currentUser);

        require __DIR__ . '/../../views/course.php';
    }

    public function viewActivity(array $params): void
    {
        $user = $this->requireAuth();
        $id = (int)($params['id'] ?? 0);

        $activity = Activity::find($id);
        if (!$activity) {
            http_response_code(404);
            echo "Activity not found.";
            return;
        }

        $course = Course::find($activity->course_id);
        if (!$course || !CourseAccess::canAccess($user, $course)) {
            http_response_code(403);
            echo 'Course access denied.';
            return;
        }

        // Mark as viewed
        CompletionManager::triggerActivityViewed($user, $activity);

        require __DIR__ . '/../../views/activity_view.php';
    }
}
