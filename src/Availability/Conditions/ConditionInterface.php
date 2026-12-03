<?php

namespace App\Availability\Conditions;

use App\Models\User;

interface ConditionInterface
{
    /**
     * Check if the condition is met for the given user.
     *
     * @param User $user
     * @return bool
     */
    public function isFulfilled(User $user): bool;

    /**
     * Return a user-friendly explanation of the restriction if not fulfilled.
     *
     * @param User $user
     * @return string
     */
    public function getRestrictionDescription(User $user): string;
}
