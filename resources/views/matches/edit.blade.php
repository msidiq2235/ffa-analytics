@extends('layouts.app')
@section('title', 'Edit Match - FFA Analytics')
@section('header', 'Edit Pertandingan')
@section('subheader', 'Perbarui informasi pertandingan')
@section('content')

<!-- Tambahkan CDN Lucide Icons jika belum ada di layouts/app.blade.php -->
<script src="https://unpkg.com/lucide@latest"></script>

<div class="min-w-0 rounded-[20px] border border-slate-200 bg-white p-4 shadow-[0_2px_10px_rgb(0,0,0,0.02)] sm:p-6 md:p-8">
<form action="{{ route('matches.update', $match->id) }}" method="POST" data-loading-form>
@csrf
@method('PUT')
@if($errors->any())
<div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-[13px] text-rose-700">
    <p class="mb-1 font-bold">Periksa kembali data pertandingan:</p>
    <ul class="list-inside list-disc">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif
<div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
<div>
<label for="title" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="shield" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Nama Tim</span>
</label>
<div class="relative">
<select id="title" name="title" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm cursor-pointer">
<option value="" disabled class="text-slate-400">Pilih Nama Tim</option>
@foreach($clubs as $club)
    <option value="{{ $club->name }}" {{ old('title', $match->title) == $club->name ? 'selected' : '' }}>
        {{ $club->name }}
    </option>
@endforeach
</select>
<div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
<i data-lucide="chevron-down" class="w-4 h-4"></i>
</div>
</div>
@error('title')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>

<div>
<label for="match_type_id" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="trophy" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Jenis Pertandingan</span>
</label>
<div class="relative">
<select id="match_type_id" name="match_type_id" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm cursor-pointer">
<option value="">Pilih Jenis Pertandingan</option>
@foreach($matchTypes as $matchType)
    <option value="{{ $matchType->id }}" {{ old('match_type_id', $match->match_type_id) == $matchType->id ? 'selected' : '' }}>
        {{ $matchType->display_name }}
    </option>
@endforeach
</select>
<div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
<i data-lucide="chevron-down" class="w-4 h-4"></i>
</div>
</div>
@error('match_type_id')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
@if($matchTypes->isEmpty())
    <p class="mt-1.5 text-xs text-amber-600">Tambahkan jenis pertandingan terlebih dahulu.</p>
@endif
</div>

<div>
<label for="match_date" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Tanggal Pertandingan</span>
</label>
<input type="datetime-local" id="match_date" name="match_date" value="{{ old('match_date', \Carbon\Carbon::parse($match->match_date)->format('Y-m-d\TH:i')) }}" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm">
@error('match_date')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>

<div>
<label for="opponent" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-rose-500"></i>
    <span>Tim Lawan</span>
</label>
<input type="text" id="opponent" name="opponent" value="{{ old('opponent', $match->opponent) }}" placeholder="Nama Tim Lawan" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] placeholder-slate-400 focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm">
@error('opponent')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>

<div>
<label for="venue" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Tempat Pertandingan</span>
</label>
<input type="text" id="venue" name="venue" value="{{ old('venue', $match->venue) }}" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm">
@error('venue')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>

<div>
<label for="formation" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Formasi</span>
</label>
<div class="relative">
<select id="formation" name="formation" required class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm cursor-pointer">
<option value="" disabled class="text-slate-400">Pilih Formasi</option>
<option value="4-3-3" {{ old('formation', $match->formation) == '4-3-3' ? 'selected' : '' }}>4-3-3</option>
<option value="4-4-2" {{ old('formation', $match->formation) == '4-4-2' ? 'selected' : '' }}>4-4-2</option>
<option value="3-5-2" {{ old('formation', $match->formation) == '3-5-2' ? 'selected' : '' }}>3-5-2</option>
<option value="4-2-3-1" {{ old('formation', $match->formation) == '4-2-3-1' ? 'selected' : '' }}>4-2-3-1</option>
<option value="3-4-3" {{ old('formation', $match->formation) == '3-4-3' ? 'selected' : '' }}>3-4-3</option>
</select>
<div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
<i data-lucide="chevron-down" class="w-4 h-4"></i>
</div>
</div>
@error('formation')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>

