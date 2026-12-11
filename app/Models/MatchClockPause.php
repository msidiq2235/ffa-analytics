<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchClockPause extends Model
{
    protected $fillable = [
        'match_id',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function match()
    {
        return $this->belongsTo(MatchSession::class, 'match_id');
    }
}
