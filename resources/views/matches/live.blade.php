@extends('layouts.app')
@section('title', 'Live Analytics - FFA Analytics')
@section('header', 'Match Statistics Input')
@section('subheader', $match->title . ' vs ' . $match->opponent . ' - ' . \Carbon\Carbon::parse($match->match_date)->format('M d, Y'))
@section('content')

<!-- Tambahkan CDN Lucide Icons jika belum ada di layouts/app.blade.php -->
<script src="https://unpkg.com/lucide@latest"></script>

@php
    // ===== Helper tampilan (tidak mengubah logika / ID / fungsi JS) =====
    $liveAnalyticsLocked = (bool) $match->live_analytics_locked;
    $canControlLiveClock = session('active_role', auth()->user()->role) === 'Analis';
    $kickoffAt = $match->match_date->copy()->timezone('Asia/Jakarta')->toIso8601String();
    $jersey = fn($p, $d = '00') => $p->jersey_number ?? $p->no_punggung ?? $p->number ?? $d;
    $formation = $match->formation ?: '4-3-3';
    $formationLayouts = [
        '4-3-3' => [
            ['slots' => 3, 'positions' => ['LW', 'ST', 'RW']],
            ['slots' => 3, 'positions' => ['AM', 'CM', 'DM']],
            ['slots' => 4, 'positions' => ['LB', 'CB', 'RB']],
        ],
        '4-4-2' => [
            ['slots' => 2, 'positions' => ['ST']],
            ['slots' => 4, 'positions' => ['LW', 'RW', 'AM', 'CM', 'DM']],
            ['slots' => 4, 'positions' => ['LB', 'CB', 'RB']],
        ],
        '3-5-2' => [
            ['slots' => 2, 'positions' => ['ST']],
            ['slots' => 5, 'positions' => ['LW', 'RW', 'AM', 'CM', 'DM']],
            ['slots' => 3, 'positions' => ['LB', 'CB', 'RB']],
        ],
        '4-2-3-1' => [
            ['slots' => 1, 'positions' => ['ST']],
            ['slots' => 3, 'positions' => ['LW', 'AM', 'RW']],
            ['slots' => 2, 'positions' => ['DM', 'CM']],
            ['slots' => 4, 'positions' => ['LB', 'CB', 'RB']],
        ],
        '3-4-3' => [
            ['slots' => 3, 'positions' => ['LW', 'ST', 'RW']],
            ['slots' => 4, 'positions' => ['AM', 'CM', 'DM', 'LW', 'RW']],
            ['slots' => 3, 'positions' => ['LB', 'CB', 'RB']],
        ],
    ];

    if (!isset($formationLayouts[$formation])) {
        $lineCounts = preg_match('/^\d+(?:-\d+)+$/', $formation)
            ? array_map('intval', explode('-', $formation))
            : [];
        if (count($lineCounts) < 2 || array_sum($lineCounts) !== 10 || min($lineCounts) < 1) {
            $formation = '4-3-3';
            $lineCounts = [4, 3, 3];
        }

        $formationLayouts[$formation] = [];
        $displayLineCounts = array_reverse($lineCounts);
        foreach ($displayLineCounts as $index => $slots) {
            $lastIndex = count($displayLineCounts) - 1;
            if ($index === 0) {
                $positions = ['LW', 'ST', 'RW'];
            } elseif ($index === $lastIndex) {
                $positions = ['LB', 'CB', 'RB'];
            } elseif (count($displayLineCounts) === 4 && $index === 1) {
                $positions = ['LW', 'AM', 'RW'];
            } elseif (count($displayLineCounts) === 4 && $index === 2) {
                $positions = ['DM', 'CM'];
            } else {
                $positions = ['LW', 'RW', 'AM', 'CM', 'DM'];
            }

            $formationLayouts[$formation][] = ['slots' => $slots, 'positions' => $positions];
        }
    }

    $pitchPlayer = function ($p, $default = '00') use ($jersey) {
        $pos = $p->pivot->position === 'Cadangan' ? ($p->position ?? 'Cadangan') : ($p->pivot->position ?? '');
        $displayName = $p->popular_name ?: $p->name;
        $name = e($displayName);
        $num = e($jersey($p, $default));
        return '<div class="flex flex-col items-center cursor-pointer pitch-player group" role="button" tabindex="0" aria-label="Pilih ' . e($displayName) . '" data-id="' . $p->id . '" data-name="' . e($displayName) . '" data-number="' . $num . '" data-position="' . e($pos) . '">'
            . '<span class="text-xs font-medium text-white mb-1.5 truncate max-w-[110px] text-center">' . $name . '</span>'
            . '<div class="pitch-circle w-10 h-10 rounded-full bg-slate-800 border-2 border-white/80 text-white flex items-center justify-center text-xs font-bold transition-colors shadow-sm">' . $num . '</div>'
            . '</div>';
    };

    $formationRows = array_map(
        fn($line) => ['slots' => $line['slots'], 'positions' => $line['positions'], 'players' => collect()],
        $formationLayouts[$formation]
    );
    $remainingPlayers = $startingEleven
        ->reject(fn($player) => ($player->pivot->position ?? '') === 'GK')
        ->values();
    $keepers = $startingEleven
        ->filter(fn($player) => ($player->pivot->position ?? '') === 'GK')
        ->values();

    foreach ($formationRows as $index => $line) {
        foreach ($line['positions'] as $position) {
            $availableSlots = $line['slots'] - $formationRows[$index]['players']->count();
            if ($availableSlots <= 0) {
                break;
            }

            $matchingPlayers = $remainingPlayers
                ->filter(fn($player) => ($player->pivot->position ?? '') === $position)
                ->take($availableSlots);

            foreach ($matchingPlayers as $player) {
                $formationRows[$index]['players']->push($player);
                $remainingPlayers = $remainingPlayers
                    ->reject(fn($remainingPlayer) => $remainingPlayer->id === $player->id)
                    ->values();
            }
        }
    }

    foreach ($formationRows as $index => $line) {
        $availableSlots = $line['slots'] - $formationRows[$index]['players']->count();
        foreach ($remainingPlayers->take($availableSlots) as $player) {
            $formationRows[$index]['players']->push($player);
            $remainingPlayers = $remainingPlayers
                ->reject(fn($remainingPlayer) => $remainingPlayer->id === $player->id)
                ->values();
        }
    }

    if ($remainingPlayers->isNotEmpty()) {
        $lastLineIndex = count($formationRows) - 1;
        $formationRows[$lastLineIndex]['players'] = $formationRows[$lastLineIndex]['players']
            ->concat($remainingPlayers)
            ->values();
    }

    $statRow = function ($key, $label, $shortcut = null) use ($liveAnalyticsLocked) {
        $shortcut = $shortcut ?? $key;
        $disabled = $liveAnalyticsLocked ? 'disabled aria-disabled="true"' : '';
        $disabledClass = $liveAnalyticsLocked ? 'opacity-40 cursor-not-allowed' : '';
        return '<div data-stat-key="' . e($key) . '" data-stat-label="' . e($label) . '" class="grid min-h-[52px] w-full min-w-0 grid-cols-[36px_minmax(0,1fr)] items-center gap-1.5 xl:min-h-9">'
            . '<div class="flex h-11 w-9 shrink-0 items-center justify-center rounded-md border border-blue-100 bg-blue-50 text-lg font-semibold text-blue-700 xl:h-8">' . $shortcut . '</div>'
            . '<div class="flex min-h-12 min-w-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1 shadow-sm xl:min-h-9 xl:py-0">'
            . '<span class="min-w-0 flex-1 text-xs font-medium leading-4 text-slate-700">' . $label . '</span>'
            . '<div class="flex shrink-0 items-center gap-1">'
            . '<button ' . $disabled . ' class="flex h-9 w-6 shrink-0 items-center justify-center rounded-md bg-blue-600 text-lg font-semibold text-white transition-colors hover:bg-blue-700 ' . $disabledClass . '" onclick="executeStatUpdate(activePlayerId, \'' . $key . '\', \'decrement\', false)">-</button>'
            . '<span class="flex h-9 w-8 shrink-0 items-center justify-center rounded-md border border-slate-200 bg-slate-50 text-center text-base font-semibold" id="val-' . $key . '">0</span>'
            . '<button ' . $disabled . ' class="flex h-9 w-6 shrink-0 items-center justify-center rounded-md bg-blue-600 text-lg font-semibold text-white transition-colors hover:bg-blue-700 ' . $disabledClass . '" onclick="executeStatUpdate(activePlayerId, \'' . $key . '\', \'increment\', false)">+</button>'
            . '</div></div></div>';
    };
