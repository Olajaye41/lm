<?php

namespace App\Availability\Conditions;

use App\Models\User;

class DateCondition implements ConditionInterface
{
    private string $direction; // '>=' or '<'
    private int $timestamp;

    public function __construct(array $data)
    {
        $this->direction = $data['d'] ?? '>=';
        $this->timestamp = (int)($data['t'] ?? time());
    }

    public function isFulfilled(User $user): bool
    {
        return $this->isFulfilledForGuest();
    }

    public function isFulfilledForGuest(): bool
    {
        $now = time();
        if ($this->direction === '>=') {
            return $now >= $this->timestamp;
        } else {
            return $now < $this->timestamp;
        }
    }

    public function getRestrictionDescription(User $user): string
    {
        return $this->getGuestRestrictionDescription();
    }

    public function getGuestRestrictionDescription(): string
    {
        $dateFormatted = date('D, j M Y, g:i a', $this->timestamp);
        if ($this->direction === '>=') {
            return "Available from {$dateFormatted}";
        } else {
            return "Available until {$dateFormatted}";
        }
    }
}
