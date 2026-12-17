@extends('layouts.app')
@section('title', 'Edit Line-Up - FFA Analytics')
@section('header', 'Edit Line-Up')
@section('subheader', 'Kelola jadwal dan susunan pemain pertandingan akademi')
@section('content')

<!-- Tambahkan CDN Lucide Icons jika belum ada di layouts/app.blade.php -->
<script src="https://unpkg.com/lucide@latest"></script>

@php
    $formationOptions = ['4-3-3', '4-4-2', '3-5-2', '4-2-3-1', '3-4-3'];
    $selectedFormation = old('formation', $match->formation);
    if (!in_array($selectedFormation, $formationOptions, true)) {
        $selectedFormation = $formationOptions[0];
    }
@endphp

<div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_2px_10px_rgb(0,0,0,0.02)]">
    <div class="flex items-center gap-2 border-b border-slate-100 bg-white px-4 py-5 sm:px-6">
        <i data-lucide="users" class="w-4 h-4 text-[#4062D6]"></i>
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">SET LINE-UP TIM</h3>
    </div>
    
    <form action="{{ route('matches.lineup.update', $match->id) }}" method="POST" class="min-w-0 p-4 sm:p-6" data-loading-form>
        @csrf
        @method('PUT')
        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-[13px] text-rose-700">
                <p class="mb-1 font-bold">Periksa kembali susunan pemain:</p>
                <ul class="list-inside list-disc">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-[15px] font-bold text-[#1e293b]">Daftar Pemain Aktif</h4>
                <p class="text-[11px] text-slate-400 font-medium">Pilih pemain yang dibawa dan tentukan posisi bermainnya di pertandingan ini.</p>
            </div>
            
            <!-- Pilihan Formasi Tim -->
            <div class="w-full md:w-auto max-w-[250px]">
                <label for="formation" class="block text-[11px] font-bold text-slate-400 mb-1 flex items-center gap-1">
                    <i data-lucide="layout-grid" class="w-3 h-3 text-[#4062D6]"></i>
                    <span>Formasi Tim</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="grid" class="w-4 h-4"></i>
                    </div>
                    <select id="formation" name="formation" required
                            class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-9 text-[12px] text-slate-700 shadow-sm transition-all focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6] cursor-pointer">
                        @foreach($formationOptions as $formationOption)
                        <option value="{{ $formationOption }}" {{ $selectedFormation === $formationOption ? 'selected' : '' }}>{{ $formationOption }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-10 min-w-0 overflow-x-auto">
            <table class="w-full min-w-[640px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="py-3 px-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[10%]">BAWA</th>
                        <th class="py-3 px-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[35%]">NAMA PEMAIN</th>
                        <th class="py-3 px-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[15%]">NO. PUNGGUNG</th>
                        <th class="py-3 px-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-[40%]">POSISI DI PERTANDINGAN</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($players ?? [] as $player)
                    @php
                        // Mengecek apakah pemain ini sudah dipilih sebelumnya di database
                        $isSel = in_array($player->id, $selectedPlayerIds ?? []);
                        // Mengambil posisi pivot jika sudah ada
                        $pivotPos = $isSel ? optional($match->players->find($player->id))->pivot->position : $player->position;
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <!-- Checkbox: Menggunakan format players[ID][selected] sesuai controller -->
                        <td class="py-4 px-4">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="players[{{ $player->id }}][selected]" value="1" {{ $isSel ? 'checked' : '' }}
                                       class="w-5 h-5 text-[#4062D6] border-slate-200 rounded focus:ring-[#4062D6] cursor-pointer">
                            </label>
                        </td>
                        <!-- Nama Pemain -->
                        <td class="py-4 px-4 text-[13px] font-bold text-[#1e293b]">
                            {{ $player->name }}
                        </td>
                        <!-- Nomor Punggung -->
                        <td class="py-4 px-4 text-[12px] font-bold text-[#1e293b]">
                            #{{ $player->jersey_number ?? '-' }}
                        </td>
                        <!-- Dropdown Posisi: Ditambahkan opsi AM, DM, RB, LB -->
                        <td class="py-4 px-4">
                            <div class="relative w-full max-w-[220px]">
                                <select name="players[{{ $player->id }}][position]" 
                                        class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-[12px] text-slate-700 appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm cursor-pointer">
                                    <option value="" disabled>Pilih Posisi</option>
                                    <option value="ST" {{ $pivotPos == 'ST' ? 'selected' : '' }}>ST</option>
                                    <option value="AM" {{ $pivotPos == 'AM' ? 'selected' : '' }}>AM</option>
                                    <option value="RW" {{ $pivotPos == 'RW' ? 'selected' : '' }}>RW</option>
                                    <option value="LW" {{ $pivotPos == 'LW' ? 'selected' : '' }}>LW</option>
                                    <option value="CM" {{ $pivotPos == 'CM' ? 'selected' : '' }}>CM</option>
                                    <option value="DM" {{ $pivotPos == 'DM' ? 'selected' : '' }}>DM</option>
                                    <option value="RB" {{ $pivotPos == 'RB' ? 'selected' : '' }}>RB</option>
                                    <option value="CB" {{ $pivotPos == 'CB' ? 'selected' : '' }}>CB</option>
                                    <option value="LB" {{ $pivotPos == 'LB' ? 'selected' : '' }}>LB</option>
                                    <option value="GK" {{ $pivotPos == 'GK' ? 'selected' : '' }}>GK</option>
                                    <option value="Cadangan" {{ $pivotPos == 'Cadangan' ? 'selected' : '' }}>Cadangan</option>
                                </select>
                                <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400 text-[13px]">
                            Belum ada data pemain aktif yang terdaftar di sistem.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex flex-col-reverse items-stretch justify-end gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center">
            <a href="{{ route('matches.index') }}" 
               class="px-6 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[13px] font-bold rounded-xl transition-colors shadow-sm text-center inline-flex items-center gap-2">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Batal</span>
            </a>
            <button type="submit" data-loading-button data-loading-label="Menyimpan..."
                    class="px-6 py-2.5 bg-[#4062D6] hover:bg-[#3251b5] disabled:cursor-wait disabled:opacity-70 text-white text-[13px] font-bold rounded-xl transition-colors shadow-sm active:scale-95 inline-flex items-center justify-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span data-submit-label>Simpan Line-Up</span>
            </button>
        </div>
    </form>
</div>

<!-- Inisialisasi Lucide Icons -->
<script>
    if (window.lucide) lucide.createIcons();
    document.querySelectorAll('[data-loading-form]').forEach(form => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-loading-button]');
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('[data-submit-label]');
            if (label) label.textContent = button.dataset.loadingLabel;
        });
    });
</script>

@endsection