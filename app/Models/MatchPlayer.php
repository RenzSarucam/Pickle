<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchPlayer extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = ['match_id', 'player_id', 'team', 'position', 'skill_rating_snapshot', 'original_queue_joined_at'];

    protected function casts(): array
    {
        return ['original_queue_joined_at' => 'datetime'];
    }

    public function game()
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function player()
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }
}
