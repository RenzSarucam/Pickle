<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchResultAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['match_id', 'old_team_a_score', 'old_team_b_score', 'new_team_a_score', 'new_team_b_score', 'old_winning_team', 'new_winning_team', 'correction_reason', 'corrected_by'];
}
