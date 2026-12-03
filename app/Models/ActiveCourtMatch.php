<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActiveCourtMatch extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['court_id', 'match_id'];

    public function game()
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }
}
