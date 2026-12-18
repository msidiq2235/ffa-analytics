<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Player;
use App\Models\Statistic;
use App\Models\User;
use App\Models\VectorDirection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerPerformanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_detail_shows_career_statistic_totals_and_keeps_match_history_as_links(): void
    {
        $analyst = User::create([
            'name' => 'Analyst',
            'email' => 'analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Performance FC']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Performance Player',
            'popular_name' => 'Performer',
            'status' => 'Aktif',
            'position' => 'GK',
        ]);
        $olderMatch = $this->createMatch($analyst, 'Older Match', now()->subDays(10));
        $latestMatch = $this->createMatch($analyst, 'Latest Match', now()->subDay());
        $olderMatch->players()->attach($player->id, ['position' => 'GK']);
        $latestMatch->players()->attach($player->id, ['position' => 'GK']);
        $fieldPlayer = Player::create([
            'club_id' => $club->id,
            'name' => 'Field Player',
            'status' => 'Aktif',
            'position' => 'CM',
        ]);
        $latestMatch->players()->attach($fieldPlayer->id, ['position' => 'CM']);

        Statistic::create([
            'match_id' => $olderMatch->id,
            'player_id' => $player->id,
            'analyst_id' => $analyst->id,
            'goal' => 1,
            'successful_passes' => 12,
            'saves' => 4,
        ]);
        Statistic::create([
            'match_id' => $latestMatch->id,
            'player_id' => $player->id,
            'analyst_id' => $analyst->id,
            'goal' => 2,
            'assist' => 2,
            'goals_conceded' => 1,
            'accurate_throws' => 3,
        ]);
        Statistic::create([
            'match_id' => $latestMatch->id,
            'player_id' => $fieldPlayer->id,
            'analyst_id' => $analyst->id,
            'shooting_on_target' => 1,
            'successful_passes' => 15,
        ]);

        $olderVector = $this->createVector($analyst, $player, $olderMatch, 'SHOT', 10, 20, 30, 40);
        $latestVector = $this->createVector($analyst, $player, $latestMatch, 'PASS', 15, 25, 55, 65, 'SUCCESS');
        $latestGoalVector = $this->createVector($analyst, $player, $latestMatch, 'SHOT', 25, 35, 75, 15, 'GOAL');
        $latestCrossVector = $this->createVector($analyst, $player, $latestMatch, 'CROSS', 20, 80, 70, 25, 'SUCCESS');

        $this->actingAs($analyst)
            ->get(route('reports.player.show', $player))
            ->assertOk()
            ->assertSee('Older Match')
            ->assertSee('Latest Match')
            ->assertDontSee('Riwayat Match')
            ->assertDontSee(route('reports.player.match.pdf', [$player->id, $latestMatch->id]), false)
            ->assertSee('bg-gradient-to-br from-[#142c56] via-[#1e3a8a] to-[#2563eb]', false)
            ->assertSee(route('reports.player.match.show', [$player->id, $latestMatch->id]), false)
            ->assertDontSee('Download PDF')
            ->assertSee('Rekapan Statistik Performa')
            ->assertSee('data-stat-total="goal" data-stat-value="3"', false)
            ->assertSee('data-stat-total="assist" data-stat-value="2"', false)
            ->assertSee('data-stat-total="successful_passes" data-stat-value="12"', false)
            ->assertSee('data-stat-total="saves" data-stat-value="4"', false)
            ->assertSee('data-stat-total="accurate_throws" data-stat-value="3"', false)
            ->assertSee('Umpan berhasil')
            ->assertDontSee('Kembali ke Dashboard')
            ->assertDontSee('Kembali ke daftar pemain')
            ->assertDontSee('Total Gol')
            ->assertDontSee('Total Assist')
            ->assertDontSee('Total Bermain')
            ->assertDontSee('Data Vektor Terbaru')
            ->assertDontSee('data-vector-id=', false);

        $this->get(route('reports.player.match.show', [$player->id, $latestMatch->id]))
            ->assertOk()
            ->assertSee('Latest Match')
            ->assertDontSee('Laporan Seluruh Tim')
            ->assertSee(route('reports.player.match.pdf', [$player->id, $latestMatch->id]), false)
            ->assertSee(route('reports.player.match.csv', [$player->id, $latestMatch->id]), false)
            ->assertSee('Statistik Live Analytics')
            ->assertSee('Ringkasan statistik pemain yang tercatat selama pertandingan.')
            ->assertSee('min-h-[4.5rem]', false)
            ->assertDontSee('Kembali ke Performa Pemain')
            ->assertSee('Goals conceded')
            ->assertSee('Peta Vektor Pemain')
            ->assertSee('Umpan · SUCCESS')
            ->assertSee('aria-label="Peta vektor PASS SUCCESS"', false)
            ->assertSee('UNSUCCESS')
            ->assertSee('stroke="#22c55e"', false)
            ->assertSee('data-vector-id="'.$latestVector->id.'"', false)
            ->assertDontSee('data-vector-id="'.$olderVector->id.'"', false);

        $notPlayedMatch = $this->createMatch($analyst, 'Not Played Match', now());
        $this->get(route('reports.player.match.show', [$player->id, $notPlayedMatch->id]))
            ->assertNotFound();
        $this->get(route('reports.player.match.pdf', [$player->id, $notPlayedMatch->id]))
            ->assertNotFound();
        $this->get(route('reports.player.match.csv', [$player->id, $notPlayedMatch->id]))
            ->assertNotFound();

        $matchPdf = $this->actingAs($analyst)
            ->get(route('reports.player.match.pdf', [$player->id, $latestMatch->id]));
        $matchPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $matchPdf->getContent());

        $matchCsv = $this->get(route('reports.player.match.csv', [$player->id, $latestMatch->id]));
        $matchCsv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csvContent = $matchCsv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $csvContent = substr($csvContent, 3);
        $this->assertStringStartsWith("sep=;\r\n", $csvContent);
        $csvContent = substr($csvContent, strlen("sep=;\r\n"));
        $csvLines = array_values(array_filter(
            preg_split('/\r\n|\n|\r/', $csvContent),
            fn ($line) => trim($line) !== ''
        ));
        $csvRows = array_map(
            fn ($line) => str_getcsv($line, ';', '"', ''),
            $csvLines
        );
        $this->assertCount(2, $csvRows);
        $this->assertSame(count($csvRows[0]), count($csvRows[1]));
        $this->assertSame(['Pemain', 'Pertandingan', 'Tim', 'Lawan', 'Tanggal'], array_slice($csvRows[0], 0, 5));
        $this->assertSame('Performer', $csvRows[1][0]);
        $this->assertSame('Latest Match', $csvRows[1][1]);
        $this->assertSame('Performance FC', $csvRows[1][2]);
        $goalColumn = array_search('Gol', $csvRows[0], true);
        $this->assertNotFalse($goalColumn);
        $this->assertSame('2', $csvRows[1][$goalColumn]);

        $profilePdf = $this->get(route('reports.player.pdf', $player->id));
        $profilePdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $profilePdf->getContent());

        $profileCsv = $this->get(route('reports.player.csv', $player->id));
        $profileCsv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $profileCsvContent = $profileCsv->streamedContent();
        $profileCsvContent = substr($profileCsvContent, 3 + strlen("sep=;\r\n"));
        $profileCsvHeader = str_getcsv(strtok($profileCsvContent, "\r\n"), ';', '"', '');
        $this->assertSame(['Pemain', 'No. Punggung', 'Tim', 'Pertandingan', 'Lawan', 'Tanggal', 'Posisi'], array_slice($profileCsvHeader, 0, 7));
        $this->assertStringContainsString('Latest Match', $profileCsvContent);

        $teamMatchPdf = $this->get(route('reports.match.pdf', $latestMatch->id));
        $teamMatchPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $teamMatchPdf->getContent());

        $this->get(route('reports.index', ['tab' => 'match']))
            ->assertOk()
            ->assertDontSee(route('reports.match.detail', $latestMatch->id), false)
            ->assertSee(route('reports.match.pdf', $latestMatch->id), false)
            ->assertSee(route('reports.match.csv', $latestMatch->id), false);
        $this->get(route('reports.match.detail', $latestMatch->id))
            ->assertOk()
            ->assertSee('Statistik Pemain')
            ->assertSee('Performance Player')
            ->assertSee(route('performa.index', ['tab' => 'team']), false)
            ->assertSee('bg-gradient-to-br from-[#142c56] via-[#1e3a8a] to-[#2563eb]', false)
            ->assertSee('text-[11px] font-bold text-white', false)
            ->assertSee('h-4 w-4 text-white', false)
            ->assertSee('Peta Vektor Pertandingan')
            ->assertSee('Peta Vektor per Subtype')
            ->assertSee('Umpan · SUCCESS')
            ->assertSee('Peta vektor Umpan · SUCCESS', false)
            ->assertSee('Peta vektor Tembakan · GOAL', false)
            ->assertSee('data-vector-id="'.$latestGoalVector->id.'"', false)
            ->assertSee('data-vector-id="'.$latestVector->id.'" data-vector-action="PASS"', false)
            ->assertSee('stroke-dasharray="2.25 1.62"', false)
            ->assertSee('data-vector-id="'.$latestCrossVector->id.'" data-vector-action="CROSS"', false)
            ->assertSee(' Q ', false)
            ->assertSee('data-vector-id="'.$latestGoalVector->id.'" data-vector-action="SHOT"', false)
            ->assertSee(route('reports.match.csv', $latestMatch->id), false)
            ->assertSee('stroke="#22c55e"', false)
            ->assertSee('viewBox="0 0 100 60"', false)
            ->assertSee('line x1="50" y1="1" x2="50" y2="59"', false)
            ->assertSee('circle cx="15" cy="15"', false)
            ->assertSee('data-stat-section="field-players"', false)
            ->assertSee('data-stat-section="goalkeepers"', false)
            ->assertSee('Field Player')
            ->assertSee('Performance Player')
            ->assertSee('data-stat-field="successful_passes" data-stat-value="15"', false)
            ->assertSee('data-stat-field="chance_created" data-stat-value="0"', false)
            ->assertSee('data-stat-field="goals_conceded" data-stat-value="1"', false)
            ->assertSee('data-stat-field="shots_faced" data-stat-value="0"', false);
        $this->get(route('reports.match.show', $latestMatch->id))
            ->assertOk()
            ->assertSee('Statistik Pemain');
    }

    public function test_player_tournament_report_includes_only_matches_assigned_to_that_tournament(): void
    {
        $analyst = User::create([
            'name' => 'Tournament Analyst',
            'email' => 'tournament-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Tournament FC']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Tournament Player',
            'status' => 'Aktif',
            'position' => 'CM',
        ]);
        $cup = MatchType::create([
            'type' => 'tournament',
            'tournament_name' => 'Piala Kota',
        ]);
        $league = MatchType::create([
            'type' => 'tournament',
            'tournament_name' => 'Liga Regional',
        ]);
        $friendly = MatchType::create(['type' => 'friendly']);

        foreach ([
            ['Piala Match 1', $cup],
            ['Piala Match 2', $cup],
            ['Liga Match', $league],
            ['Friendly Match', $friendly],
        ] as [$title, $matchType]) {
            $match = $this->createMatch($analyst, $title, now());
            $match->update(['match_type_id' => $matchType->id]);
            $match->players()->attach($player->id, ['position' => 'CM']);
        }

        $scheduledOnly = $this->createMatch($analyst, 'Piala Not Played', now());
        $scheduledOnly->update(['match_type_id' => $cup->id]);

        $this->actingAs($analyst)
            ->get(route('reports.player.show', $player))
            ->assertOk()
            ->assertSee('Laporan Per Turnamen')
            ->assertSee('Piala Kota')
            ->assertSee('2 pertandingan pemain')
            ->assertSee('Liga Regional')
            ->assertDontSee('Piala Not Played');

        $tournamentPdf = $this->get(route('reports.player.tournament.pdf', [$player->id, $cup->id]));
        $tournamentPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $tournamentPdf->getContent());

        $this->get(route('reports.player.tournament.pdf', [$player->id, $friendly->id]))
            ->assertNotFound();
    }

    public function test_vector_page_shows_wib_clock_and_match_clock_mode(): void
    {
        $analyst = User::create([
            'name' => 'Clock Analyst',
            'email' => 'clock-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $match = $this->createMatch($analyst, 'Clock Match', now()->subMinutes(15));
        $kickoffAt = $match->match_date->copy()->timezone('Asia/Jakarta')->toIso8601String();

        $this->actingAs($analyst)
            ->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('text-sm font-semibold text-slate-500', false)
            ->assertSee('Tim saya: Clock Match')
            ->assertSee('Tim lawan: Opponent FC')
            ->assertSee('Lokasi: -')
            ->assertSee('Tanggal:')
            ->assertSee('id="vector-match-clock"', false)
            ->assertSee('id="goal-mouth-left"', false)
            ->assertSee('id="goal-mouth-right"', false)
            ->assertSee('summaryCtx.strokeRect(pitchLeft, goalTop, pitchWidth * 0.05, goalHeight)', false)
            ->assertSee('whitespace-nowrap text-[9px] font-bold uppercase tracking-[0.08em]', false)
            ->assertSee("data-kickoff-at=\"{$kickoffAt}\"", false)
            ->assertSee("timeZone: 'Asia/Jakarta'", false)
            ->assertSee("hourCycle: 'h23'", false)
            ->assertSee('liveMode = Boolean(liveClockState.is_live)', false)
            ->assertSee('Babak 1 dimulai otomatis saat kick-off', false)
            ->assertSee('id="live-mode-help" role="tooltip"', false)
            ->assertSee('const isInMatch = elapsedSeconds >= 0', false)
            ->assertSee('Math.min(elapsedSeconds, 100 * 60)', false)
            ->assertDontSee('manualLiveModeUnlocked', false)
            ->assertDontSee('liveClockRestartAt', false)
            ->assertSee('Pertandingan selesai · masukkan skor akhir')
            ->assertSee('id="mapping-panel" class="flex min-h-0 flex-1 flex-col overflow-hidden p-3"', false)
            ->assertSee('id="event-list" class="flex max-h-[60vh] flex-col gap-2 overflow-y-auto overscroll-contain pr-1 xl:max-h-[664px]"', false)
            ->assertSee('row.className = `flex h-12 shrink-0 cursor-pointer items-center justify-between', false)
            ->assertSee('function selectVectorCard(vector)', false)
            ->assertSee('id="selected-event-actions"', false)
            ->assertSee('function updateSelectedEventActions()', false)
            ->assertSee('titleLine.append(title, subtype)', false)
            ->assertDontSee('titleLine.appendChild(eventActions)', false)
            ->assertSee('function beginVectorEdit(id, isDraft)', false)
            ->assertSee('async function deleteVector(id, isDraft)', false)
            ->assertSee('label: \'Urungkan\'', false)
            ->assertSee('function getVectorMinuteText(vector)', false)
            ->assertSee('Math.floor(getMatchElapsedAt(inputTimestamp) / 60)', false)
            ->assertSee('if (vector.match_minute !== null && vector.match_minute !== undefined)', false)
            ->assertSee('updateVectorMatchClock();', false);
    }

    public function test_vector_subtypes_are_saved_and_validated_for_each_event_type(): void
    {
        $analyst = User::create([
            'name' => 'Vector Analyst',
            'email' => 'vector-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Vector FC']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Vector Player',
            'status' => 'Aktif',
            'position' => 'CM',
        ]);
        $substitute = Player::create([
            'club_id' => $club->id,
            'name' => 'Substitute Player',
            'jersey_number' => 12,
            'status' => 'Aktif',
            'position' => 'CM',
        ]);
        $match = $this->createMatch($analyst, 'Vector Match', now());
        $match->update(['status_override' => 'Live']);
        $match->players()->attach([
            $player->id => ['position' => 'CM'],
            $substitute->id => ['position' => 'Cadangan'],
        ]);
        $kickoffAt = $match->match_date->copy()->timezone('Asia/Jakarta')->toIso8601String();

        $this->actingAs($analyst)
            ->get(route('matches.vector', $match))
            ->assertOk()
            ->assertSee('id="vector-match-clock"', false)
            ->assertSee("data-kickoff-at=\"{$kickoffAt}\"", false)
            ->assertSee("timeZone: 'Asia/Jakarta'", false)
            ->assertSee("hourCycle: 'h23'", false)
            ->assertSee('updateVectorMatchClock();', false)
            ->assertSee('CADANGAN')
            ->assertSee('id="btn-player-'.$substitute->id.'"', false)
            ->assertSee('aria-hidden="true" class="shrink-0 px-1 text-slate-300">|</span>', false)
            ->assertSee('id="pitch-surface"', false)
            ->assertSee('w-[88%] bg-[#164a27]', false)
            ->assertSee('id="event-subtypes" class="mt-3 hidden', false)
            ->assertSee('id="subtype-buttons" class="flex flex-wrap gap-2"', false)
            ->assertSee('Cross · Unsuccess')
            ->assertSee('Pass · Assist')
            ->assertSee('62-POINT GRID')
            ->assertSee('const GOAL_SIDE_POINT_ROWS = [1, 2, 3, 4, 5, 6];', false)
            ->assertSee('const EXTRA_GOAL_POINTS = [', false)
            ->assertSee('({ x: 2, y: (row / 7) * 100 })', false)
            ->assertSee('({ x: 98, y: (row / 7) * 100 })', false)
            ->assertSee("{ x: 5, y: 50, type: 'goal' }", false)
            ->assertSee("{ x: 95, y: 50, type: 'goal' }", false)
            ->assertSee('ctx.arc(p.x, p.y, 6, 0, Math.PI * 2)', false)
            ->assertSee('point.x / 100) * pitchWidth, (point.y / 100) * height, 2.5', false)
            ->assertDontSee("isGoalCenter ? '#facc15'", false)
            ->assertDontSee('id="shot-subtypes"', false)
            ->assertSee("canvas.addEventListener('pointerdown'", false)
            ->assertSee("canvas.addEventListener('pointermove'", false)
            ->assertSee("canvas.addEventListener('pointerup'", false);

        foreach ([
            ['SHOT', 'GOAL'],
            ['PASS', 'SUCCESS'],
            ['PASS', 'UNSUCCESS'],
            ['PASS', 'ASSIST'],
            ['CROSS', 'SUCCESS'],
            ['CROSS', 'UNSUCCESS'],
        ] as [$action, $subtype]) {
            $this->actingAs($analyst)
                ->postJson(route('matches.storeVector', $match), [
                    'player_id' => $player->id,
                    'action_type' => $action,
                    'subtype' => $subtype,
                    'start_x' => 10,
                    'start_y' => 20,
                    'end_x' => 30,
                    'end_y' => 40,
                    'timestamp_mode' => 'manual',
                    'match_minute' => 5,
                ])
                ->assertOk()
                ->assertJsonPath('data.action_type', $action)
                ->assertJsonPath('data.subtype', $subtype);
        }

        $this->actingAs($analyst)
            ->postJson(route('matches.storeVector', $match), [
                'player_id' => $player->id,
                'action_type' => 'CROSS',
                'subtype' => 'ASSIST',
                'start_x' => 10,
                'start_y' => 20,
                'end_x' => 30,
                'end_y' => 40,
                'timestamp_mode' => 'manual',
                'match_minute' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subtype');

        $this->assertDatabaseCount('vector_directions', 6);
    }

    private function createMatch(User $creator, string $title, $date): MatchSession
    {
        return MatchSession::create([
            'title' => $title,
            'opponent' => 'Opponent FC',
            'match_date' => $date,
            'status' => 'Selesai',
            'status_override' => 'Selesai',
            'created_by' => $creator->id,
        ]);
    }

    private function createVector(
        User $analyst,
        Player $player,
        MatchSession $match,
        string $actionType,
        float $startX,
        float $startY,
        float $endX,
        float $endY,
        ?string $subtype = null
    ): VectorDirection {
        return VectorDirection::create([
            'match_id' => $match->id,
            'player_id' => $player->id,
            'analyst_id' => $analyst->id,
            'action_type' => $actionType,
            'subtype' => $subtype,
            'start_x' => $startX,
            'start_y' => $startY,
            'end_x' => $endX,
            'end_y' => $endY,
        ]);
    }
}
