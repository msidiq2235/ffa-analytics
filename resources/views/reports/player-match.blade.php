@extends('layouts.app')
@section('title', 'Detail Performa Pertandingan - FFA Analytics')
@section('header', 'Detail Performa Pertandingan')
@section('subheader', 'Statistik dan arah aksi pemain pada pertandingan ini')
@section('content')
@php $matchDate = \Carbon\Carbon::parse($match->match_date); @endphp

<div class="space-y-6">
    <div class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-[#142c56] via-[#1e3a8a] to-[#2563eb] p-6 text-white shadow-lg">
        <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/5"></div>
        <div class="absolute -bottom-24 right-24 h-52 w-52 rounded-full bg-blue-300/10"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-5">
            <div class="space-y-4">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[.16em] text-blue-100">
                    <i data-lucide="activity" class="h-3.5 w-3.5"></i>
                    Match Performance
                </div>
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $match->title }} <span class="text-blue-200">vs</span> {{ $opponent }}</h2>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-[12px] font-medium text-blue-100">
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar-clock" class="h-4 w-4"></i>{{ $matchDate->translatedFormat('d F Y, H:i') }}</span>
                        @if($match->venue)
                            <span class="inline-flex items-center gap-1.5"><i data-lucide="map-pin" class="h-4 w-4"></i>{{ $match->venue }}</span>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold">{{ $player->club->name ?? 'Tanpa Tim' }}</span>
                    @if($position)
                        <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold">Posisi: {{ $position }}</span>
                    @endif
                    @if($match->formation)
                        <span class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold">Formasi {{ $match->formation }}</span>
                    @endif
                </div>
            </div>
            <div class="relative flex flex-wrap gap-2">
                <a href="{{ route('reports.player.show', $player->id) }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[12px] font-bold text-white transition hover:bg-white/20">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Profil Performa
                </a>
                <a href="{{ route('reports.player.match.pdf', [$player->id, $match->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[12px] font-bold text-[#1e3a8a] shadow-sm transition hover:bg-blue-50">
                    <i data-lucide="file-down" class="h-4 w-4"></i>
                    Unduh PDF
                </a>
                <a href="{{ route('reports.player.match.csv', [$player->id, $match->id]) }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[12px] font-bold text-white transition hover:bg-white/20">
                    <i data-lucide="sheet" class="h-4 w-4"></i>
                    Unduh Excel/CSV
                </a>
                @if(auth()->user()->role !== 'Pemain')
                    <a href="{{ route('reports.match.show', $match->id) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[12px] font-bold text-[#1e3a8a] shadow-sm transition hover:bg-blue-50">
                        <i data-lucide="users-round" class="h-4 w-4"></i>
                        Laporan Tim
                    </a>
                @endif
            </div>
        </div>
    </div>

    <section class="rounded-[20px] border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#4062D6]">
                    <i data-lucide="chart-no-axes-combined" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-[14px] font-extrabold text-[#1e293b]">Statistik Live Analytics</h3>
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">Ringkasan statistik pemain yang tercatat selama pertandingan.</p>
                </div>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-[10px] font-bold text-blue-700">
                <i data-lucide="calendar-check" class="h-3.5 w-3.5"></i>Per pertandingan
            </span>
        </div>

        @php $hasMatchStats = false; @endphp
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 2xl:grid-cols-3">
            @foreach($statisticGroups as $groupName => $group)
                @php
                    $groupValues = collect($group)
                        ->map(fn ($label, $field) => ['field' => $field, 'label' => $label, 'value' => (int) ($matchStats->{$field} ?? 0)])
                        ->filter(fn ($metric) => $metric['value'] > 0);
                    $hasMatchStats = $hasMatchStats || $groupValues->isNotEmpty();
                @endphp
                @if($groupValues->isNotEmpty())
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4">
                        <div class="mb-3 flex items-center justify-between gap-2 border-b border-slate-200/80 pb-2.5">
                            <h4 class="text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-600">{{ $groupName }}</h4>
                            <span class="shrink-0 rounded-full bg-white px-2 py-1 text-[9px] font-bold text-slate-400">{{ $groupValues->count() }} metrik</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($groupValues as $metric)
                                <div class="flex min-h-[4.5rem] flex-col justify-between rounded-xl border border-slate-100 bg-white px-3 py-2.5 shadow-[0_1px_2px_rgb(15,23,42,0.03)]">
                                    <p class="text-[10px] leading-snug text-slate-500">{{ $metric['label'] }}</p>
                                    <p class="mt-2 text-xl font-extrabold leading-none text-[#1e293b]">{{ $metric['value'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        @if(!$hasMatchStats)
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-10 text-center">
                <i data-lucide="chart-no-axes-column-increasing" class="mx-auto h-8 w-8 text-slate-300"></i>
                <p class="mt-2 text-[12px] font-medium text-slate-400">Belum ada statistik Live Analytics untuk pemain ini di pertandingan tersebut.</p>
            </div>
        @endif
    </section>

    <section class="rounded-[20px] border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="flex items-center gap-2 text-[14px] font-extrabold text-[#1e293b]">
                    <i data-lucide="move-up-right" class="h-4 w-4 text-[#4062D6]"></i>
                    Peta Vektor Pemain
                </h3>
                <p class="mt-1 text-[11px] text-slate-400">Arah tembakan, umpan, dan umpan silang yang dicatat pada pertandingan ini.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-[10px] font-bold text-slate-500">
                @foreach(\App\Models\VectorDirection::SUBTYPE_COLORS as $action => $subtypes)
                    @foreach($subtypes as $subtype => $color)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $color }}"></span>
                            {{ \App\Models\VectorDirection::ACTION_LABELS[$action] }} · {{ str_replace('_', ' ', $subtype) }}
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        @if($vectors->isNotEmpty())
            <div class="space-y-5">
                @foreach($vectorGroups as $eventType => $eventGroup)
                    <section class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="flex items-center gap-2 bg-[#176b39] px-4 py-3 text-white">
                            <span class="text-xs font-extrabold">{{ $loop->iteration }}. {{ ucfirst(strtolower($eventType)) }}</span>
                            <span class="text-[10px] text-emerald-100">{{ $eventGroup['label'] }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 bg-slate-50/60 p-3 sm:grid-cols-2">
                            @foreach($eventGroup['subtypes'] as $group)
                                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2.5">
                                        <h4 class="text-[11px] font-extrabold" style="color: {{ $group['color'] }}">{{ $group['label'] }}</h4>
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-500">{{ $group['count'] }} aksi</span>
                                    </div>
                                    @if($group['vectors']->isNotEmpty())
                                        <div class="bg-[#eff8f0] p-2">
                                            <svg viewBox="0 0 100 100" class="mx-auto max-h-[260px] w-full" role="img" aria-label="Peta vektor {{ $eventType }} {{ $group['label'] }}">
                                                <rect x="1" y="1" width="98" height="98" fill="none" stroke="#94b99d" stroke-width=".6"></rect>
                                                <line x1="1" y1="50" x2="99" y2="50" stroke="#94b99d" stroke-width=".6"></line>
                                                <circle cx="50" cy="50" r="12" fill="none" stroke="#94b99d" stroke-width=".6"></circle>
                                                <circle cx="50" cy="50" r=".8" fill="#94b99d"></circle>
                                                <rect x="25" y="1" width="50" height="16" fill="none" stroke="#94b99d" stroke-width=".6"></rect>
                                                <rect x="25" y="83" width="50" height="16" fill="none" stroke="#94b99d" stroke-width=".6"></rect>
                                                @foreach($group['vectors'] as $vector)
                                                    @include('reports.partials.vector-arrow', [
                                                        'vector' => $vector,
                                                        'color' => $group['color'],
                                                        'heightScale' => 1,
                                                        'pitchHeight' => 100,
                                                        'strokeWidth' => 1,
                                                    ])
                                                @endforeach
                                            </svg>
                                        </div>
                                        <div class="divide-y divide-slate-100 px-3">
                                            @foreach($group['vectors'] as $vector)
                                                <div class="flex items-start justify-between gap-2 py-2.5">
                                                    <div class="min-w-0">
                                                        <p class="text-[10px] font-bold text-slate-700">{{ $vector->display_label }}</p>
                                                        <p class="mt-1 text-[9px] text-slate-500">({{ number_format($vector->start_x, 1) }}, {{ number_format($vector->start_y, 1) }}) → ({{ number_format($vector->end_x, 1) }}, {{ number_format($vector->end_y, 1) }})</p>
                                                    </div>
                                                    <span class="shrink-0 text-[9px] font-semibold text-slate-400">{{ $vector->match_minute !== null ? $vector->match_minute . ' menit' : ($vector->input_time ? \Carbon\Carbon::parse($vector->input_time)->format('H:i:s') : 'Waktu tidak dicatat') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="px-3 py-6 text-center text-[10px] text-slate-400">Belum ada aksi untuk subtype ini.</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-10 text-center">
                <i data-lucide="waypoints" class="mx-auto h-8 w-8 text-slate-300"></i>
                <p class="mt-2 text-[12px] font-medium text-slate-400">Belum ada data vektor untuk pemain ini di pertandingan tersebut.</p>
            </div>
        @endif
    </section>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) window.lucide.createIcons();
    });
</script>
@endsection
