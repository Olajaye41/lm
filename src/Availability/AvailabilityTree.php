<?php

namespace App\Availability;

use App\Models\User;
use App\Availability\Conditions\ConditionInterface;
use App\Availability\Conditions\DateCondition;
use App\Availability\Conditions\CompletionCondition;
use App\Availability\Conditions\GradeCondition;
use App\Availability\Conditions\ProfileCondition;
use App\Availability\Conditions\CohortCondition;

class AvailabilityTree
{
    private string $op;
    private array $children = [];
    private array $showChildren = [];
    private bool $showRoot = true;

    public function __construct(string $op = '&', array $children = [], array $showChildren = [], bool $showRoot = true)
    {
        $this->op = $op;
        $this->children = $children;
        $this->showChildren = $showChildren;
        $this->showRoot = $showRoot;
    }

    public static function fromJson(?string $json): ?self
    {
        if (empty($json)) {
            return null;
        }

        $data = json_decode($json, true);
        if (!is_array($data) || empty($data['op'])) {
            return null;
        }

        $op = $data['op'];
        $children = [];
        $rawChildren = $data['c'] ?? [];
        $showChildren = $data['showc'] ?? [];
        $showRoot = $data['show'] ?? true;

        foreach ($rawChildren as $childData) {
            if (isset($childData['op'])) {
                // Nested sub-tree
                $children[] = self::fromJson(json_encode($childData));
            } else {
                $cond = self::createCondition($childData);
                if ($cond) {
                    $children[] = $cond;
                }
            }
        }

        return new self($op, $children, $showChildren, $showRoot);
    }

    private static function createCondition(array $data): ?ConditionInterface
    {
        $type = $data['type'] ?? '';
        return match ($type) {
            'date' => new DateCondition($data),
            'completion' => new CompletionCondition($data),
            'grade' => new GradeCondition($data),
            'profile' => new ProfileCondition($data),
            'cohort' => new CohortCondition($data),
            default => null
        };
    }

    public function evaluate(User $user): AvailabilityResult
    {
        if (empty($this->children)) {
            return new AvailabilityResult(true);
        }

        $childResults = [];
        $failedReasons = [];
        $shouldShowRestricted = true;

        foreach ($this->children as $idx => $child) {
            if ($child instanceof self) {
                $res = $child->evaluate($user);
                $isFulfilled = $res->isAvailable;
                if (!$isFulfilled) {
                    $failedReasons = array_merge($failedReasons, $res->reasons);
                }
            } elseif ($child instanceof ConditionInterface) {
                $isFulfilled = $child->isFulfilled($user);
                if (!$isFulfilled) {
                    $failedReasons[] = $child->getRestrictionDescription($user);
                }
            } else {
                $isFulfilled = true;
            }

            $childResults[] = $isFulfilled;

            // Check visibility flags
            if (isset($this->showChildren[$idx]) && $this->showChildren[$idx] === false && !$isFulfilled) {
                $shouldShowRestricted = false;
            }
        }

        $isAvailable = match ($this->op) {
            '&' => !in_array(false, $childResults, true),
            '|' => in_array(true, $childResults, true),
            '!&' => in_array(false, $childResults, true),
            '!|' => !in_array(true, $childResults, true),
            default => true
        };

        if ($this->op === '|' && $isAvailable) {
            $failedReasons = [];
        }

        return new AvailabilityResult($isAvailable, $failedReasons, $shouldShowRestricted);
    }

    public function evaluateForGuest(): AvailabilityResult
    {
        if (empty($this->children)) {
            return new AvailabilityResult(true);
        }

        $childResults = [];
        $failedReasons = [];
        $shouldShowRestricted = true;

        foreach ($this->children as $idx => $child) {
            if ($child instanceof self) {
                $result = $child->evaluateForGuest();
                $isFulfilled = $result->isAvailable;
                if (!$isFulfilled) {
                    $failedReasons = array_merge($failedReasons, $result->reasons);
                }
            } elseif ($child instanceof DateCondition) {
                $isFulfilled = $child->isFulfilledForGuest();
                if (!$isFulfilled) {
                    $failedReasons[] = $child->getGuestRestrictionDescription();
                }
            } else {
                $isFulfilled = false;
                $failedReasons[] = 'Restricted to signed-in learners who meet this condition.';
            }

            $childResults[] = $isFulfilled;
            if (isset($this->showChildren[$idx]) && $this->showChildren[$idx] === false && !$isFulfilled) {
                $shouldShowRestricted = false;
            }
        }

        $isAvailable = match ($this->op) {
            '&' => !in_array(false, $childResults, true),
            '|' => in_array(true, $childResults, true),
            '!&' => in_array(false, $childResults, true),
            '!|' => !in_array(true, $childResults, true),
            default => true,
        };

        if ($this->op === '|' && $isAvailable) {
            $failedReasons = [];
        }

        return new AvailabilityResult($isAvailable, $failedReasons, $shouldShowRestricted);
    }
}
