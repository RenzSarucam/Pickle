<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActiveMatchAssignment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'match_id', 'player_id'];

    public function game()
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }
}
