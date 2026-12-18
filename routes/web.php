<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Auth\ForgotPasswordController;

// Rute Publik (Hanya untuk proses Login/Logout)
Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

// Rute Terlindungi (Wajib Login)
Route::middleware('auth')->group(function () {

    // Dashboard & Profil
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/match-types', [MatchTypeController::class, 'index'])->name('match-types.index');
    Route::post('/match-types', [MatchTypeController::class, 'store'])->name('match-types.store');
    Route::delete('/match-types/{matchType}', [MatchTypeController::class, 'destroy'])->name('match-types.destroy');

    // Fitur switch role untuk Super Admin dan Admin.
    Route::post('/switch-role', function (Request $request) {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['Super Admin', 'Admin'], true), 403);

        $allowedRoles = $user->role === 'Super Admin'
            ? ['Super Admin', 'Pelatih', 'Analis', 'Pemain']
            : ['Admin', 'Pelatih', 'Analis', 'Pemain'];
        $request->validate([
            'active_role' => 'required|string|in:' . implode(',', $allowedRoles),
        ]);

        session(['active_role' => $request->active_role]);

        return back();
    })->name('switch.role');

    // Modul Live Analytics & Line-up
    Route::get('/matches/{match}/lineup', [MatchController::class, 'lineup'])->name('matches.lineup');
    Route::match(['post', 'put'], '/matches/{match}/lineup', [MatchController::class, 'updateLineup'])->name('matches.updateLineup');
    Route::match(['post', 'put'], '/matches/{match}/lineup-update', [MatchController::class, 'updateLineup'])->name('matches.lineup.update');

    Route::get('/matches/{match}/live', [MatchController::class, 'live'])->name('matches.live');
    Route::get('/matches/{match}/live-clock', [MatchController::class, 'liveClockState'])->name('matches.clock');
    Route::post('/matches/{match}/live-clock', [MatchController::class, 'toggleLiveClock'])->name('matches.clock.toggle');
    Route::post('/matches/{match}/statistics', [MatchController::class, 'storeStatistic'])->name('matches.storeStatistic');
    Route::post('/matches/{match}/lock', [MatchController::class, 'lockMatch'])->name('matches.lock');
    Route::post('/matches/{match}/unlock', [MatchController::class, 'unlockMatch'])->name('matches.unlock');
    Route::post('/matches/{match}/vectors', [MatchController::class, 'storeVector'])->name('matches.storeVector');
    Route::patch('/matches/{match}/vectors/{vectorId}', [MatchController::class, 'updateVector'])->name('matches.updateVector');
    Route::delete('/matches/{match}/vectors/{vectorId}', [MatchController::class, 'destroyVector'])->name('matches.deleteVector');
    Route::post('/matches/{match}/vectors/{vectorId}/restore', [MatchController::class, 'restoreVector'])->name('matches.restoreVector');
    Route::get('/matches/{match}/vector', [MatchController::class, 'vector'])->name('matches.vector');
    Route::post('/matches/{match}/vector/lock', [MatchController::class, 'lockVector'])->name('matches.vector.lock');
    Route::post('/matches/{match}/vector/unlock', [MatchController::class, 'unlockVector'])->name('matches.vector.unlock');
    Route::get('/matches/{match}/player-stats/{player}', [MatchController::class, 'getPlayerStats'])->name('matches.getPlayerStats');

   // Modul Export Laporan
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index'); 
    Route::get('/reports/matches/{match}', [ReportController::class, 'showMatchReport'])->name('reports.match.show');
    Route::get('/reports/matches/{match}/detail', [ReportController::class, 'showMatchReport'])->name('reports.match.detail');
    Route::get('/reports/matches/{match}/pdf', [ReportController::class, 'exportMatchPdf'])->name('reports.match.pdf');
    Route::get('/reports/matches/{match}/csv', [ReportController::class, 'exportMatchCsv'])->name('reports.match.csv');
    Route::get('/reports/teams/tournaments/{matchType}/pdf', [ReportController::class, 'exportTeamTournamentPdf'])
        ->whereNumber('matchType')
        ->name('reports.team.tournament.pdf');
    Route::get('/reports/teams/tournaments/{matchType}/excel', [ReportController::class, 'exportTeamTournamentExcel'])
        ->whereNumber('matchType')
        ->name('reports.team.tournament.excel');

    Route::get('/reports/players/{player}', [ReportController::class, 'showPlayerReport'])->name('reports.player.show');
    
    // Rute PDF Profil Umum Pemain (Ditambahkan di sini agar tidak error)
    Route::get('/reports/players/{player}/pdf', [ReportController::class, 'exportPlayerProfilePdf'])->name('reports.player.pdf');
    Route::get('/reports/players/{player}/csv', [ReportController::class, 'exportPlayerProfileCsv'])->name('reports.player.csv');
    
    Route::get('/reports/players/{player}/matches/{match}', [ReportController::class, 'showPlayerMatchReport'])
        ->name('reports.player.match.show');
    Route::get('/reports/players/{player}/matches/{matchId}/pdf', [ReportController::class, 'exportPlayerMatchPdf'])->name('reports.player.match.pdf');
    Route::get('/reports/players/{player}/matches/{matchId}/csv', [ReportController::class, 'exportPlayerMatchCsv'])->name('reports.player.match.csv');
    Route::get('/reports/players/{player}/tournaments/{matchType}/pdf', [ReportController::class, 'exportPlayerTournamentPdf'])
        ->whereNumber('matchType')
        ->name('reports.player.tournament.pdf');
    

    // Modul Performa (daftar pemain saja, detail dialihkan ke Export Laporan)
    Route::get('/performa', [PlayerController::class, 'performance'])->name('performa.index');
    Route::get('/performa/{player}', function ($player) {
        return redirect()->route('reports.player.show', $player);
    })->name('performa.show');

    // Modul CRUD Master & Transaksi
    // Rute kustom untuk bulk-destroy harus diletakkan SEBELUM resource route 'users' 
    // agar Laravel tidak menganggap kata 'bulk-destroy' sebagai parameter ID ({user}).
    Route::post('users/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::post('players/import', [PlayerController::class, 'import'])->name('players.import');
    
    Route::resource('users', UserController::class);
    Route::resource('players', PlayerController::class);
    Route::resource('clubs', ClubController::class);
    Route::resource('matches', MatchController::class);
});