@endphp

<style>
    .pitch-player.is-selected .pitch-circle { background-color: #3b82f6; border-color: #dbeafe; color: #fff; }
    .pitch-player:hover .pitch-circle { background-color: #475569; }
    .pitch-player.is-selected:hover .pitch-circle { background-color: #3b82f6; }

    @media (min-width: 1280px) {
        #stats-panel {
            gap: 12px;
            overflow-y: auto;
        }

        #field-stats,
        #goalkeeper-stats {
            gap: 12px;
        }

        #field-stats > div:not(.grid) > div:last-child,
        #field-stats > div.grid > div > div:last-child,
        #goalkeeper-stats > div > div:last-child {
            gap: 8px;
            padding: 10px;
        }

        #field-stats > div:not(.grid) > div:first-child,
        #field-stats > div.grid > div > div:first-child,
        #goalkeeper-stats > div > div:first-child {
            padding-top: 9px;
            padding-bottom: 9px;
        }

        [data-stat-key] {
            min-height: 42px;
            gap: 8px;
        }

        [data-stat-key] > div:first-child {
            width: 34px;
            height: 34px;
            font-size: 15px;
        }

        [data-stat-key] > div:nth-child(2) {
            min-height: 40px;
            gap: 8px;
            padding: 5px 8px;
        }

        [data-stat-key] > div:nth-child(2) > span {
            font-size: 11px;
            line-height: 1.35;
        }

        [data-stat-key] > div:nth-child(2) > div {
            gap: 4px;
        }

        [data-stat-key] button,
        [data-stat-key] span[id^="val-"] {
            height: 30px;
        }

        [data-stat-key] button {
            width: 27px;
        }

        [data-stat-key] span[id^="val-"] {
            width: 32px;
            font-size: 13px;
        }

        #goalkeeper-stats > div:first-child {
            grid-column: 1 / -1;
        }

        #goalkeeper-stats > div:first-child > div:last-child {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding: 12px;
        }
    }
</style>

