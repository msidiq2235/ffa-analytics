@extends('layouts.app')
@section('title', 'Tambah Pertandingan - FFA Analytics')
@section('header', 'Tambah Pertandingan')
@section('subheader', 'Kelola jadwal pertandingan akademi')
@section('content')

<!-- Tambahkan CDN Lucide Icons jika belum ada di layouts/app.blade.php -->
<script src="https://unpkg.com/lucide@latest"></script>

<div class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_2px_10px_rgb(0,0,0,0.02)]">
    <div class="flex items-center gap-2 border-b border-slate-100 bg-white px-4 py-5 sm:px-6">
        <i data-lucide="calendar-plus" class="w-4 h-4 text-[#4062D6]"></i>
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Informasi Pertandingan</h3>
    </div>
    
    <form action="{{ route('matches.store') }}" method="POST" class="p-4 sm:p-6" data-loading-form>
        @csrf
        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-[13px] text-rose-700">
                <p class="mb-1 font-bold">Periksa kembali data pertandingan:</p>
                <ul class="list-inside list-disc">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
            <!-- Kolom Kiri -->
            <div class="space-y-6">
                <div>
                    <label for="title_search" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="shield" class="w-3.5 h-3.5 text-[#4062D6]"></i>
                        <span>Nama Tim</span>
                    </label>
                    <!-- Combobox dengan fitur pencarian: ketik untuk mencari, lalu pilih dari daftar -->
                    <div class="relative" id="team-combobox">
                        <input type="hidden" id="title" name="title" value="{{ old('title') }}">
                        <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" id="title_search" autocomplete="off" placeholder="Cari / ketik nama tim..." value="{{ old('title') }}" required
                               role="combobox" aria-expanded="false" aria-controls="team-options"
                               class="w-full pl-11 pr-10 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 placeholder-slate-300 focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm">
                        <div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </div>
                        <ul id="team-options" role="listbox" class="hidden absolute z-30 left-0 right-0 mt-2 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1"></ul>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">Ketik untuk mencari, lalu pilih tim dari daftar.</p>
                    @error('title')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="match_type_id" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="trophy" class="w-3.5 h-3.5 text-[#4062D6]"></i>
                        <span>Jenis Pertandingan</span>
                    </label>
                    <div class="relative">
                        <select id="match_type_id" name="match_type_id" required class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm cursor-pointer">
                            <option value="">Pilih Jenis Pertandingan</option>
                            @foreach($matchTypes as $matchType)
                                <option value="{{ $matchType->id }}" {{ old('match_type_id') == $matchType->id ? 'selected' : '' }}>
                                    {{ $matchType->display_name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </div>
                    </div>
                    @error('match_type_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                    @if($matchTypes->isEmpty())
                        <p class="mt-1.5 text-[11px] text-amber-600">Tambahkan jenis pertandingan terlebih dahulu.</p>
                    @endif
                </div>
                
                <div>
                    <label for="opponent" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-rose-500"></i>
                        <span>Tim Lawan</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="user-x" class="w-4 h-4"></i>
                        </div>
                        <input type="text" id="opponent" name="opponent" value="{{ old('opponent') }}" placeholder="Nama Tim Lawan" required
                               class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 placeholder-slate-300 focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm">
                    </div>
                </div>

                <div>
                    <label for="formation" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-[#4062D6]"></i>
                        <span>Formasi</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="grid" class="w-4 h-4"></i>
                        </div>
                        <select id="formation" name="formation" required 
                                class="w-full pl-11 pr-10 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm cursor-pointer">
                            <option value="" disabled selected class="text-slate-300">Pilih Formasi</option>
                            <option value="4-3-3" {{ old('formation') == '4-3-3' ? 'selected' : '' }}>4-3-3</option>
                            <option value="4-4-2" {{ old('formation') == '4-4-2' ? 'selected' : '' }}>4-4-2</option>
                            <option value="3-5-2" {{ old('formation') == '3-5-2' ? 'selected' : '' }}>3-5-2</option>
                            <option value="4-2-3-1" {{ old('formation') == '4-2-3-1' ? 'selected' : '' }}>4-2-3-1</option>
                            <option value="3-4-3" {{ old('formation') == '3-4-3' ? 'selected' : '' }}>3-4-3</option>
                        </select>
                        <div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan -->
            <div class="space-y-6">
                <div>
                    <label for="match_date" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#4062D6]"></i>
                        <span>Tanggal Pertandingan</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </div>
                        <input type="datetime-local" id="match_date" name="match_date" value="{{ old('match_date') }}" required
                               class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm">
                    </div>
                </div>

                <div>
                    <label for="venue" class="block text-[12px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#4062D6]"></i>
                        <span>Tempat Pertandingan</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="navigation" class="w-4 h-4"></i>
                        </div>
                        <input type="text" id="venue" name="venue" value="{{ old('venue') }}" required placeholder="Contoh: Stadion Mandala Krida"
                               class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-[13px] text-slate-700 placeholder-slate-300 focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-all shadow-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="mt-8 flex flex-col-reverse items-stretch justify-end gap-3 border-t border-slate-100 pt-6 sm:mt-12 sm:flex-row sm:items-center">
            <a href="{{ route('matches.index') }}" 
               class="px-6 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[13px] font-bold rounded-xl transition-colors shadow-sm text-center flex items-center gap-2">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Batal</span>
            </a>
            <button type="submit" data-loading-button data-loading-label="Menyimpan..."
                    class="px-6 py-2.5 bg-[#4062D6] hover:bg-[#3251b5] disabled:cursor-wait disabled:opacity-70 text-white text-[13px] font-bold rounded-xl transition-colors shadow-sm active:scale-95 flex items-center justify-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span data-submit-label>Simpan Pertandingan</span>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const clubs = @json($clubs->pluck('name')->values());
    const input = document.getElementById('title_search');
    const hidden = document.getElementById('title');
    const list = document.getElementById('team-options');
    let active = -1;
    let visible = [];

    function setValidity() {
        input.setCustomValidity(hidden.value ? '' : 'Pilih nama tim dari daftar.');
    }

    function render() {
        const q = input.value.trim().toLowerCase();
        visible = clubs.filter(n => n.toLowerCase().includes(q));
        active = -1;
        list.innerHTML = '';
        if (visible.length === 0) {
            const li = document.createElement('li');
            li.className = 'px-4 py-3 text-[12px] text-slate-400';
            li.textContent = 'Tim tidak ditemukan';
            list.appendChild(li);
            return;
        }
        visible.forEach((name, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.dataset.index = i;
            li.className = 'px-4 py-2.5 text-[13px] text-slate-700 cursor-pointer hover:bg-blue-50 hover:text-[#4062D6]';
            li.textContent = name;
            li.addEventListener('mousedown', e => { e.preventDefault(); choose(name); });
            list.appendChild(li);
        });
    }

    function highlight() {
        Array.from(list.children).forEach((li, i) => {
            li.classList.toggle('bg-blue-50', i === active);
            li.classList.toggle('text-[#4062D6]', i === active);
            if (i === active) li.scrollIntoView({ block: 'nearest' });
        });
    }

    function open() { render(); list.classList.remove('hidden'); input.setAttribute('aria-expanded', 'true'); }
    function close() { list.classList.add('hidden'); input.setAttribute('aria-expanded', 'false'); }

    function choose(name) {
        input.value = name;
        hidden.value = name;
        setValidity();
        close();
    }

    input.addEventListener('focus', open);
    input.addEventListener('input', () => {
        const exact = clubs.find(n => n.toLowerCase() === input.value.trim().toLowerCase());
        hidden.value = exact || '';
        setValidity();
        open();
    });
    input.addEventListener('keydown', e => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (list.classList.contains('hidden')) open();
            active = Math.min(active + 1, visible.length - 1);
            highlight();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            active = Math.max(active - 1, 0);
            highlight();
        } else if (e.key === 'Enter') {
            if (!list.classList.contains('hidden') && active >= 0 && visible[active]) {
                e.preventDefault();
                choose(visible[active]);
            }
        } else if (e.key === 'Escape') {
            close();
        }
    });
    input.addEventListener('blur', () => {
        setTimeout(() => {
            close();
            if (hidden.value) input.value = hidden.value;
        }, 100);
    });
    document.addEventListener('click', e => { if (!document.getElementById('team-combobox').contains(e.target)) close(); });

    if (hidden.value && !clubs.includes(hidden.value)) { hidden.value = ''; input.value = ''; }
    setValidity();

    // Inisialisasi Lucide Icons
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
})();
</script>
@endsection