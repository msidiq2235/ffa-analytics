<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchType extends Model
{
    protected $fillable = ['type', 'tournament_name'];

    public function getDisplayNameAttribute(): string
    {
        return $this->type === 'tournament'
            ? 'Turnamen: ' . $this->tournament_name
            : 'Friendly';
    }
}
