<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionControl extends Model
{
    protected $table = 'session_control';

    public const CREATED_AT = null;

    public $incrementing = false;

    protected $fillable = ['current_session_id'];
}