<div class="md:col-span-2">
    <p class="mb-2 flex items-center gap-1.5 text-[13px] font-bold text-[#334155]">
        <i data-lucide="trophy" class="h-3.5 w-3.5 text-[#4062D6]"></i>
        <span>Hasil Skor Akhir</span>
    </p>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="home_score" class="mb-2 block text-[12px] font-semibold text-slate-600">{{ $match->title ?: 'Skor Tim' }}</label>
            <input type="number" id="home_score" name="home_score" min="0" max="99" step="1" inputmode="numeric" value="{{ old('home_score', $match->home_score) }}" class="w-full rounded-xl border border-[#e2e8f0] bg-white px-4 py-3 text-[13px] text-[#334155] shadow-sm transition-shadow focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]">
            @error('home_score')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="away_score" class="mb-2 block text-[12px] font-semibold text-slate-600">{{ $match->opponent ?: 'Skor Lawan' }}</label>
            <input type="number" id="away_score" name="away_score" min="0" max="99" step="1" inputmode="numeric" value="{{ old('away_score', $match->away_score) }}" class="w-full rounded-xl border border-[#e2e8f0] bg-white px-4 py-3 text-[13px] text-[#334155] shadow-sm transition-shadow focus:border-[#4062D6] focus:outline-none focus:ring-1 focus:ring-[#4062D6]">
            @error('away_score')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="mt-1.5 text-xs text-slate-500">Kosongkan kedua kolom jika skor akhir belum tersedia.</p>
</div>

<div>
<label for="status_override" class="block text-[13px] font-bold text-[#334155] mb-2 flex items-center gap-1.5">
    <i data-lucide="activity" class="w-3.5 h-3.5 text-[#4062D6]"></i>
    <span>Override Status (Opsional)</span>
</label>
<div class="relative">
<select id="status_override" name="status_override" class="w-full px-4 py-3 bg-white border border-[#e2e8f0] rounded-xl text-[13px] text-[#334155] appearance-none focus:outline-none focus:border-[#4062D6] focus:ring-1 focus:ring-[#4062D6] transition-shadow shadow-sm cursor-pointer">
<option value="" {{ old('status_override', $match->status_override) == '' ? 'selected' : '' }}>Otomatis berdasarkan jadwal</option>
<option value="Upcoming" {{ old('status_override', $match->status_override) == 'Upcoming' ? 'selected' : '' }}>Upcoming (manual)</option>
<option value="Live" {{ old('status_override', $match->status_override) == 'Live' ? 'selected' : '' }}>Live (manual)</option>
<option value="Selesai" {{ old('status_override', $match->status_override) == 'Selesai' ? 'selected' : '' }}>Selesai (manual)</option>
</select>
<div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-slate-400">
<i data-lucide="chevron-down" class="w-4 h-4"></i>
</div>
</div>
<p class="mt-1.5 text-xs text-slate-500">Otomatis: Upcoming sebelum kick-off, lalu Live hingga babak 2 selesai (maksimal menit 100). Babak 1 berakhir maksimal menit 55 dan babak 2 dimulai dari menit 45. Override manual akan tetap berlaku sampai dikembalikan ke otomatis.</p>
@error('status_override')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>
</div>

<div class="mt-8 flex flex-col-reverse items-stretch justify-end gap-3 border-t border-slate-100 pt-6 sm:mt-12 sm:flex-row sm:items-center">
<a href="{{ route('matches.index') }}" class="px-6 py-3 bg-white border border-slate-200 text-slate-600 text-[13px] font-bold rounded-xl hover:bg-slate-50 transition-colors inline-flex items-center gap-2">
    <i data-lucide="x" class="w-4 h-4"></i>
    <span>Batal</span>
</a>
<button type="submit" data-loading-button data-loading-label="Memperbarui..." class="px-6 py-3 bg-[#4062D6] hover:bg-[#3251b5] disabled:cursor-wait disabled:opacity-70 text-white text-[13px] font-bold rounded-xl transition-colors shadow-sm active:scale-95 inline-flex items-center justify-center gap-2">
    <i data-lucide="check" class="w-4 h-4"></i>
    <span data-submit-label>Update Data</span>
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