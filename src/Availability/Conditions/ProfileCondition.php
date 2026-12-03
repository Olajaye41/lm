<?php

namespace App\Availability\Conditions;

use App\Models\User;

class ProfileCondition implements ConditionInterface
{
    private string $field;
    private string $operator; // isequalto, contains, startswith
    private string $value;

    public function __construct(array $data)
    {
        $this->field = $data['sf'] ?? 'department';
        $this->operator = $data['op'] ?? 'isequalto';
        $this->value = $data['v'] ?? '';
    }

    public function isFulfilled(User $user): bool
    {
        $userVal = match ($this->field) {
            'department' => $user->department,
            'email' => $user->email,
            'username' => $user->username,
            default => ''
        };

        return match ($this->operator) {
            'isequalto' => strcasecmp($userVal, $this->value) === 0,
            'contains' => stripos($userVal, $this->value) !== false,
            'startswith' => stripos($userVal, $this->value) === 0,
            default => false
        };
    }

    public function getRestrictionDescription(User $user): string
    {
        $userVal = match ($this->field) {
            'department' => $user->department,
            'email' => $user->email,
            'username' => $user->username,
            default => ''
        };

        return "Restricted to users whose profile {$this->field} {$this->operator} '{$this->value}' (Your value: '{$userVal}')";
    }
}
