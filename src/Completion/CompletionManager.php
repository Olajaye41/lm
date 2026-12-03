<?php

namespace App\Completion;

use App\Models\User;
use App\Models\Activity;
use App\Models\Completion;

class CompletionManager
{
    /**
     * Mark an activity as viewed by the user.
     * If completion tracking is automatic with view required, updates completion state.
     */
    public static function triggerActivityViewed(User $user, Activity $activity): Completion
    {
        $existing = Completion::getForUserAndModule($user->id, $activity->id);
        $currentState = $existing?->completion_state ?? Completion::STATE_INCOMPLETE;
        $currentGrade = $existing?->grade;

        $newState = $currentState;
        if ($activity->completion === 2 && $activity->completionview === 1) {
            // Automatic completion on view
            if ($currentState === Completion::STATE_INCOMPLETE) {
                // If grade is not required, viewing completes it
                if ($activity->completiongrade === 0) {
                    $newState = Completion::STATE_COMPLETE;
                }
            }
        }

        return Completion::updateState($user->id, $activity->id, $newState, $currentGrade, 1);
    }

    /**
     * Toggle manual completion state (for activities configured with manual completion: completion = 1)
     */
    public static function toggleManualCompletion(User $user, Activity $activity): Completion
    {
        if ($activity->completion !== 1) {
            throw new \InvalidArgumentException("Activity does not support manual completion.");
        }

        $isComplete = Completion::isComplete($user->id, $activity->id);
        $newState = $isComplete ? Completion::STATE_INCOMPLETE : Completion::STATE_COMPLETE;

        return Completion::updateState($user->id, $activity->id, $newState);
    }

    /**
     * Record a grade for an activity (e.g. from Quiz, SCORM, H5P, or LTI AGS).
     */
    public static function recordGrade(User $user, Activity $activity, float $grade): Completion
    {
        $existing = Completion::getForUserAndModule($user->id, $activity->id);
        $viewed = $existing?->viewed ?? 1;

        $newState = Completion::STATE_COMPLETE;
        if ($activity->completiongrade === 1) {
            $passGrade = $activity->passinggrade;
            if ($grade >= $passGrade) {
                $newState = Completion::STATE_COMPLETE_PASS;
            } else {
                $newState = Completion::STATE_COMPLETE_FAIL;
            }
        }

        return Completion::updateState($user->id, $activity->id, $newState, $grade, $viewed);
    }
}
