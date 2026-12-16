@extends('layouts.app')
@section('title', 'Jenis Pertandingan - FFA Analytics')
@section('header', 'Jenis Pertandingan')
@section('subheader', 'Tambahkan jenis pertandingan dan data turnamen')

@section('content')
@if(session('success'))
    <div data-auto-dismiss role="status" aria-live="polite" class="fixed left-4 right-4 top-24 z-50 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-lg transition-opacity duration-300 sm:left-auto sm:right-6 sm:max-w-md">
        <i data-lucide="circle-check" class="h-5 w-5 shrink-0"></i>
        {{ session('success') }}
    </div>
@endif

<div class="grid w-full grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(18rem,0.85fr)_minmax(0,1.15fr)]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-800">
                <i data-lucide="plus-circle" class="h-5 w-5 text-blue-600"></i>
                Tambah Jenis Pertandingan
            </h2>
            <p class="mt-1 text-xs text-slate-500">Pilih Turnamen atau Friendly. Nama turnamen hanya diperlukan untuk jenis Turnamen.</p>
        </div>

        <form action="{{ route('match-types.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="type" class="mb-1.5 block text-xs font-bold text-slate-700">Jenis pertandingan</label>
                <select id="type" name="type" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">Pilih jenis pertandingan</option>
                    <option value="tournament" @selected(old('type') === 'tournament')>Turnamen</option>
                    <option value="friendly" @selected(old('type') === 'friendly')>Friendly</option>
                </select>
                @error('type')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div id="tournament-name-field" class="{{ old('type') === 'tournament' ? '' : 'hidden' }}">
                <label for="tournament_name" class="mb-1.5 block text-xs font-bold text-slate-700">Nama turnamen</label>
                <input id="tournament_name" name="tournament_name" type="text" maxlength="255" value="{{ old('tournament_name') }}" placeholder="Contoh: Piala Nusantara U-17" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                @error('tournament_name')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Simpan Jenis
                </button>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Jenis Pertandingan Terdaftar</h2>
                <p class="mt-1 text-[11px] text-slate-500">Daftar jenis yang telah ditambahkan.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">{{ $matchTypes->count() }} jenis</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($matchTypes as $matchType)
                <div class="flex items-center justify-between gap-4 px-5 py-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <i data-lucide="{{ $matchType->type === 'tournament' ? 'trophy' : 'handshake' }}" class="h-4 w-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800">{{ $matchType->type === 'tournament' ? 'Turnamen' : 'Friendly' }}</p>
                            @if($matchType->type === 'tournament')
                                <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $matchType->tournament_name }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-[10px] text-slate-400">{{ $matchType->created_at->format('d/m/Y') }}</span>
                        <form action="{{ route('match-types.destroy', $matchType) }}" method="POST" class="m-0" data-confirm-title="Hapus jenis pertandingan?" data-confirm="Jadwal terkait tetap tersimpan tanpa jenis pertandingan." data-confirm-accept="Ya, hapus jenis" data-confirm-icon="trophy">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus {{ $matchType->display_name }}" title="Hapus jenis pertandingan">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center">
                    <i data-lucide="list-plus" class="mx-auto h-8 w-8 text-slate-300"></i>
                    <p class="mt-2 text-xs font-semibold text-slate-500">Belum ada jenis pertandingan.</p>
                    <p class="mt-1 text-[11px] text-slate-400">Tambahkan jenis pertandingan menggunakan formulir di atas.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>

<script>
    const typeSelect = document.getElementById('type');
    const tournamentNameField = document.getElementById('tournament-name-field');
    const tournamentNameInput = document.getElementById('tournament_name');

    function updateTournamentNameVisibility() {
        const isTournament = typeSelect.value === 'tournament';
        tournamentNameField.classList.toggle('hidden', !isTournament);
        tournamentNameInput.required = isTournament;
        if (!isTournament) tournamentNameInput.value = '';
    }

    typeSelect.addEventListener('change', updateTournamentNameVisibility);
    updateTournamentNameVisibility();
</script>
@endsection
