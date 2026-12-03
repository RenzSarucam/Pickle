<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_player_id', 'action', 'occurred_at', 'performed_by'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function membership()
    {
        return $this->belongsTo(SessionPlayer::class, 'session_player_id');
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
