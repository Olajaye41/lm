<?php

namespace App\Availability\Conditions;

use App\Models\User;
use App\Database;

class CohortCondition implements ConditionInterface
{
    private int $cohortId;

    public function __construct(array $data)
    {
        $this->cohortId = (int)($data['id'] ?? 0);
    }

    public function isFulfilled(User $user): bool
    {
        return $user->isInCohort($this->cohortId);
    }

    public function getRestrictionDescription(User $user): string
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT name FROM cohorts WHERE id = ?");
        $stmt->execute([$this->cohortId]);
        $cohortName = $stmt->fetchColumn() ?: "Cohort #{$this->cohortId}";

        return "Restricted to members of cohort: {$cohortName}";
    }
}
