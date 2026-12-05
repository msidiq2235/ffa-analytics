@extends('layouts.app')
@section('title', 'Laporan Performa Pemain - FFA Analytics')
@section('header', 'Laporan Performa Pemain')
@section('subheader', 'Informasi performa pemain')

@section('content')

<style>
    [data-lucide] { flex-shrink: 0; }

    /* Animasi modal hapus */
    #deleteModal .modal-backdrop { transition: opacity .2s ease; }
    #deleteModal .modal-card { transition: opacity .2s ease, transform .2s ease; }
    #deleteModal.is-hidden { pointer-events: none; }
    #deleteModal.is-hidden .modal-backdrop { opacity: 0; }
    #deleteModal.is-hidden .modal-card { opacity: 0; transform: scale(.95) translateY(8px); }
</style>

<div class="space-y-6">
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
                    <input type="number" name="number" value="{{ request('number') }}" placeholder="Contoh: 10" class="w-full px-3 py-2 bg-slate-50 border border-[#e2e8f0] rounded-lg text-[12px] text-[#334155] focus:outline-none focus:border-[#4062D6]">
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
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[12%]">NO. PUNG.</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[40%]">NAMA PEMAIN</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[38%]">POSISI</th>
                        <th class="py-4 px-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right w-[10%]">AKSI</th>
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
                            <td class="py-4 px-6 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Tombol Lihat Detail Performa -->
                                    <a href="{{ route('performa.show', $player->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 hover:bg-[#4062D6] hover:border-[#4062D6] hover:text-white transition-colors" title="Lihat Detail Performa">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>

                                    <!-- Tombol Hapus (membuka modal custom, bukan confirm bawaan browser) -->
                                    <button type="button"
                                            class="btn-delete inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 hover:bg-rose-500 hover:border-rose-500 hover:text-white transition-colors"
                                            title="Hapus Pemain"
                                            data-action="{{ route('players.destroy', $player->id) }}"
                                            data-name="{{ $player->name }}">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-slate-400 text-[13px]">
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
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="deleteModal" class="is-hidden fixed inset-0 z-[100] flex items-center justify-center p-4 invisible" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-backdrop absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-close-modal></div>

    <div class="modal-card relative w-full max-w-[400px] bg-white rounded-[20px] border border-slate-200 shadow-[0_20px_50px_rgb(0,0,0,0.15)] p-6">
        <div class="flex flex-col items-center text-center">
            <div class="w-14 h-14 rounded-full bg-rose-50 flex items-center justify-center mb-4">
                <i data-lucide="trash-2" class="w-6 h-6 text-rose-500"></i>
            </div>
            <h3 id="deleteModalTitle" class="text-[16px] font-bold text-[#1e293b] mb-1.5">Hapus Pemain?</h3>
            <p class="text-[13px] text-slate-500 leading-relaxed">
                Anda yakin ingin menghapus
                <span id="deleteModalName" class="font-bold text-[#1e293b]">pemain ini</span>?
                Data yang sudah dihapus tidak dapat dikembalikan.
            </p>
        </div>

        <form id="deleteForm" method="POST" action="" class="mt-6 flex items-center gap-3">
            @csrf
            @method('DELETE')
            <button type="button" data-close-modal class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-600 text-[13px] font-bold rounded-xl transition">
                Batal
            </button>
            <button type="submit" id="deleteSubmitBtn" class="flex-1 px-4 py-2.5 bg-rose-500 hover:bg-rose-600 active:scale-95 text-white text-[13px] font-bold rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                Ya, Hapus
            </button>
        </form>
    </div>
</div>

<!-- Lucide Icons (hapus baris ini jika layouts.app sudah memuat Lucide) -->
<script src="https://unpkg.com/lucide@latest"></script>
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

        const modal      = document.getElementById('deleteModal');
        const form       = document.getElementById('deleteForm');
        const nameEl     = document.getElementById('deleteModalName');
        const submitBtn  = document.getElementById('deleteSubmitBtn');

        function openModal(action, name) {
            form.setAttribute('action', action);
            nameEl.textContent = name ? '"' + name + '"' : 'pemain ini';
            modal.classList.remove('invisible');
            // paksa reflow agar transisi berjalan
            void modal.offsetWidth;
            modal.classList.remove('is-hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            modal.classList.add('is-hidden');
            document.body.style.overflow = '';
            setTimeout(function () {
                if (modal.classList.contains('is-hidden')) modal.classList.add('invisible');
            }, 200);
        }

        // Buka modal saat tombol hapus diklik
        document.querySelectorAll('.btn-delete').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal(btn.dataset.action, btn.dataset.name);
            });
        });

        // Tutup modal (tombol Batal & klik backdrop)
        modal.querySelectorAll('[data-close-modal]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        // Tutup dengan tombol ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('is-hidden')) closeModal();
        });

        // Cegah double submit
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
        });
    });
</script>
@endsection