<?php

namespace App\CourseFormats;

use App\Models\Course;
use App\Models\User;

interface CourseFormatInterface
{
    public function getName(): string;
    public function getDisplayName(): string;
    public function getDescription(): string;
    
    /**
     * Build and render the course structure according to the format rules.
     * Returns structured navigation tree and display attributes.
     */
    public function formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array;
}
