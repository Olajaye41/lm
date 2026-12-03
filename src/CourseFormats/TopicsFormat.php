<?php

namespace App\CourseFormats;

use App\Models\Course;
use App\Models\User;
use App\Hierarchy\CourseTreeBuilder;

class TopicsFormat implements CourseFormatInterface
{
    public function getName(): string
    {
        return 'topics';
    }

    public function getDisplayName(): string
    {
        return 'Topics format';
    }

    public function getDescription(): string
    {
        return 'The course is organised into topic sections and hierarchical subsections that can be completed at any pace.';
    }

    public function formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array
    {
        return CourseTreeBuilder::buildTree($course, $user, null, $guestAccess);
    }
}
