<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerPerformanceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_performance_menu_opens_the_shared_report_for_their_profile_only(): void
    {
        $playerUser = $this->createUser('Own Player', 'Pemain');
        $club = Club::create(['name' => 'Own Club']);
        $ownPlayer = Player::create([
            'club_id' => $club->id,
            'name' => $playerUser->name,
            'status' => 'Aktif',
        ]);
        $match = MatchSession::create([
            'title' => 'Own Club',
            'opponent' => 'Opponent FC',
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'created_by' => $playerUser->id,
        ]);
        $match->players()->attach($ownPlayer->id, ['position' => 'ST']);
        $otherPlayer = Player::create([
            'club_id' => $club->id,
            'name' => 'Other Player',
            'status' => 'Aktif',
        ]);

        $this->actingAs($playerUser)
            ->get(route('performa.index'))
            ->assertRedirect(route('reports.player.show', $ownPlayer));

        $this->get(route('reports.player.show', $ownPlayer))
            ->assertOk()
            ->assertViewIs('reports.player')
            ->assertSee('Own Player')
            ->assertSee('Laporan Per Turnamen')
            ->assertSee('Opponent FC')
            ->assertDontSee('Riwayat Match')
            ->assertSee('aria-label="Buka navigasi"', false)
            ->assertDontSee('aria-label="Navigasi pemain"', false)
            ->assertDontSee('Other Player');

        $this->get(route('reports.player.show', $otherPlayer))->assertForbidden();
        $this->get(route('reports.player.pdf', $otherPlayer))->assertForbidden();
        $this->get(route('reports.player.csv', $otherPlayer))->assertForbidden();
        $this->get(route('reports.index'))->assertRedirect(route('reports.player.show', $ownPlayer));
    }

    public function test_player_cannot_open_team_performance_reports(): void
    {
        $playerUser = $this->createUser('Own Player', 'Pemain');
        $club = Club::create(['name' => 'Own Club']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => $playerUser->name,
            'status' => 'Aktif',
        ]);
        $match = MatchSession::create([
            'title' => 'Own Club',
            'opponent' => 'Opponent FC',
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'created_by' => $playerUser->id,
        ]);
        $match->players()->attach($player->id, ['position' => 'ST']);

        $this->actingAs($playerUser)
            ->get(route('reports.match.show', $match))
            ->assertForbidden();

        $this->get(route('reports.match.pdf', $match))->assertForbidden();
    }

    public function test_performance_player_list_is_paginated_to_twenty_and_preserves_filters(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        $club = Club::create(['name' => 'Academy Club']);

        for ($index = 1; $index <= 21; $index++) {
            Player::create([
                'club_id' => $club->id,
                'name' => "Selected Player {$index}",
                'position' => 'ST',
                'status' => 'Aktif',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('performa.index', ['position' => 'ST']))
            ->assertOk()
            ->assertViewHas('players', fn ($players) => $players->count() === 20
                && $players->total() === 21
                && $players->perPage() === 20)
            ->assertDontSee('Showing')
            ->assertDontSee('Menampilkan')
            ->assertSee('aria-label="Pagination Navigation"', false)
            ->assertSee('Previous')
            ->assertSee('Next')
            ->assertSee('page=2');

        $this->get(route('performa.index', ['position' => 'ST', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('players', fn ($players) => $players->count() === 1
                && $players->currentPage() === 2
                && $players->total() === 21);
    }

    public function test_super_admin_can_select_and_open_any_player_report(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        $club = Club::create(['name' => 'Academy Club']);
        $player = Player::create([
            'club_id' => $club->id,
            'name' => 'Selected Player',
            'jersey_number' => 10,
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('performa.index'))
            ->assertOk()
            ->assertViewIs('Performa.index')
            ->assertSee('Selected Player')
            ->assertSee('#10')
            ->assertSee('space-y-3 p-4 xl:hidden', false)
            ->assertSee('hidden min-w-0 overflow-x-auto xl:block', false)
            ->assertSee('bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-600', false)
            ->assertSee('TIM')
            ->assertSee(route('reports.player.show', $player->id), false)
            ->assertDontSee(route('reports.player.pdf', $player->id), false)
            ->assertDontSee(route('reports.player.csv', $player->id), false)
            ->assertSee('border-b-2 px-4 py-4 text-sm font-bold', false)
            ->assertSee('min-w-0 overflow-hidden rounded-[20px]', false)
            ->assertSee('id="performance-filters"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('togglePerformanceFilters()', false);

        $this->get(route('performa.index', ['position' => 'ST']))
            ->assertOk()
            ->assertSee('aria-expanded="true"', false)
            ->assertDontSee('id="performance-filters" class="hidden', false);

        $this->followingRedirects()
            ->get(route('performa.show', $player))
            ->assertOk()
            ->assertViewIs('reports.player')
            ->assertSee('Selected Player');
    }

    public function test_performance_team_tab_links_to_match_performance_detail(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        Club::create(['name' => 'Academy FC']);
        Club::create(['name' => 'Rival FC']);
        $match = MatchSession::create([
            'title' => 'Academy FC',
            'opponent' => 'Rival FC',
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);
        MatchSession::create([
            'title' => 'Rival FC',
            'opponent' => 'Other FC',
            'match_date' => now()->subDays(2),
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('performa.index', ['tab' => 'team']))
            ->assertOk()
            ->assertViewIs('Performa.index')
            ->assertSee('Performa Tim')
            ->assertSee('Ekspor Performa Turnamen')
            ->assertSee('PDF')
            ->assertSee('Excel')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Academy FC')
            ->assertSee('Rival FC')
            ->assertSee('id="performance-team-filter"', false)
            ->assertSee('data-team-option', false)
            ->assertSee('bg-white py-1 text-slate-700 shadow-xl', false)
            ->assertSee('Cari pertandingan / lawan')
            ->assertSee('space-y-3 p-4 xl:hidden', false)
            ->assertSee('hidden min-w-0 overflow-x-auto xl:block', false)
            ->assertSee('title="Lihat Performa Pertandingan"', false)
            ->assertDontSee('Lihat Performa</a>')
            ->assertSee(route('reports.match.detail', $match), false)
            ->assertViewHas('matches', fn ($matches) => $matches->total() === 2);

        $this->get(route('performa.index', ['tab' => 'team', 'team' => 'Academy FC']))
            ->assertOk()
            ->assertSee('Academy FC')
            ->assertDontSee('Other FC')
            ->assertViewHas('matches', fn ($matches) => $matches->total() === 1);
    }

    public function test_export_match_list_shows_match_details_and_filters_by_registered_team(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        Club::create(['name' => 'Academy FC']);
        Club::create(['name' => 'Rival FC']);
        $friendly = MatchType::create(['type' => 'friendly']);
        $match = MatchSession::create([
            'title' => 'Academy FC',
            'opponent' => 'Visitor FC',
            'match_type_id' => $friendly->id,
            'match_date' => now()->subDay(),
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);
        MatchSession::create([
            'title' => 'Rival FC',
            'opponent' => 'Other FC',
            'match_date' => now()->subDays(2),
            'status' => 'Selesai',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index', ['tab' => 'match']))
            ->assertOk()
            ->assertSee('Visitor FC')
            ->assertSee('Friendly')
            ->assertSee('space-y-3 p-4 xl:hidden', false)
            ->assertSee('hidden overflow-x-auto xl:block', false)
            ->assertSee('id="report-match-team"', false)
            ->assertSee('data-team-option', false)
            ->assertSee('bg-white py-1 text-slate-700 shadow-xl', false)
            ->assertSee(route('reports.match.pdf', $match->id), false)
            ->assertSee(route('reports.match.csv', $match->id), false)
            ->assertViewHas('matches', fn ($matches) => $matches->total() === 2);

        $this->get(route('reports.index', ['tab' => 'match', 'team' => 'Academy FC']))
            ->assertOk()
            ->assertSee('Visitor FC')
            ->assertDontSee('Other FC')
            ->assertViewHas('matches', fn ($matches) => $matches->total() === 1);
    }

    public function test_export_player_and_match_pages_use_compact_single_row_pagination(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        $club = Club::create(['name' => 'Academy FC']);

        for ($index = 1; $index <= 11; $index++) {
            Player::create([
                'club_id' => $club->id,
                'name' => "Player {$index}",
                'status' => 'Aktif',
            ]);
            MatchSession::create([
                'title' => $club->name,
                'opponent' => "Opponent {$index}",
                'match_date' => now()->subDays($index),
                'status' => 'Selesai',
                'created_by' => $admin->id,
            ]);
        }

        $playerResponse = $this->actingAs($admin)
            ->get(route('reports.index', ['tab' => 'player']))
            ->assertOk()
            ->assertSee('players_page=2')
            ->assertSee('space-y-3 p-4 xl:hidden', false)
            ->assertSee('hidden overflow-x-auto xl:block', false)
            ->assertSee('aria-label="Pagination Navigation"', false)
            ->assertDontSee('Showing')
            ->assertDontSee('Menampilkan');
        $this->assertSame(1, substr_count($playerResponse->getContent(), 'aria-label="Pagination Navigation"'));

        $matchResponse = $this->get(route('reports.index', ['tab' => 'match']))
            ->assertOk()
            ->assertSee('matches_page=2')
            ->assertSee('space-y-3 p-4 xl:hidden', false)
            ->assertSee('hidden overflow-x-auto xl:block', false)
            ->assertSee('aria-label="Pagination Navigation"', false)
            ->assertDontSee('Showing')
            ->assertDontSee('Menampilkan');
        $this->assertSame(1, substr_count($matchResponse->getContent(), 'aria-label="Pagination Navigation"'));
    }

    public function test_export_player_filters_match_the_collapsible_performance_filters(): void
    {
        $admin = $this->createUser('Admin FFA', 'Super Admin');
        $club = Club::create(['name' => 'Academy Club']);
        Player::create([
            'club_id' => $club->id,
            'name' => 'Filtered Player',
            'position' => 'ST',
            'jersey_number' => 10,
            'status' => 'Aktif',
        ]);
        Player::create([
            'club_id' => $club->id,
            'name' => 'Other Player',
            'position' => 'ST',
            'jersey_number' => 9,
            'status' => 'Aktif',
        ]);

        $initialResponse = $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertViewIs('reports.index')
            ->assertSee('id="report-filters"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('toggleReportFilters()', false)
            ->assertDontSee('href="' . route('reports.player.show', Player::where('name', 'Filtered Player')->first()) . '"', false)
            ->assertSee(route('reports.player.pdf', Player::where('name', 'Filtered Player')->first()), false)
            ->assertSee(route('reports.player.csv', Player::where('name', 'Filtered Player')->first()), false)
            ->assertSee('bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-600', false)
            ->assertSee('name="jersey" value="" placeholder="Contoh: 10" min="0" step="1"', false);

        $this->assertSame(1, substr_count($initialResponse->getContent(), 'name="name"'));

        $this->get(route('reports.index', [
            'position' => 'ST',
            'jersey' => 10,
            'club' => $club->name,
        ]))
            ->assertOk()
            ->assertSee('Filtered Player')
            ->assertDontSee('Other Player')
            ->assertSee('aria-expanded="true"', false)
            ->assertDontSee('id="report-filters" class="hidden', false);
    }

    private function createUser(string $name, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
            'password' => 'password',
            'role' => $role,
            'status' => 'Aktif',
        ]);
    }
}
