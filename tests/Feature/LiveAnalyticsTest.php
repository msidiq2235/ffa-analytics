<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\Player;
use App\Models\Statistic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiveAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_analytics_uses_popular_names_and_shows_goalkeeper_statistics(): void
    {
        [$analyst, $match, $goalkeeper] = $this->createMatchWithPlayers();
        $kickoffAt = $match->match_date->copy()->timezone('Asia/Jakarta')->toIso8601String();

        $this->actingAs($analyst)
            ->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="live-match-clock"', false)
            ->assertSee('id="live-clock-toggle"', false)
            ->assertSee('id="app-confirm-dialog"', false)
            ->assertSee('data-confirm-title="Kunci Live Analytics?"', false)
            ->assertDontSee('onsubmit="return confirm(', false)
            ->assertSee('data-toggle-url="' . route('matches.clock.toggle', $match) . '"', false)
            ->assertSee('SELESAIKAN BABAK 1')
            ->assertSee('id="end-first-half-modal"', false)
            ->assertSee('id="match-finished-modal"', false)
            ->assertSee('Ya, Selesaikan Babak 1')
            ->assertSee('Simpan Skor Akhir')
            ->assertDontSee('JEDA LIVE')
            ->assertDontSee('Maksimal 15 menit')
            ->assertSee('whitespace-nowrap text-[9px] font-bold uppercase tracking-[0.08em]', false)
            ->assertSee("data-kickoff-at=\"{$kickoffAt}\"", false)
            ->assertSee("timeZone: 'Asia/Jakarta'", false)
            ->assertSee("hourCycle: 'h23'", false)
            ->assertSee('55 * 60', false)
            ->assertSee('100 * 60', false)
            ->assertSee('id="stat-save-status"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('xl:w-[240px]', false)
            ->assertSee('xl:w-[38%]', false)
            ->assertSee('xl:min-h-9', false)
            ->assertSee('@media (min-width: 1280px)', false)
            ->assertSee('gap: 12px;', false)
            ->assertSee('min-height: 42px;', false)
            ->assertSee('#goalkeeper-stats > div:first-child > div:last-child', false)
            ->assertSee('grid-template-columns: repeat(2, minmax(0, 1fr));', false)
            ->assertSee('Tersimpan otomatis')
            ->assertSee("text: 'Menyimpan...'", false)
            ->assertSee("text: 'Gagal menyimpan'", false)
            ->assertSee('setInterval(refreshActivePlayerStats, 2000);', false)
            ->assertDontSee('<span>Simpan</span>', false)
            ->assertSee('data-number="01"', false)
            ->assertSee('data-stat-key="1" data-stat-label="Shots on target"', false)
            ->assertSee('data-stat-key="3" data-stat-label="Goal"', false)
            ->assertSeeInOrder([
                '<span>Possession</span>',
                'data-stat-key="T" data-stat-label="Dribble Pass"',
                'data-stat-key="Y" data-stat-label="Successful Dribble"',
                'data-stat-key="U" data-stat-label="Unsuccessful Dribble"',
                '<span>Defending</span>',
                'data-stat-key="D" data-stat-label="Heading"',
                'data-stat-key="F" data-stat-label="Interceptions"',
            ], false)
            ->assertSee('[${time} WIB] [Pertandingan ${getMatchTimeAt(timestamp)}] ${player} | ${stat} ${actionText}', false)
            ->assertSee('UNDO · ${player} | ${stat}', false)
            ->assertDontSee('entry.innerText = `[${time}] Player ${playerId} | Key: ${key} | ${actionText}`', false)
            ->assertSee(route('reports.match.csv', $match->id), false)
            ->assertSee('Keeper One')
            ->assertDontSee('Full Goalkeeper Name')
            ->assertSee('class="flex flex-col items-center cursor-pointer pitch-player group', false)
            ->assertSee('data-name="Keeper One"', false)
            ->assertSee('data-position="GK"', false)
            ->assertSee("document.getElementById('pitch-players').addEventListener('click'", false)
            ->assertDontSee("document.getElementById('bench-container').addEventListener('click'", false)
            ->assertSee('Goalkeeping')
            ->assertSee('Shots Faced')
            ->assertSee('Goals Conceded')
            ->assertSee('Clean Sheets')
            ->assertSee('Saves')
            ->assertSee('Penalty Saves')
            ->assertSee('High Claims')
            ->assertSee('Aerial & Defensive')
            ->assertSee('Punches')
            ->assertSee('Sweeper Actions')
            ->assertSee('Catches')
            ->assertSee('Crosses Stopped')
            ->assertSee('Distribution')
            ->assertSee('Accurate Goal Kicks')
            ->assertSee('Unsuccessful Passes')
            ->assertSee('Accurate Throws');

        $this->get(route('matches.getPlayerStats', [$match, $goalkeeper]))
            ->assertOk()
            ->assertJsonPath('position', 'GK')
            ->assertJsonPath('stats.gk_shots_faced', 0)
            ->assertJsonPath('stats.gk_successful_passes', 0);
    }

    public function test_players_marked_as_substitutes_in_the_lineup_appear_in_the_live_bench(): void
    {
        [$analyst, $match, $goalkeeper, $outfieldPlayer] = $this->createMatchWithPlayers();

        $this->actingAs($analyst)
            ->put(route('matches.lineup.update', $match), [
                'formation' => '4-3-3',
                'players' => [
                    $goalkeeper->id => ['selected' => '1', 'position' => 'GK'],
                    $outfieldPlayer->id => ['selected' => '1', 'position' => 'Cadangan'],
                ],
            ])
            ->assertRedirect(route('matches.index'));

        $this->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('id="player-' . $outfieldPlayer->id . '"', false)
            ->assertSee('Striker One');

        $this->assertDatabaseHas('match_players', [
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'position' => 'Cadangan',
        ]);
    }

    public function test_live_pitch_rows_follow_the_selected_formation(): void
    {
        [$analyst, $match] = $this->createMatchWithPlayers();
        $formationRows = [
            '4-3-3' => [3, 3, 4],
            '4-4-2' => [2, 4, 4],
            '3-5-2' => [2, 5, 3],
            '4-2-3-1' => [1, 3, 2, 4],
            '3-4-3' => [3, 4, 3],
        ];

        foreach ($formationRows as $formation => $lineSizes) {
            $match->update(['formation' => $formation]);
            $response = $this->actingAs($analyst)
                ->get(route('matches.live', $match))
                ->assertOk()
                ->assertSee("Formasi {$formation}");

            foreach ($lineSizes as $lineIndex => $size) {
                $response->assertSee(
                    'data-formation-line="' . $lineIndex . '" data-formation-slots="' . $size . '"',
                    false
                );
            }
        }
    }

    public function test_attacking_midfielder_is_rendered_in_the_formation_midfield_line(): void
    {
        [$analyst, $match, , $outfieldPlayer] = $this->createMatchWithPlayers();
        $match->update(['formation' => '4-3-3']);
        $outfieldPlayer->update([
            'name' => 'Attacking Midfielder',
            'popular_name' => 'AM Player',
            'position' => 'AM',
        ]);
        $match->players()->updateExistingPivot($outfieldPlayer->id, ['position' => 'AM']);

        $response = $this->actingAs($analyst)
            ->get(route('matches.live', $match))
            ->assertOk()
            ->assertSee('data-name="AM Player"', false)
            ->assertSee('data-position="AM"', false);

        $this->assertMatchesRegularExpression(
            '/data-formation-line="1" data-formation-slots="3">.*?data-name="AM Player"/s',
            $response->getContent()
        );
    }

    public function test_goalkeeper_statistics_are_saved_and_outfield_keys_are_rejected(): void
    {
        [$analyst, $match, $goalkeeper] = $this->createMatchWithPlayers();
        $match->players()->updateExistingPivot($goalkeeper->id, ['position' => 'Cadangan']);

        $this->actingAs($analyst)
            ->get(route('matches.getPlayerStats', [$match, $goalkeeper]))
            ->assertOk()
            ->assertJsonPath('position', 'Cadangan')
            ->assertJsonPath('stats.gk_saves', 0);

        $this->actingAs($analyst)
            ->postJson(route('matches.storeStatistic', $match), [
                'player_id' => $goalkeeper->id,
                'stat_key' => 'gk_saves',
                'action' => 'increment',
            ])
            ->assertOk()
            ->assertJsonPath('current_value', 1);

        $this->assertDatabaseHas('statistics', [
            'match_id' => $match->id,
            'player_id' => $goalkeeper->id,
            'analyst_id' => $analyst->id,
            'saves' => 1,
        ]);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $goalkeeper->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])->assertUnprocessable();
    }

    public function test_outfield_statistics_remain_available_and_goalkeeper_keys_are_rejected(): void
    {
        [$analyst, $match, , $outfieldPlayer] = $this->createMatchWithPlayers();

        $this->actingAs($analyst)
            ->postJson(route('matches.storeStatistic', $match), [
                'player_id' => $outfieldPlayer->id,
                'stat_key' => '3',
                'action' => 'increment',
            ])
            ->assertOk()
            ->assertJsonPath('current_value', 1);

        $this->assertDatabaseHas('statistics', [
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'goal' => 1,
        ]);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $outfieldPlayer->id,
            'stat_key' => 'gk_saves',
            'action' => 'increment',
        ])->assertUnprocessable();
    }

    public function test_heading_and_dribble_pass_are_saved_to_their_own_statistics(): void
    {
        [$analyst, $match, , $outfieldPlayer] = $this->createMatchWithPlayers();

        $this->actingAs($analyst)
            ->postJson(route('matches.storeStatistic', $match), [
                'player_id' => $outfieldPlayer->id,
                'stat_key' => 'D',
                'action' => 'increment',
            ])
            ->assertOk()
            ->assertJsonPath('current_value', 1);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $outfieldPlayer->id,
            'stat_key' => 'T',
            'action' => 'increment',
        ])->assertOk()->assertJsonPath('current_value', 1);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $outfieldPlayer->id,
            'stat_key' => 'F',
            'action' => 'increment',
        ])->assertOk()->assertJsonPath('current_value', 1);

        $this->assertDatabaseHas('statistics', [
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'heading' => 1,
            'dribbled_past' => 1,
            'interceptions' => 1,
            'dribble' => 0,
        ]);
    }

    public function test_statistics_are_shared_and_updated_across_analyst_accounts(): void
    {
        [$analyst, $match, , $outfieldPlayer] = $this->createMatchWithPlayers();
        $otherAnalyst = User::create([
            'name' => 'Second Analyst',
            'email' => 'second-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);

        $this->actingAs($analyst)
            ->postJson(route('matches.storeStatistic', $match), [
                'player_id' => $outfieldPlayer->id,
                'stat_key' => '3',
                'action' => 'increment',
            ])
            ->assertOk()
            ->assertJsonPath('current_value', 1);

        $this->actingAs($otherAnalyst)
            ->getJson(route('matches.getPlayerStats', [$match, $outfieldPlayer]))
            ->assertOk()
            ->assertJsonPath('stats.3', 1);

        $this->postJson(route('matches.storeStatistic', $match), [
            'player_id' => $outfieldPlayer->id,
            'stat_key' => '3',
            'action' => 'increment',
        ])
            ->assertOk()
            ->assertJsonPath('current_value', 2);

        $this->actingAs($analyst)
            ->getJson(route('matches.getPlayerStats', [$match, $outfieldPlayer]))
            ->assertOk()
            ->assertJsonPath('stats.3', 2);

        $this->assertDatabaseCount('statistics', 1);
    }

    public function test_existing_analyst_statistics_are_summed_when_migrated_to_shared_records(): void
    {
        [$analyst, $match, , $outfieldPlayer] = $this->createMatchWithPlayers();
        $otherAnalyst = User::create([
            'name' => 'Second Analyst',
            'email' => 'second-analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $migration = require database_path('migrations/2026_12_16_000000_share_statistics_across_analysts.php');
        $migration->down();

        $firstStat = Statistic::create([
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'analyst_id' => $analyst->id,
            'goal' => 2,
        ]);
        $secondStat = Statistic::create([
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'analyst_id' => $otherAnalyst->id,
            'goal' => 3,
        ]);
        DB::table('vector_mappings')->insert([
            'statistic_id' => $secondStat->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();

        $this->assertDatabaseCount('statistics', 1);
        $this->assertDatabaseHas('statistics', [
            'id' => $firstStat->id,
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'goal' => 5,
        ]);
        $this->assertDatabaseHas('vector_mappings', [
            'statistic_id' => $firstStat->id,
        ]);
    }

    public function test_live_analytics_csv_exports_all_match_players_in_performance_format(): void
    {
        [$analyst, $match, $goalkeeper, $outfieldPlayer] = $this->createMatchWithPlayers();
        Statistic::create([
            'match_id' => $match->id,
            'player_id' => $goalkeeper->id,
            'analyst_id' => $analyst->id,
            'goal' => 2,
            'saves' => 4,
        ]);
        Statistic::create([
            'match_id' => $match->id,
            'player_id' => $outfieldPlayer->id,
            'analyst_id' => $analyst->id,
            'goal' => 1,
            'successful_passes' => 12,
        ]);

        $teamCsv = $this->actingAs($analyst)
            ->get(route('reports.match.csv', $match))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $teamCsv);
        $teamCsv = substr($teamCsv, 3);
        $this->assertStringStartsWith("sep=;\r\n", $teamCsv);
        $teamCsv = substr($teamCsv, strlen("sep=;\r\n"));
        $teamRows = array_map(
            fn ($line) => str_getcsv($line, ';', '"', ''),
            array_values(array_filter(
                preg_split('/\r\n|\n|\r/', $teamCsv),
                fn ($line) => trim($line) !== ''
            ))
        );

        $playerCsv = $this->get(route('reports.player.match.csv', [$outfieldPlayer, $match]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $playerCsv);
        $playerCsv = substr($playerCsv, 3);
        $this->assertStringStartsWith("sep=;\r\n", $playerCsv);
        $playerCsv = substr($playerCsv, strlen("sep=;\r\n"));
        $playerRows = array_map(
            fn ($line) => str_getcsv($line, ';', '"', ''),
            array_values(array_filter(
                preg_split('/\r\n|\n|\r/', $playerCsv),
                fn ($line) => trim($line) !== ''
            ))
        );

        $this->assertCount(3, $teamRows);
        $this->assertSame($playerRows[0], $teamRows[0]);
        $this->assertSame([
            'Pemain',
            'Pertandingan',
            'Tim',
            'Lawan',
            'Tanggal',
            'Gol',
            'Total tembakan',
            'Tembakan tepat sasaran',
            'Tembakan tidak tepat sasaran',
            'Gol penalti',
            'Heading',
            'Tembakan tepat sasaran (alternatif)',
            'Assist',
            'Peluang tercipta',
            'Umpan berhasil',
            'Umpan silang berhasil',
            'Dribel',
            'Dribel berhasil',
            'Dribel gagal',
            'Tackle',
            'Pelanggaran',
            'Intersepsi',
            'Dribble Pass',
            'Shots faced',
            'Goals conceded',
            'Clean sheets',
            'Saves',
            'Penalty saves',
            'High claims',
            'Punches',
            'Sweeper actions',
            'Catches',
            'Crosses stopped',
            'Tendangan gawang akurat',
            'Umpan tidak berhasil',
            'Lemparan akurat',
        ], $teamRows[0]);

        $playersByName = collect(array_slice($teamRows, 1))->keyBy(fn ($row) => $row[0]);
        $goalColumn = array_search('Gol', $teamRows[0], true);
        $saveColumn = array_search('Saves', $teamRows[0], true);
        $this->assertNotFalse($goalColumn);
        $this->assertNotFalse($saveColumn);
        $this->assertSame('2', $playersByName['Keeper One'][$goalColumn]);
        $this->assertSame('4', $playersByName['Keeper One'][$saveColumn]);
        $this->assertSame('1', $playersByName['Striker One'][$goalColumn]);
        $this->assertSame('0', $playersByName['Striker One'][$saveColumn]);
        $this->assertCount(count($teamRows[0]), $teamRows[1]);
        $this->assertCount(count($teamRows[0]), $teamRows[2]);
    }

    private function createMatchWithPlayers(): array
    {
        $analyst = User::create([
            'name' => 'Analyst',
            'email' => 'analyst@example.com',
            'password' => 'password',
            'role' => 'Analis',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Analytics FC']);
        $goalkeeper = Player::create([
            'club_id' => $club->id,
            'name' => 'Full Goalkeeper Name',
            'popular_name' => 'Keeper One',
            'position' => 'GK',
            'status' => 'Aktif',
        ]);
        $outfieldPlayer = Player::create([
            'club_id' => $club->id,
            'name' => 'Full Striker Name',
            'popular_name' => 'Striker One',
            'position' => 'ST',
            'status' => 'Aktif',
        ]);
        $match = MatchSession::create([
            'title' => 'Analytics FC',
            'opponent' => 'Opponent FC',
            'match_date' => now()->addDay(),
            'status' => 'Upcoming',
            'created_by' => $analyst->id,
        ]);
        $match->players()->attach([
            $goalkeeper->id => ['position' => 'GK'],
            $outfieldPlayer->id => ['position' => 'ST'],
        ]);

        return [$analyst, $match, $goalkeeper, $outfieldPlayer];
    }
}
