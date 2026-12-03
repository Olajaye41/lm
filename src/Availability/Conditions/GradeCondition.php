<?php

namespace App\Availability\Conditions;

use App\Models\User;
use App\Models\Activity;
use App\Models\Completion;

class GradeCondition implements ConditionInterface
{
    private int $cmId;
    private ?float $minGrade;
    private ?float $maxGrade;

    public function __construct(array $data)
    {
        $this->cmId = (int)($data['cm'] ?? 0);
        $this->minGrade = isset($data['min']) ? (float)$data['min'] : null;
        $this->maxGrade = isset($data['max']) ? (float)$data['max'] : null;
    }

    public function isFulfilled(User $user): bool
    {
        $grade = Completion::getGrade($user->id, $this->cmId);
        if ($grade === null) {
            return false;
        }

        if ($this->minGrade !== null && $grade < $this->minGrade) {
            return false;
        }

        if ($this->maxGrade !== null && $grade > $this->maxGrade) {
            return false;
        }

        return true;
    }

    public function getRestrictionDescription(User $user): string
    {
        $activity = Activity::find($this->cmId);
        $activityName = $activity ? "\"{$activity->name}\"" : "assessment #{$this->cmId}";
        $currentGrade = Completion::getGrade($user->id, $this->cmId);
        $currentGradeText = $currentGrade !== null ? " (your current score: {$currentGrade}%)" : " (not yet attempted)";

        if ($this->minGrade !== null && $this->maxGrade !== null) {
            return "Requires a score between {$this->minGrade}% and {$this->maxGrade}% in {$activityName}{$currentGradeText}";
        } elseif ($this->minGrade !== null) {
            return "Requires a minimum score of {$this->minGrade}% in {$activityName}{$currentGradeText}";
        } else {
            return "Requires a maximum score of {$this->maxGrade}% in {$activityName}{$currentGradeText}";
        }
    }
}
