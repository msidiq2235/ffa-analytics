<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'FFA Analytics')</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<!-- Tambahan CDN Lucide Icons -->
<script src="https://unpkg.com/lucide@latest"></script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
body { font-family: 'Inter', sans-serif; }
#sidebar.is-collapsed .sidebar-text { display: none; }
#sidebar.is-collapsed .sidebar-item { justify-content: center; padding-left: 0; padding-right: 0; }
#sidebar.is-collapsed .sidebar-header { padding-left: 0; padding-right: 0; justify-content: center; border-bottom: 1px solid rgba(255,255,255,0.05); }
#sidebar.is-collapsed .sidebar-title { font-size: 0; text-align: center; margin-bottom: 0.5rem; }
#sidebar.is-collapsed .sidebar-title::after { content: "•••"; font-size: 10px; letter-spacing: 2px; color: rgba(191, 219, 254, 0.4); }
#sidebar.is-collapsed .sidebar-profile-container { flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem; }
</style>
</head>
<body class="bg-[#F8FAFC] min-h-screen text-slate-800 antialiased">
@php
$realRole = auth()->user()->role ?? 'Super Admin';
$activeRole = in_array($realRole, ['Super Admin', 'Admin'], true)
? session('active_role', $realRole)
: $realRole;
$isPlayerRole = $realRole === 'Pemain';
$mobileHeader = trim($__env->yieldContent('mobile_header'));
$mobileSubheader = trim($__env->yieldContent('mobile_subheader'));
if ($mobileHeader === '') {
    $mobileHeader = trim($__env->yieldContent('header', 'Dashboard'));
}
if ($mobileSubheader === '') {
    $mobileSubheader = trim($__env->yieldContent('subheader'));
}
@endphp
<div class="flex min-h-screen overflow-hidden">
<aside id="sidebar" class="{{ $isPlayerRole ? 'hidden lg:flex' : 'flex' }} w-64 bg-[#183262] text-slate-300 flex-col shrink-0 min-h-screen z-20 transition-all duration-300 ease-in-out">
<div class="h-20 flex items-center px-6 border-b border-white/10 shrink-0 sidebar-header transition-all">
<div class="flex items-center gap-3 sidebar-item w-full">
<div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
<img src="{{ asset('images/logo-ffa.png') }}" alt="FFA Logo" class="w-7 h-7 object-contain block max-w-full h-auto">
</div>
<div class="flex flex-col sidebar-text overflow-hidden whitespace-nowrap">
<span class="text-sm font-bold text-white leading-tight tracking-wide">FFA Analytics</span>
<span class="text-[9px] font-black text-blue-200/60 tracking-widest uppercase">Pro Suite Platform</span>
</div>
</div>
</div>
<div class="flex-1 overflow-y-auto px-4 py-6 space-y-6 scrollbar-hide">
<div>
<p class="px-3 text-[10px] font-bold text-blue-200/50 uppercase tracking-widest mb-3 sidebar-title whitespace-nowrap transition-all">Menu Utama</p>
<ul class="space-y-1">
<li>
<a href="{{ route('dashboard') }}" title="Dashboard" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('dashboard') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="layout-dashboard" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Dashboard</span>
</a>
</li>
@if($activeRole === 'Super Admin')
<li>
<a href="{{ route('users.index') }}" title="Kelola User" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('users.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="users" class="w-4 h-4 {{ request()->routeIs('users.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Kelola User</span>
</a>
</li>
@endif
</ul>
</div>

<!-- MANAJEMEN TIM: Disesuaikan agar Analis bisa melihat Jadwal Pertandingan -->
@if(in_array($activeRole, ['Super Admin', 'Pelatih', 'Analis']) || $realRole === 'Admin')
<div>
<p class="px-3 text-[10px] font-bold text-blue-200/50 uppercase tracking-widest mb-3 sidebar-title whitespace-nowrap transition-all">Manajemen Tim</p>
<ul class="space-y-1">
@if(in_array($realRole, ['Admin', 'Super Admin'], true))
<li>
<a href="{{ route('match-types.index') }}" title="Jenis Pertandingan" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('match-types.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="trophy" class="w-4 h-4 {{ request()->routeIs('match-types.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Jenis Pertandingan</span>
</a>
</li>
@endif
<li>
<a href="{{ route('matches.index') }}" title="Jadwal & Match" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('matches.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="calendar" class="w-4 h-4 {{ request()->routeIs('matches.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Jadwal Pertandingan</span>
</a>
</li>

{{-- Profil Tim & Database Pemain hanya untuk Super Admin dan Pelatih (Analis fokus ke match & performance) --}}
@if(in_array($activeRole, ['Super Admin', 'Pelatih']))
<li>
<a href="{{ route('clubs.index') }}" title="Profil Klub" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('clubs.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="shield" class="w-4 h-4 {{ request()->routeIs('clubs.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Profil Tim</span>
</a>
</li>
<li>
<a href="{{ route('players.index') }}" title="Database Pemain" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('players.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('players.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Database Pemain</span>
</a>
</li>
@endif
</ul>
</div>
@endif

<div>
<p class="px-3 text-[10px] font-bold text-blue-200/50 uppercase tracking-widest mb-3 sidebar-title whitespace-nowrap transition-all">Analitik</p>
<ul class="space-y-1">
<li>
<a href="{{ route('performa.index') }}" title="Performance" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('performa.index', 'performa.show', 'reports.player.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="bar-chart-3" class="w-4 h-4 {{ request()->routeIs('performa.index', 'performa.show', 'reports.player.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Performance</span>
</a>
</li>
@if(in_array($activeRole, ['Super Admin', 'Pelatih', 'Analis']))
<li>
<a href="{{ route('reports.index') }}" title="Export Laporan" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all text-xs font-medium {{ request()->routeIs('reports.*') ? 'bg-white/15 text-white' : 'text-blue-100/70 hover:text-white hover:bg-white/10' }}">
<i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Export Laporan</span>
</a>
</li>
@endif
</ul>
</div>
</div>
<div class="p-4 border-t border-white/10 shrink-0 transition-all">
<div class="flex items-center gap-3 mb-3 sidebar-profile-container sidebar-item">
<div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-xs font-bold text-white relative shrink-0 shadow-sm">
{{ substr(auth()->user()->name ?? 'S', 0, 1) }}
<div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-400 border-2 border-[#183262] rounded-full"></div>
</div>
<div class="overflow-hidden sidebar-text whitespace-nowrap w-full">
<p class="text-xs font-bold text-white truncate">{{ auth()->user()->name ?? 'Super Admin FFA' }}</p>
<p class="text-[9px] font-bold text-yellow-400 uppercase tracking-widest mt-0.5">{{ $activeRole }}</p>
</div>
</div>
@if(in_array($realRole, ['Super Admin', 'Admin'], true))
<div class="mb-3 sidebar-text transition-all">
<form action="{{ route('switch.role') }}" method="POST" id="roleSwitchForm">
@csrf
<div class="relative">
<select name="active_role" onchange="this.form.submit()" class="w-full bg-black/20 hover:bg-black/30 border border-white/10 text-blue-100 text-[10px] font-semibold py-2 pl-3 pr-7 rounded-lg appearance-none focus:outline-none focus:border-blue-500/50 transition-colors cursor-pointer">
@if($realRole === 'Admin')
<option value="Admin" class="text-slate-800" {{ $activeRole == 'Admin' ? 'selected' : '' }}>Mode: Admin</option>
@else
<option value="Super Admin" class="text-slate-800" {{ $activeRole == 'Super Admin' ? 'selected' : '' }}>Mode: Super Admin</option>
@endif
<option value="Pelatih" class="text-slate-800" {{ $activeRole == 'Pelatih' ? 'selected' : '' }}>Mode: Pelatih</option>
<option value="Analis" class="text-slate-800" {{ $activeRole == 'Analis' ? 'selected' : '' }}>Mode: Analis</option>
<option value="Pemain" class="text-slate-800" {{ $activeRole == 'Pemain' ? 'selected' : '' }}>Mode: Pemain</option>
</select>
<div class="absolute inset-y-0 right-2.5 flex items-center pointer-events-none text-blue-200/50">
<i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
</div>
</div>
</form>
</div>
@endif
<div class="space-y-1">
<a href="{{ route('profile.index') }}" title="Pengaturan Akun" class="flex items-center gap-2 px-2.5 py-2 rounded-lg transition-colors sidebar-item {{ request()->routeIs('profile.*') ? 'bg-white/15 text-white font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 font-medium' }} text-[11px]">
<i data-lucide="settings" class="w-3.5 h-3.5 shrink-0 {{ request()->routeIs('profile.*') ? 'text-blue-300' : '' }}"></i>
<span class="sidebar-text whitespace-nowrap">Pengaturan Akun</span>
</a>
<form method="POST" action="{{ route('logout') }}">
@csrf
<button type="submit" title="Keluar Sistem" class="w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-rose-300 hover:text-white hover:bg-rose-500/20 text-[11px] font-medium transition-colors text-left sidebar-item">
<i data-lucide="log-out" class="w-3.5 h-3.5 shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Keluar Sistem</span>
</button>
</form>
</div>
</div>
</aside>
<script>
if (localStorage.getItem('sidebar_state') === 'collapsed') {
const sidebar = document.getElementById('sidebar');
sidebar.classList.remove('w-64');
sidebar.classList.add('w-20', 'is-collapsed');
sidebar.classList.remove('transition-all', 'duration-300');
setTimeout(() => { sidebar.classList.add('transition-all', 'duration-300'); }, 50);
}
</script>
<div class="flex-1 flex flex-col h-screen overflow-hidden">
@if($isPlayerRole)
<section class="lg:hidden shrink-0 rounded-b-[24px] bg-[#183262] px-5 pb-6 pt-4 text-white">
    <div class="flex h-12 items-center justify-between">
        <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl text-white transition hover:bg-white/10" aria-label="Buka menu" aria-controls="player-mobile-menu" aria-expanded="false" onclick="togglePlayerMobileMenu()">
            <i data-lucide="menu" class="h-6 w-6"></i>
        </button>
        <div class="text-center">
            <p class="text-base font-extrabold tracking-wide">FFA Analytics</p>
            <p class="mt-0.5 text-[9px] font-semibold uppercase tracking-[.2em] text-blue-200">Pro Suite Platform</p>
        </div>
        <button type="button" class="relative flex h-10 w-10 items-center justify-center rounded-xl text-white" aria-label="Notifikasi">
            <i data-lucide="bell" class="h-5 w-5"></i>
            <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-rose-500"></span>
        </button>
    </div>
    <div class="mt-5">
        <h1 class="text-[22px] font-bold leading-tight">{{ $mobileHeader }}</h1>
        @if($mobileSubheader !== '')
            <p class="mt-1.5 text-sm leading-5 text-blue-100">{{ $mobileSubheader }}</p>
        @endif
    </div>
</section>
@endif
<header class="{{ $isPlayerRole ? 'hidden lg:flex' : 'flex' }} h-20 bg-white border-b border-slate-200 items-center justify-between px-8 shrink-0">
<div class="flex items-center gap-4">
<button onclick="toggleSidebar()" class="text-slate-400 hover:text-slate-600 focus:outline-none transition-transform active:scale-95">
<i data-lucide="menu" class="w-6 h-6"></i>
</button>
<div class="flex flex-col">
<h2 class="text-xl font-bold text-slate-800 tracking-tight">@yield('header', 'Dashboard')</h2>
<p class="text-xs text-slate-400 font-medium mt-0.5">@yield('subheader')</p>
</div>
</div>
<div>
@yield('header_action')
</div>
</header>
<main class="flex-1 overflow-y-auto {{ $isPlayerRole ? 'p-4 pb-24 lg:p-8' : 'p-8' }} bg-[#F8FAFC]">
@yield('content')
</main>
@if($isPlayerRole)
<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t border-slate-200 bg-white px-3 pb-2 pt-2 shadow-[0_-4px_18px_rgba(15,23,42,0.06)] lg:hidden" aria-label="Navigasi pemain">
    <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-1 py-1 text-[10px] font-medium {{ request()->routeIs('dashboard') ? 'text-blue-600' : 'text-slate-400' }}">
        <i data-lucide="house" class="h-5 w-5"></i>
        <span>Home</span>
        @if(request()->routeIs('dashboard'))<span class="h-1 w-1 rounded-full bg-blue-600"></span>@endif
    </a>
    <a href="{{ route('performa.index') }}" class="flex flex-col items-center gap-1 py-1 text-[10px] font-medium {{ request()->routeIs('performa.*', 'reports.player.*') ? 'text-blue-600' : 'text-slate-400' }}">
        <i data-lucide="chart-no-axes-column-increasing" class="h-5 w-5"></i>
        <span>Performa</span>
        @if(request()->routeIs('performa.*', 'reports.player.*'))<span class="h-1 w-1 rounded-full bg-blue-600"></span>@endif
    </a>
    <a href="{{ route('profile.index') }}" class="flex flex-col items-center gap-1 py-1 text-[10px] font-medium {{ request()->routeIs('profile.*') ? 'text-blue-600' : 'text-slate-400' }}">
        <i data-lucide="user-round" class="h-5 w-5"></i>
        <span>Profil</span>
        @if(request()->routeIs('profile.*'))<span class="h-1 w-1 rounded-full bg-blue-600"></span>@endif
    </a>
</nav>
@endif
</div>
</div>
@if($isPlayerRole)
<div id="player-mobile-menu" class="fixed inset-0 z-50 hidden lg:hidden" role="dialog" aria-modal="true" aria-label="Menu pemain">
    <button type="button" class="absolute inset-0 h-full w-full bg-slate-950/45" aria-label="Tutup menu" onclick="togglePlayerMobileMenu(false)"></button>
    <aside class="relative flex h-full w-[min(82vw,20rem)] flex-col bg-[#183262] px-5 py-6 text-blue-100 shadow-2xl">
        <div class="flex items-center gap-3 border-b border-white/10 pb-6">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-xl font-bold text-white">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'P', 0, 1)) }}</span>
            <div class="min-w-0">
                <p class="truncate text-base font-bold text-white">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-xs font-medium uppercase tracking-wider text-blue-200">Pemain</p>
            </div>
            <button type="button" class="ml-auto flex h-9 w-9 items-center justify-center rounded-lg text-blue-200 hover:bg-white/10" aria-label="Tutup menu" onclick="togglePlayerMobileMenu(false)">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <nav class="mt-7 space-y-2" aria-label="Menu utama pemain">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="house" class="h-5 w-5"></i> Dashboard
            </a>
            <a href="{{ route('performa.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-sm font-semibold {{ request()->routeIs('performa.*', 'reports.player.*') ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="chart-no-axes-column-increasing" class="h-5 w-5"></i> Laporan Performa
            </a>
        </nav>
        <div class="mt-auto space-y-2 border-t border-white/10 pt-5">
            <a href="{{ route('profile.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-sm font-semibold {{ request()->routeIs('profile.*') ? 'bg-white/10 text-white' : 'text-blue-100 hover:bg-white/10' }}">
                <i data-lucide="settings" class="h-5 w-5"></i> Pengaturan Akun
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-4 py-3.5 text-left text-sm font-semibold text-rose-300 hover:bg-rose-500/10">
                    <i data-lucide="log-out" class="h-5 w-5"></i> Keluar Sistem
                </button>
            </form>
        </div>
    </aside>
</div>
@endif
<script>
function toggleSidebar() {
const sidebar = document.getElementById('sidebar');
sidebar.classList.toggle('w-64');
sidebar.classList.toggle('w-20');
sidebar.classList.toggle('is-collapsed');
if (sidebar.classList.contains('is-collapsed')) {
localStorage.setItem('sidebar_state', 'collapsed');
} else {
localStorage.setItem('sidebar_state', 'expanded');
}
}

function togglePlayerMobileMenu(forceOpen) {
    const menu = document.getElementById('player-mobile-menu');
    if (!menu) return;
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : menu.classList.contains('hidden');
    menu.classList.toggle('hidden', !shouldOpen);
    document.body.classList.toggle('overflow-hidden', shouldOpen);
    const trigger = document.querySelector('[aria-controls="player-mobile-menu"]');
    if (trigger) trigger.setAttribute('aria-expanded', String(shouldOpen));
}

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') togglePlayerMobileMenu(false);
});

// Inisialisasi Lucide Icons
document.addEventListener("DOMContentLoaded", function() {
    lucide.createIcons();
});
</script>
</body>
</html>