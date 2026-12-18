<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MatchSession extends Model
{
    private const FIRST_HALF_LIMIT_SECONDS = 55 * 60;
    private const SECOND_HALF_START_SECONDS = 45 * 60;
    private const MATCH_LIMIT_SECONDS = 100 * 60;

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
        'first_half_ended_at',
        'second_half_started_at',
        'finished_at',
        'home_score',
        'away_score',
    ];

    protected $casts = [
        'match_date' => 'datetime',
        'live_analytics_locked' => 'boolean',
        'vector_locked' => 'boolean',
        'first_half_ended_at' => 'datetime',
        'second_half_started_at' => 'datetime',
        'finished_at' => 'datetime',
        'home_score' => 'integer',
        'away_score' => 'integer',
    ];

    public static function syncStatuses(?Carbon $now = null): int
    {
        $now ??= now();
        $updated = static::query()
            ->whereNotNull('status_override')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereColumn('status', '!=', 'status_override');
            })
            ->update(['status' => DB::raw('status_override')]);

        $firstHalfCutoff = $now->copy()->subSeconds(self::FIRST_HALF_LIMIT_SECONDS)->toDateTimeString();
        foreach (static::query()
            ->whereNull('first_half_ended_at')
            ->where('match_date', '<=', $firstHalfCutoff)
            ->get(['id', 'match_date']) as $match) {
            static::query()->whereKey($match->id)->update([
                'first_half_ended_at' => Carbon::parse($match->match_date)->addSeconds(self::FIRST_HALF_LIMIT_SECONDS),
            ]);
        }

        $secondHalfCutoff = $now->copy()->subSeconds(self::FIRST_HALF_LIMIT_SECONDS)->toDateTimeString();
        foreach (static::query()
            ->whereNull('finished_at')
            ->whereNotNull('second_half_started_at')
            ->where('second_half_started_at', '<=', $secondHalfCutoff)
            ->get(['id', 'second_half_started_at']) as $match) {
            static::query()->whereKey($match->id)->update([
                'finished_at' => Carbon::parse($match->second_half_started_at)->addSeconds(self::FIRST_HALF_LIMIT_SECONDS),
            ]);
        }

        $nowValue = $now->toDateTimeString();
        $updated += static::query()
            ->whereNull('status_override')
            ->where('match_date', '<=', $nowValue)
            ->whereNotNull('finished_at')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'Selesai');
            })
            ->update(['status' => 'Selesai']);
        $updated += static::query()
            ->whereNull('status_override')
            ->where('match_date', '>', $nowValue)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'Upcoming');
            })
            ->update(['status' => 'Upcoming']);
        $updated += static::query()
            ->whereNull('status_override')
            ->where('match_date', '<=', $nowValue)
            ->whereNull('finished_at')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'Live');
            })
            ->update(['status' => 'Live']);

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

    public function liveClockState(?Carbon $now = null): array
    {
        $now ??= now();
        $kickoffAt = $this->match_date;
        $firstHalfEndsAt = $kickoffAt->copy()->addSeconds(self::FIRST_HALF_LIMIT_SECONDS);

        if ($now->greaterThanOrEqualTo($kickoffAt) && ! $this->first_half_ended_at && $now->greaterThanOrEqualTo($firstHalfEndsAt)) {
            $this->update(['first_half_ended_at' => $firstHalfEndsAt]);
        }

        if ($this->second_half_started_at && ! $this->finished_at) {
            $matchEndsAt = $this->second_half_started_at->copy()->addSeconds(self::FIRST_HALF_LIMIT_SECONDS);
            if ($now->greaterThanOrEqualTo($matchEndsAt)) {
                $this->update(['finished_at' => $matchEndsAt]);
            }
        }

        if ($now->lessThan($kickoffAt)) {
            $period = 'upcoming';
            $elapsedSeconds = -1;
        } elseif ($this->finished_at) {
            $period = 'finished';
            $elapsedSeconds = $this->second_half_started_at
                ? self::SECOND_HALF_START_SECONDS
                    + min(
                        self::FIRST_HALF_LIMIT_SECONDS,
                        max(0, $this->second_half_started_at->diffInSeconds($this->finished_at, false))
                    )
                : self::MATCH_LIMIT_SECONDS;
        } elseif ($this->second_half_started_at) {
            $period = 'second_half';
            $elapsedSeconds = self::SECOND_HALF_START_SECONDS
                + min(self::FIRST_HALF_LIMIT_SECONDS, max(0, $this->second_half_started_at->diffInSeconds($now, false)));
        } elseif ($this->first_half_ended_at) {
            $period = 'halftime';
            $elapsedSeconds = min(
                self::FIRST_HALF_LIMIT_SECONDS,
                max(0, $kickoffAt->diffInSeconds($this->first_half_ended_at, false))
            );
        } else {
            $period = 'first_half';
            $elapsedSeconds = min(self::FIRST_HALF_LIMIT_SECONDS, max(0, $kickoffAt->diffInSeconds($now, false)));
        }

        $isLive = in_array($period, ['first_half', 'second_half'], true);

        return [
            'server_time' => $now->toIso8601String(),
            'period' => $period,
            'match_elapsed_seconds' => (int) $elapsedSeconds,
            'is_live' => $isLive,
            'can_end_first_half' => $period === 'first_half',
            'can_start_second_half' => $period === 'halftime',
            'needs_final_score' => $period === 'finished' && ($this->home_score === null || $this->away_score === null),
            'home_score' => $this->home_score,
            'away_score' => $this->away_score,
        ];
    }

    public function endFirstHalf(?Carbon $now = null): ?array
    {
        $now ??= now();
        $state = $this->liveClockState($now);

        if ($state['period'] === 'halftime') {
            return $state;
        }

        if ($state['period'] !== 'first_half') {
            return null;
        }

        $this->update(['first_half_ended_at' => $now]);

        return $this->liveClockState($now);
    }

    public function startSecondHalf(?Carbon $now = null): ?array
    {
        $now ??= now();
        $state = $this->liveClockState($now);

        if ($state['period'] !== 'halftime') {
            return null;
        }

        $this->update(['second_half_started_at' => $now]);

        return $this->liveClockState($now);
    }

    public function finishMatch(?Carbon $now = null): ?array
    {
        $now ??= now();
        $state = $this->liveClockState($now);

        if ($state['period'] === 'finished') {
            return $state;
        }

        if ($state['period'] !== 'second_half') {
            return null;
        }

        $updates = ['finished_at' => $now];
        if ($this->status_override === null) {
            $updates['status'] = 'Selesai';
        }
        $this->update($updates);

        return $this->liveClockState($now);
    }

    public function saveFinalScore(int $homeScore, int $awayScore, ?Carbon $now = null): ?array
    {
        $now ??= now();
        $state = $this->liveClockState($now);

        if ($state['period'] !== 'finished') {
            return null;
        }

        $this->update([
            'home_score' => $homeScore,
            'away_score' => $awayScore,
        ]);

        return $this->liveClockState($now);
    }
}
