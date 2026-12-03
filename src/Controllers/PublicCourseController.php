<?php

namespace App\Controllers;

use App\CourseFormats\SingleActivityFormat;
use App\CourseFormats\SocialFormat;
use App\CourseFormats\TopicsFormat;
use App\CourseFormats\WeeksFormat;
use App\ContentBank\H5PPlayer;
use App\Availability\AvailabilityTree;
use App\Models\Activity;
use App\Models\ContentItem;
use App\Models\Course;
use App\Models\Section;
use App\Learning\GuestAssessmentGrader;
use App\Standards\ImsCpEngine;

class PublicCourseController extends BaseController
{
    public function index(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }

        $publicShareToken = (string)$params['token'];
        $format = match ($currentCourse->format) {
            'weeks' => new WeeksFormat(),
            'social' => new SocialFormat(),
            'singleactivity' => new SingleActivityFormat(),
            default => new TopicsFormat(),
        };
        $courseData = $format->formatCourse($currentCourse, null, true);

        require __DIR__ . '/../../views/public_course.php';
    }

    public function viewActivity(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }

        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity) {
            $this->notFound();
            return;
        }

        $publicShareToken = (string)$params['token'];
        require __DIR__ . '/../../views/public_activity_view.php';
    }

    public function viewH5p(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }

        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity || $activity->modname !== 'h5pactivity') {
            $this->notFound();
            return;
        }

        $contentId = (int)($activity->extra_data['content_id'] ?? 0);
        $item = $contentId > 0 ? ContentItem::find($contentId) : null;
        if (!$item) {
            $this->notFound();
            return;
        }

        $publicShareToken = (string)$params['token'];
        $playerPayload = H5PPlayer::buildPlayerPayload($item, null, $activity);
        $guestMode = true;
        require __DIR__ . '/../../views/h5p_player.php';
    }

    public function gradeQuiz(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }
        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity || $activity->modname !== 'quiz') {
            $this->notFound();
            return;
        }

        $this->gradeGuestAssessment($activity);
    }

    public function gradeScorm(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }
        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity || $activity->modname !== 'scorm') {
            $this->notFound();
            return;
        }

        $this->gradeGuestAssessment($activity);
    }

    public function viewScorm(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }
        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity || $activity->modname !== 'scorm') {
            $this->notFound();
            return;
        }

        $publicShareToken = (string)$params['token'];
        require __DIR__ . '/../../views/public_scorm_player.php';
    }

    public function viewImsCp(array $params): void
    {
        $currentCourse = $this->resolveCourse($params);
        if (!$currentCourse) {
            return;
        }
        $activity = $this->resolveGuestActivity($currentCourse, $params);
        if (!$activity || $activity->modname !== 'imscp') {
            $this->notFound();
            return;
        }

        $publicShareToken = (string)$params['token'];
        $package = ImsCpEngine::getPackageStructure($activity);
        require __DIR__ . '/../../views/public_imscp_viewer.php';
    }

    private function resolveCourse(array $params): ?Course
    {
        $course = Course::findByPublicAccessToken((string)($params['token'] ?? ''));
        if (!$course) {
            $this->notFound();
            return null;
        }

        return $course;
    }

    private function resolveGuestActivity(Course $course, array $params): ?Activity
    {
        $activity = Activity::findInCourse((int)($params['id'] ?? 0), $course->id);
        if (!$activity || !$activity->visible) {
            return null;
        }

        $section = Section::find($activity->section_id);
        if (!$section || !$this->isGuestSectionAccessible($section, $course)) {
            return null;
        }

        $activityTree = AvailabilityTree::fromJson($activity->availability);
        if ($activityTree && !$activityTree->evaluateForGuest()->isAvailable) {
            return null;
        }

        return $activity;
    }

    private function isGuestSectionAccessible(Section $section, Course $course): bool
    {
        $visited = [];
        $current = $section;

        while (true) {
            if (isset($visited[$current->id]) || $current->course_id !== $course->id || !$current->visible) {
                return false;
            }
            $visited[$current->id] = true;

            $tree = AvailabilityTree::fromJson($current->availability);
            if ($tree && !$tree->evaluateForGuest()->isAvailable) {
                return false;
            }

            if ($current->parent_section_id === null) {
                return true;
            }

            $parent = Section::find($current->parent_section_id);
            if (!$parent) {
                return false;
            }
            $current = $parent;
        }
    }

    private function gradeGuestAssessment(Activity $activity): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $result = GuestAssessmentGrader::grade(
            (array)($activity->extra_data['questions'] ?? []),
            (array)($input['answers'] ?? []),
            (float)$activity->passinggrade
        );
        $this->jsonResponse($result);
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo 'Not found.';
    }
}
