<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpenPlaySession extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'venue_name', 'session_date', 'scheduled_start_at', 'started_at', 'scheduled_end_at', 'ended_at', 'duration_minutes', 'court_count', 'target_score', 'win_by_two', 'score_cap', 'cap_allows_one_point_win', 'shuffle_mode', 'auto_assignment_enabled', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['session_date' => 'date', 'scheduled_start_at' => 'datetime', 'started_at' => 'datetime', 'scheduled_end_at' => 'datetime', 'ended_at' => 'datetime', 'win_by_two' => 'boolean', 'cap_allows_one_point_win' => 'boolean', 'auto_assignment_enabled' => 'boolean'];
    }

    public function courts()
    {
        return $this->hasMany(Court::class, 'session_id');
    }

    public function matches()
    {
        return $this->hasMany(GameMatch::class, 'session_id');
    }

    public function memberships()
    {
        return $this->hasMany(SessionPlayer::class, 'session_id');
    }

    public function queue()
    {
        return $this->hasMany(PlayerQueue::class, 'session_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
