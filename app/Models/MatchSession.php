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

        $matchesWithPauses = static::query()
            ->whereNull('status_override')
            ->whereHas('clockPauses')
            ->get();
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
                ->whereDoesntHave('clockPauses')
                ->where($matchesSchedule)
                ->where(function ($query) use ($status) {
                    $query->whereNull('status')
                        ->orWhere('status', '!=', $status);
                })
                ->update(['status' => $status]);
        }

        foreach ($matchesWithPauses as $match) {
            $clockState = $match->liveClockState($now);
            $status = $match->match_date->greaterThan($now)
                ? 'Upcoming'
                : ($clockState['match_elapsed_seconds'] >= 90 * 60 ? 'Selesai' : 'Live');

            if ($match->status !== $status) {
                $match->update(['status' => $status]);
                $updated++;
            }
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

    public function clockPauses()
    {
        return $this->hasMany(MatchClockPause::class, 'match_id')->orderBy('started_at');
    }

    public function liveClockState(?Carbon $now = null): array
    {
        $now ??= now();
        $pauses = $this->clockPauses()->get();
        $activePause = $pauses->firstWhere('ended_at', null);
        $remainingPauseSeconds = 15 * 60;

        if ($activePause) {
            $autoResumeAt = $activePause->started_at->copy()->addMinutes(15);

            if ($now->greaterThanOrEqualTo($autoResumeAt)) {
                $activePause->update(['ended_at' => $autoResumeAt]);
                $activePause->ended_at = $autoResumeAt;
                $activePause = null;
                $remainingPauseSeconds = 15 * 60;
            } else {
                $elapsedPauseSeconds = max(0, (int) floor($activePause->started_at->diffInSeconds($now, false)));
                $remainingPauseSeconds = max(0, 15 * 60 - $elapsedPauseSeconds);
            }
        }

        $pauseIntervals = $pauses->map(function (MatchClockPause $pause) use ($now) {
            $end = $pause->ended_at ?? $now;
            $end = $end->lessThan($now) ? $end : $now;

            return [
                'started_at' => $pause->started_at->toIso8601String(),
                'ended_at' => $pause->ended_at?->toIso8601String(),
                'duration_seconds' => max(0, (int) floor($pause->started_at->diffInSeconds($end, false))),
            ];
        })->values();

        $kickoffAt = $this->match_date;
        $elapsedSinceKickoff = $now->timestamp - $kickoffAt->timestamp;
        $pausedSecondsAtNow = $pauseIntervals->sum('duration_seconds');
        $matchElapsedSeconds = max(0, (int) floor($elapsedSinceKickoff - $pausedSecondsAtNow));
        $isPaused = $activePause !== null;
        $isLive = $elapsedSinceKickoff >= 0
            && $matchElapsedSeconds < 90 * 60
            && ! $isPaused;

        return [
            'server_time' => $now->toIso8601String(),
            'match_elapsed_seconds' => min($matchElapsedSeconds, 90 * 60),
            'is_live' => $isLive,
            'is_paused' => $isPaused,
            'can_pause' => $isLive,
            'remaining_pause_seconds' => $remainingPauseSeconds,
            'pauses' => $pauseIntervals->map(fn (array $pause) => [
                'started_at' => $pause['started_at'],
                'ended_at' => $pause['ended_at'],
            ])->all(),
        ];
    }

    public function setLiveClockPaused(bool $paused, ?Carbon $now = null): ?array
    {
        $now ??= now();
        $state = $this->liveClockState($now);

        if ($paused && $state['is_paused']) {
            return $state;
        }

        if (! $paused && ! $state['is_paused']) {
            return $state;
        }

        if (! $paused) {
            $this->clockPauses()
                ->whereNull('ended_at')
                ->latest('started_at')
                ->firstOrFail()
                ->update(['ended_at' => $now]);
        } elseif ($state['can_pause']) {
            $this->clockPauses()->create(['started_at' => $now]);
        } else {
            return null;
        }

        return $this->liveClockState($now);
    }
}
