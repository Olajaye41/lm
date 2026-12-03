<?php

namespace App\CourseFormats;

use App\Models\Course;
use App\Models\User;
use App\Hierarchy\CourseTreeBuilder;

class SingleActivityFormat implements CourseFormatInterface
{
    public function getName(): string
    {
        return 'singleactivity';
    }

    public function getDisplayName(): string
    {
        return 'Single activity format';
    }

    public function getDescription(): string
    {
        return 'The course has only one section and focuses solely on one key activity (such as an interactive H5P package, SCORM module, or Quiz).';
    }

    public function formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array
    {
        $tree = CourseTreeBuilder::buildTree($course, $user, null, $guestAccess);
        $tree['is_single_activity'] = true;

        // Find the primary single activity
        $primaryModule = null;
        foreach ($tree['sections'] as $sec) {
            if (!empty($sec['modules'])) {
                $primaryModule = $sec['modules'][0];
                break;
            }
        }

        $tree['primary_activity'] = $primaryModule;
        return $tree;
    }
}
