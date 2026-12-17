@extends('layouts.app')
@section('title', 'Ekspor Laporan - FFA Analytics')
@section('header', 'Ekspor Laporan')
@section('subheader', 'Pilih pemain atau pertandingan untuk melihat dan mengunduh laporan')

@section('content')

<style>
    [data-lucide] { flex-shrink: 0; }
</style>

<div class="space-y-6">

    <!-- Tab -->
    <div class="bg-white rounded-[20px] border border-slate-200 shadow-[0_2px_10px_rgb(0,0,0,0.02)] overflow-hidden">
        <div class="flex border-b border-slate-100 bg-slate-50">
            <a href="{{ route('reports.index', ['tab' => 'player']) }}"
               class="inline-flex items-center gap-2 px-6 py-4 font-bold text-sm border-b-2 transition-colors {{ $tab === 'player' ? 'text-[#4062D6] border-[#4062D6] bg-white' : 'text-slate-500 border-transparent hover:text-slate-700' }}">
                <i data-lucide="user" class="w-4 h-4"></i>
                Per Pemain
            </a>
            <a href="{{ route('reports.index', ['tab' => 'match']) }}"
               class="inline-flex items-center gap-2 px-6 py-4 font-bold text-sm border-b-2 transition-colors {{ $tab === 'match' ? 'text-[#4062D6] border-[#4062D6] bg-white' : 'text-slate-500 border-transparent hover:text-slate-700' }}">
                <i data-lucide="trophy" class="w-4 h-4"></i>
                Per Pertandingan
            </a>
        </div>

        @if($tab === 'player')
            @php
                $hasAdvancedFilters = request()->filled('position')
                    || request()->filled('jersey')
                    || request()->filled('club');
                $activeFilterCount = collect(request()->only(['position', 'jersey', 'club']))
                    ->filter(fn ($value) => filled($value))
                    ->count();
            @endphp
            <form method="GET" action="{{ route('reports.index') }}" class="p-6 border-b border-slate-100 space-y-4 bg-white">
                <input type="hidden" name="tab" value="player">

                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-[240px] relative">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" name="name" value="{{ request('name') }}" placeholder="Cari nama pemain..."
                               class="w-full pl-10 pr-4 py-2.5 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                    </div>
                    <button type="button" onclick="toggleReportFilters()" aria-controls="report-filters" aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" class="px-5 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-[#4062D6] text-[13px] font-bold rounded-xl transition border border-slate-200 shadow-sm flex items-center gap-2">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                        Filter
                        @if($activeFilterCount)
                            <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-blue-50 px-1.5 text-[10px]">{{ $activeFilterCount }}</span>
                        @endif
                        <i id="report-filter-chevron" data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform {{ $hasAdvancedFilters ? 'rotate-180' : '' }}"></i>
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-[#4062D6] hover:bg-[#3251b5] active:scale-95 text-white text-[13px] font-bold rounded-xl transition shadow-sm flex items-center gap-2">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        Cari
                    </button>
                    @if(request()->hasAny(['name', 'position', 'jersey', 'club']))
                        <a href="{{ route('reports.index', ['tab' => 'player']) }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[13px] font-bold rounded-xl transition-colors inline-flex items-center gap-2">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            Reset
                        </a>
                    @endif
                </div>

                <div id="report-filters" class="{{ $hasAdvancedFilters ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 border-t border-slate-100 pt-4">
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
                        <input type="number" name="jersey" value="{{ request('jersey') }}" placeholder="Contoh: 10" min="0" step="1" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                    </div>

                    <div>
                        <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                            <i data-lucide="shield" class="w-3.5 h-3.5"></i> Tim / Klub
                        </label>
                        <select name="club" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
                            <option value="">Semua Tim</option>
                            @foreach($clubs ?? [] as $club)
                                <option value="{{ $club->name }}" {{ request('club') == $club->name ? 'selected' : '' }}>{{ $club->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            <!-- Tabel pemain dengan tombol ekspor -->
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
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                            <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700">{{ $player->position ?? '-' }}</span>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('reports.player.pdf', $player->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-[#4062D6] bg-white px-3 py-2 text-[11px] font-bold text-[#4062D6] transition-colors hover:bg-blue-50" title="Ekspor PDF">
                                    <i data-lucide="file-down" class="h-4 w-4"></i>PDF
                                </a>
                                <a href="{{ route('reports.player.csv', $player->id) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-700 transition-colors hover:bg-emerald-50" title="Ekspor Excel">
                                    <i data-lucide="sheet" class="h-4 w-4"></i>Excel
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">Pemain tidak ditemukan.</p>
                @endforelse
            </div>
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[12%]">NO. PUNG.</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[35%]">NAMA PEMAIN</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[15%]">POSISI</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[28%]">TIM</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right w-[10%]">AKSI</th>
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
                                <td class="py-4 px-6 text-[13px] font-bold text-[#1e293b]">{{ $player->name }}</td>
                                <td class="py-4 px-6 text-[13px] font-medium text-slate-600">{{ $player->position ?? '-' }}</td>
                                <td class="py-4 px-6 text-[13px] font-medium text-slate-600">{{ $player->club->name ?? 'Tanpa Tim' }}</td>
                                <td class="py-4 px-6 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('reports.player.pdf', $player->id) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#4062D6] bg-white px-3 py-1.5 text-[11px] font-bold text-[#4062D6] transition-colors hover:bg-blue-50"
                                           title="Ekspor PDF">
                                            <i data-lucide="file-down" class="w-4 h-4"></i>
                                            PDF
                                        </a>
                                        <a href="{{ route('reports.player.csv', $player->id) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-[11px] font-bold text-emerald-700 transition-colors hover:bg-emerald-50"
                                           title="Ekspor Excel">
                                            <i data-lucide="sheet" class="w-4 h-4"></i>
                                            Excel
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400 text-[13px]">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="user-x" class="w-8 h-8 text-slate-300"></i>
                                        Pemain tidak ditemukan.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-4 sm:px-6">{{ $players->links('components.pagination.compact') }}</div>

        @else
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 items-end gap-3 border-b border-slate-100 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:p-6">
                <input type="hidden" name="tab" value="match">
                <div>
                    <label for="report-match-search" class="mb-1.5 block text-[11px] font-bold text-slate-500">Cari pertandingan / lawan</label>
                    <input id="report-match-search" type="search" name="search" value="{{ request('search') }}" placeholder="Ketik nama pertandingan atau lawan..." class="w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700 focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]">
                </div>
                @include('partials.team-filter', [
                    'clubs' => $clubs,
                    'inputId' => 'report-match-team',
                    'label' => 'Filter berdasarkan tim',
                    'placeholder' => 'Pilih / ketik nama tim...',
                ])
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#4062D6] px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-[#3251b5]">
                        <i data-lucide="search" class="h-4 w-4"></i>Cari
                    </button>
                    @if(request()->hasAny(['search', 'team']))
                        <a href="{{ route('reports.index', ['tab' => 'match']) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-200">
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Tabel pertandingan -->
            <div class="space-y-3 p-4 xl:hidden">
                @forelse($matches as $match)
                    <article class="rounded-xl border border-slate-200 bg-white p-4">
                        <h3 class="break-words text-sm font-bold text-slate-800">{{ $match->title ?: 'Pertandingan' }}</h3>
                        <p class="mt-1 break-words text-xs text-slate-500">vs {{ $match->opponent ?: '-' }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700">{{ $match->matchType?->display_name ?? '-' }}</span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                                <i data-lucide="calendar" class="h-3.5 w-3.5"></i>
                                {{ \Carbon\Carbon::parse($match->match_date)->translatedFormat('d M Y, H:i') }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('reports.match.pdf', $match->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-[#4062D6] bg-white px-3 py-2 text-[11px] font-bold text-[#4062D6] transition-colors hover:bg-blue-50">
                                <i data-lucide="file-down" class="h-4 w-4"></i>PDF
                            </a>
                            <a href="{{ route('reports.match.csv', $match->id) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-700 transition-colors hover:bg-emerald-50">
                                <i data-lucide="sheet" class="h-4 w-4"></i>Excel
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">Belum ada data pertandingan.</p>
                @endforelse
            </div>
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[36%]">PERTANDINGAN</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[20%]">JENIS</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[24%]">TANGGAL</th>
                            <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right w-[20%]">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($matches as $match)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-6">
                                    <p class="text-[13px] font-bold text-[#1e293b]">{{ $match->title ?: 'Pertandingan' }}</p>
                                    <p class="mt-1 text-[11px] font-medium text-slate-500">vs {{ $match->opponent ?: '-' }}</p>
                                </td>
                                <td class="py-4 px-6 text-[12px] font-medium text-slate-600">{{ $match->matchType?->display_name ?? '-' }}</td>
                                <td class="py-4 px-6 text-[13px] font-medium text-slate-600">
                                    <span class="inline-flex items-center gap-2 whitespace-nowrap">
                                        <i data-lucide="calendar" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                        {{ \Carbon\Carbon::parse($match->match_date)->translatedFormat('d F Y, H:i') }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('reports.match.pdf', $match->id) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#4062D6] bg-white px-3 py-1.5 text-[11px] font-bold text-[#4062D6] transition-colors hover:bg-blue-50">
                                            <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                                            PDF
                                        </a>
                                        <a href="{{ route('reports.match.csv', $match->id) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-[11px] font-bold text-emerald-700 transition-colors hover:bg-emerald-50">
                                            <i data-lucide="sheet" class="w-3.5 h-3.5"></i>
                                            Excel
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400 text-[13px]">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="calendar-x" class="w-8 h-8 text-slate-300"></i>
                                        Belum ada data pertandingan.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-4 sm:px-6">{{ $matches->links('components.pagination.compact') }}</div>
        @endif
    </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    function toggleReportFilters() {
        const panel = document.getElementById('report-filters');
        const button = document.querySelector('[aria-controls="report-filters"]');
        const chevron = document.getElementById('report-filter-chevron');
        const expanded = button.getAttribute('aria-expanded') === 'true';

        panel.classList.toggle('hidden', expanded);
        button.setAttribute('aria-expanded', String(!expanded));
        chevron.classList.toggle('rotate-180', !expanded);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    });
</script>
@endsection