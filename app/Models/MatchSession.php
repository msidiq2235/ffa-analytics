<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MatchSession extends Model
{
    protected $table = 'matches';

    protected $fillable = [
        'title',
        'match_type_id',
        'match_date',
        'venue',
        'opponent',
        'formation',
        'status',
        'status_override',
        'created_by',
        'live_analytics_locked',
        'vector_locked',
    ];

    // Tambahkan casts ini agar jam dan menit tidak berubah menjadi 00:00
    protected $casts = [
        'match_date' => 'datetime',
        'live_analytics_locked' => 'boolean',
        'vector_locked' => 'boolean',
    ];

    public static function syncStatuses(?Carbon $now = null): int
    {
        $now ??= now();
        $nowValue = $now->toDateTimeString();
        $finishedAt = $now->copy()->subMinutes(90)->toDateTimeString();

        $updated = static::query()
            ->whereNotNull('status_override')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereColumn('status', '!=', 'status_override');
            })
            ->update(['status' => DB::raw('status_override')]);

        $automaticStatuses = [
            'Upcoming' => fn ($query) => $query->where('match_date', '>', $nowValue),
            'Live' => fn ($query) => $query
                ->where('match_date', '<=', $nowValue)
                ->where('match_date', '>', $finishedAt),
            'Selesai' => fn ($query) => $query->where('match_date', '<=', $finishedAt),
        ];

        foreach ($automaticStatuses as $status => $matchesSchedule) {
            $updated += static::query()
                ->whereNull('status_override')
                ->where($matchesSchedule)
                ->where(function ($query) use ($status) {
                    $query->whereNull('status')
                        ->orWhere('status', '!=', $status);
                })
                ->update(['status' => $status]);
        }

        return $updated;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function matchType()
    {
        return $this->belongsTo(MatchType::class);
    }

    public function players()
    {
        return $this->belongsToMany(Player::class, 'match_players', 'match_id', 'player_id')->withPivot('position')->withTimestamps();
    }
}
