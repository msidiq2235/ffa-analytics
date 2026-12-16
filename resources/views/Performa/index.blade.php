@extends('layouts.app')
@section('title', 'Laporan Performa Pemain - FFA Analytics')
@section('header', 'Laporan Performa Pemain')
@section('subheader', 'Informasi performa pemain')

@section('content')

<style>
    [data-lucide] { flex-shrink: 0; }
</style>

<div class="space-y-6">
    <nav class="flex rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm" aria-label="Jenis performa">
        <a href="{{ route('performa.index', ['tab' => 'player']) }}" class="flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-xs font-bold transition-colors {{ $tab === 'player' ? 'bg-[#4062D6] text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
            <i data-lucide="user-round" class="h-4 w-4"></i>Performa Pemain
        </a>
        <a href="{{ route('performa.index', ['tab' => 'team']) }}" class="flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-xs font-bold transition-colors {{ $tab === 'team' ? 'bg-[#4062D6] text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50' }}">
            <i data-lucide="users-round" class="h-4 w-4"></i>Performa Tim
        </a>
    </nav>

    @if($tab === 'player')
    <!-- Form Filter Section -->
    <div class="bg-white rounded-[20px] border border-slate-200 shadow-[0_2px_10px_rgb(0,0,0,0.02)] p-6">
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
    <div class="bg-white rounded-[20px] border border-slate-200 shadow-[0_2px_10px_rgb(0,0,0,0.02)] overflow-hidden">
        <div class="overflow-x-auto">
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
                                <span class="px-2.5 py-1 bg-[#1e293b] text-white rounded-full text-[11px] font-bold">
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
                                    <a href="{{ route('reports.player.pdf', $player->id) }}" target="_blank" rel="noopener" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#4062D6] bg-white text-[#4062D6] transition-colors hover:bg-blue-50" title="Unduh PDF">
                                        <i data-lucide="file-down" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('reports.player.csv', $player->id) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-white text-emerald-700 transition-colors hover:bg-emerald-50" title="Ekspor Excel">
                                        <i data-lucide="sheet" class="w-4 h-4"></i>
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
    </div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs font-medium text-slate-500">
            Menampilkan {{ $players->firstItem() ?? 0 }} sampai {{ $players->lastItem() ?? 0 }} dari {{ $players->total() }} pemain
        </p>
        {{ $players->links() }}
    </div>
    @else
    <section class="overflow-hidden rounded-[20px] border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('performa.index') }}" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <input type="hidden" name="tab" value="team">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Performa Tim</h2>
                <p class="mt-1 text-[11px] text-slate-500">Pilih pertandingan untuk melihat statistik dan peta vektor seluruh tim.</p>
            </div>
            <div class="flex w-full gap-2 sm:w-auto">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari tim atau lawan..." class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#4062D6] focus:outline-none sm:w-64">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#4062D6] px-4 py-2 text-xs font-bold text-white hover:bg-[#3251b5]">
                    <i data-lucide="search" class="h-4 w-4"></i>Cari
                </button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead class="border-b border-slate-100 bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">PERTANDINGAN</th>
                        <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">JENIS</th>
                        <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">TANGGAL</th>
                        <th class="px-6 py-4 text-right text-[10px] font-bold uppercase tracking-widest text-slate-400">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($matches as $match)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-[13px] font-bold text-slate-800">{{ $match->title ?: 'Pertandingan' }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">vs {{ $match->opponent ?: '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-[12px] text-slate-600">{{ $match->matchType?->display_name ?? '-' }}</td>
                            <td class="px-6 py-4 text-[12px] text-slate-600">{{ $match->match_date->translatedFormat('d F Y, H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('reports.match.detail', $match) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#4062D6] px-3 py-2 text-[11px] font-bold text-white transition-colors hover:bg-[#3251b5]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>Lihat Performa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada data pertandingan yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">Menampilkan {{ $matches->firstItem() ?? 0 }}–{{ $matches->lastItem() ?? 0 }} dari {{ $matches->total() }} pertandingan</p>
            {{ $matches->links() }}
        </div>
    </section>
    @endif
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

    });
</script>
@endsection