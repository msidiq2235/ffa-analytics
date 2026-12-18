<?php

namespace App\Http\Controllers;

use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Club;
use App\Models\Player;
use App\Models\VectorDirection;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MatchController extends Controller
{
    public function index(Request $request)
    {
        $now = now();
        $view = $request->query('view', 'table') === 'card' ? 'card' : 'table';
        $statusFilter = $request->query('status', 'all');
        if (!in_array($statusFilter, ['all', 'Upcoming', 'Live', 'Selesai'], true)) {
            $statusFilter = 'all';
        }
        $perPage = $view === 'card' ? 9 : 10;

        $matchesQuery = MatchSession::query();
        $activeRole = session('active_role', auth()->user()->role);

        if ($activeRole === 'Pelatih' && !in_array(auth()->user()->role, ['Super Admin', 'Admin'], true)) {
            $clubNames = Club::where('coach_id', auth()->id())->pluck('name');
            $matchesQuery->whereIn('title', $clubNames);
        }

        if ($statusFilter !== 'all') {
            $matchesQuery->where('status', $statusFilter);
        }

        $matches = $matchesQuery
            ->with('matchType')
            ->orderByRaw("CASE WHEN status = 'Live' THEN 0 WHEN match_date >= ? THEN 1 ELSE 2 END", [$now])
            ->orderByRaw("CASE WHEN match_date >= ? THEN match_date END ASC", [$now])
            ->orderByRaw("CASE WHEN match_date < ? THEN match_date END DESC", [$now])
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('matches.index', compact('matches', 'view', 'statusFilter'));
    }

    public function create()
    {
        $clubs = Club::orderBy('name', 'asc')->get();
        $matchTypes = MatchType::orderBy('type')->orderBy('tournament_name')->get();

        return view('matches.create', compact('clubs', 'matchTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'match_type_id' => 'required|integer|exists:match_types,id',
            'match_date' => 'required|date',
            'venue'      => 'nullable|string|max:255',
            'opponent'   => 'nullable|string|max:255',
            'formation'  => 'nullable|string|max:50',
        ]);

        $matchDate = Carbon::parse($request->match_date);
        $formattedDate = $matchDate->toDateTimeString();

        MatchSession::create([
            'title'      => $request->title,
            'match_type_id' => $validated['match_type_id'],
            'match_date' => $formattedDate,
            'venue'      => $request->venue,
            'opponent'   => $request->opponent,
            'formation'  => $request->formation,
            'status'     => 'Upcoming',
            'created_by' => Auth::id(),
        ]);
        MatchSession::syncStatuses();

        return redirect()
            ->route('matches.index')
            ->with('success', 'Jadwal pertandingan berhasil dibuat!');
    }

    public function lineup(MatchSession $match)
    {
        $club = Club::where('name', $match->title)->first();
        $players = $club
            ? Player::where('status', 'Aktif')
                ->where(function ($query) use ($club) {
                    $query->where('club_id', $club->id)
                        ->orWhere('second_club', $club->name);
                })
                ->orderBy('name')
                ->get()
            : collect();

        $match->load('players');
        $selectedPlayerIds = $match->players->pluck('id')->toArray();

        return view('matches.lineup', compact('match', 'players', 'selectedPlayerIds'));
    }

    public function updateLineup(Request $request, MatchSession $match)
    {
        $request->validate([
            'formation' => ['required', 'string', Rule::in(['4-3-3', '4-4-2', '3-5-2', '4-2-3-1', '3-4-3'])],
            'players'   => 'array',
        ]);

        $selectedPlayers = collect($request->input('players', []))
            ->filter(fn ($player) => isset($player['selected']) && (string) $player['selected'] === '1')
            ->keys();

        $club = Club::where('name', $match->title)->first();
        $playerRules = $club
            ? [Rule::exists('players', 'id')->where(function ($query) use ($club) {
                $query->where('status', 'Aktif')
                    ->where(function ($query) use ($club) {
                        $query->where('club_id', $club->id)
                            ->orWhere('second_club', $club->name);
                    });
            })]
            : [Rule::in([])];

        Validator::make(
            ['player_ids' => $selectedPlayers->all()],
            [
                'player_ids.*' => array_merge(['required'], $playerRules),
            ],
            ['player_ids.*.exists' => 'Pemain yang dipilih harus pemain aktif dari tim pertandingan ini.']
        )->validate();

        $match->update([
            'formation' => $request->formation,
        ]);

        $syncData = [];
        if ($request->has('players')) {
            foreach ($request->players as $playerId => $data) {
                if (isset($data['selected']) && $data['selected'] == '1') {
                    $syncData[$playerId] = ['position' => $data['position']];
                }
            }
        }

        $match->players()->sync($syncData);

        return redirect()->route('matches.index')->with('success', 'Line-up dan formasi taktik berhasil disimpan!');
    }

    private function isAdminRole(): bool
    {
        $activeRole = session('active_role', auth()->user()->role);
        return in_array($activeRole, ['Super Admin', 'Admin'], true);
    }

    private function authorizeAnalystInputLock(): void
    {
        abort_unless(
            session('active_role', auth()->user()->role) === 'Analis',
            403,
            'Hanya analis yang dapat mengunci atau membuka kunci input.'
        );
    }

    public function live(MatchSession $match)
    {
        if ($this->isAdminRole()) {
            abort(403, 'Admin tidak memiliki akses untuk melakukan input pada halaman Live Analisis.');
        }

        $clockState = $match->liveClockState();
        $match->load(['players' => function ($query) {
            $query->withPivot('position');
        }]);

        $startingEleven = $match->players->where('pivot.position', '!=', 'Cadangan');
        $bench = $match->players->where('pivot.position', 'Cadangan');

        return view('matches.live', compact('match', 'startingEleven', 'bench', 'clockState'));
    }

    public function liveClockState(MatchSession $match)
    {
        return response()->json($match->liveClockState());
    }

    public function toggleLiveClock(Request $request, MatchSession $match)
    {
        $this->authorizeAnalystInputLock();
        $validated = $request->validate([
            'action' => 'required|string|in:end_first_half,start_second_half,finish_match,save_final_score',
            'home_score' => 'required_if:action,save_final_score|integer|min:0|max:99',
            'away_score' => 'required_if:action,save_final_score|integer|min:0|max:99',
        ]);

        $clockState = DB::transaction(function () use ($match, $validated) {
            $lockedMatch = MatchSession::query()->lockForUpdate()->findOrFail($match->id);

            return match ($validated['action']) {
                'end_first_half' => $lockedMatch->endFirstHalf(),
                'start_second_half' => $lockedMatch->startSecondHalf(),
                'finish_match' => $lockedMatch->finishMatch(),
                'save_final_score' => $lockedMatch->saveFinalScore(
                    (int) $validated['home_score'],
                    (int) $validated['away_score']
                ),
            };
        });

        if ($clockState === null) {
            return response()->json([
                'message' => 'Aksi babak pertandingan tidak dapat dilakukan pada status pertandingan saat ini.',
            ], 422);
        }

        return response()->json($clockState);
    }

    public function getPlayerStats(MatchSession $match, $playerId)
    {
        $player = $match->players()->whereKey($playerId)->firstOrFail();
        $isGoalkeeper = $player->pivot->position === 'GK'
            || ($player->pivot->position === 'Cadangan' && $player->position === 'GK');

        $stat = \App\Models\Statistic::where('match_id', $match->id)
            ->where('player_id', $playerId)
            ->first();

        $statsData = [];
        foreach ($this->statisticKeyMap($isGoalkeeper) as $key => $column) {
            $statsData[$key] = (int) ($stat?->{$column} ?? 0);
        }

        return response()->json([
            'success'  => true,
            'position' => $player->pivot->position,
            'stats'    => $statsData,
        ]);
    }

    public function storeStatistic(Request $request, MatchSession $match)
    {
        if ($this->isAdminRole()) {
            return response()->json(['error' => 'Admin tidak memiliki akses untuk menyimpan statistik.'], 403);
        }

        if ($match->live_analytics_locked) {
            return response()->json(['error' => 'Live Analytics sedang dikunci dan tidak dapat diubah.'], 423);
        }

        $validated = $request->validate([
            'player_id' => 'required|integer|exists:players,id',
            'stat_key'  => 'required|string',
            'action'    => 'required|in:increment,decrement',
        ]);

        $player = $match->players()->whereKey($validated['player_id'])->firstOrFail();
        $isGoalkeeper = $player->pivot->position === 'GK'
            || ($player->pivot->position === 'Cadangan' && $player->position === 'GK');
        $keyMap = $this->statisticKeyMap($isGoalkeeper);

        if (!array_key_exists($validated['stat_key'], $keyMap)) {
            return response()->json(['error' => 'Invalid statistic for this player position.'], 422);
        }

        $column = $keyMap[$validated['stat_key']];
        $currentValue = DB::transaction(function () use ($match, $player, $column, $validated) {
            MatchSession::query()->lockForUpdate()->findOrFail($match->id);

            $stat = \App\Models\Statistic::firstOrCreate(
                [
                    'match_id' => $match->id,
                    'player_id' => $player->id,
                ],
                ['analyst_id' => auth()->id()]
            );

            if ($validated['action'] === 'increment') {
                $stat->increment($column);
            } elseif ($stat->{$column} > 0) {
                $stat->decrement($column);
            }

            return (int) $stat->fresh()->{$column};
        });

        return response()->json(['success' => true, 'current_value' => $currentValue]);
    }

    private function statisticKeyMap(bool $isGoalkeeper): array
    {
        if ($isGoalkeeper) {
            return [
                'gk_shots_faced'         => 'shots_faced',
                'gk_goals_conceded'      => 'goals_conceded',
                'gk_clean_sheets'        => 'clean_sheets',
                'gk_saves'               => 'saves',
                'gk_penalty_saves'       => 'penalty_saves',
                'gk_high_claims'         => 'high_claims',
                'gk_punches'             => 'punches',
                'gk_sweeper_actions'     => 'sweeper_actions',
                'gk_catches'             => 'catches',
                'gk_crosses_stopped'     => 'crosses_stopped',
                'gk_successful_passes'   => 'successful_passes',
                'gk_accurate_goal_kicks' => 'accurate_goal_kicks',
                'gk_unsuccessful_passes' => 'unsuccessful_passes',
                'gk_accurate_throws'     => 'accurate_throws',
            ];
        }

        return [
            '1' => 'shooting_on_target',
            '2' => 'shooting_off_target',
            '3' => 'goal',
            '4' => 'penalty_goal',
            'Q' => 'successful_passes',
            'W' => 'successful_crosses',
            'E' => 'assist',
            'R' => 'chance_created',
            'T' => 'dribbled_past',
            'Y' => 'successful_dribble',
            'U' => 'unsuccessful_dribble',
            'A' => 'tackles',
            'S' => 'fouls_committed',
            'D' => 'heading',
            'F' => 'interceptions',
        ];
    }

    public function lockMatch(Request $request, MatchSession $match)
    {
        $this->authorizeAnalystInputLock();

        $match->update(['live_analytics_locked' => true]);
        return redirect()->route('matches.live', $match)->with('success', 'Live Analytics berhasil dikunci.');
    }

    public function unlockMatch(Request $request, MatchSession $match)
    {
        $this->authorizeAnalystInputLock();

        $match->update(['live_analytics_locked' => false]);
        return redirect()->route('matches.live', $match)->with('success', 'Live Analytics berhasil dibuka kembali.');
    }

    public function lockVector(Request $request, MatchSession $match)
    {
        $this->authorizeAnalystInputLock();

        $match->update(['vector_locked' => true]);
        return redirect()->route('matches.vector', $match)->with('success', 'Input vektor berhasil dikunci.');
    }

    public function unlockVector(Request $request, MatchSession $match)
    {
        $this->authorizeAnalystInputLock();

        $match->update(['vector_locked' => false]);
        return redirect()->route('matches.vector', $match)->with('success', 'Input vektor berhasil dibuka kembali.');
    }

    public function vector(MatchSession $match)
    {
        if ($this->isAdminRole()) {
            abort(403, 'Admin tidak memiliki akses untuk melakukan input pada halaman Vector.');
        }

        $clockState = $match->liveClockState();
        $match->load(['players' => function ($query) {
            $query->withPivot('position');
        }]);

        $startingEleven = $match->players->where('pivot.position', '!=', 'Cadangan');
        $substitutePlayers = $match->players->where('pivot.position', 'Cadangan');
        $vectors = \App\Models\VectorDirection::query()
            ->join('players', 'vector_directions.player_id', '=', 'players.id')
            ->where('vector_directions.match_id', $match->id)
            ->select(
                'vector_directions.id',
                'vector_directions.player_id',
                'players.name as player_name',
                'vector_directions.action_type',
                'vector_directions.subtype',
                'vector_directions.start_x',
                'vector_directions.start_y',
                'vector_directions.end_x',
                'vector_directions.end_y',
                'vector_directions.input_time',
                'vector_directions.match_minute',
                'vector_directions.created_at'
            )
            ->orderBy('vector_directions.created_at')
            ->get();

        return view('matches.vector', compact('match', 'startingEleven', 'substitutePlayers', 'vectors', 'clockState'));
    }

    public function storeVector(Request $request, MatchSession $match)
    {
        if ($this->isAdminRole()) {
            return response()->json(['message' => 'Admin tidak memiliki akses untuk menyimpan data vektor.'], 403);
        }

        if ($match->vector_locked) {
            return response()->json(['message' => 'Input vektor sedang dikunci dan tidak dapat diubah.'], 423);
        }

        $validated = $this->validateVectorPayload($request);
        $vector = VectorDirection::create([
            'match_id'     => $match->id,
            'player_id'    => $validated['player_id'],
            'analyst_id'   => auth()->id(),
            'action_type'  => $validated['action_type'],
            'subtype'      => $validated['subtype'],
            'start_x'      => $validated['start_x'],
            'start_y'      => $validated['start_y'],
            'end_x'        => $validated['end_x'],
            'end_y'        => $validated['end_y'],
            'input_time'   => $validated['timestamp_mode'] === 'live' ? Carbon::parse($validated['input_time']) : null,
            'match_minute' => $validated['timestamp_mode'] === 'manual' ? $validated['match_minute'] : null,
        ]);

        return response()->json(['success' => true, 'data' => $vector]);
    }

    public function updateVector(Request $request, MatchSession $match, int $vectorId)
    {
        $this->authorizeVectorMutation($match);
        $vector = VectorDirection::where('match_id', $match->id)->findOrFail($vectorId);
        $validated = $this->validateVectorPayload($request, false);

        $vector->update([
            'player_id'    => $validated['player_id'],
            'action_type'  => $validated['action_type'],
            'subtype'      => $validated['subtype'],
            'start_x'      => $validated['start_x'],
            'start_y'      => $validated['start_y'],
            'end_x'        => $validated['end_x'],
            'end_y'        => $validated['end_y'],
        ]);

        return response()->json(['success' => true, 'data' => $vector->fresh()]);
    }

    public function destroyVector(MatchSession $match, int $vectorId)
    {
        $this->authorizeVectorMutation($match);
        $vector = VectorDirection::where('match_id', $match->id)->findOrFail($vectorId);
        $vector->delete();

        return response()->json(['success' => true]);
    }

    public function restoreVector(MatchSession $match, int $vectorId)
    {
        $this->authorizeVectorMutation($match);
        $vector = VectorDirection::withTrashed()
            ->where('match_id', $match->id)
            ->findOrFail($vectorId);

        abort_unless($vector->trashed(), 404);
        $vector->restore();

        return response()->json(['success' => true]);
    }

    private function validateVectorPayload(Request $request, bool $includeTimestamp = true): array
    {
        $allowedSubtypes = match ($request->action_type) {
            'SHOT'  => ['ON_TARGET', 'OFF_TARGET', 'BLOCKED', 'GOAL'],
            'PASS'  => ['SUCCESS', 'UNSUCCESS', 'ASSIST'],
            'CROSS' => ['SUCCESS', 'UNSUCCESS'],
            default => [],
        };

        $rules = [
            'player_id'      => 'required|exists:players,id',
            'action_type'    => 'required|in:SHOT,PASS,CROSS',
            'subtype'        => ['required', 'string', Rule::in($allowedSubtypes)],
            'start_x'        => 'required|numeric',
            'start_y'        => 'required|numeric',
            'end_x'          => 'required|numeric',
            'end_y'          => 'required|numeric',
        ];

        if ($includeTimestamp) {
            $rules += [
                'timestamp_mode' => 'required|in:live,manual',
                'input_time'     => 'required_if:timestamp_mode,live|nullable|date',
                'match_minute'   => 'required_if:timestamp_mode,manual|nullable|integer|min:0',
            ];
        }

        return $request->validate($rules);
    }

    private function authorizeVectorMutation(MatchSession $match): void
    {
        abort_if($this->isAdminRole(), 403, 'Admin tidak memiliki akses untuk mengubah data vektor.');
        abort_if($match->vector_locked, 423, 'Input vektor sedang dikunci dan tidak dapat diubah.');
    }

    public function edit($id)
    {
        $match = MatchSession::findOrFail($id);
        $clubs = Club::orderBy('name', 'asc')->get();
        $matchTypes = MatchType::orderBy('type')->orderBy('tournament_name')->get();

        return view('matches.edit', compact('match', 'clubs', 'matchTypes'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'match_type_id' => 'required|integer|exists:match_types,id',
            'opponent'   => 'nullable|string|max:255',
            'venue'      => 'nullable|string|max:255',
            'match_date' => 'required|date',
            'formation'  => 'nullable|string|max:50',
            'status_override' => 'sometimes|nullable|in:Upcoming,Live,Selesai',
            'home_score' => 'sometimes|nullable|required_with:away_score|integer|min:0|max:99',
            'away_score' => 'sometimes|nullable|required_with:home_score|integer|min:0|max:99',
        ]);

        $matchDate = Carbon::parse($request->match_date);
        $formattedDate = $matchDate->toDateTimeString();
        $match = MatchSession::findOrFail($id);

        $match->update([
            'title'      => $request->title,
            'match_type_id' => $validated['match_type_id'],
            'opponent'   => $request->opponent,
            'venue'      => $request->venue,
            'match_date' => $formattedDate,
            'status_override' => array_key_exists('status_override', $validated)
                ? $validated['status_override']
                : $match->status_override,
            'formation'  => $request->formation,
            'home_score' => array_key_exists('home_score', $validated) ? $validated['home_score'] : $match->home_score,
            'away_score' => array_key_exists('away_score', $validated) ? $validated['away_score'] : $match->away_score,
        ]);
        MatchSession::syncStatuses();

        return redirect()->route('matches.index')->with('success', 'Jadwal pertandingan berhasil diperbarui!');
    }

    public function destroy(MatchSession $match)
    {
        $user = Auth::user();
        abort_unless(in_array($user->role, ['Super Admin', 'Pelatih'], true), 403);

        if ($user->role === 'Pelatih') {
            abort_unless(
                Club::where('coach_id', $user->id)
                    ->where('name', $match->title)
                    ->exists(),
                404
            );
        }

        $match->delete();

        return redirect()
            ->route('matches.index')
            ->with('success', 'Jadwal pertandingan berhasil dihapus.');
    }
}