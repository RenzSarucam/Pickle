<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerQueue extends Model
{
    protected $table = 'player_queue';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = ['session_id', 'player_id', 'joined_queue_at', 'bypass_count'];

    protected function casts(): array
    {
        return ['joined_queue_at' => 'datetime'];
    }

    public function player()
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }
}
