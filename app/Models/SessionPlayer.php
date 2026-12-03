<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionPlayer extends Model
{
    protected $fillable = ['session_id', 'player_id', 'status', 'first_checked_in_at', 'last_checked_in_at', 'checked_out_at', 'checkout_after_game', 'rest_after_game'];

    protected function casts(): array
    {
        return ['first_checked_in_at' => 'datetime', 'last_checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'checkout_after_game' => 'boolean', 'rest_after_game' => 'boolean'];
    }

    public function session()
    {
        return $this->belongsTo(OpenPlaySession::class, 'session_id');
    }

    public function player()
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }

    public function logs()
    {
        return $this->hasMany(AttendanceLog::class);
    }
}
