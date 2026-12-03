<?php

namespace App\Availability\Conditions;

use App\Models\User;
use App\Models\Activity;
use App\Models\Completion;

class CompletionCondition implements ConditionInterface
{
    private int $cmId;
    private int $expectedState; // 1 = complete, 2 = complete_pass, 3 = complete_fail

    public function __construct(array $data)
    {
        $this->cmId = (int)($data['cm'] ?? 0);
        $this->expectedState = (int)($data['e'] ?? 1);
    }

    public function isFulfilled(User $user): bool
    {
        $record = Completion::getForUserAndModule($user->id, $this->cmId);
        if (!$record) {
            return false;
        }

        if ($this->expectedState === 1) {
            return in_array($record->completion_state, [Completion::STATE_COMPLETE, Completion::STATE_COMPLETE_PASS], true);
        } elseif ($this->expectedState === 2) {
            return $record->completion_state === Completion::STATE_COMPLETE_PASS;
        }

        return $record->completion_state === $this->expectedState;
    }

    public function getRestrictionDescription(User $user): string
    {
        $activity = Activity::find($this->cmId);
        $activityName = $activity ? "\"{$activity->name}\"" : "activity #{$this->cmId}";

        $stateText = match ($this->expectedState) {
            2 => 'is completed with a passing grade',
            default => 'is marked as complete'
        };

        return "Not available unless the activity {$activityName} {$stateText}";
    }
}
