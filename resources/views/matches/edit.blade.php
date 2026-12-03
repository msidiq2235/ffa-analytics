@extends('layouts.app')
@section('title', 'Edit Match - FFA Analytics')
@section('header', 'Edit Pertandingan')
@section('subheader', 'Perbarui informasi pertandingan')
@section('header_action')
<a href="{{ route('matches.index') }}" class="bg-[#2d5096] hover:bg-[#183262] text-white px-5 py-2.5 rounded-xl text-[13px] font-bold transition-colors shadow-sm inline-flex items-center gap-2">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
    <span>Kembali</span>
</a>
@endsection
@section('content')

<!-- Tambahkan CDN Lucide Icons jika belum ada di layouts/app.blade.php -->
<script src="https://unpkg.com/lucide@latest"></script>

<div class="bg-white rounded-[20px] border border-slate-200 shadow-[0_2px_10px_rgb(0,0,0,0.02)] p-8 md:p-10">
<form action="{{ route('matches.update', $match->id) }}" method="POST">
@csrf
@method('PUT')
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
<p class="mt-1.5 text-xs text-slate-500">Otomatis: Upcoming sebelum kick-off, Live selama 90 menit, lalu Selesai. Override manual akan tetap berlaku sampai dikembalikan ke otomatis.</p>
@error('status_override')<p class="text-red-500 text-xs mt-1.5 font-medium">{{ $message }}</p>@enderror
</div>
</div>

<div class="mt-12 pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
<a href="{{ route('matches.index') }}" class="px-6 py-3 bg-white border border-slate-200 text-slate-600 text-[13px] font-bold rounded-xl hover:bg-slate-50 transition-colors inline-flex items-center gap-2">
    <i data-lucide="x" class="w-4 h-4"></i>
    <span>Batal</span>
</a>
<button type="submit" class="px-6 py-3 bg-[#2d5096] hover:bg-[#183262] text-white text-[13px] font-bold rounded-xl transition-colors shadow-sm active:scale-95 inline-flex items-center gap-2">
    <i data-lucide="check" class="w-4 h-4"></i>
    <span>Update Data</span>
</button>
</div>
</form>
</div>

<!-- Inisialisasi Lucide Icons -->
<script>
    lucide.createIcons();
</script>
@endsection