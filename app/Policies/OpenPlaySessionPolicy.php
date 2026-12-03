<?php

namespace App\Policies;

use App\Models\OpenPlaySession;
use App\Models\User;

class OpenPlaySessionPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'facilitator'], true);
    }

    public function operate(User $user, OpenPlaySession $session): bool
    {
        return $this->create($user);
    }

    public function export(User $user, OpenPlaySession $session): bool
    {
        return $this->create($user);
    }
}
