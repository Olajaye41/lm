<?php

namespace App\CourseFormats;

use App\Models\Course;
use App\Models\User;
use App\Hierarchy\CourseTreeBuilder;

class WeeksFormat implements CourseFormatInterface
{
    public function getName(): string
    {
        return 'weeks';
    }

    public function getDisplayName(): string
    {
        return 'Weekly format';
    }

    public function getDescription(): string
    {
        return 'The course is organized week by week, starting from the course start date with clear deadline schedules.';
    }

    public function formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array
    {
        $tree = CourseTreeBuilder::buildTree($course, $user, null, $guestAccess);

        // Augment section names with dynamic week ranges if needed
        $startDate = $course->startdate;
        foreach ($tree['sections'] as &$sectionNode) {
            $num = $sectionNode['section']->section_num;
            if ($num > 0) {
                $weekStart = $startDate + (($num - 1) * 7 * 86400);
                $weekEnd = $weekStart + (6 * 86400);
                $sectionNode['week_range'] = date('j M', $weekStart) . ' – ' . date('j M Y', $weekEnd);
                $sectionNode['is_current_week'] = (time() >= $weekStart && time() <= $weekEnd);
            }
        }
        unset($sectionNode);

        return $tree;
    }
}
