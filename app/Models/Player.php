<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Player extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['full_name', 'nickname', 'profile_photo', 'skill_rating', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['skill_rating' => 'integer', 'is_active' => 'boolean'];
    }

    public function memberships()
    {
        return $this->hasMany(SessionPlayer::class);
    }

    public function matchPlayers()
    {
        return $this->hasMany(MatchPlayer::class);
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', trim($this->full_name)))->filter()->take(2)->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->join('');
    }
}
