<div class="space-y-6">
    @if($isAssignedCoach && $coachClubs->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-800">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 mt-0.5 shrink-0"></i>
                <div>
                    <h2 class="font-bold text-sm">Belum ada tim yang ditugaskan</h2>
                    <p class="text-xs mt-1">Hubungi administrator agar akun Anda ditetapkan sebagai penanggung jawab tim.</p>
                </div>
            </div>
        </div>
    @endif

    <section class="rounded-3xl bg-gradient-to-br from-[#183262] to-[#4062D6] p-5 text-white shadow-sm sm:p-7">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-blue-200">
                    <i data-lucide="shield-check" class="h-7 w-7"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-blue-200">Trainer's Command Center</p>
                    <h2 class="mt-1 text-xl font-black sm:text-2xl">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-xs text-slate-300">
                        {{ $isAssignedCoach ? 'Pantau jadwal dan perkembangan squad tim Anda.' : 'Pantau jadwal dan perkembangan seluruh tim.' }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('clubs.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-[#183262] transition hover:bg-blue-50">
                    <i data-lucide="shield" class="h-4 w-4"></i>
                    Profil Tim
                </a>
                <a href="{{ route('players.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/10">
                    <i data-lucide="users" class="h-4 w-4"></i>
                    Database Pemain
                </a>
            </div>
        </div>
        @if($coachClubs->isNotEmpty())
            <div class="mt-5 flex flex-wrap gap-2 border-t border-white/10 pt-4">
                <span class="mr-1 self-center text-[10px] font-semibold uppercase tracking-wider text-slate-400">Tim</span>
                @foreach($coachClubs as $club)
                    <a href="{{ route('clubs.show', $club) }}" class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-semibold text-slate-100 hover:bg-white/15">
                        @if($club->logo_path)
                            <img src="{{ asset('storage/' . $club->logo_path) }}" alt="" class="h-5 w-5 rounded-full bg-white object-contain">
                        @else
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-200 text-[9px] font-black text-[#183262]">{{ strtoupper(substr($club->name, 0, 1)) }}</span>
                        @endif
                        {{ $club->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid grid-cols-2 xl:grid-cols-6 gap-4">
        @foreach([
            ['label' => $isAssignedCoach ? 'Tim Ditangani' : 'Total Tim', 'value' => $coachClubs->count(), 'icon' => 'shield', 'color' => 'text-blue-600 bg-blue-50'],
            ['label' => 'Pemain', 'value' => $coachPlayers->count(), 'icon' => 'users', 'color' => 'text-emerald-600 bg-emerald-50'],
            ['label' => 'Jadwal Mendatang', 'value' => $upcomingMatches, 'icon' => 'calendar-clock', 'color' => 'text-orange-600 bg-orange-50'],
            ['label' => 'Pertandingan Selesai', 'value' => $completedMatches, 'icon' => 'circle-check', 'color' => 'text-slate-600 bg-slate-100'],
            ['label' => 'Total Gol', 'value' => $totalGoals, 'icon' => 'goal', 'color' => 'text-rose-600 bg-rose-50'],
            ['label' => 'Total Assist', 'value' => $totalAssists, 'icon' => 'handshake', 'color' => 'text-violet-600 bg-violet-50'],
        ] as $metric)
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-[0_2px_10px_rgb(0,0,0,0.02)]">
                <div class="w-9 h-9 rounded-xl {{ $metric['color'] }} flex items-center justify-center mb-3">
                    <i data-lucide="{{ $metric['icon'] }}" class="w-4 h-4"></i>
                </div>
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">{{ $metric['label'] }}</p>
                <p class="text-2xl font-black text-[#1e293b] mt-1">{{ $metric['value'] }}</p>
            </div>
        @endforeach
    </div>

    @if($liveMatches->isNotEmpty())
        <div class="rounded-2xl bg-rose-600 text-white p-5">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                <h2 class="text-xs font-black uppercase tracking-widest">Pertandingan Berlangsung</h2>
            </div>
            <div class="space-y-2">
                @foreach($liveMatches as $match)
                    <p class="text-sm font-bold">{{ $match->title }} <span class="font-normal opacity-80">vs {{ $match->opponent ?: 'Lawan belum ditentukan' }}</span></p>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <section class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-6">
            <div class="flex items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-bold text-[#1e293b] text-sm">Jadwal Pertandingan</h2>
                    <p class="text-[11px] text-slate-400 mt-1">{{ $isAssignedCoach ? 'Jadwal untuk tim yang Anda tangani' : 'Jadwal seluruh tim' }}</p>
                </div>
                <a href="{{ route('matches.index') }}" class="text-[11px] font-bold text-[#4062D6] hover:text-[#3251b5]">Semua jadwal</a>
            </div>
            @if($upcomingMatchesList->isNotEmpty())
                @php
                    $nextCoachMatch = $upcomingMatchesList->first();
                    $otherCoachMatches = $upcomingMatchesList->skip(1);
                @endphp
                <article class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50/70 to-white p-5">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <span class="text-[11px] font-bold text-slate-500">{{ $nextCoachMatch->title }}</span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 border border-blue-100 text-[#4062D6] rounded-full text-[10px] font-bold">
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            {{ $nextCoachMatch->match_date->diffForHumans() }}
                        </span>
                    </div>
                    <div class="flex items-center justify-center gap-5 sm:gap-10 mb-5">
                        <div class="flex flex-col items-center gap-2 min-w-0">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-[#183262] text-white flex items-center justify-center text-sm font-black">{{ strtoupper(substr($nextCoachMatch->title, 0, 3)) }}</div>
                            <span class="text-xs font-bold text-[#1e293b] text-center">{{ $nextCoachMatch->title }}</span>
                        </div>
                        <span class="text-xl font-black text-slate-300">VS</span>
                        <div class="flex flex-col items-center gap-2 min-w-0">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-blue-100 text-[#4062D6] flex items-center justify-center text-lg font-black">{{ strtoupper(substr($nextCoachMatch->opponent ?: 'L', 0, 1)) }}</div>
                            <span class="text-xs font-bold text-[#1e293b] text-center">{{ $nextCoachMatch->opponent ?: 'Tim lawan belum ditentukan' }}</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <div class="bg-white border border-slate-100 rounded-xl px-3 py-2.5">
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="calendar" class="w-3 h-3"></i> Tanggal</p>
                            <p class="text-[11px] font-bold text-[#1e293b]">{{ $nextCoachMatch->match_date->format('d M Y') }}</p>
                        </div>
                        <div class="bg-white border border-slate-100 rounded-xl px-3 py-2.5">
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> Kick-off</p>
                            <p class="text-[11px] font-bold text-[#1e293b]">{{ $nextCoachMatch->match_date->format('H:i') }} WIB</p>
                        </div>
                        <div class="bg-white border border-slate-100 rounded-xl px-3 py-2.5">
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i> Lokasi</p>
                            <p class="text-[11px] font-bold text-[#1e293b] truncate">{{ $nextCoachMatch->venue ?: 'Belum ditentukan' }}</p>
                        </div>
                        <div class="bg-white border border-slate-100 rounded-xl px-3 py-2.5">
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1"><i data-lucide="layout-grid" class="w-3 h-3"></i> Formasi</p>
                            <p class="text-[11px] font-bold text-[#1e293b]">{{ $nextCoachMatch->formation ?: 'Belum ditentukan' }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <span class="inline-block px-2.5 py-1 bg-amber-50 border border-amber-100 text-amber-700 rounded-full text-[9px] font-black uppercase tracking-wider">{{ $nextCoachMatch->status }}</span>
                        <a href="{{ route('matches.lineup', $nextCoachMatch) }}" class="text-[10px] font-bold text-[#4062D6] hover:text-[#3251b5]">Atur line-up</a>
                    </div>
                </article>

                @if($otherCoachMatches->isNotEmpty())
                    <div class="mt-4">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Jadwal Berikutnya</p>
                        <div class="space-y-2">
                            @foreach($otherCoachMatches as $match)
                                <article class="rounded-xl border border-slate-100 bg-slate-50/50 p-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[12px] font-bold text-[#1e293b] truncate">{{ $match->title }} <span class="font-medium text-slate-400">vs {{ $match->opponent ?: 'Tim lawan belum ditentukan' }}</span></p>
                                            <p class="text-[10px] text-slate-500 mt-1">{{ $match->match_date->format('d M Y') }} · {{ $match->match_date->format('H:i') }} WIB</p>
                                        </div>
                                        <span class="shrink-0 rounded-full bg-amber-50 text-amber-700 px-2.5 py-1 text-[9px] font-bold">{{ $match->status }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-[10px] text-slate-500">
                                        <span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i>{{ $match->venue ?: 'Lokasi belum ditentukan' }}</span>
                                        <span class="inline-flex items-center gap-1"><i data-lucide="layout-grid" class="w-3 h-3"></i>Formasi {{ $match->formation ?: 'belum ditentukan' }}</span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <p class="rounded-xl bg-slate-50 p-5 text-center text-xs text-slate-500">{{ $isAssignedCoach ? 'Belum ada jadwal mendatang untuk tim Anda.' : 'Belum ada jadwal pertandingan mendatang.' }}</p>
            @endif

            <div class="border-t border-slate-100 mt-6 pt-5">
                <h3 class="font-bold text-[#1e293b] text-xs mb-3">Hasil Terbaru</h3>
                <div class="space-y-3">
                    @forelse($recentMatchesList as $match)
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-700 truncate">{{ $match->title }} vs {{ $match->opponent ?: 'Lawan belum ditentukan' }}</p>
                                <p class="text-[10px] text-slate-400 mt-1">{{ $match->match_date->format('d M Y, H:i') }}</p>
                            </div>
                            <span class="shrink-0 text-[10px] text-slate-500">{{ $match->venue ?: 'Lokasi tidak tersedia' }}</span>
                        </div>
                    @empty
                        <p class="text-[11px] text-slate-400">{{ $isAssignedCoach ? 'Belum ada pertandingan selesai untuk tim Anda.' : 'Belum ada pertandingan selesai.' }}</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-bold text-[#1e293b] text-sm">{{ $isAssignedCoach ? 'Tim yang Ditangani' : 'Semua Tim' }}</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Pilih tim untuk melihat profil dan squad</p>
                </div>
                <a href="{{ route('clubs.index') }}" class="text-[11px] font-bold text-[#4062D6]">Profil tim</a>
            </div>
            <div class="space-y-3">
                @forelse($coachClubs as $club)
                    <a href="{{ route('clubs.show', $club) }}" class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 hover:border-blue-200 hover:bg-blue-50/40 transition-colors">
                        @if($club->logo_path)
                            <img src="{{ asset('storage/' . $club->logo_path) }}" alt="" class="w-11 h-11 object-contain rounded-lg bg-slate-50">
                        @else
                            <span class="w-11 h-11 rounded-lg bg-blue-50 text-[#4062D6] font-black flex items-center justify-center">{{ strtoupper(substr($club->name, 0, 2)) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-bold text-slate-800 truncate">{{ $club->name }}</span>
                            <span class="block text-[10px] text-slate-400 mt-1">{{ $club->players_count }} pemain</span>
                        </span>
                        <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-400"></i>
                    </a>
                @empty
                    <p class="rounded-xl bg-slate-50 p-5 text-center text-xs text-slate-500">{{ $isAssignedCoach ? 'Tim yang ditugaskan akan muncul di sini.' : 'Belum ada tim terdaftar.' }}</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_2px_10px_rgb(0,0,0,0.02)]">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#4062D6]">
                        <i data-lucide="award" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="font-bold text-[#1e293b] text-sm">Pemain Unggulan</h2>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $isAssignedCoach ? 'Sorotan pemain dari tim yang Anda tangani' : 'Sorotan pemain dari seluruh tim' }}</p>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-[11px] font-medium text-slate-500">Menampilkan {{ $coachFeaturedPlayers->count() }} dari {{ $coachPlayers->count() }} pemain</span>
                <a href="{{ route('players.index') }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#4062D6] hover:text-[#3251b5]">
                    Lihat semua <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>
        </div>
        <div id="coach-featured-players" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
            @forelse($coachFeaturedPlayers as $player)
                @php $stats = $coachPlayerStats->get($player->id); @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#eaf0ff] text-sm font-black text-[#3155b5]">
                                {{ strtoupper(substr($player->popular_name ?: $player->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $player->popular_name ?: $player->name }}</p>
                                <p class="mt-1 truncate text-[10px] text-slate-500">{{ $player->club?->name ?? 'Belum ada tim' }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-black text-emerald-700">#{{ $player->jersey_number ?? '-' }}</span>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600">{{ $player->position ?: 'Posisi belum diatur' }}</span>
                        <div class="flex items-center gap-3 text-[10px] text-slate-500">
                            <span title="Pertandingan"><i data-lucide="calendar-check" class="mr-1 inline h-3.5 w-3.5 text-slate-400"></i>{{ $stats->matches ?? 0 }}</span>
                            <span title="Gol"><i data-lucide="goal" class="mr-1 inline h-3.5 w-3.5 text-blue-500"></i>{{ $stats->goals ?? 0 }}</span>
                            <span title="Assist"><i data-lucide="handshake" class="mr-1 inline h-3.5 w-3.5 text-emerald-500"></i>{{ $stats->assists ?? 0 }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-500">{{ $isAssignedCoach ? 'Belum ada pemain pada tim yang Anda tangani.' : 'Belum ada pemain terdaftar.' }}</p>
            @endforelse
        </div>
    </section>
</div>
