@extends('layouts.app')
@section('title', 'Detail Pemain - FFA Analytics')
@section('header', 'Detail Pemain')
@section('subheader', 'Informasi profil dan biodata lengkap pemain')
@section('content')

@php
    $initials = collect(preg_split('/\s+/', trim($player->popular_name ?: $player->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('');
    $details = [
        [
            'title' => 'Informasi Tim & Posisi Utama',
            'description' => 'Afiliasi klub dan informasi posisi pemain.',
            'icon' => 'shield',
            'iconStyle' => 'bg-blue-50 text-blue-600',
            'items' => [
                ['label' => 'Nama Lengkap Pemain', 'value' => $player->name],
                ['label' => 'Nama Panggilan / Punggung', 'value' => $player->popular_name],
                ['label' => 'Tim Utama', 'value' => $player->club?->name],
                ['label' => 'Tim Kedua', 'value' => $player->second_club],
                ['label' => 'Posisi Utama', 'value' => $player->position],
                ['label' => 'Nomor Punggung', 'value' => $player->jersey_number],
            ],
        ],
        [
            'title' => 'Biodata & Identitas Pribadi',
            'description' => 'Informasi identitas dan latar belakang pemain.',
            'icon' => 'user-round',
            'iconStyle' => 'bg-violet-50 text-violet-600',
            'items' => [
                ['label' => 'NIK', 'value' => $player->nik],
                ['label' => 'Nama Orang Tua', 'value' => $player->parent_name],
                ['label' => 'Tempat Lahir', 'value' => $player->birth_place],
                ['label' => 'Tanggal Lahir', 'value' => $player->birth_date?->locale('id')->translatedFormat('d F Y')],
                ['label' => 'Data Lahir Lama', 'value' => $player->birth_place_date, 'wide' => true],
                ['label' => 'Kelompok Umur', 'value' => $player->age_group ? $player->age_group . ' tahun' : null],
                ['label' => 'Jenis Kelamin', 'value' => $player->gender],
                ['label' => 'Kewarganegaraan', 'value' => $player->country],
                ['label' => 'Kaki Dominan', 'value' => $player->dominant_foot],
            ],
        ],
        [
            'title' => 'Fisik, Kontak & Domisili',
            'description' => 'Data fisik, kontak, dan alamat pemain.',
            'icon' => 'activity',
            'iconStyle' => 'bg-emerald-50 text-emerald-600',
            'items' => [
                ['label' => 'Tinggi Badan', 'value' => $player->height_cm !== null ? $player->height_cm . ' cm' : null],
                ['label' => 'Berat Badan', 'value' => $player->weight_kg !== null ? $player->weight_kg . ' kg' : null],
                ['label' => 'No. Telepon / WhatsApp', 'value' => $player->phone],
                ['label' => 'Alamat Email', 'value' => $player->user?->email ?? $player->email],
                ['label' => 'Alamat Domisili', 'value' => $player->address, 'wide' => true],
                ['label' => 'Provinsi / Kabupaten', 'value' => $player->province],
            ],
        ],
    ];
@endphp

<div class="space-y-6">
    <section class="relative isolate overflow-hidden rounded-[26px] bg-[#183262] p-5 text-white shadow-xl shadow-slate-900/10 sm:p-7">
        <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full border-[30px] border-white/[.04]"></div>
        <div class="pointer-events-none absolute -bottom-28 right-1/3 h-56 w-56 rounded-full bg-blue-300/[.07] blur-2xl"></div>
        <div class="relative flex flex-col gap-6 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-center gap-4 sm:gap-5">
                <div class="relative flex h-[76px] w-[76px] shrink-0 items-center justify-center rounded-[24px] border border-white/20 bg-white/10 text-2xl font-black uppercase tracking-wide text-white shadow-inner sm:h-[88px] sm:w-[88px] sm:text-3xl">
                    {{ $initials ?: 'P' }}
                    <span class="absolute -bottom-2 -right-2 rounded-xl border-2 border-[#183262] bg-white px-2 py-1 text-[10px] font-extrabold text-[#1e3a8a] shadow">#{{ $player->jersey_number ?? '-' }}</span>
                </div>
                <div class="min-w-0">
                    <p class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-[.18em] text-blue-100">
                        <i data-lucide="badge-info" class="h-3.5 w-3.5"></i> Profil Pemain
                    </p>
                    <h2 class="truncate text-xl font-black tracking-tight sm:text-2xl">{{ $player->popular_name ?: $player->name }}</h2>
                    @if($player->popular_name && $player->popular_name !== $player->name)
                        <p class="mt-1 truncate text-xs font-medium text-blue-100/80">{{ $player->name }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] font-semibold text-blue-100">
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="shield" class="h-3.5 w-3.5 text-blue-200"></i>{{ $player->club?->name ?? 'Tim belum tersedia' }}</span>
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="map-pin" class="h-3.5 w-3.5 text-blue-200"></i>{{ $player->position ?: 'Posisi belum diatur' }}</span>
                        @if($player->age_group)
                            <span class="inline-flex items-center gap-1.5"><i data-lucide="users-round" class="h-3.5 w-3.5 text-blue-200"></i>Kelompok umur {{ $player->age_group }} tahun</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 xl:justify-end">
                <a href="{{ route('players.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-white/20">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali
                </a>
                <a href="{{ route('players.edit', $player) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[11px] font-extrabold text-[#1e3a8a] shadow-sm transition hover:bg-blue-50">
                    <i data-lucide="square-pen" class="h-4 w-4"></i> Edit Data
                </a>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([
            ['label' => 'Tim Utama', 'value' => $player->club?->name ?: '-', 'icon' => 'shield', 'tone' => 'bg-blue-50 text-blue-600'],
            ['label' => 'Posisi Utama', 'value' => $player->position ?: '-', 'icon' => 'map-pin', 'tone' => 'bg-violet-50 text-violet-600'],
            ['label' => 'Nomor Punggung', 'value' => $player->jersey_number ?? '-', 'icon' => 'hash', 'tone' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Kelompok Umur', 'value' => $player->age_group ? $player->age_group . ' tahun' : '-', 'icon' => 'users-round', 'tone' => 'bg-emerald-50 text-emerald-600'],
        ] as $summary)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:p-5">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $summary['tone'] }}">
                        <i data-lucide="{{ $summary['icon'] }}" class="h-4 w-4"></i>
                    </span>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $summary['label'] }}</p>
                </div>
                <p class="mt-3 truncate text-base font-extrabold text-slate-800" title="{{ $summary['value'] }}">{{ $summary['value'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        @foreach($details as $index => $section)
            <section class="overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-sm {{ $index === 2 ? 'xl:col-span-2' : '' }}">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $section['iconStyle'] }}">
                        <i data-lucide="{{ $section['icon'] }}" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <h3 class="text-[13px] font-extrabold text-slate-800">{{ $section['title'] }}</h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $section['description'] }}</p>
                    </div>
                </div>
                <dl class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 {{ $index === 2 ? 'lg:grid-cols-3' : '' }}">
                @foreach($section['items'] as $item)
                    <div class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-3 {{ !empty($item['wide']) ? 'sm:col-span-2' : '' }} {{ $index === 2 && !empty($item['wide']) ? 'lg:col-span-3' : '' }}">
                        <dt class="text-[9px] font-bold uppercase tracking-[.12em] text-slate-400">{{ $item['label'] }}</dt>
                        <dd class="mt-1.5 break-words text-[12px] font-bold leading-relaxed text-slate-700">{{ filled($item['value']) ? $item['value'] : '-' }}</dd>
                    </div>
                @endforeach
                </dl>
            </section>
        @endforeach
    </div>
</div>
@endsection
