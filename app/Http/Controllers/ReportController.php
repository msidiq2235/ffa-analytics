<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Player;
use App\Models\Statistic;
use App\Models\VectorDirection;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    /* ===================== HALAMAN EXPORT LAPORAN ===================== */

    /**
     * Halaman utama Export Laporan (daftar pemain & pertandingan).
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        if ($user->role === 'Pemain') {
            $playerIds = $user->player
                ? collect([$user->player->id])
                : Player::where('name', $user->name)->limit(2)->pluck('id');

            if ($playerIds->count() === 1) {
                return redirect()->route('reports.player.show', $playerIds->first());
            }

            return redirect()->route('dashboard');
        }

        $tab = $request->query('tab', 'player') === 'match' ? 'match' : 'player';

        $players = Player::with('club')
            ->when($request->query('name'), fn ($q, $name) => $q->where('name', 'like', '%' . $name . '%'))
            ->when($request->query('position'), fn ($q, $pos) => $q->where('position', $pos))
            ->when($request->query('jersey'), fn ($q, $jersey) => $q->where('jersey_number', $jersey))
            ->when($request->query('club'), fn ($q, $clubName) => $q->whereHas('club', fn ($c) => $c->where('name', $clubName)))
            ->orderBy('name')
            ->paginate(10, ['*'], 'players_page')
            ->withQueryString();

        $matches = MatchSession::with('matchType')
            ->when($request->filled('team'), fn ($query) => $query->whereIn(
                'title',
                Club::query()->where('name', $request->input('team'))->select('name')
            ))
            ->when($request->query('search'), fn ($q, $search) => $q->where(function ($w) use ($search) {
                $w->where('title', 'like', '%' . $search . '%')
                  ->orWhere('opponent', 'like', '%' . $search . '%');
            }))
            ->orderByDesc('match_date')
            ->paginate(10, ['*'], 'matches_page')
            ->withQueryString();

        $clubs = Club::orderBy('name')->get();

        return view('reports.index', compact('tab', 'players', 'matches', 'clubs'));
    }

    /* ===================== LAPORAN PERTANDINGAN ===================== */

    /**
     * Data bersama untuk halaman match & PDF match.
     */
    private function matchReportData(MatchSession $match): array
    {
        $match->load(['players' => function ($q) { $q->withPivot('position'); }]);

        $liveStatisticGroups = $this->matchLiveStatisticGroups();
        $statisticFields = [];
        foreach ($liveStatisticGroups as $groups) {
            foreach ($groups as $statistics) {
                $statisticFields = array_merge($statisticFields, array_keys($statistics));
            }
        }
        $statisticFields = array_unique($statisticFields);
        $statisticSelects = array_map(
            fn ($field) => "COALESCE(SUM({$field}),0) as {$field}",
            $statisticFields
        );

        $stats = Statistic::where('match_id', $match->id)
            ->selectRaw('player_id, ' . implode(', ', $statisticSelects) . ',
                COALESCE(SUM(goal),0) as total_goals,
                COALESCE(SUM(assist),0) as total_assists,
                COALESCE(SUM(shooting_on_target),0) as total_shots_target,
                COALESCE(SUM(shooting_off_target),0) as total_shots_off,
                COALESCE(SUM(successful_passes),0) as total_passes,
                COALESCE(SUM(tackles),0) as total_tackles')
            ->groupBy('player_id')->get()->keyBy('player_id');

        $isGoalkeeper = fn ($player) => strtoupper($player->pivot->position ?? '') === 'GK'
            || (strtoupper($player->pivot->position ?? '') === 'CADANGAN'
                && strtoupper($player->position ?? '') === 'GK');
        $fieldPlayers = $match->players->reject($isGoalkeeper)->values();
        $goalkeeperPlayers = $match->players->filter($isGoalkeeper)->values();

        $teamStats = [
            'goals'   => (int) $stats->sum('total_goals'),
            'shots'   => (int) ($stats->sum('total_shots_target') + $stats->sum('total_shots_off')),
            'passes'  => (int) $stats->sum('total_passes'),
            'tackles' => (int) $stats->sum('total_tackles'),
        ];

        $vectors = VectorDirection::where('match_id', $match->id)
            ->join('players', 'vector_directions.player_id', '=', 'players.id')
            ->select('vector_directions.*', 'players.name as player_name', 'players.jersey_number')
            ->get();
        $vectorGroups = $this->playerVectorGroups($vectors);

        return compact(
            'match',
            'stats',
            'teamStats',
            'vectors',
            'vectorGroups',
            'liveStatisticGroups',
            'fieldPlayers',
            'goalkeeperPlayers'
        );
    }

    private function matchLiveStatisticGroups(): array
    {
        return [
            'players' => [
                'Shooting' => [
                    'shooting_on_target' => 'Tembakan tepat sasaran',
                    'goal' => 'Gol',
                    'shooting_off_target' => 'Tembakan tidak tepat sasaran',
                    'penalty_goal' => 'Gol penalti',
                    'heading' => 'Heading',
                ],
                'Passing' => [
                    'successful_passes' => 'Umpan berhasil',
                    'assist' => 'Assist',
                    'successful_crosses' => 'Umpan silang berhasil',
                    'chance_created' => 'Peluang tercipta',
                ],
                'Possession' => [
                    'dribble' => 'Dribel',
                    'successful_dribble' => 'Dribel berhasil',
                    'unsuccessful_dribble' => 'Dribel gagal',
                ],
                'Defending' => [
                    'tackles' => 'Tackle',
                    'fouls_committed' => 'Pelanggaran',
                    'dribbled_past' => 'Dribble Pass',
                    'interceptions' => 'Intersepsi',
                ],
            ],
            'goalkeepers' => [
                'Goalkeeping' => [
                    'shots_faced' => 'Shots faced',
                    'goals_conceded' => 'Goals conceded',
                    'clean_sheets' => 'Clean sheets',
                    'saves' => 'Saves',
                    'penalty_saves' => 'Penalty saves',
                    'high_claims' => 'High claims',
                ],
                'Aerial & Defensive' => [
                    'punches' => 'Punches',
                    'sweeper_actions' => 'Sweeper actions',
                    'catches' => 'Catches',
                    'crosses_stopped' => 'Crosses stopped',
                ],
                'Distribution' => [
                    'successful_passes' => 'Successful passes',
                    'accurate_goal_kicks' => 'Accurate goal kicks',
                    'unsuccessful_passes' => 'Unsuccessful passes',
                    'accurate_throws' => 'Accurate throws',
                ],
            ],
        ];
    }

    private function authorizeTeamReport(): void
    {
        abort_if(auth()->user()->role === 'Pemain', 403);
    }

    public function showMatchReport(MatchSession $match)
    {
        $this->authorizeTeamReport();

        return view('reports.match-detail', $this->matchReportData($match));
    }

    public function exportMatchPdf(MatchSession $match)
    {
        $this->authorizeTeamReport();

        $data = $this->matchReportData($match);

        return Pdf::loadView('reports.match-pdf', $data)
            ->stream('Match_Report_' . Str::slug($match->title ?? 'match') . '_' . $match->id . '.pdf');
    }

    public function exportMatchCsv(MatchSession $match)
    {
        $this->authorizeTeamReport();

        $match->load(['players.club']);
        $statisticColumns = $this->playerStatisticColumns();
        $statisticSelects = array_map(
            fn ($column) => "COALESCE(SUM({$column}),0) as {$column}",
            $statisticColumns
        );
        $statsByPlayer = Statistic::where('match_id', $match->id)
            ->selectRaw('player_id, ' . implode(', ', $statisticSelects))
            ->groupBy('player_id')
            ->get()
            ->keyBy('player_id');

        $statisticGroups = $this->playerStatisticGroups();
        $headers = ['Pemain', 'Pertandingan', 'Tim', 'Lawan', 'Tanggal'];
        foreach ($statisticGroups as $metrics) {
            foreach ($metrics as $label) {
                $headers[] = $label;
            }
        }

        $matchTitle = $match->title ?? 'Pertandingan';
        $opponent = $this->opponentOf($match);
        $matchDate = Carbon::parse($match->match_date)->format('d/m/Y H:i');
        $rows = $match->players->map(function ($player) use (
            $statsByPlayer,
            $statisticGroups,
            $matchTitle,
            $opponent,
            $matchDate
        ) {
            $stats = $statsByPlayer->get($player->id);
            $values = [
                $player->popular_name ?: $player->name,
                $matchTitle,
                $player->club?->name ?? '',
                $opponent,
                $matchDate,
            ];

            foreach ($statisticGroups as $metrics) {
                foreach (array_keys($metrics) as $field) {
                    $values[] = (int) ($stats->{$field} ?? 0);
                }
            }

            return $this->sanitizeCsvRow($values);
        });

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBFsep=;\r\n");
            fputcsv($output, $headers, ';', '"', '');
            foreach ($rows as $values) {
                fputcsv($output, $values, ';', '"', '');
            }
            fclose($output);
        }, 'Statistik_Match_' . $match->id . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportTeamTournamentPdf(Request $request, MatchType $matchType)
    {
        $report = $this->teamTournamentReportData($request, $matchType);
        $report['featuredStatistics'] = array_intersect_key(
            $report['statisticLabels'],
            array_flip([
                'goal',
                'assist',
                'shooting_on_target',
                'successful_passes',
                'heading',
                'successful_dribble',
                'tackles',
                'interceptions',
                'dribbled_past',
            ])
        );

        return Pdf::loadView('reports.team_tournament_pdf', $report)
            ->setPaper('a4', 'landscape')
            ->stream(
                'Performa_Tim_' . Str::slug($report['club']->name)
                    . '_Turnamen_' . Str::slug($matchType->tournament_name) . '.pdf'
            );
    }

    public function exportTeamTournamentExcel(Request $request, MatchType $matchType)
    {
        $report = $this->teamTournamentReportData($request, $matchType);
        $spreadsheet = new Spreadsheet();
        $matchSheet = $spreadsheet->getActiveSheet();
        $matchSheet->setTitle('Pertandingan');
        $matchHeaders = ['Tanggal', 'Turnamen', 'Tim', 'Lawan', 'Lokasi', 'Skor Akhir', 'Hasil', 'Status'];
        $matchSheet->fromArray($matchHeaders, null, 'A1');

        foreach ($report['matchRows'] as $index => $matchRow) {
            $matchSheet->fromArray($this->sanitizeCsvRow($matchRow), null, 'A' . ($index + 2));
        }

        $playerSheet = $spreadsheet->createSheet();
        $playerSheet->setTitle('Performa Pemain');
        $playerHeaders = ['No. Punggung', 'Pemain', 'Posisi', 'Jumlah Pertandingan', ...array_values($report['statisticLabels'])];
        $playerSheet->fromArray($playerHeaders, null, 'A1');

        foreach ($report['playerRows'] as $index => $playerRow) {
            $values = [
                $playerRow['player']->jersey_number ?? $playerRow['player']->number ?? '',
                $playerRow['player']->popular_name ?: $playerRow['player']->name,
                $playerRow['position'],
                $playerRow['appearances'],
            ];
            foreach (array_keys($report['statisticLabels']) as $field) {
                $values[] = $playerRow['statistics'][$field];
            }

            $playerSheet->fromArray($this->sanitizeCsvRow($values), null, 'A' . ($index + 2));
        }

        foreach ([[$matchSheet, count($matchHeaders)], [$playerSheet, count($playerHeaders)]] as [$sheet, $columnCount]) {
            $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
            $headerRange = "A1:{$lastColumn}1";
            $sheet->getStyle($headerRange)->getFont()->setBold(true);
            $sheet->getStyle($headerRange)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE8F4EB');
            $sheet->freezePane('A2');
            $sheet->setAutoFilter("A1:{$lastColumn}" . max(1, $sheet->getHighestRow()));
            for ($column = 1; $column <= $columnCount; $column++) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
            }
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'Performa_Tim_' . Str::slug($report['club']->name)
            . '_Turnamen_' . Str::slug($matchType->tournament_name) . '.xlsx';

        return response()->streamDownload(
            static fn () => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function teamTournamentReportData(Request $request, MatchType $matchType): array
    {
        $this->authorizeTeamReport();
        abort_unless($matchType->type === 'tournament', 404);

        $validated = $request->validate([
            'team' => ['required', 'string', 'exists:clubs,name'],
        ]);
        $club = Club::where('name', $validated['team'])->firstOrFail();
        $matches = MatchSession::query()
            ->with(['players' => fn ($query) => $query->withPivot('position')])
            ->where('title', $club->name)
            ->where('match_type_id', $matchType->id)
            ->orderBy('match_date')
            ->get();

        abort_if($matches->isEmpty(), 404);

        $statisticLabels = [];
        foreach ($this->playerStatisticGroups() as $group) {
            $statisticLabels += $group;
        }
        $statisticColumns = array_keys($statisticLabels);
        $statisticSelects = array_map(
            fn ($column) => "COALESCE(SUM({$column}), 0) as {$column}",
            $statisticColumns
        );
        $statistics = Statistic::whereIn('match_id', $matches->pluck('id'))
            ->selectRaw('match_id, player_id, ' . implode(', ', $statisticSelects))
            ->groupBy('match_id', 'player_id')
            ->get()
            ->keyBy(fn ($statistic) => $statistic->match_id . ':' . $statistic->player_id);

        $summary = [
            'matches' => $matches->count(),
            'wins' => 0,
            'draws' => 0,
            'losses' => 0,
            'goals_for' => 0,
            'goals_against' => 0,
        ];
        $matchRows = [];
        $playerTotals = [];

        foreach ($matches as $match) {
            $hasScore = $match->home_score !== null && $match->away_score !== null;
            $result = 'Belum ada skor';
            $score = '-';
            if ($hasScore) {
                $score = $match->home_score . ' - ' . $match->away_score;
                $summary['goals_for'] += $match->home_score;
                $summary['goals_against'] += $match->away_score;
                if ($match->home_score > $match->away_score) {
                    $summary['wins']++;
                    $result = 'Menang';
                } elseif ($match->home_score < $match->away_score) {
                    $summary['losses']++;
                    $result = 'Kalah';
                } else {
                    $summary['draws']++;
                    $result = 'Seri';
                }
            }

            $matchRows[] = [
                Carbon::parse($match->match_date)->format('d/m/Y H:i'),
                $matchType->tournament_name,
                $club->name,
                $match->opponent ?? '-',
                $match->venue ?? '-',
                $score,
                $result,
                $match->status ?? '-',
            ];

            foreach ($match->players->unique('id') as $player) {
                if (!isset($playerTotals[$player->id])) {
                    $playerTotals[$player->id] = [
                        'player' => $player,
                        'position' => $player->pivot->position ?? $player->position ?? '-',
                        'appearances' => 0,
                        'statistics' => array_fill_keys($statisticColumns, 0),
                    ];
                }

                $playerTotals[$player->id]['appearances']++;
                $statistic = $statistics->get($match->id . ':' . $player->id);
                foreach ($statisticColumns as $column) {
                    $playerTotals[$player->id]['statistics'][$column] += (int) ($statistic->{$column} ?? 0);
                }
            }
        }

        $playerRows = collect($playerTotals)
            ->sortBy(fn ($row) => $row['player']->jersey_number ?? $row['player']->number ?? PHP_INT_MAX)
            ->values()
            ->all();

        return compact('club', 'matchType', 'matches', 'matchRows', 'playerRows', 'statisticLabels', 'summary');
    }

    /* ===================== LAPORAN PEMAIN ===================== */

    private function playerStatisticColumns(): array
    {
        return [
            'goal',
            'shots',
            'shooting_on_target',
            'shooting_off_target',
            'penalty_goal',
            'heading',
            'shot_on_target_alternate',
            'assist',
            'chance_created',
            'successful_passes',
            'successful_crosses',
            'dribble',
            'successful_dribble',
            'unsuccessful_dribble',
            'tackles',
            'fouls_committed',
            'interceptions',
            'dribbled_past',
            'shots_faced',
            'goals_conceded',
            'clean_sheets',
            'saves',
            'penalty_saves',
            'high_claims',
            'punches',
            'sweeper_actions',
            'catches',
            'crosses_stopped',
            'accurate_goal_kicks',
            'unsuccessful_passes',
            'accurate_throws',
        ];
    }

    /**
     * Statistik satu pemain, dikelompokkan per pertandingan (key = match_id).
     */
    private function playerStatsPerMatch(int $playerId)
    {
        $columns = $this->playerStatisticColumns();
        $selects = array_map(fn ($column) => "COALESCE(SUM({$column}),0) as {$column}", $columns);

        return Statistic::where('player_id', $playerId)
            ->selectRaw(
                'match_id, ' . implode(', ', $selects) . ',
                COALESCE(SUM(goal),0) as total_goals,
                COALESCE(SUM(assist),0) as total_assists,
                COALESCE(SUM(shooting_on_target),0) as total_shots_target,
                COALESCE(SUM(shooting_off_target),0) as total_shots_off,
                COALESCE(SUM(successful_passes),0) as total_passes,
                COALESCE(SUM(tackles),0) as total_tackles'
            )
            ->groupBy('match_id')
            ->get()
            ->keyBy('match_id');
    }

    /**
     * Semua pertandingan yang diikuti pemain (terbaru dulu), lewat relasi players().
     */
    private function playerMatches(int $playerId)
    {
        return MatchSession::whereHas('players', function ($q) use ($playerId) {
                $q->where('players.id', $playerId);
            })
            ->with([
                'matchType',
                'players' => function ($q) use ($playerId) {
                    $q->where('players.id', $playerId)->withPivot('position');
                },
            ])
            ->orderByDesc('match_date')
            ->get();
    }

    private function authorizePlayerReport(Player $player): void
    {
        $user = auth()->user();
        if ($user->role !== 'Pemain') {
            return;
        }

        $playerIds = $user->player
            ? collect([$user->player->id])
            : Player::where('name', $user->name)->limit(2)->pluck('id');
        abort_unless(
            $playerIds->count() === 1 && (int) $playerIds->first() === $player->id,
            403
        );
    }

    private function playerStatisticGroups(): array
    {
        return [
            'Menyerang' => [
                'goal' => 'Gol',
                'shots' => 'Total tembakan',
                'shooting_on_target' => 'Tembakan tepat sasaran',
                'shooting_off_target' => 'Tembakan tidak tepat sasaran',
                'penalty_goal' => 'Gol penalti',
                'heading' => 'Heading',
                'shot_on_target_alternate' => 'Tembakan tepat sasaran (alternatif)',
                'assist' => 'Assist',
                'chance_created' => 'Peluang tercipta',
            ],
            'Umpan' => [
                'successful_passes' => 'Umpan berhasil',
                'successful_crosses' => 'Umpan silang berhasil',
            ],
            'Penguasaan Bola' => [
                'dribble' => 'Dribel',
                'successful_dribble' => 'Dribel berhasil',
                'unsuccessful_dribble' => 'Dribel gagal',
            ],
            'Bertahan' => [
                'tackles' => 'Tackle',
                'fouls_committed' => 'Pelanggaran',
                'interceptions' => 'Intersepsi',
                'dribbled_past' => 'Dribble Pass',
            ],
            'Goalkeeping' => [
                'shots_faced' => 'Shots faced',
                'goals_conceded' => 'Goals conceded',
                'clean_sheets' => 'Clean sheets',
                'saves' => 'Saves',
                'penalty_saves' => 'Penalty saves',
                'high_claims' => 'High claims',
            ],
            'Aerial & Defensive' => [
                'punches' => 'Punches',
                'sweeper_actions' => 'Sweeper actions',
                'catches' => 'Catches',
                'crosses_stopped' => 'Crosses stopped',
            ],
            'Distribusi Kiper' => [
                'accurate_goal_kicks' => 'Tendangan gawang akurat',
                'unsuccessful_passes' => 'Umpan tidak berhasil',
                'accurate_throws' => 'Lemparan akurat',
            ],
        ];
    }

    private function playerVectorGroups($vectors): array
    {
        $groups = [];

        foreach (VectorDirection::SUBTYPE_COLORS as $action => $subtypes) {
            $groups[$action] = [
                'label' => VectorDirection::ACTION_LABELS[$action] ?? $action,
                'subtypes' => [],
            ];

            foreach ($subtypes as $subtype => $color) {
                $groupVectors = $vectors->filter(function ($vector) use ($action, $subtype) {
                    $storedAction = strtoupper($vector->action_type);
                    $storedSubtype = strtoupper($vector->subtype ?? '');
                    if ($storedSubtype === 'UNSUCCESSFUL') {
                        $storedSubtype = 'UNSUCCESS';
                    } elseif ($storedAction === 'PASS' && $storedSubtype === 'KEY_PASS') {
                        $storedSubtype = 'SUCCESS';
                    }

                    return $storedAction === $action && $storedSubtype === $subtype;
                })->values();

                $groups[$action]['subtypes'][] = [
                    'label' => str_replace('_', ' ', $subtype),
                    'color' => $color,
                    'vectors' => $groupVectors,
                    'count' => $groupVectors->count(),
                ];
            }
        }

        return $groups;
    }

    /** Nama lawan. Sesuaikan jika kolom Anda punya nama lain. */
    private function opponentOf($match): string
    {
        return $match->opponent
            ?? $match->opponent_name
            ?? $match->away_team
            ?? '-';
    }

    /**
     * Radar 0-100 dari rata-rata per pertandingan.
     * Dipakai bersama oleh halaman show dan semua PDF.
     */
    private function buildRadar($perMatch, int $matchCount): array
    {
        $played = max($matchCount, 1);
        $norm   = fn ($value, $target) => (int) min(100, round((($value / $played) / $target) * 100));

        return [
            'Serangan'  => $norm($perMatch->sum('total_goals') + $perMatch->sum('total_shots_target'), 3),
            'Bertahan'  => $norm($perMatch->sum('total_tackles'), 6),
            'Operan'    => $norm($perMatch->sum('total_passes'), 40),
            'Dribbling' => 0,
            'Fisik'     => 0,
            'Mental'    => 0,
        ];
    }

    private function playerContributionTrend($matches, $perMatch): array
    {
        $chartLabels = [];
        $chartValues = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $chartLabels[] = $month->translatedFormat('M');
            $chartValues[] = (int) $matches
                ->filter(fn ($match) => Carbon::parse($match->match_date)->isSameMonth($month))
                ->sum(fn ($match) => ($perMatch[$match->id]->total_goals ?? 0) + ($perMatch[$match->id]->total_assists ?? 0));
        }

        return compact('chartLabels', 'chartValues');
    }

    /**
     * Halaman Laporan Performa Pemain (tujuan ikon mata).
     */
    public function showPlayerReport(Player $player)
    {
        $this->authorizePlayerReport($player);
        $player->load('club');

        $matches = $this->playerMatches($player->id);
        $perMatch = collect($this->playerStatsPerMatch($player->id)->all())
            ->only($matches->pluck('id')->all());
        $statisticGroups = $this->playerStatisticGroups();
        $statisticTotals = [];
        foreach ($statisticGroups as $group) {
            foreach (array_keys($group) as $field) {
                $statisticTotals[$field] = (int) $perMatch->sum($field);
            }
        }

        $totals = (object) [
            'goals'   => (int) $perMatch->sum('total_goals'),
            'assists' => (int) $perMatch->sum('total_assists'),
            'matches' => $matches->count(),
        ];

        $trend = $this->playerContributionTrend($matches, $perMatch);
        $chartLabels = $trend['chartLabels'];
        $chartValues = $trend['chartValues'];

        $radar = $this->buildRadar($perMatch, $matches->count());

        $tournaments = $matches
            ->filter(fn ($match) => $match->matchType?->type === 'tournament')
            ->groupBy('match_type_id')
            ->map(fn ($group) => (object) [
                'id'      => $group->first()->matchType->id,
                'name'    => $group->first()->matchType->tournament_name,
                'matches' => $group->count(),
            ])
            ->sortBy('name')
            ->values();

        $opponentOf = fn ($m) => $this->opponentOf($m);

        return view('reports.player', compact(
            'player', 'totals', 'chartLabels', 'chartValues',
            'radar', 'matches', 'tournaments', 'opponentOf', 'perMatch',
            'statisticGroups', 'statisticTotals'
        ));
    }

    public function showPlayerMatchReport(Player $player, MatchSession $match)
    {
        $this->authorizePlayerReport($player);
        abort_unless(
            $match->players()->where('players.id', $player->id)->exists(),
            404
        );

        $player->load('club');
        $matchStats = $this->playerStatsPerMatch($player->id)->get($match->id);
        $statisticGroups = $this->playerStatisticGroups();
        $vectors = VectorDirection::where('match_id', $match->id)
            ->where('player_id', $player->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $vectorGroups = $this->playerVectorGroups($vectors);
        $opponent = $this->opponentOf($match);
        $lineupPlayer = $match->players()
            ->where('players.id', $player->id)
            ->first();
        $position = $lineupPlayer?->pivot?->position;

        return view('reports.player-match', compact(
            'player',
            'match',
            'matchStats',
            'statisticGroups',
            'vectors',
            'vectorGroups',
            'opponent',
            'position'
        ));
    }

    public function exportPlayerProfileCsv(Player $player)
    {
        $this->authorizePlayerReport($player);
        $player->loadMissing('club');
        $matches = $this->playerMatches($player->id);
        $statsByMatch = $this->playerStatsPerMatch($player->id);
        $statisticGroups = $this->playerStatisticGroups();
        $headers = ['Pemain', 'No. Punggung', 'Tim', 'Pertandingan', 'Lawan', 'Tanggal', 'Posisi'];
        foreach ($statisticGroups as $metrics) {
            foreach ($metrics as $label) {
                $headers[] = $label;
            }
        }

        $rows = $matches->map(function ($match) use ($player, $statsByMatch, $statisticGroups) {
            $stats = $statsByMatch->get($match->id);
            $lineupPlayer = $match->players->first();
            $values = [
                $player->popular_name ?: $player->name,
                $player->jersey_number ?? $player->number ?? '',
                $player->club?->name ?? '',
                $match->title ?? 'Pertandingan',
                $this->opponentOf($match),
                Carbon::parse($match->match_date)->format('d/m/Y H:i'),
                $lineupPlayer?->pivot?->position ?? $player->position ?? '',
            ];

            foreach ($statisticGroups as $metrics) {
                foreach (array_keys($metrics) as $field) {
                    $values[] = (int) ($stats->{$field} ?? 0);
                }
            }

            return $this->sanitizeCsvRow($values);
        });

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBFsep=;\r\n");
            fputcsv($output, $headers, ';', '"', '');
            foreach ($rows as $values) {
                fputcsv($output, $values, ';', '"', '');
            }
            fclose($output);
        }, 'Performa_' . Str::slug($player->name) . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * PDF satu pemain pada satu pertandingan.
     * Memakai template khusus pertandingan, terpisah dari PDF profil lengkap.
     */
    public function exportPlayerMatchPdf(Player $player, $matchId)
    {
        $this->authorizePlayerReport($player);
        $match = MatchSession::findOrFail($matchId);

        $joined = $match->players()->where('players.id', $player->id)->exists();
        abort_if(!$joined, 404);

        $player->load('club');

        $perMatch = collect($this->playerStatsPerMatch($player->id)->all())
            ->only([$match->id]);
        $matches  = collect([$match]);
        $statisticGroups = $this->playerStatisticGroups();
        $statisticTotals = [];
        foreach ($statisticGroups as $group) {
            foreach (array_keys($group) as $field) {
                $statisticTotals[$field] = (int) $perMatch->sum($field);
            }
        }

        $totals = (object) [
            'goals'        => (int) ($perMatch[$match->id]->total_goals ?? 0),
            'assists'      => (int) ($perMatch[$match->id]->total_assists ?? 0),
            'shots_target' => (int) ($perMatch[$match->id]->total_shots_target ?? 0),
            'passes'       => (int) ($perMatch[$match->id]->total_passes ?? 0),
            'tackles'      => (int) ($perMatch[$match->id]->total_tackles ?? 0),
        ];

        $vectors = VectorDirection::where('match_id', $match->id)
            ->where('player_id', $player->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $vectorGroups = $this->playerVectorGroups($vectors);
        $lineupPlayer = $match->players()
            ->where('players.id', $player->id)
            ->first();
        $position = $lineupPlayer?->pivot?->position;
        $opponent = $this->opponentOf($match);

        return Pdf::loadView('reports.player_match_pdf', compact(
            'player', 'match', 'perMatch', 'totals', 'statisticGroups',
            'statisticTotals', 'vectors', 'vectorGroups', 'opponent', 'position'
        ))->stream('Laporan_' . Str::slug($player->name) . '_Match_' . $match->id . '.pdf');
    }

    public function exportPlayerMatchCsv(Player $player, $matchId)
    {
        $this->authorizePlayerReport($player);
        $player->loadMissing('club');
        $match = MatchSession::findOrFail($matchId);
        abort_unless(
            $match->players()->where('players.id', $player->id)->exists(),
            404
        );

        $stats = $this->playerStatsPerMatch($player->id)->get($match->id);
        $statisticGroups = $this->playerStatisticGroups();
        $playerName = $player->name;
        $matchTitle = $match->title ?? 'Pertandingan';
        $opponent = $this->opponentOf($match);
        $matchDate = Carbon::parse($match->match_date)->format('d/m/Y H:i');
        $headers = ['Pemain', 'Pertandingan', 'Tim', 'Lawan', 'Tanggal'];
        $values = [
            $player->popular_name ?: $playerName,
            $matchTitle,
            $player->club?->name ?? '',
            $opponent,
            $matchDate,
        ];

        foreach ($statisticGroups as $groupName => $metrics) {
            foreach ($metrics as $field => $label) {
                $headers[] = $label;
                $values[] = (int) ($stats->{$field} ?? 0);
            }
        }

        $values = $this->sanitizeCsvRow($values);

        return response()->streamDownload(function () use ($headers, $values) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBFsep=;\r\n");
            fputcsv($output, $headers, ';', '"', '');
            fputcsv($output, $values, ';', '"', '');
            fclose($output);
        }, 'Statistik_' . Str::slug($playerName) . '_Match_' . $match->id . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvRow(array $values): array
    {
        return array_map(fn ($value) => is_string($value)
            && preg_match('/^\s*[=+\-@]/u', $value)
                ? "'" . $value
                : $value, $values);
    }

    /**
     * PDF performa satu pemain untuk satu turnamen.
     */
    public function exportPlayerTournamentPdf(Player $player, MatchType $matchType)
    {
        $this->authorizePlayerReport($player);
        abort_unless($matchType->type === 'tournament', 404);
        $player->load('club');

        $perMatch = $this->playerStatsPerMatch($player->id);
        $matches  = $this->playerMatches($player->id)
            ->filter(fn ($match) => (int) $match->match_type_id === $matchType->id)
            ->values();

        abort_if($matches->isEmpty(), 404);
        $perMatch = collect($perMatch->all())->only($matches->pluck('id')->all());
        $statisticGroups = $this->playerStatisticGroups();
        $statisticTotals = [];
        foreach ($statisticGroups as $group) {
            foreach (array_keys($group) as $field) {
                $statisticTotals[$field] = (int) $perMatch->sum($field);
            }
        }

        $totals = (object) [
            'goals'        => (int) $matches->sum(fn ($m) => $perMatch[$m->id]->total_goals ?? 0),
            'assists'      => (int) $matches->sum(fn ($m) => $perMatch[$m->id]->total_assists ?? 0),
            'shots_target' => (int) $matches->sum(fn ($m) => $perMatch[$m->id]->total_shots_target ?? 0),
            'passes'       => (int) $matches->sum(fn ($m) => $perMatch[$m->id]->total_passes ?? 0),
            'tackles'      => (int) $matches->sum(fn ($m) => $perMatch[$m->id]->total_tackles ?? 0),
        ];

        $tournamentName = $matchType->tournament_name;
        $reportTitle = 'LAPORAN TURNAMEN';

        // Radar hanya menghitung pertandingan pemain pada turnamen terpilih.
        $radar = array_intersect_key(
            $this->buildRadar($perMatch, $matches->count()),
            array_flip(['Serangan', 'Bertahan', 'Operan'])
        );
        $opponentOf = fn ($match) => $this->opponentOf($match);

        return Pdf::loadView('reports.player_tournament_pdf', compact(
            'player', 'matches', 'perMatch', 'totals', 'tournamentName', 'reportTitle',
            'radar', 'statisticGroups', 'statisticTotals', 'opponentOf'
        ))->stream('Laporan_' . Str::slug($player->name) . '_Turnamen_' . Str::slug($tournamentName) . '.pdf');
    }

    /**
     * PDF Profil Umum Pemain.
     */
    public function exportPlayerProfilePdf($player)
    {
        $player = Player::with(['club'])->findOrFail($player);
        $this->authorizePlayerReport($player);

        $matches  = $this->playerMatches($player->id);
        $perMatch = collect($this->playerStatsPerMatch($player->id)->all())
            ->only($matches->pluck('id')->all());
        $statisticGroups = $this->playerStatisticGroups();
        $statisticTotals = [];
        foreach ($statisticGroups as $group) {
            foreach (array_keys($group) as $field) {
                $statisticTotals[$field] = (int) $perMatch->sum($field);
            }
        }

        $totals = (object) [
            'goals'        => (int) $perMatch->sum('total_goals'),
            'assists'      => (int) $perMatch->sum('total_assists'),
            'matches'      => $matches->count(),
            'shots_target' => (int) $perMatch->sum('total_shots_target'),
            'passes'       => (int) $perMatch->sum('total_passes'),
            'tackles'      => (int) $perMatch->sum('total_tackles'),
        ];

        $radar      = $this->buildRadar($perMatch, $matches->count());
        $opponentOf = fn ($m) => $this->opponentOf($m);
        $trend = $this->playerContributionTrend($matches, $perMatch);
        $chartLabels = $trend['chartLabels'];
        $chartValues = $trend['chartValues'];
        $radar = array_intersect_key($radar, array_flip(['Serangan', 'Bertahan', 'Operan']));

        return Pdf::loadView('reports.player_pdf', compact(
            'player', 'matches', 'perMatch', 'totals', 'radar', 'opponentOf',
            'chartLabels', 'chartValues', 'statisticGroups', 'statisticTotals'
        ))
            ->stream('Laporan_Lengkap_' . Str::slug($player->name) . '.pdf');
    }
}