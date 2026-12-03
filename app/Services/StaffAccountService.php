<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffAccountService
{
    public function save(?int $userId, array $input, User $actor): User
    {
        StaffAccess::authorize($actor, true);
        $data = Validator::make($input, ['name' => 'required|string|max:150', 'email' => ['required', 'email', Rule::unique('users')->ignore($userId)], 'password' => [$userId ? 'nullable' : 'required', Password::min(12)->letters()->numbers()]])->validate();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($userId) {
            $user = User::where('role', 'facilitator')->findOrFail($userId);
            $user->update($data);

            return $user;
        }

        return User::create([...$data, 'role' => 'facilitator', 'is_active' => true]);
    }

    public function setActive(int $userId, bool $active, User $actor): void
    {
        StaffAccess::authorize($actor, true);
        DB::transaction(function () use ($userId, $active, $actor) {
            $users = User::orderBy('id')->lockForUpdate()->get();
            $user = $users->firstWhere('id', $userId);
            abort_unless($user, 404);
            if (! $active && ($user->id === $actor->id || ($user->role === 'admin' && $users->where('role', 'admin')->where('is_active', true)->count() <= 1))) {
                throw ValidationException::withMessages(['staff' => 'Cannot deactivate yourself or the last active administrator.']);
            }
            $user->update(['is_active' => $active]);
        });
    }
}
