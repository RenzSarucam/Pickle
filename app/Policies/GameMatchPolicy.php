<?php

namespace App\Policies;

use App\Models\GameMatch;
use App\Models\User;

class GameMatchPolicy
{
    public function operate(User $user, GameMatch $game): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'facilitator'], true);
    }

    public function correct(User $user, GameMatch $game): bool
    {
        return $user->is_active && $user->role === 'admin';
    }
}
