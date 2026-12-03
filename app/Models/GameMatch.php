<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameMatch extends Model
{
    protected $table = 'matches';

    protected $fillable = ['session_id', 'court_id', 'game_number', 'team_a_score', 'team_b_score', 'winning_team', 'target_score', 'win_by_two', 'score_cap', 'cap_allows_one_point_win', 'shuffle_mode', 'status', 'assigned_at', 'started_at', 'ended_at', 'duration_seconds', 'result_submitted_by', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'win_by_two' => 'boolean', 'cap_allows_one_point_win' => 'boolean'];
    }

    public function session()
    {
        return $this->belongsTo(OpenPlaySession::class, 'session_id');
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function participants()
    {
        return $this->hasMany(MatchPlayer::class, 'match_id')->orderBy('team')->orderBy('position');
    }

    public function audits()
    {
        return $this->hasMany(MatchResultAudit::class, 'match_id');
    }
}
