@extends('layouts.app')
@section('title', 'Laporan Performa Pemain - FFA Analytics')
@section('header', 'Laporan Performa Pemain')
@section('subheader', 'Informasi performa pemain')

@section('content')

<style>
    [data-lucide] { flex-shrink: 0; }
</style>

<div class="space-y-6">
    <section class="min-w-0 overflow-hidden rounded-[20px] border border-slate-200 bg-white shadow-[0_2px_10px_rgb(0,0,0,0.02)]">
        <nav class="border-b border-slate-100 bg-slate-50" aria-label="Jenis performa">
            <div class="flex overflow-x-auto">
            <a href="{{ route('performa.index', ['tab' => 'player']) }}" class="inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-4 text-sm font-bold transition-colors sm:px-6 {{ $tab === 'player' ? 'border-[#4062D6] bg-white text-[#4062D6]' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                <i data-lucide="user-round" class="h-4 w-4"></i>Performa Pemain
            </a>
            <a href="{{ route('performa.index', ['tab' => 'team']) }}" class="inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-4 text-sm font-bold transition-colors sm:px-6 {{ $tab === 'team' ? 'border-[#4062D6] bg-white text-[#4062D6]' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                <i data-lucide="users-round" class="h-4 w-4"></i>Performa Tim
            </a>
            </div>
        </nav>

    @if($tab === 'player')
    <!-- Form Filter Section -->
    <div class="border-b border-slate-100 p-4 sm:p-6">
        @php
            $hasAdvancedFilters = request()->filled('position')
                || request()->filled('number')
                || request()->filled('club_id');
            $activeFilterCount = collect(request()->only(['position', 'number', 'club_id']))
                ->filter(fn ($value) => filled($value))
                ->count();
        @endphp
        <h3 class="text-[13px] font-bold text-[#334155] mb-4 flex items-center gap-2">
            <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
            Pilih Pemain
        </h3>
        <form method="GET" action="{{ route('performa.index') }}" class="space-y-4">
            <input type="hidden" name="tab" value="player">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[240px] relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" name="name" value="{{ request('name') }}" placeholder="Cari nama pemain..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                </div>
                <button type="button" onclick="togglePerformanceFilters()" aria-controls="performance-filters" aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" class="px-5 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-[#4062D6] text-[13px] font-bold rounded-xl transition border border-slate-200 shadow-sm flex items-center gap-2">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                    Filter
                    @if($activeFilterCount)
                        <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-blue-50 px-1.5 text-[10px]">{{ $activeFilterCount }}</span>
                    @endif
                    <i id="performance-filter-chevron" data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform {{ $hasAdvancedFilters ? 'rotate-180' : '' }}"></i>
                </button>
                <button type="submit" class="px-5 py-2.5 bg-[#4062D6] hover:bg-[#3251b5] active:scale-95 text-white text-[13px] font-bold rounded-xl transition shadow-sm flex items-center gap-2">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Cari
                </button>
                @if(request()->hasAny(['name', 'position', 'number', 'club_id']))
                    <a href="{{ route('performa.index') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[13px] font-bold rounded-xl transition-colors flex items-center gap-2">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        Reset
                    </a>
                @endif
            </div>

            <div id="performance-filters" class="{{ $hasAdvancedFilters ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 border-t border-slate-100 pt-4">
                <div>
                    <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Posisi
                    </label>
                    <select name="position" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                        <option value="">Semua Posisi</option>
                        <option value="GK" {{ request('position') == 'GK' ? 'selected' : '' }}>GK (Kiper)</option>
                        <option value="CB" {{ request('position') == 'CB' ? 'selected' : '' }}>CB (Bek Tengah)</option>
                        <option value="LB" {{ request('position') == 'LB' ? 'selected' : '' }}>LB (Bek Kiri)</option>
                        <option value="RB" {{ request('position') == 'RB' ? 'selected' : '' }}>RB (Bek Kanan)</option>
                        <option value="DMF" {{ request('position') == 'DMF' ? 'selected' : '' }}>DMF (Gelandang Bertahan)</option>
                        <option value="CMF" {{ request('position') == 'CMF' ? 'selected' : '' }}>CMF (Gelandang Tengah)</option>
                        <option value="AMF" {{ request('position') == 'AMF' ? 'selected' : '' }}>AMF (Gelandang Serang)</option>
                        <option value="LW" {{ request('position') == 'LW' ? 'selected' : '' }}>LW (Sayap Kiri)</option>
                        <option value="RW" {{ request('position') == 'RW' ? 'selected' : '' }}>RW (Sayap Kanan)</option>
                        <option value="ST" {{ request('position') == 'ST' ? 'selected' : '' }}>ST (Penyerang)</option>
                    </select>
                </div>

                <div>
                    <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                        <i data-lucide="hash" class="w-3.5 h-3.5"></i> Nomor Punggung
                    </label>
                    <input type="number" name="number" value="{{ request('number') }}" placeholder="Contoh: 10" min="0" step="1" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                </div>

                <div>
                    <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                        <i data-lucide="shield" class="w-3.5 h-3.5"></i> Tim / Klub
                    </label>
                    <select name="club_id" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                        <option value="">Semua Tim</option>
                        @foreach($clubs as $club)
                            <option value="{{ $club->id }}" {{ request('club_id') == $club->id ? 'selected' : '' }}>
                                {{ $club->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Result Section -->
    <div class="space-y-3 p-4 xl:hidden">
        @forelse($players as $player)
            <article class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex min-w-0 items-start justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex min-w-[2rem] shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                            #{{ $player->jersey_number ?? $player->number ?? '-' }}
                        </span>
                        <div class="min-w-0">
                            <h3 class="break-words text-sm font-bold text-slate-800">{{ $player->name }}</h3>
                            <p class="mt-1 break-words text-xs text-slate-500">{{ $player->club->name ?? 'Tanpa Tim' }}</p>
                        </div>
                    </div>
                    <a href="{{ route('reports.player.show', $player->id) }}" aria-label="Lihat Performa Pemain {{ $player->name }}" title="Lihat Performa Pemain" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-[#4062D6] hover:text-white">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </a>
                </div>
                <div class="mt-3 border-t border-slate-100 pt-3">
                    <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700">{{ $player->position ?? '-' }}</span>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">Pemain tidak ditemukan atau belum ada data di database.</p>
        @endforelse
    </div>
    <div class="hidden min-w-0 overflow-x-auto xl:block">
            <table class="w-full min-w-[760px] text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[10%]">NO. PUNG.</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[30%]">NAMA PEMAIN</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[15%]">POSISI</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[25%]">TIM</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right w-[20%]">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($players as $player)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-6">
                                <span class="inline-flex min-w-[2rem] items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                                    #{{ $player->jersey_number ?? $player->number ?? '-' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-[13px] font-bold text-[#1e293b] truncate max-w-[200px]">{{ $player->name }}</td>
                            <td class="py-4 px-6 text-[13px] font-medium text-slate-600">{{ $player->position ?? '-' }}</td>
                            <td class="py-4 px-6 text-[13px] font-medium text-slate-600">{{ $player->club->name ?? 'Tanpa Tim' }}</td>
                            <td class="py-4 px-6 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('reports.player.show', $player->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 hover:bg-[#4062D6] hover:border-[#4062D6] hover:text-white transition-colors" title="Lihat Performa Pemain">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400 text-[13px]">
                                <div class="flex flex-col items-center gap-2">
                                    <i data-lucide="user-x" class="w-8 h-8 text-slate-300"></i>
                                    Pemain tidak ditemukan atau belum ada data di database.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
        {{ $players->links('components.pagination.compact') }}
    </div>
    @else
        <div class="mx-4 mt-4 flex flex-col gap-4 rounded-2xl border border-blue-200 bg-gradient-to-r from-blue-50 to-white p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#4062D6] text-white">
                    <i data-lucide="download" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-800">Ekspor Performa Turnamen</h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-600">Pilih tim dan turnamen pada filter di bawah, lalu ekspor rekap pertandingan dan pemain.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                <a
                    id="team-tournament-export-pdf"
                    href="{{ $hasTeamTournamentMatches ? route('reports.team.tournament.pdf', ['matchType' => request('tournament_id'), 'team' => request('team')]) : '#' }}"
                    aria-label="Ekspor performa turnamen ke PDF"
                    aria-disabled="{{ $hasTeamTournamentMatches ? 'false' : 'true' }}"
                    tabindex="{{ $hasTeamTournamentMatches ? '0' : '-1' }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white transition-colors {{ $hasTeamTournamentMatches ? 'bg-rose-600 hover:bg-rose-700' : 'pointer-events-none cursor-not-allowed bg-slate-300' }}"
                >
                    <i data-lucide="file-text" class="h-4 w-4"></i>PDF
                </a>
                <a
                    id="team-tournament-export-excel"
                    href="{{ $hasTeamTournamentMatches ? route('reports.team.tournament.excel', ['matchType' => request('tournament_id'), 'team' => request('team')]) : '#' }}"
                    aria-label="Ekspor performa turnamen ke Excel"
                    aria-disabled="{{ $hasTeamTournamentMatches ? 'false' : 'true' }}"
                    tabindex="{{ $hasTeamTournamentMatches ? '0' : '-1' }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white transition-colors {{ $hasTeamTournamentMatches ? 'bg-emerald-600 hover:bg-emerald-700' : 'pointer-events-none cursor-not-allowed bg-slate-300' }}"
                >
                    <i data-lucide="sheet" class="h-4 w-4"></i>Excel
                </a>
            </div>
        </div>
        <form method="GET" action="{{ route('performa.index') }}" class="grid grid-cols-1 items-end gap-3 border-b border-slate-100 bg-white p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] sm:p-6">
            <input type="hidden" name="tab" value="team">
            <div>
                <label for="performance-match-search" class="mb-1.5 block text-[11px] font-bold text-slate-500">Cari pertandingan / lawan</label>
                <input id="performance-match-search" type="search" name="search" value="{{ request('search') }}" placeholder="Ketik nama pertandingan atau lawan..." class="w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700 focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]">
            </div>
            @include('partials.team-filter', [
                'clubs' => $clubs,
                'inputId' => 'performance-team-filter',
                'label' => 'Filter berdasarkan tim',
                'placeholder' => 'Pilih / ketik nama tim...',
            ])
            <div>
                <label for="performance-tournament-filter" class="mb-1.5 block text-[11px] font-bold text-slate-500">Filter berdasarkan turnamen</label>
                <select id="performance-tournament-filter" name="tournament_id" class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]">
                    <option value="">Pilih turnamen...</option>
                    @foreach($tournaments as $tournament)
                        <option value="{{ $tournament->id }}" {{ (string) request('tournament_id') === (string) $tournament->id ? 'selected' : '' }}>
                            {{ $tournament->tournament_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#4062D6] px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-[#3251b5]">
                    <i data-lucide="search" class="h-4 w-4"></i>Cari
                </button>
                @if(request()->hasAny(['search', 'team', 'tournament_id']))
                    <a href="{{ route('performa.index', ['tab' => 'team']) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-200">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>Reset
                    </a>
                @endif
            </div>
        </form>
        <div class="space-y-3 p-4 xl:hidden">
            @forelse($matches as $match)
                <article class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex min-w-0 items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="break-words text-sm font-bold text-slate-800">{{ $match->title ?: 'Pertandingan' }}</h3>
                            <p class="mt-1 break-words text-xs text-slate-500">vs {{ $match->opponent ?: '-' }}</p>
                        </div>
                        <a href="{{ route('reports.match.detail', $match) }}" aria-label="Lihat performa pertandingan {{ $match->title ?: 'Pertandingan' }}" title="Lihat Performa Pertandingan" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-[#4062D6] hover:text-white">
                            <i data-lucide="eye" class="h-4 w-4"></i>
                        </a>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700">{{ $match->matchType?->display_name ?? '-' }}</span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                            <i data-lucide="calendar" class="h-3.5 w-3.5"></i>
                            {{ \Carbon\Carbon::parse($match->match_date)->translatedFormat('d M Y, H:i') }}
                        </span>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">Belum ada data pertandingan yang sesuai.</p>
            @endforelse
        </div>
        <div class="hidden min-w-0 overflow-x-auto xl:block">
            <table class="w-full min-w-[720px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="w-[36%] border-b border-slate-100 bg-slate-50/50 px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">PERTANDINGAN</th>
                        <th class="w-[20%] border-b border-slate-100 bg-slate-50/50 px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">JENIS</th>
                        <th class="w-[24%] border-b border-slate-100 bg-slate-50/50 px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">TANGGAL</th>
                        <th class="w-[20%] border-b border-slate-100 bg-slate-50/50 px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($matches as $match)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-[13px] font-bold text-slate-800">{{ $match->title ?: 'Pertandingan' }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">vs {{ $match->opponent ?: '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-[12px] font-medium text-slate-600">{{ $match->matchType?->display_name ?? '-' }}</td>
                            <td class="px-6 py-4 text-[13px] font-medium text-slate-600">
                                <span class="inline-flex items-center gap-2 whitespace-nowrap">
                                    <i data-lucide="calendar" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                    {{ \Carbon\Carbon::parse($match->match_date)->translatedFormat('d F Y, H:i') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('reports.match.detail', $match) }}" aria-label="Lihat performa pertandingan {{ $match->title ?: 'Pertandingan' }}" title="Lihat Performa Pertandingan" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 transition-colors hover:border-[#4062D6] hover:bg-[#4062D6] hover:text-white">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada data pertandingan yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-4 sm:px-5">
            {{ $matches->links('components.pagination.compact') }}
        </div>
    @endif
    </section>
</div>

<script>
    function togglePerformanceFilters() {
        const panel = document.getElementById('performance-filters');
        const button = document.querySelector('[aria-controls="performance-filters"]');
        const chevron = document.getElementById('performance-filter-chevron');
        const expanded = button.getAttribute('aria-expanded') === 'true';

        panel.classList.toggle('hidden', expanded);
        button.setAttribute('aria-expanded', String(!expanded));
        chevron.classList.toggle('rotate-180', !expanded);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });

        const teamInput = document.getElementById('performance-team-filter');
        const tournamentInput = document.getElementById('performance-tournament-filter');
        const exportPdf = document.getElementById('team-tournament-export-pdf');
        const exportExcel = document.getElementById('team-tournament-export-excel');
        if (!teamInput || !tournamentInput || !exportPdf || !exportExcel) return;

        const pdfUrlTemplate = @json(route('reports.team.tournament.pdf', ['matchType' => '__MATCH_TYPE__']));
        const excelUrlTemplate = @json(route('reports.team.tournament.excel', ['matchType' => '__MATCH_TYPE__']));
        const teamOptions = Array.from(document.querySelectorAll('[data-team-option]'));

        function updateTeamTournamentExports() {
            const team = teamInput.value.trim();
            const isKnownTeam = teamOptions.some(option => option.dataset.teamName === team);
            const tournamentId = tournamentInput.value;
            const isEnabled = isKnownTeam && Boolean(tournamentId);

            [
                [exportPdf, pdfUrlTemplate, 'bg-rose-600', 'hover:bg-rose-700'],
                [exportExcel, excelUrlTemplate, 'bg-emerald-600', 'hover:bg-emerald-700']
            ].forEach(([link, template, activeColor, activeHoverColor]) => {
                link.setAttribute('aria-disabled', String(!isEnabled));
                link.tabIndex = isEnabled ? 0 : -1;
                link.classList.toggle('pointer-events-none', !isEnabled);
                link.classList.toggle('cursor-not-allowed', !isEnabled);
                link.classList.toggle('bg-slate-300', !isEnabled);
                link.classList.toggle('bg-rose-600', isEnabled && activeColor === 'bg-rose-600');
                link.classList.toggle('hover:bg-rose-700', isEnabled && activeHoverColor === 'hover:bg-rose-700');
                link.classList.toggle('bg-emerald-600', isEnabled && activeColor === 'bg-emerald-600');
                link.classList.toggle('hover:bg-emerald-700', isEnabled && activeHoverColor === 'hover:bg-emerald-700');

                if (isEnabled) {
                    link.href = template.replace('__MATCH_TYPE__', encodeURIComponent(tournamentId))
                        + '?team=' + encodeURIComponent(team);
                } else {
                    link.href = '#';
                }
            });
        }

        teamInput.addEventListener('input', updateTeamTournamentExports);
        tournamentInput.addEventListener('change', updateTeamTournamentExports);
        teamOptions.forEach(option => option.addEventListener('click', updateTeamTournamentExports));
        updateTeamTournamentExports();
    });
</script>
@endsection