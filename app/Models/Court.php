<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $fillable = ['session_id', 'court_number', 'name', 'status', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function session()
    {
        return $this->belongsTo(OpenPlaySession::class, 'session_id');
    }

    public function matches()
    {
        return $this->hasMany(GameMatch::class);
    }

    public function activeMatch()
    {
        return $this->hasOne(ActiveCourtMatch::class);
    }
}
