<?php

namespace App\Hierarchy;

use App\Models\Course;
use App\Models\User;
use App\Models\Section;
use App\Models\Activity;
use App\Models\Completion;
use App\Availability\AvailabilityTree;
use App\Availability\AvailabilityResult;
use App\Database;

class CourseTreeBuilder
{
    public static function buildTree(Course $course, ?User $user = null, ?int $focusedSectionNum = null, bool $guestAccess = false): array
    {
        $db = Database::getConnection();

        // 1. Get all root sections (parent_section_id IS NULL)
        $stmt = $db->prepare("
            SELECT * FROM course_sections 
            WHERE course_id = ? AND parent_section_id IS NULL 
            ORDER BY section_num ASC
        ");
        $stmt->execute([$course->id]);
        $rootSectionsData = $stmt->fetchAll();

        $sections = [];
        $totalActivities = 0;
        $completedActivities = 0;

        foreach ($rootSectionsData as $secData) {
            $section = new Section($secData);

            // Filter if focusedSectionNum is specified
            if ($focusedSectionNum !== null && $section->section_num !== 0 && $section->section_num !== $focusedSectionNum) {
                continue;
            }

            $sectionNode = self::buildSectionNode($section, $user, 0, $guestAccess);
            $sections[] = $sectionNode;

            $totalActivities += $sectionNode['stats']['total_activities'];
            $completedActivities += $sectionNode['stats']['completed_activities'];
        }

        $overallProgress = $totalActivities > 0 ? round(($completedActivities / $totalActivities) * 100) : 0;

        return [
            'course' => $course,
            'user' => $user,
            'sections' => $sections,
            'stats' => [
                'total_activities' => $totalActivities,
                'completed_activities' => $completedActivities,
                'progress_percent' => $overallProgress
            ]
        ];
    }

    private static function buildSectionNode(Section $section, ?User $user, int $depth = 0, bool $guestAccess = false): array
    {
        $db = Database::getConnection();

        // Evaluate section availability
        $sectionAvailability = new AvailabilityResult(true);
        if (($user || $guestAccess) && $section->availability) {
            $tree = AvailabilityTree::fromJson($section->availability);
            if ($tree) {
                $sectionAvailability = $guestAccess ? $tree->evaluateForGuest() : $tree->evaluate($user);
            }
        }

        // Fetch direct modules in this section
        $stmt = $db->prepare("
            SELECT * FROM course_modules 
            WHERE section_id = ? 
            ORDER BY sortorder ASC, id ASC
        ");
        $stmt->execute([$section->id]);
        $modulesData = $stmt->fetchAll();

        $modules = [];
        $totalActivities = 0;
        $completedActivities = 0;

        foreach ($modulesData as $modData) {
            $activity = new Activity($modData);
            
            // Check availability
            $modAvailability = new AvailabilityResult(true);
            if (($user || $guestAccess) && $activity->availability) {
                $tree = AvailabilityTree::fromJson($activity->availability);
                if ($tree) {
                    $modAvailability = $guestAccess ? $tree->evaluateForGuest() : $tree->evaluate($user);
                }
            }

            // Check completion
            $completionRecord = $user && !$guestAccess ? Completion::getForUserAndModule($user->id, $activity->id) : null;
            $isComplete = $user && !$guestAccess ? Completion::isComplete($user->id, $activity->id) : false;

            if ($activity->completion > 0) {
                $totalActivities++;
                if ($isComplete) {
                    $completedActivities++;
                }
            }

            $modules[] = [
                'activity' => $activity,
                'availability' => $modAvailability,
                'hidden' => !$activity->visible || (!$modAvailability->isAvailable && !$modAvailability->showRestricted),
                'completion' => [
                    'tracking_type' => $activity->completion, // 0=none, 1=manual, 2=auto
                    'is_complete' => $isComplete,
                    'state' => $completionRecord?->completion_state ?? Completion::STATE_INCOMPLETE,
                    'grade' => $completionRecord?->grade,
                    'viewed' => $completionRecord?->viewed ?? 0
                ]
            ];
        }

        // Fetch hierarchical Subsections (parent_section_id = this section)
        $subStmt = $db->prepare("
            SELECT * FROM course_sections 
            WHERE parent_section_id = ? 
            ORDER BY section_num ASC
        ");
        $subStmt->execute([$section->id]);
        $subsectionsData = $subStmt->fetchAll();

        $subsections = [];
        foreach ($subsectionsData as $subData) {
            $subSection = new Section($subData);
            $subNode = self::buildSectionNode($subSection, $user, $depth + 1, $guestAccess);
            $subsections[] = $subNode;

            $totalActivities += $subNode['stats']['total_activities'];
            $completedActivities += $subNode['stats']['completed_activities'];
        }

        return [
            'section' => $section,
            'depth' => $depth,
            'is_subsection' => $section->isSubsection(),
            'availability' => $sectionAvailability,
            'hidden' => !$section->visible || (!$sectionAvailability->isAvailable && !$sectionAvailability->showRestricted),
            'modules' => $modules,
            'subsections' => $subsections,
            'stats' => [
                'total_activities' => $totalActivities,
                'completed_activities' => $completedActivities,
                'progress_percent' => $totalActivities > 0 ? round(($completedActivities / $totalActivities) * 100) : 0
            ]
        ];
    }
}
