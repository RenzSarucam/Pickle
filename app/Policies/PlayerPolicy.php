<?php

namespace App\Policies;

use App\Models\Player;
use App\Models\User;

class PlayerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'facilitator'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Player $player): bool
    {
        return $user->is_active && $user->role === 'admin';
    }

    public function archive(User $user, Player $player): bool
    {
        return $this->update($user, $player);
    }
}
