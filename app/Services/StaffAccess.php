<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class StaffAccess
{
    public static function authorize(User $actor, bool $admin = false): void
    {
        $current = $actor->fresh();
        abort_unless($current && $current->is_active && in_array($current->role, ['admin', 'facilitator'], true), 403);
        Gate::forUser($current)->authorize($admin ? 'manage' : 'operate');
    }
}
