@extends('layouts.app')
@section('title', 'Detail Laporan Pertandingan - FFA Analytics')
@section('header', 'Detail Laporan Pertandingan')
@section('subheader', 'Statistik tim dan aksi pemain pada pertandingan')

@section('content')
@php
    $matchDate = \Carbon\Carbon::parse($match->match_date);
@endphp

<div class="space-y-6">
    <section class="relative isolate overflow-hidden rounded-[28px] bg-gradient-to-br from-[#142c56] via-[#1e3a8a] to-[#2563eb] p-6 text-white shadow-xl shadow-slate-900/10 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full border-[32px] border-white/[.04]"></div>
        <div class="pointer-events-none absolute -bottom-36 right-1/3 h-72 w-72 rounded-full bg-blue-300/[.07] blur-2xl"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0">
                <span class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-[9px] font-extrabold uppercase tracking-[.16em] text-blue-100">
                    <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i>
                    Laporan pertandingan
                </span>
                <h1 class="text-2xl font-black tracking-tight sm:text-3xl">{{ $match->title ?? 'Pertandingan' }}</h1>
                <p class="mt-1 text-[14px] font-bold text-blue-100/80">vs {{ $match->opponent ?? '-' }}</p>
                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-[11px] font-bold text-white">
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar-clock" class="h-4 w-4 text-white"></i>{{ $matchDate->translatedFormat('d F Y, H:i') }}</span>
                    @if($match->venue)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="map-pin" class="h-4 w-4 text-white"></i>{{ $match->venue }}</span>
                    @endif
                    @if($match->formation)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="layout-grid" class="h-4 w-4 text-white"></i>Formasi {{ $match->formation }}</span>
                    @endif
                </div>
            </div>
            <div class="relative flex flex-wrap gap-2">
                <a href="{{ route('performa.index', ['tab' => 'team']) }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-white/20">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Kembali
                </a>
                <a href="{{ route('reports.match.pdf', $match->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[11px] font-extrabold text-[#1e3a8a] shadow-sm transition hover:bg-blue-50">
                    <i data-lucide="file-down" class="h-4 w-4"></i>
                    Unduh PDF
                </a>
                <a href="{{ route('reports.match.csv', $match->id) }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-white/20">
                    <i data-lucide="sheet" class="h-4 w-4"></i>
                    Unduh CSV
                </a>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach([
            ['label' => 'Total gol', 'value' => $teamStats['goals'], 'icon' => 'goal'],
            ['label' => 'Total tembakan', 'value' => $teamStats['shots'], 'icon' => 'crosshair'],
            ['label' => 'Umpan berhasil', 'value' => $teamStats['passes'], 'icon' => 'route'],
            ['label' => 'Tackle', 'value' => $teamStats['tackles'], 'icon' => 'shield'],
        ] as $metric)
            <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="{{ $metric['icon'] }}" class="h-4 w-4"></i>
                    </span>
                    <span class="text-2xl font-black tracking-tight text-slate-800">{{ number_format($metric['value']) }}</span>
                </div>
                <p class="mt-3 text-[10px] font-bold uppercase tracking-[.08em] text-slate-400">{{ $metric['label'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[24px] border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-800">
                    <i data-lucide="users-round" class="h-4 w-4 text-blue-600"></i>
                    Statistik Pemain
                </h2>
                <p class="mt-1 text-[10px] text-slate-400">Rekap gol, assist, tembakan, umpan berhasil, dan tackle.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[10px] font-bold text-slate-500">{{ $match->players->count() }} pemain</span>
        </div>
        <div class="space-y-6 p-5 sm:p-6">
            @include('reports.partials.match-player-statistics', [
                'players' => $fieldPlayers,
                'groups' => $liveStatisticGroups['players'],
                'stats' => $stats,
                'sectionKey' => 'field-players',
                'sectionTitle' => 'Pemain Lapangan',
                'emptyMessage' => 'Belum ada pemain lapangan pada pertandingan ini.',
            ])
            @include('reports.partials.match-player-statistics', [
                'players' => $goalkeeperPlayers,
                'groups' => $liveStatisticGroups['goalkeepers'],
                'stats' => $stats,
                'sectionKey' => 'goalkeepers',
                'sectionTitle' => 'Statistik Kiper (GK)',
                'emptyMessage' => 'Belum ada kiper pada pertandingan ini.',
            ])
        </div>
    </section>

    <section class="rounded-[24px] border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 text-[14px] font-extrabold text-slate-800">
                    <i data-lucide="move-up-right" class="h-4 w-4 text-blue-600"></i>
                    Peta Vektor Pertandingan
                </h2>
                <p class="mt-1 text-[10px] text-slate-400">Arah tembakan, umpan, dan umpan silang yang direkam.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-[9px] font-bold text-slate-500">
                @foreach(\App\Models\VectorDirection::SUBTYPE_COLORS as $action => $subtypes)
                    @foreach($subtypes as $subtype => $color)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $color }}"></span>
                            {{ \App\Models\VectorDirection::ACTION_LABELS[$action] }} · {{ str_replace('_', ' ', $subtype) }}
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        @if($vectors->isNotEmpty())
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
                <div class="rounded-2xl bg-[#edf5ef] p-3 xl:col-span-3">
                    <svg viewBox="0 0 100 60" class="mx-auto max-h-[500px] w-full" role="img" aria-label="Peta vektor pertandingan">
                        <rect x="1" y="1" width="98" height="58" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
                        <line x1="50" y1="1" x2="50" y2="59" stroke="#9aafa0" stroke-width=".6"></line>
                        <circle cx="50" cy="30" r="9" fill="none" stroke="#9aafa0" stroke-width=".6"></circle>
                        <circle cx="50" cy="30" r=".8" fill="#7b9381"></circle>
                        <rect x="1" y="15" width="21" height="30" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
                        <rect x="78" y="15" width="21" height="30" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
                        <rect x="1" y="22" width="8" height="16" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
                        <rect x="91" y="22" width="8" height="16" fill="none" stroke="#9aafa0" stroke-width=".6"></rect>
                        @foreach($vectors as $vector)
                            @include('reports.partials.vector-arrow', [
                                'vector' => $vector,
                                'color' => $vector->display_color,
                                'heightScale' => 0.6,
                                'pitchHeight' => 60,
                                'strokeWidth' => 0.9,
                            ])
                        @endforeach
                    </svg>
                </div>
                <div class="xl:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Rincian Aksi</h3>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-500">{{ $vectors->count() }} aksi</span>
                    </div>
                    <div class="max-h-[500px] divide-y divide-slate-100 overflow-y-auto">
                        @foreach($vectors as $vector)
                            @php
                                $color = $vector->display_color;
                            @endphp
                            <div class="flex items-start gap-3 py-3">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $color }}"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-[11px] font-extrabold text-slate-700">{{ $vector->display_label }} <span class="font-medium text-slate-400">·</span> {{ $vector->player_name }}</p>
                                        <span class="text-[9px] font-semibold text-slate-400">{{ $vector->jersey_number ? '#' . $vector->jersey_number : '' }}</span>
                                    </div>
                                    <p class="mt-1 text-[9px] text-slate-500">Dari ({{ number_format($vector->start_x, 1) }}, {{ number_format($vector->start_y, 1) }}) ke ({{ number_format($vector->end_x, 1) }}, {{ number_format($vector->end_y, 1) }})</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-12 text-center">
                <i data-lucide="waypoints" class="mx-auto h-8 w-8 text-slate-300"></i>
                <p class="mt-2 text-[11px] font-semibold text-slate-500">Belum ada data vektor untuk pertandingan ini.</p>
            </div>
        @endif

        @if($vectors->isNotEmpty())
            <div class="mt-8 border-t border-slate-100 pt-6">
                <div class="mb-4">
                    <h3 class="text-[12px] font-extrabold text-slate-800">Peta Vektor per Subtype</h3>
                    <p class="mt-1 text-[10px] text-slate-500">Peta keseluruhan di atas dilengkapi dengan tampilan terpisah untuk setiap subtype yang tercatat.</p>
                </div>
                <div class="space-y-5">
                    @foreach($vectorGroups as $eventGroup)
                        @php
                            $activeSubtypeGroups = collect($eventGroup['subtypes'])
                                ->filter(fn ($group) => $group['vectors']->isNotEmpty());
                        @endphp
                        @if($activeSubtypeGroups->isNotEmpty())
                            <section>
                                <h4 class="mb-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">{{ $eventGroup['label'] }}</h4>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach($activeSubtypeGroups as $group)
                                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                                                <h5 class="text-[11px] font-extrabold" style="color: {{ $group['color'] }}">{{ $group['label'] }}</h5>
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-500">{{ $group['count'] }} aksi</span>
                                            </div>
                                            <div class="bg-[#edf5ef] p-3">
                                                @include('reports.partials.match-vector-pitch', [
                                                    'vectors' => $group['vectors'],
                                                    'label' => $eventGroup['label'] . ' · ' . $group['label'],
                                                ])
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
