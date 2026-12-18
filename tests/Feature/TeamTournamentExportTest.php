<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Player;
use App\Models\Statistic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TeamTournamentExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_performance_can_export_tournament_matches_and_player_totals(): void
    {
        $admin = User::create([
            'name' => 'Admin FFA',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Academy FC']);
        $tournament = MatchType::create([
            'type' => 'tournament',
            'tournament_name' => 'Piala Nusantara U-17',
        ]);
        $friendly = MatchType::create(['type' => 'friendly']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Test Striker',
            'popular_name' => 'Striker',
            'jersey_number' => 9,
            'position' => 'ST',
            'status' => 'Aktif',
        ]);
        $match = MatchSession::create([
            'title' => $club->name,
            'opponent' => 'Rival FC',
            'venue' => 'Main Stadium',
            'match_type_id' => $tournament->id,
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'home_score' => 2,
            'away_score' => 1,
            'created_by' => $admin->id,
        ]);
        $match->players()->attach($player->id, ['position' => 'ST']);
        Statistic::create([
            'match_id' => $match->id,
            'player_id' => $player->id,
            'analyst_id' => $admin->id,
            'goal' => 2,
            'assist' => 1,
            'heading' => 1,
            'successful_passes' => 5,
        ]);
        MatchSession::create([
            'title' => $club->name,
            'opponent' => 'Friendly Opponent',
            'match_type_id' => $friendly->id,
            'match_date' => now()->subDays(2),
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('performa.index', [
                'tab' => 'team',
                'team' => $club->name,
                'tournament_id' => $tournament->id,
            ]))
            ->assertOk()
            ->assertSee('Ekspor Performa Turnamen')
            ->assertSee($tournament->tournament_name)
            ->assertSee('aria-disabled="false"', false)
            ->assertSee(route('reports.team.tournament.pdf', [
                'matchType' => $tournament->id,
                'team' => $club->name,
            ]), false)
            ->assertSee(route('reports.team.tournament.excel', [
                'matchType' => $tournament->id,
                'team' => $club->name,
            ]), false)
            ->assertViewHas('matches', fn ($matches) => $matches->total() === 1);

        $pdfContent = $this->get(route('reports.team.tournament.pdf', [
            'matchType' => $tournament->id,
            'team' => $club->name,
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->getContent();
        $this->assertStringStartsWith('%PDF', $pdfContent);

        $excelContent = $this->get(route('reports.team.tournament.excel', [
            'matchType' => $tournament->id,
            'team' => $club->name,
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->streamedContent();

        $this->assertStringStartsWith('PK', $excelContent);
        $temporaryFile = tempnam(sys_get_temp_dir(), 'team-tournament-export-');
        try {
            file_put_contents($temporaryFile, $excelContent);
            $spreadsheet = IOFactory::load($temporaryFile);
            $this->assertSame('Piala Nusantara U-17', $spreadsheet->getSheetByName('Pertandingan')->getCell('B2')->getValue());
            $this->assertSame('Striker', $spreadsheet->getSheetByName('Performa Pemain')->getCell('B2')->getValue());
            $this->assertSame(2, $spreadsheet->getSheetByName('Performa Pemain')->getCell('E2')->getValue());
        } finally {
            unlink($temporaryFile);
        }
    }
}
