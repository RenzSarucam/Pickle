<?php

namespace App\Services;

use App\Models\Player;
use App\Models\SessionControl;
use App\Models\SessionPlayer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PlayerService
{
    public function create(array $input, User $actor): Player
    {
        StaffAccess::authorize($actor);

        return Player::create($this->validate($input));
    }

    public function update(int $playerId, array $input, User $actor): Player
    {
        StaffAccess::authorize($actor, true);
        $player = Player::findOrFail($playerId);
        $player->update($this->validate($input));

        return $player;
    }

    public function archive(int $playerId, User $actor): void
    {
        StaffAccess::authorize($actor, true);
        DB::transaction(function () use ($playerId) {
            SessionControl::whereKey(1)->lockForUpdate()->firstOrFail();
            $p = Player::whereKey($playerId)->lockForUpdate()->firstOrFail();
            if (SessionPlayer::where('player_id', $playerId)->where('status', '!=', 'checked_out')->whereHas('session', fn ($q) => $q->whereIn('status', ['active', 'closing']))->exists()) {
                throw ValidationException::withMessages(['player' => 'Check this player out before archiving.']);
            }
            $p->update(['is_active' => false]);
        });
    }

    public function restore(int $playerId, User $actor): void
    {
        StaffAccess::authorize($actor, true);
        DB::transaction(function () use ($playerId) {
            SessionControl::whereKey(1)->lockForUpdate()->firstOrFail();
            $player = Player::whereKey($playerId)->lockForUpdate()->firstOrFail();
            if (! $player->is_active) {
                $player->update(['is_active' => true]);
            }
        });
    }

    private function validate(array $input): array
    {
        $input['full_name'] = trim($input['full_name'] ?? '');

        return Validator::make($input, ['full_name' => 'required|string|max:150', 'nickname' => 'nullable|string|max:80', 'skill_rating' => 'required|integer|between:1,5', 'notes' => 'nullable|string|max:3000', 'profile_photo' => 'sometimes|nullable|string|max:255'])->validate();
    }
}