<div class="flex w-full flex-col items-stretch gap-5 xl:gap-4 xl:h-[calc(100vh-150px)] xl:min-h-0 xl:flex-row">

    <!-- KOLOM KIRI: Cadangan + Roster + Kembali -->
    <div class="flex min-h-0 w-full shrink-0 flex-col gap-4 xl:w-[240px]">
        <div class="flex min-h-[300px] flex-1 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:min-h-0">
            <div class="flex shrink-0 items-center justify-between border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-4 py-4 text-white">
                <div class="flex items-center gap-2 text-lg font-semibold">
                    <i data-lucide="users" class="h-5 w-5 text-blue-100"></i>
                    <span>Cadangan</span>
                </div>
                <span class="rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold text-white">{{ $bench->count() }}</span>
            </div>
            <div class="flex-1 overflow-y-auto bg-white" id="bench-container" ondragover="allowDrop(event)" ondrop="drop(event)">
                @foreach($bench as $player)
                <div class="bench-player flex cursor-grab items-center gap-3 border-b border-slate-100 px-4 py-2.5 transition-colors hover:bg-blue-50" draggable="true" ondragstart="drag(event)" id="player-{{ $player->id }}" data-id="{{ $player->id }}" data-name="{{ $player->popular_name ?: $player->name }}" data-number="{{ $jersey($player) }}" data-position="{{ $player->position ?? $player->pivot->position }}">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#183262] text-xs font-semibold text-white">{{ $jersey($player) }}</div>
                    <span class="truncate text-sm font-medium text-slate-700">{{ $player->popular_name ?: $player->name }}</span>
                </div>
                @endforeach
            </div>
        </div>

        <div id="live-match-clock" data-kickoff-at="{{ $kickoffAt }}" data-state-url="{{ route('matches.clock', $match) }}" data-toggle-url="{{ route('matches.clock.toggle', $match) }}" class="shrink-0 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <p id="live-match-clock-label" class="whitespace-nowrap text-[9px] font-bold uppercase tracking-[0.08em] text-slate-400">Waktu WIB</p>
            <div class="mt-1 flex min-w-0 items-center justify-between gap-2">
                <time id="live-match-clock-value" class="shrink-0 whitespace-nowrap font-mono text-lg font-black tabular-nums text-[#183262]" aria-live="off">--:--:--</time>
                @if ($canControlLiveClock)
                    <div id="live-clock-toggle-container" class="{{ in_array($clockState['period'], ['first_half', 'halftime', 'second_half'], true) ? 'inline-flex' : 'hidden' }}">
                    <button id="live-clock-toggle" type="button" onclick="toggleLiveClockFromAnalytics()" disabled class="inline-flex min-h-9 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#4062D6] px-2.5 text-[9px] font-extrabold tracking-wide text-white shadow-sm transition hover:bg-[#3251b5] focus:outline-none focus:ring-2 focus:ring-[#4062D6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50" title="Selesaikan babak 1, mulai babak 2, atau selesaikan pertandingan.">
                        <i id="live-clock-action-icon" data-lucide="flag" class="h-3.5 w-3.5"></i>
                        <span id="live-clock-toggle-label">SELESAIKAN BABAK 1</span>
                    </button>
                    </div>
                @endif
            </div>
            <p id="live-match-clock-caption" class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] font-medium leading-4 text-slate-500">
                <span id="live-match-clock-caption-text">Jam Indonesia Barat</span>
            </p>
            <p id="live-clock-control-error" role="alert" class="mt-2 hidden text-xs font-medium text-rose-700"></p>
        </div>
        @include('matches.live-period-modals')

        <div class="shrink-0 rounded-xl border border-blue-100 bg-blue-50 p-4 shadow-sm">
            <div class="mb-2 flex items-center gap-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                <span>Susunan Pemain</span>
            </div>
            <div class="flex items-center gap-2 text-base font-semibold text-[#183262]">
                <i data-lucide="layout-grid" class="h-4 w-4 text-blue-600"></i>
                <span>Formasi {{ $formation }}</span>
            </div>
        </div>

        <a href="{{ route('matches.index') }}" class="mt-auto flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#183262] py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-blue-900">
            <i data-lucide="arrow-left" class="h-5 w-5"></i>
            <span>Kembali</span>
        </a>
    </div>

    <!-- KOLOM TENGAH: Lapangan, toggle & Histori Input -->
    <div class="flex min-h-0 w-full min-w-0 flex-1 flex-col gap-4">
        <!-- Lapangan -->
        <div class="relative flex min-h-[520px] flex-[2.6] flex-col items-center justify-center overflow-hidden rounded-xl border border-emerald-900/20 bg-[#164a27] p-4 shadow-sm xl:min-h-0" id="pitch-container" ondragover="allowDrop(event)" ondrop="dropToPitch(event)">
            <div class="absolute inset-0 border-[2px] border-white/25 m-9 pointer-events-none"></div>
            <div class="absolute top-9 left-1/2 -translate-x-1/2 w-[60%] h-[15%] border-[2px] border-white/25 pointer-events-none"></div>
            <div class="absolute bottom-9 left-1/2 -translate-x-1/2 w-[60%] h-[15%] border-[2px] border-white/25 pointer-events-none"></div>
            <div class="absolute top-1/2 left-9 right-9 h-[2px] bg-white/25 -translate-y-1/2 pointer-events-none"></div>
            <div class="absolute top-1/2 left-1/2 w-[22%] aspect-square border-[2px] border-white/25 rounded-full -translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
            <div class="absolute top-1/2 left-1/2 w-1.5 h-1.5 bg-white/30 rounded-full -translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>

            <div class="relative z-10 flex h-full w-full flex-col justify-between py-6" id="pitch-players">
                @foreach($formationRows as $lineIndex => $line)
                <div class="flex justify-around items-start px-4 sm:px-10" data-formation-line="{{ $lineIndex }}" data-formation-slots="{{ $line['slots'] }}">
                    @foreach($line['players'] as $player) {!! $pitchPlayer($player) !!} @endforeach
                </div>
                @endforeach
                <div class="flex justify-center">
                    @foreach($keepers as $gk) {!! $pitchPlayer($gk, '01') !!} @endforeach
                </div>
            </div>

            <div class="pointer-events-none absolute bottom-8 right-8 z-20 hidden rounded-lg border border-white/10 bg-slate-900/80 px-3 py-2 sm:block">
                <div class="mb-1 flex items-center gap-1.5">
                    <div class="w-1.5 h-1.5 rounded-full bg-emerald-400"></div>
                    <span class="text-[10px] font-medium text-blue-200">Formasi Aktif</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs text-white">
                    <i data-lucide="grid" class="h-3.5 w-3.5 text-blue-200"></i>
                    <span>{{ $formation }}</span>
                </div>
            </div>
        </div>

        <!-- Toggle mode input -->
        <div class="flex shrink-0 items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div>
                <p class="text-sm font-semibold text-slate-700">Mode input cepat</p>
                <p class="mt-0.5 text-xs text-slate-500">Tekan Spasi untuk aktifkan · Backspace untuk membatalkan input terakhir</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span id="input-mode-label" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Off</span>
                <button type="button" aria-label="Aktifkan mode input cepat" aria-pressed="false" class="relative h-7 w-12 shrink-0 cursor-pointer rounded-full bg-slate-300 transition-colors" id="input-toggle" onclick="toggleInputMode()">
                    <span class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow-sm transition-transform" id="input-toggle-dot"></span>
                </button>
            </div>
        </div>

        <!-- Histori Input -->
        <div class="flex min-h-[150px] flex-1 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:min-h-0">
            <div class="flex shrink-0 items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-4 py-2.5 text-base font-semibold text-white">
                <i data-lucide="history" class="h-4 w-4 text-blue-100"></i>
                <span>HISTORI INPUT</span>
            </div>
            <div class="flex-1 overflow-y-auto bg-white p-3 font-mono text-xs text-slate-600" id="history-log"></div>
            <div class="flex shrink-0 items-center gap-1.5 border-t border-slate-100 bg-slate-50 px-4 py-2 text-[11px] text-slate-500">
                <i data-lucide="info" class="h-3.5 w-3.5"></i>
                <span>Gunakan Backspace untuk membatalkan input terakhir.</span>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: Panel Statistik -->
    <div class="flex min-h-0 w-full shrink-0 flex-col gap-4 xl:gap-2 xl:w-[38%]">
        <div class="flex h-[72px] shrink-0 items-center gap-3 rounded-xl bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-5 text-white shadow-sm xl:h-16" id="active-player-name">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-blue-100">
                <i data-lucide="user-round" class="h-4 w-4"></i>
            </span>
            <span class="truncate text-xl font-semibold text-white">Pilih Pemain di Lapangan</span>
        </div>

        <div class="relative min-h-[360px] flex-1 xl:min-h-0">
            <!-- Panel Isi Statistik -->
            <div class="hidden h-full flex-col gap-3 overflow-y-auto pr-1 xl:gap-1" id="stats-panel">
                <div id="field-stats" class="grid grid-cols-1 gap-2 xl:grid-cols-2 xl:gap-1">
                <!-- Shooting -->
                <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
                    <div class="flex shrink-0 items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                        <i data-lucide="target" class="h-4 w-4 text-blue-100"></i>
                        <span>Shooting</span>
                    </div>
                    <div class="grid flex-1 grid-cols-1 gap-1.5 p-2 xl:grid-cols-2 xl:gap-1 xl:p-1">
                        {!! $statRow('1', 'Shots on target') !!}
                        {!! $statRow('3', 'Goal') !!}
                        {!! $statRow('2', 'Shots off target') !!}
                        {!! $statRow('4', 'Penalty Goal') !!}
                    </div>
                </div>

                <!-- Passing -->
                <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
                    <div class="flex shrink-0 items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                        <i data-lucide="git-commit" class="h-4 w-4 text-blue-100"></i>
                        <span>Passing</span>
                    </div>
                    <div class="grid flex-1 grid-cols-1 gap-1.5 p-2 xl:grid-cols-2 xl:gap-1 xl:p-1">
                        {!! $statRow('Q', 'Successful Passes') !!}
                        {!! $statRow('E', 'Assist') !!}
                        {!! $statRow('W', 'Successful Crosses') !!}
                        {!! $statRow('R', 'Chance Created') !!}
                    </div>
                </div>

                <!-- Possession & Defending -->
                <div class="grid grid-cols-1 gap-2 xl:col-span-2 xl:grid-cols-2">
                    <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex shrink-0 items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                            <i data-lucide="activity" class="h-4 w-4 text-blue-100"></i>
                            <span>Possession</span>
                        </div>
                        <div class="grid flex-1 gap-1.5 p-2 xl:gap-1 xl:p-1">
                            {!! $statRow('T', 'Dribble Pass') !!}
                            {!! $statRow('Y', 'Successful Dribble') !!}
                            {!! $statRow('U', 'Unsuccessful Dribble') !!}
                        </div>
                    </div>
                    <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex shrink-0 items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                            <i data-lucide="shield" class="h-4 w-4 text-blue-100"></i>
                            <span>Defending</span>
                        </div>
                        <div class="grid flex-1 gap-1.5 p-2 xl:gap-1 xl:p-1">
                            {!! $statRow('A', 'Tackles') !!}
                            {!! $statRow('S', 'Fouls Committed') !!}
                            {!! $statRow('D', 'Heading') !!}
                            {!! $statRow('F', 'Interceptions') !!}
                        </div>
                    </div>
                </div>
            </div>

            <div id="goalkeeper-stats" class="hidden grid grid-cols-1 gap-2 xl:grid-cols-2">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                        <i data-lucide="shield-check" class="h-4 w-4 text-blue-100"></i>
                        <span>Goalkeeping</span>
                    </div>
                    <div class="grid grid-cols-1 gap-1.5 p-2 xl:gap-1 xl:p-1">
                        {!! $statRow('gk_shots_faced', 'Shots Faced', '1') !!}
                        {!! $statRow('gk_goals_conceded', 'Goals Conceded', '2') !!}
                        {!! $statRow('gk_clean_sheets', 'Clean Sheets', '3') !!}
                        {!! $statRow('gk_saves', 'Saves', '4') !!}
                        {!! $statRow('gk_penalty_saves', 'Penalty Saves', '5') !!}
                        {!! $statRow('gk_high_claims', 'High Claims', '6') !!}
                    </div>
                </div>
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                        <i data-lucide="hand" class="h-4 w-4 text-blue-100"></i>
                        <span>Aerial &amp; Defensive</span>
                    </div>
                    <div class="grid grid-cols-1 gap-1.5 p-2 xl:gap-1 xl:p-1">
                        {!! $statRow('gk_punches', 'Punches', '7') !!}
                        {!! $statRow('gk_sweeper_actions', 'Sweeper Actions', '8') !!}
                        {!! $statRow('gk_catches', 'Catches', '9') !!}
                        {!! $statRow('gk_crosses_stopped', 'Crosses Stopped', 'Q') !!}
                    </div>
                </div>
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-blue-900 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-3 py-2 text-sm font-semibold text-white xl:py-1.5">
                        <i data-lucide="send" class="h-4 w-4 text-blue-100"></i>
                        <span>Distribution</span>
                    </div>
                    <div class="grid grid-cols-1 gap-1.5 p-2 xl:gap-1 xl:p-1">
                        {!! $statRow('gk_successful_passes', 'Successful Passes', 'W') !!}
                        {!! $statRow('gk_accurate_goal_kicks', 'Accurate Goal Kicks', 'E') !!}
                        {!! $statRow('gk_unsuccessful_passes', 'Unsuccessful Passes', 'R') !!}
                        {!! $statRow('gk_accurate_throws', 'Accurate Throws', 'T') !!}
                    </div>
                </div>
            </div>
            </div>

            <!-- Placeholder sebelum player dipilih -->
            <div id="stats-placeholder" class="absolute inset-0 flex flex-col items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 text-center text-sm font-medium text-slate-400 shadow-sm">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                    <i data-lucide="mouse-pointer-click" class="h-5 w-5 text-slate-400"></i>
                </span>
                <span>Pilih pemain di lapangan untuk melihat statistik.</span>
            </div>
            @if($liveAnalyticsLocked)
            <div class="absolute inset-0 z-30 flex flex-col items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white/95 px-6 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                    <i data-lucide="lock" class="h-5 w-5"></i>
                </span>
                <p class="text-sm font-semibold text-slate-800">Live Analytics terkunci</p>
                <p class="text-xs text-slate-500">Buka kunci untuk melanjutkan input statistik.</p>
            </div>
            @endif
        </div>

        <!-- Tombol Aksi Bawah -->
        <div class="flex shrink-0 flex-wrap gap-2">
            <div id="stat-save-status" role="status" aria-live="polite" title="{{ $liveAnalyticsLocked ? 'Input statistik sedang terkunci.' : 'Setiap perubahan statistik disimpan otomatis.' }}" class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg border px-3 text-sm font-semibold shadow-sm {{ $liveAnalyticsLocked ? 'border-slate-200 bg-slate-100 text-slate-500' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                <span id="stat-save-status-icon" aria-hidden="true" class="inline-flex h-4 w-4 items-center justify-center font-black">{{ $liveAnalyticsLocked ? '!' : '✓' }}</span>
                <span id="stat-save-status-label">{{ $liveAnalyticsLocked ? 'Input terkunci' : 'Tersimpan otomatis' }}</span>
            </div>
            @if(auth()->user()->role === 'Analis' || session('active_role') === 'Analis')
            <form
                action="{{ route($liveAnalyticsLocked ? 'matches.unlock' : 'matches.lock', $match) }}"
                method="POST"
                class="m-0 flex-1"
                data-confirm-title="{{ $liveAnalyticsLocked ? 'Buka kunci Live Analytics?' : 'Kunci Live Analytics?' }}"
                data-confirm="{{ $liveAnalyticsLocked ? 'Input statistik akan dapat dilanjutkan kembali.' : 'Data statistik tidak dapat diubah sampai kuncinya dibuka.' }}"
                data-confirm-accept="{{ $liveAnalyticsLocked ? 'Buka kunci' : 'Kunci input' }}"
                data-confirm-tone="{{ $liveAnalyticsLocked ? 'primary' : 'danger' }}"
                data-confirm-icon="{{ $liveAnalyticsLocked ? 'unlock' : 'lock' }}"
            >
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border px-3 text-sm font-semibold shadow-sm transition {{ $liveAnalyticsLocked ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                    <i data-lucide="{{ $liveAnalyticsLocked ? 'unlock' : 'lock' }}" class="h-4 w-4"></i>
                    <span>{{ $liveAnalyticsLocked ? 'UNLOCK' : 'LOCK' }}</span>
                </button>
            </form>
            @endif
            <a href="{{ route('reports.match.csv', $match->id) }}" class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-100">
                <i data-lucide="download" class="h-4 w-4"></i>
                <span>Ekspor</span>
            </a>
        </div>
    </div>

</div>

<script>
let activePlayerId = null;
let activePlayerPosition = null;
const liveAnalyticsLocked = @js((bool) $match->live_analytics_locked);
let inputMode = false;
let matchId = {{ $match->id }};
let csrfToken = '{{ csrf_token() }}';
let inputHistory = [];
let pendingStatisticSaves = 0;
let latestStatisticSaveError = null;

function setStatisticSaveStatus(status, detail = '') {
    const container = document.getElementById('stat-save-status');
    const icon = document.getElementById('stat-save-status-icon');
    const label = document.getElementById('stat-save-status-label');
    const states = {
        saving: {
            text: 'Menyimpan...',
            classes: ['border-blue-200', 'bg-blue-50', 'text-blue-700']
        },
        saved: {
            text: 'Tersimpan otomatis',
            classes: ['border-emerald-200', 'bg-emerald-50', 'text-emerald-700']
        },
        error: {
            text: 'Gagal menyimpan',
            classes: ['border-rose-200', 'bg-rose-50', 'text-rose-700']
        }
    };
    const icons = { saving: '', saved: '✓', error: '!' };
    const currentState = states[status];

    container.classList.remove(
        'border-blue-200', 'bg-blue-50', 'text-blue-700',
        'border-emerald-200', 'bg-emerald-50', 'text-emerald-700',
        'border-rose-200', 'bg-rose-50', 'text-rose-700'
    );
    container.classList.add(...currentState.classes);
    container.title = detail || currentState.text;
    label.textContent = currentState.text;
    icon.textContent = icons[status];
    icon.className = status === 'saving'
        ? 'h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent'
        : 'inline-flex h-4 w-4 items-center justify-center font-black';
}

function toggleInputMode() {
    inputMode = !inputMode;
    const dot = document.getElementById('input-toggle-dot');
    const toggle = document.getElementById('input-toggle');
    const label = document.getElementById('input-mode-label');
    toggle.setAttribute('aria-pressed', String(inputMode));
    if(inputMode) {
        toggle.classList.remove('bg-slate-300');
        toggle.classList.add('bg-blue-600');
        toggle.setAttribute('aria-label', 'Matikan mode input cepat');
        label.textContent = 'On';
        label.classList.replace('text-slate-500', 'text-blue-700');
        dot.classList.add('translate-x-5');
    } else {
        toggle.classList.remove('bg-blue-600');
        toggle.classList.add('bg-slate-300');
        toggle.setAttribute('aria-label', 'Aktifkan mode input cepat');
        label.textContent = 'Off';
        label.classList.replace('text-blue-700', 'text-slate-500');
        dot.classList.remove('translate-x-5');
    }
}

let playerStatsRefreshInFlight = false;
let statisticSaveRevision = 0;

function refreshActivePlayerStats() {
    const playerId = activePlayerId;
    if (!playerId || playerStatsRefreshInFlight || pendingStatisticSaves > 0) return;

    const revision = statisticSaveRevision;
    playerStatsRefreshInFlight = true;
    fetch(`/matches/${matchId}/player-stats/${playerId}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store'
    })
    .then(res => {
        if (!res.ok) throw new Error(`Failed to load player statistics (${res.status})`);
        return res.json();
    })
    .then(data => {
        if (
            String(activePlayerId) !== String(playerId)
            || pendingStatisticSaves > 0
            || revision !== statisticSaveRevision
        ) return;
        if (data.success) {
            for (const [key, value] of Object.entries(data.stats)) {
                const el = document.getElementById(`val-${key}`);
                if (el) el.innerText = value;
            }
        }
    })
    .catch(error => console.error(error))
    .finally(() => {
        playerStatsRefreshInFlight = false;
    });
}

function selectPlayer(playerId, playerName, position = '') {
    activePlayerId = playerId;
    activePlayerPosition = position;
    const activeName = document.getElementById('active-player-name');
    const iconWrap = document.createElement('span');
    iconWrap.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-blue-100';
    const icon = document.createElement('i');
    icon.dataset.lucide = 'user-round';
    icon.className = 'h-4 w-4';
    iconWrap.appendChild(icon);
    const name = document.createElement('span');
    name.className = 'truncate text-xl font-semibold text-white';
    name.textContent = playerName;
    activeName.replaceChildren(iconWrap, name);
    document.getElementById('stats-placeholder').classList.add('hidden');
    document.getElementById('stats-panel').classList.remove('hidden');
    const isGoalkeeper = position === 'GK';
    document.getElementById('field-stats').classList.toggle('hidden', isGoalkeeper);
    document.getElementById('goalkeeper-stats').classList.toggle('hidden', !isGoalkeeper);
    if (window.lucide) window.lucide.createIcons();

    document.querySelectorAll('.pitch-player').forEach(el => {
        el.classList.toggle('is-selected', String(el.dataset.id) === String(playerId));
    });

    refreshActivePlayerStats();
}

function executeStatUpdate(playerId, statKey, action, isUndo, historyDetails = null) {
    if(!playerId || liveAnalyticsLocked) return;
    statisticSaveRevision++;
    const historyPlayer = historyDetails ? historyDetails.player : getPlayerDisplayName(playerId);
    const historyStat = historyDetails ? historyDetails.stat : getStatDisplayName(statKey);
    const inputTimestamp = Date.now();
    if (pendingStatisticSaves === 0) latestStatisticSaveError = null;
    pendingStatisticSaves++;
    setStatisticSaveStatus('saving');

    fetch(`/matches/${matchId}/statistics`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({ player_id: playerId, stat_key: statKey, action: action })
    })
    .then(res => {
        if (!res.ok) throw new Error(`Failed to update statistic (${res.status})`);
        return res.json();
    })
    .then(data => {
        if (!data.success) throw new Error(data.error || 'Server tidak mengonfirmasi penyimpanan statistik.');

        if(playerId === activePlayerId) {
            document.getElementById(`val-${statKey}`).innerText = data.current_value;
        }
        if(!isUndo) {
            inputHistory.push({ playerId: playerId, statKey: statKey, action: action, player: historyPlayer, stat: historyStat });
            logHistory(historyPlayer, historyStat, action, inputTimestamp);
        } else {
            logUndoHistory(historyPlayer, historyStat, inputTimestamp);
        }

        pendingStatisticSaves--;
        if (pendingStatisticSaves === 0) {
            setStatisticSaveStatus(latestStatisticSaveError ? 'error' : 'saved', latestStatisticSaveError || '');
        }
    })
    .catch(error => {
        pendingStatisticSaves--;
        latestStatisticSaveError = error.message || 'Terjadi kesalahan saat menyimpan statistik.';
        console.error(error);
        if (pendingStatisticSaves === 0) setStatisticSaveStatus('error', latestStatisticSaveError);
    });
}

function undoLastInput() {
    if(inputHistory.length === 0) return;
    const lastAction = inputHistory.pop();
    const reverseAction = lastAction.action === 'increment' ? 'decrement' : 'increment';
    executeStatUpdate(lastAction.playerId, lastAction.statKey, reverseAction, true, lastAction);
}

function getPlayerDisplayName(playerId) {
    const player = Array.from(document.querySelectorAll('.pitch-player, .bench-player'))
        .find(element => String(element.dataset.id) === String(playerId));
    if (!player) throw new Error(`Player ${playerId} is not available in the match roster.`);

    const jerseyNumber = player.dataset.number;
    return jerseyNumber ? `${player.dataset.name} (#${jerseyNumber})` : player.dataset.name;
}

function getStatDisplayName(statKey) {
    const statRow = Array.from(document.querySelectorAll('[data-stat-key]'))
        .find(element => element.dataset.statKey === String(statKey));
    if (!statRow) throw new Error(`Statistic ${statKey} does not have a display label.`);

    return statRow.dataset.statLabel;
}

function getMatchTimeAt(timestamp) {
    const elapsedSeconds = getMatchElapsedAt(timestamp);
    if (elapsedSeconds < 0) return 'Kick-off belum dimulai';

    const matchSeconds = Math.floor(Math.min(elapsedSeconds, 100 * 60));
    const minutes = String(Math.floor(matchSeconds / 60)).padStart(2, '0');
    const seconds = String(Math.floor(matchSeconds % 60)).padStart(2, '0');

    return `${minutes}:${seconds}`;
}

function logHistory(player, stat, action, timestamp) {
    const historyLog = document.getElementById('history-log');
    const time = liveWibFormatter.format(timestamp);
    const actionText = action === 'increment' ? '+1' : '-1';
    const entry = document.createElement('div');
    entry.className = 'border-b border-slate-200 py-1';
    entry.innerText = `[${time} WIB] [Pertandingan ${getMatchTimeAt(timestamp)}] ${player} | ${stat} ${actionText}`;
    historyLog.prepend(entry);
}

function logUndoHistory(player, stat, timestamp) {
    const historyLog = document.getElementById('history-log');
    const time = liveWibFormatter.format(timestamp);
    const entry = document.createElement('div');
    entry.className = 'border-b border-red-200 py-1 text-red-500 font-bold';
    entry.innerText = `[${time} WIB] [Pertandingan ${getMatchTimeAt(timestamp)}] UNDO · ${player} | ${stat}`;
    historyLog.prepend(entry);
}

document.addEventListener('keydown', (e) => {
    if(e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

    if(e.code === 'Space') {
        e.preventDefault();
        toggleInputMode();
        return;
    }

    if(inputMode) {
        if(e.code === 'Backspace') {
            e.preventDefault();
            undoLastInput();
            return;
        }

        if(activePlayerId) {
            const pressed = e.key.toLowerCase();
            const fieldKeys = {
                '1': '1', '2': '2', '3': '3', '4': '4',
                q: 'Q', w: 'W', e: 'E', r: 'R', t: 'T',
                y: 'Y', u: 'U', a: 'A', s: 'S', d: 'D', f: 'F'
            };
            const goalkeeperKeys = {
                '1': 'gk_shots_faced', '2': 'gk_goals_conceded',
                '3': 'gk_clean_sheets', '4': 'gk_saves',
                '5': 'gk_penalty_saves', '6': 'gk_high_claims',
                '7': 'gk_punches', '8': 'gk_sweeper_actions',
                '9': 'gk_catches', q: 'gk_crosses_stopped',
                w: 'gk_successful_passes', e: 'gk_accurate_goal_kicks',
                r: 'gk_unsuccessful_passes', t: 'gk_accurate_throws'
            };
            const statKey = activePlayerPosition === 'GK' ? goalkeeperKeys[pressed] : fieldKeys[pressed];
            if (statKey) executeStatUpdate(activePlayerId, statKey, 'increment', false);
        }
    }
});

let draggedItem = null;
function drag(e) { draggedItem = e.currentTarget; }
function allowDrop(e) { e.preventDefault(); }
document.getElementById('pitch-players').addEventListener('click', (e) => {
    const player = e.target.closest('.pitch-player');
    if (player) {
        selectPlayer(player.dataset.id, player.dataset.name, player.dataset.position);
    }
});
document.getElementById('pitch-players').addEventListener('keydown', (e) => {
    const player = e.target.closest('.pitch-player');
    if (player && (e.key === 'Enter' || e.key === ' ')) {
        e.preventDefault();
        selectPlayer(player.dataset.id, player.dataset.name, player.dataset.position);
    }
});
function drop(e) {
    e.preventDefault();
    if(e.target.id === 'bench-container' || e.target.closest('#bench-container')) {
        document.getElementById('bench-container').appendChild(draggedItem);
    }
}
function dropToPitch(e) {
    e.preventDefault();
    const targetPlayer = e.target.closest('.pitch-player');
    if (targetPlayer && draggedItem) {
        const cloneDragged = draggedItem.cloneNode(true);
        cloneDragged.className = targetPlayer.className.replace('is-selected', '').trim();
        cloneDragged.removeAttribute('draggable');
        cloneDragged.removeAttribute('ondragstart');
        const pitchName = document.createElement('span');
        pitchName.className = 'mb-1.5 max-w-[110px] truncate text-center text-xs font-medium text-white';
        pitchName.textContent = draggedItem.dataset.name;
        const pitchNumber = document.createElement('div');
        pitchNumber.className = 'pitch-circle flex h-10 w-10 items-center justify-center rounded-full border-2 border-white/80 bg-slate-800 text-xs font-bold text-white shadow-sm transition-colors';
        pitchNumber.textContent = draggedItem.dataset.number;
        cloneDragged.replaceChildren(pitchName, pitchNumber);
        cloneDragged.dataset.position = draggedItem.dataset.position;
        cloneDragged.setAttribute('role', 'button');
        cloneDragged.setAttribute('tabindex', '0');
        cloneDragged.setAttribute('aria-label', `Pilih ${draggedItem.dataset.name}`);

        const originalBench = document.createElement('div');
        originalBench.className = 'bench-player flex cursor-grab items-center gap-3 border-b border-slate-100 px-4 py-2.5 transition-colors hover:bg-slate-50';
        originalBench.draggable = true;
        originalBench.ondragstart = drag;
        originalBench.dataset.id = targetPlayer.dataset.id;
        originalBench.dataset.name = targetPlayer.querySelector('span').textContent;
        originalBench.dataset.number = targetPlayer.querySelector('.pitch-circle').textContent;
        originalBench.dataset.position = targetPlayer.dataset.position;
        const benchNumber = document.createElement('div');
        benchNumber.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#183262] text-xs font-semibold text-white';
        benchNumber.textContent = originalBench.dataset.number;
        const benchName = document.createElement('span');
        benchName.className = 'truncate text-sm font-medium text-slate-700';
        benchName.textContent = originalBench.dataset.name;
        originalBench.replaceChildren(benchNumber, benchName);
        document.getElementById('bench-container').appendChild(originalBench);

        targetPlayer.replaceWith(cloneDragged);
        draggedItem.remove();
        draggedItem = null;
    }
}

// Inisialisasi Lucide Icons
document.addEventListener("DOMContentLoaded", function() {
    if (window.lucide) window.lucide.createIcons();
});

const liveMatchClock = document.getElementById('live-match-clock');
const liveMatchKickoff = new Date(liveMatchClock.dataset.kickoffAt).getTime();
const liveClockCaptionText = document.getElementById('live-match-clock-caption-text');
const liveClockToggle = document.getElementById('live-clock-toggle');
const firstHalfModal = document.getElementById('end-first-half-modal');
const firstHalfError = document.getElementById('end-first-half-error');
const finishMatchModal = document.getElementById('finish-match-confirm-modal');
const finishMatchError = document.getElementById('finish-match-error');
const matchFinishedModal = document.getElementById('match-finished-modal');
const matchFinishedError = document.getElementById('match-finished-error');
const liveClockControlError = document.getElementById('live-clock-control-error');
const liveClockToggleUrl = liveMatchClock.dataset.toggleUrl;
const liveCsrfToken = @js(csrf_token());
let liveClockState = @js($clockState);
let liveClockReceivedAt = Date.now();
let liveClockSyncInFlight = false;
let liveClockToggleInFlight = false;
const liveWibFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23'
});

function getMatchElapsedAt(timestamp) {
    if (timestamp < liveMatchKickoff) return -1;
    if (!liveClockState || liveClockState.period === 'upcoming') return -1;
    if (!liveClockState.is_live || timestamp < liveClockReceivedAt) return liveClockState.match_elapsed_seconds;

    const elapsedSinceSync = Math.floor((timestamp - liveClockReceivedAt) / 1000);
    const periodLimit = liveClockState.period === 'first_half' ? 55 * 60 : 100 * 60;

    return Math.min(liveClockState.match_elapsed_seconds + elapsedSinceSync, periodLimit);
}

async function syncLiveClock() {
    if (liveClockSyncInFlight) return;
    liveClockSyncInFlight = true;

    try {
        const response = await fetch(liveMatchClock.dataset.stateUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        if (!response.ok) throw new Error(`Gagal menyinkronkan jam pertandingan (${response.status}).`);

        liveClockState = await response.json();
        liveClockReceivedAt = Date.now();
        updateLiveMatchClock();
    } catch (error) {
        console.error(error);
        liveClockCaptionText.textContent = 'Gagal menyinkronkan waktu pertandingan';
    } finally {
        liveClockSyncInFlight = false;
    }
}

function updateLiveMatchClock() {
    const now = Date.now();
    const elapsedSeconds = getMatchElapsedAt(now);
    const isInMatch = elapsedSeconds >= 0;
    const value = document.getElementById('live-match-clock-value');
    const label = document.getElementById('live-match-clock-label');
    updateLiveClockToggle();

    if (isInMatch) {
        const matchSeconds = Math.floor(Math.min(elapsedSeconds, 100 * 60));
        const minutes = String(Math.floor(matchSeconds / 60)).padStart(2, '0');
        const seconds = String(Math.floor(matchSeconds % 60)).padStart(2, '0');
        value.textContent = `${minutes}:${seconds}`;
        const periodLabels = {
            first_half: 'Babak 1',
            halftime: 'Istirahat',
            second_half: 'Babak 2',
            finished: 'Pertandingan selesai'
        };
        label.textContent = `${periodLabels[liveClockState.period] || 'Waktu pertandingan'} · LIVE ${liveClockState.is_live ? 'ON' : 'OFF'}`;
        liveClockCaptionText.textContent = {
            first_half: 'Babak 1 otomatis berakhir pada menit 55',
            halftime: 'Babak 1 selesai · babak 2 dimulai dari menit 45',
            second_half: 'Babak 2 otomatis berakhir pada menit 100',
            finished: 'Pertandingan selesai · masukkan skor akhir'
        }[liveClockState.period] || '';
    } else {
        value.textContent = liveWibFormatter.format(now);
        label.textContent = 'Waktu WIB · LIVE OFF';
        liveClockCaptionText.textContent = 'Jam Indonesia Barat';
    }

    if (liveClockState?.needs_final_score) {
        const openingModal = matchFinishedModal.classList.contains('hidden');
        matchFinishedModal.classList.remove('hidden');
        matchFinishedModal.classList.add('flex');
        if (openingModal && window.lucide) window.lucide.createIcons();
    } else {
        matchFinishedModal.classList.add('hidden');
        matchFinishedModal.classList.remove('flex');
    }
}

function updateLiveClockToggle() {
    if (!liveClockToggle) return;

    const toggleContainer = document.getElementById('live-clock-toggle-container');
    const period = liveClockState?.period;
    const canAct = ['first_half', 'halftime', 'second_half'].includes(period);
    toggleContainer.classList.toggle('hidden', !canAct);
    toggleContainer.classList.toggle('inline-flex', canAct);
    liveClockToggle.disabled = liveClockToggleInFlight || !canAct;
    document.getElementById('live-clock-toggle-label').textContent = {
        first_half: 'SELESAIKAN BABAK 1',
        halftime: 'MULAI BABAK 2',
        second_half: 'SELESAI'
    }[period] || '';
}

function toggleLiveClockFromAnalytics() {
    if (liveClockToggleInFlight) return;
    if (liveClockState?.period === 'halftime') {
        setLivePeriodAction('start_second_half');
    } else if (liveClockState?.period === 'first_half') {
        firstHalfError.classList.add('hidden');
        firstHalfError.textContent = '';
        firstHalfModal.classList.remove('hidden');
        firstHalfModal.classList.add('flex');
        if (window.lucide) window.lucide.createIcons();
        document.getElementById('end-first-half-cancel').focus();
    } else if (liveClockState?.period === 'second_half') {
        finishMatchError.classList.add('hidden');
        finishMatchError.textContent = '';
        finishMatchModal.classList.remove('hidden');
        finishMatchModal.classList.add('flex');
        if (window.lucide) window.lucide.createIcons();
        document.getElementById('finish-match-cancel').focus();
    }
}

function closeFirstHalfModal() {
    firstHalfModal.classList.add('hidden');
    firstHalfModal.classList.remove('flex');
    liveClockToggle?.focus();
}

async function confirmEndFirstHalf() {
    if (await setLivePeriodAction('end_first_half')) closeFirstHalfModal();
}

function closeFinishMatchModal() {
    finishMatchModal.classList.add('hidden');
    finishMatchModal.classList.remove('flex');
    liveClockToggle?.focus();
}

async function confirmFinishMatch() {
    if (await setLivePeriodAction('finish_match')) closeFinishMatchModal();
}

async function setLivePeriodAction(action, extra = {}) {
    if (liveClockToggleInFlight) return false;
    liveClockToggleInFlight = true;
    liveClockControlError.classList.add('hidden');
    liveClockControlError.textContent = '';
    firstHalfError.classList.add('hidden');
    firstHalfError.textContent = '';
    updateLiveClockToggle();

    try {
        const response = await fetch(liveClockToggleUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': liveCsrfToken
            },
            body: JSON.stringify({ action, ...extra })
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || `Gagal mengubah babak pertandingan (${response.status}).`);

        liveClockState = data;
        liveClockReceivedAt = Date.now();
        updateLiveMatchClock();
        return true;
    } catch (error) {
        console.error(error);
        const errorElement = action === 'end_first_half'
            ? firstHalfError
            : action === 'finish_match'
                ? finishMatchError
                : liveClockControlError;
        errorElement.textContent = error.message || 'Gagal mengubah babak pertandingan.';
        errorElement.classList.remove('hidden');
        return false;
    } finally {
        liveClockToggleInFlight = false;
        updateLiveClockToggle();
    }
}

async function saveFinalMatchScore() {
    const homeScore = document.getElementById('final-home-score');
    const awayScore = document.getElementById('final-away-score');
    if (!homeScore.reportValidity() || !awayScore.reportValidity()) return;

    const saveButton = document.getElementById('save-final-score');
    saveButton.disabled = true;
    matchFinishedError.classList.add('hidden');
    matchFinishedError.textContent = '';

    try {
        const succeeded = await setLivePeriodAction('save_final_score', {
            home_score: Number(homeScore.value),
            away_score: Number(awayScore.value)
        });
        if (succeeded) {
            liveClockState.needs_final_score = false;
            matchFinishedModal.classList.add('hidden');
            matchFinishedModal.classList.remove('flex');
        } else {
            matchFinishedError.textContent = liveClockControlError.textContent;
            matchFinishedError.classList.remove('hidden');
            liveClockControlError.classList.add('hidden');
        }
    } catch (error) {
        console.error(error);
        matchFinishedError.textContent = error.message || 'Gagal menyimpan skor akhir.';
        matchFinishedError.classList.remove('hidden');
    } finally {
        saveButton.disabled = false;
    }
}

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !firstHalfModal.classList.contains('hidden')) {
        closeFirstHalfModal();
    } else if (event.key === 'Escape' && !finishMatchModal.classList.contains('hidden')) {
        closeFinishMatchModal();
    }
});

syncLiveClock();
setInterval(() => {
    updateLiveMatchClock();
    syncLiveClock();
}, 1000);
setInterval(refreshActivePlayerStats, 2000);
</script>
@endsection