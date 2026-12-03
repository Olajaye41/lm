<?php

namespace App\Availability;

class AvailabilityResult
{
    public bool $isAvailable;
    public array $reasons = [];
    public bool $showRestricted; // whether to show item with restriction message (true) or hide completely (false)

    public function __construct(bool $isAvailable, array $reasons = [], bool $showRestricted = true)
    {
        $this->isAvailable = $isAvailable;
        $this->reasons = $reasons;
        $this->showRestricted = $showRestricted;
    }
}
