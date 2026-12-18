<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'FFA Analytics')</title>
<link rel="icon" type="image/png" href="{{ asset('images/logo-ffa.png') }}">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<!-- Tambahan CDN Lucide Icons -->
<script src="https://unpkg.com/lucide@latest"></script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
body { font-family: 'Inter', sans-serif; }
dialog#app-confirm-dialog { width: min(28rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); margin: auto; border: 0; padding: 0; }
dialog#app-confirm-dialog[open] { position: fixed; inset: 0; }
dialog#app-confirm-dialog::backdrop { background: rgb(15 23 42 / 0.55); backdrop-filter: blur(4px); }
#sidebar.is-collapsed .sidebar-text { display: none; }
#sidebar.is-collapsed .sidebar-item { justify-content: center; padding-left: 0; padding-right: 0; }
#sidebar.is-collapsed .sidebar-header { padding-left: 0; padding-right: 0; justify-content: center; border-bottom: 1px solid rgba(255,255,255,0.05); }
#sidebar.is-collapsed .sidebar-title { font-size: 0; text-align: center; margin-bottom: 0.5rem; }
#sidebar.is-collapsed .sidebar-title::after { content: "•••"; font-size: 10px; letter-spacing: 2px; color: rgba(191, 219, 254, 0.4); }
#sidebar.is-collapsed .sidebar-profile-container { flex-direction: column; align-items: center; justify-content: center; margin-bottom: 1rem; }
</style>
</head>
<body class="bg-[#F8FAFC] min-h-screen text-slate-800 antialiased {{ request()->routeIs('*.create', '*.edit') ? 'form-page' : '' }}">
@php
$realRole = auth()->user()->role ?? 'Super Admin';
$activeRole = in_array($realRole, ['Super Admin', 'Admin'], true)
? session('active_role', $realRole)
: $realRole;
$isPlayerRole = $realRole === 'Pemain';
$isCoachRole = $activeRole === 'Pelatih';
$isAnalystRole = $activeRole === 'Analis';
$isAdminRole = in_array($realRole, ['Super Admin', 'Admin'], true)
    && in_array($activeRole, ['Super Admin', 'Admin'], true);
$mobileDrawerBreakpoint = $isCoachRole || $isAnalystRole ? 1280 : 1024;
$flashNotification = null;
foreach (['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'status' => 'info'] as $sessionKey => $type) {
    if (session()->has($sessionKey)) {
        $flashNotification = ['message' => session($sessionKey), 'type' => $type];
        break;
    }
}
@endphp
<div class="flex min-h-screen overflow-hidden">
<aside id="sidebar" class="{{ ($isCoachRole || $isAnalystRole) ? 'fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full min-h-0 xl:static xl:z-20 xl:translate-x-0 xl:min-h-screen' : 'fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full min-h-0 lg:static lg:z-20 lg:translate-x-0 lg:min-h-screen' }} bg-[#183262] text-slate-300 flex-col shrink-0 transition-all duration-300 ease-in-out">
<div class="h-20 flex items-center px-6 border-b border-white/10 shrink-0 sidebar-header transition-all">
<div class="flex items-center gap-3 sidebar-item w-full">
<div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
<img src="{{ asset('images/logo-ffa.png') }}" alt="FFA Logo" class="w-7 h-7 object-contain block max-w-full h-auto">
</div>
<div class="flex min-w-0 flex-col sidebar-text">
<span class="whitespace-nowrap text-sm font-bold text-white leading-tight tracking-wide">SAPHYR</span>
<span class="whitespace-normal break-words text-[9px] font-black leading-tight text-blue-200/60 tracking-widest uppercase">Smart Athlete Assessment Physical Report</span>
</div>
</div>
</div>
<div class="min-h-0 flex-1 overflow-y-auto px-4 py-6 space-y-6 scrollbar-hide">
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
<a href="{{ route('performa.index') }}" title="Performa" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all {{ request()->routeIs('performa.index', 'performa.show', 'reports.player.*') ? 'bg-white/15 text-white text-xs font-semibold shadow-sm' : 'text-blue-100/70 hover:text-white hover:bg-white/10 text-xs font-medium' }}">
<i data-lucide="bar-chart-3" class="w-4 h-4 {{ request()->routeIs('performa.index', 'performa.show', 'reports.player.*') ? 'text-blue-300' : '' }} shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Performa</span>
</a>
</li>
@if(in_array($activeRole, ['Super Admin', 'Pelatih', 'Analis']))
<li>
<a href="{{ route('reports.index') }}" title="Ekspor Laporan" class="flex items-center gap-3 px-3 py-2.5 rounded-xl sidebar-item transition-all text-xs font-medium {{ request()->routeIs('reports.*') ? 'bg-white/15 text-white' : 'text-blue-100/70 hover:text-white hover:bg-white/10' }}">
<i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
<span class="sidebar-text whitespace-nowrap">Ekspor Laporan</span>
</a>
</li>
@endif
</ul>
</div>
</div>
<div class="p-4 border-t border-white/10 shrink-0 transition-all" style="padding-bottom: max(1rem, env(safe-area-inset-bottom))">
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
<div class="flex-1 flex flex-col h-screen overflow-hidden">
<header class="min-h-16 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:h-20 lg:px-8 lg:py-0 shrink-0">
<div class="flex min-w-0 items-center gap-3 sm:gap-4">
<button onclick="toggleSidebar()" aria-label="Buka navigasi" class="shrink-0 text-slate-400 hover:text-slate-600 focus:outline-none transition-transform active:scale-95">
<i data-lucide="menu" class="w-6 h-6"></i>
</button>
<div class="flex min-w-0 flex-col">
<h2 class="truncate text-base font-bold text-slate-800 tracking-tight sm:text-lg lg:text-xl">@yield('header', 'Dashboard')</h2>
<p class="mt-0.5 hidden max-w-3xl truncate text-xs font-medium text-slate-400 sm:block">@yield('subheader')</p>
</div>
</div>
<div class="{{ $isAnalystRole ? 'min-w-0 max-w-[52%] sm:max-w-none' : '' }}">
@yield('header_action')
</div>
</header>
<main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 {{ ($isCoachRole || $isAnalystRole) ? 'pb-24 xl:pb-8' : ($isAdminRole ? 'pb-24 lg:pb-8' : '') }} bg-[#F8FAFC]">
@yield('content')
</main>
</div>
</div>
<button id="{{ $isCoachRole ? 'coach-sidebar-backdrop' : ($isAnalystRole ? 'analyst-sidebar-backdrop' : ($isPlayerRole ? 'player-sidebar-backdrop' : 'sidebar-backdrop')) }}" type="button" class="fixed inset-0 z-30 hidden bg-slate-950/40 {{ ($isCoachRole || $isAnalystRole) ? 'xl:hidden' : 'lg:hidden' }}" aria-label="Tutup navigasi" onclick="toggleSidebar(false)"></button>
@if($isCoachRole)
<nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-2 pt-2 shadow-[0_-4px_16px_rgb(15,23,42,0.08)] backdrop-blur xl:hidden" style="padding-bottom: max(env(safe-area-inset-bottom), 0.5rem)" aria-label="Navigasi pelatih">
    <div class="mx-auto grid max-w-xl grid-cols-5">
        @foreach([
            ['label' => 'Home', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
            ['label' => 'Jadwal', 'icon' => 'calendar-days', 'route' => 'matches.index', 'active' => request()->routeIs('matches.*')],
            ['label' => 'Tim', 'icon' => 'shield', 'route' => 'clubs.index', 'active' => request()->routeIs('clubs.*')],
            ['label' => 'Pemain', 'icon' => 'users-round', 'route' => 'players.index', 'active' => request()->routeIs('players.*')],
            ['label' => 'Performa', 'icon' => 'chart-no-axes-combined', 'route' => 'performa.index', 'active' => request()->routeIs('performa.*', 'reports.*')],
        ] as $item)
            <a href="{{ route($item['route']) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl {{ $item['active'] ? 'text-[#4062D6]' : 'text-slate-400 hover:text-slate-600' }}">
                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                <span class="text-[9px] font-bold">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
@elseif($isAnalystRole)
<nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-2 pt-2 shadow-[0_-4px_16px_rgb(15,23,42,0.08)] backdrop-blur xl:hidden" style="padding-bottom: max(env(safe-area-inset-bottom), 0.5rem)" aria-label="Navigasi analis">
    <div class="mx-auto grid max-w-xl grid-cols-5">
        @foreach([
            ['label' => 'Home', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
            ['label' => 'Jadwal', 'icon' => 'calendar-days', 'route' => 'matches.index', 'active' => request()->routeIs('matches.*')],
            ['label' => 'Performa', 'icon' => 'chart-no-axes-combined', 'route' => 'performa.index', 'active' => request()->routeIs('performa.*', 'reports.player.*')],
            ['label' => 'Laporan', 'icon' => 'file-text', 'route' => 'reports.index', 'active' => request()->routeIs('reports.*') && !request()->routeIs('reports.player.*')],
            ['label' => 'Akun', 'icon' => 'settings', 'route' => 'profile.index', 'active' => request()->routeIs('profile.*')],
        ] as $item)
            <a href="{{ route($item['route']) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl {{ $item['active'] ? 'text-[#4062D6]' : 'text-slate-400 hover:text-slate-600' }}">
                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                <span class="text-[9px] font-bold">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
@elseif($isAdminRole)
<nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-2 pt-2 shadow-[0_-4px_16px_rgb(15,23,42,0.08)] backdrop-blur lg:hidden" style="padding-bottom: max(env(safe-area-inset-bottom), 0.5rem)" aria-label="Navigasi admin">
    @if($activeRole === 'Super Admin')
        <div class="mx-auto grid max-w-xl grid-cols-5">
            @foreach([
                ['label' => 'Home', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
                ['label' => 'Jadwal', 'icon' => 'calendar-days', 'route' => 'matches.index', 'active' => request()->routeIs('matches.*')],
                ['label' => 'Tim', 'icon' => 'shield', 'route' => 'clubs.index', 'active' => request()->routeIs('clubs.*')],
                ['label' => 'Pemain', 'icon' => 'users-round', 'route' => 'players.index', 'active' => request()->routeIs('players.*')],
                ['label' => 'Performa', 'icon' => 'chart-no-axes-combined', 'route' => 'performa.index', 'active' => request()->routeIs('performa.*', 'reports.*')],
            ] as $item)
                <a href="{{ route($item['route']) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl {{ $item['active'] ? 'text-[#4062D6]' : 'text-slate-400 hover:text-slate-600' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                    <span class="text-[9px] font-bold">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <div class="mx-auto grid max-w-md grid-cols-4">
            @foreach([
                ['label' => 'Home', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
                ['label' => 'Jadwal', 'icon' => 'calendar-days', 'route' => 'matches.index', 'active' => request()->routeIs('matches.*')],
                ['label' => 'Jenis', 'icon' => 'trophy', 'route' => 'match-types.index', 'active' => request()->routeIs('match-types.*')],
                ['label' => 'Akun', 'icon' => 'settings', 'route' => 'profile.index', 'active' => request()->routeIs('profile.*')],
            ] as $item)
                <a href="{{ route($item['route']) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl {{ $item['active'] ? 'text-[#4062D6]' : 'text-slate-400 hover:text-slate-600' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                    <span class="text-[9px] font-bold">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
</nav>
@endif
<div id="app-notification-container" class="fixed right-4 top-4 z-[60] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-3" aria-live="polite" aria-atomic="false"></div>
<dialog id="app-confirm-dialog" class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto border-0 bg-transparent p-0 text-slate-800 shadow-none" role="alertdialog" aria-modal="true" aria-labelledby="app-confirm-title" aria-describedby="app-confirm-message">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start gap-4 p-6 sm:p-7">
            <span id="app-confirm-icon-wrap" class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-rose-100 bg-rose-50 text-rose-600">
                <i id="app-confirm-icon" data-lucide="triangle-alert" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0">
                <h2 id="app-confirm-title" class="text-base font-bold tracking-tight text-slate-800">Konfirmasi tindakan</h2>
                <p id="app-confirm-message" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-500"></p>
            </div>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end sm:px-7">
            <button id="app-confirm-cancel" type="button" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</button>
            <button id="app-confirm-accept" type="button" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                <i id="app-confirm-accept-icon" data-lucide="check" class="h-4 w-4"></i>
                <span id="app-confirm-accept-label">Ya, lanjutkan</span>
            </button>
        </div>
    </div>
</dialog>
<script>
const mobileDrawerBreakpoint = {{ $mobileDrawerBreakpoint }};
const desktopSidebarQuery = '(min-width: ' + mobileDrawerBreakpoint + 'px)';
const sidebarBackdropId = '{{ $isCoachRole ? 'coach-sidebar-backdrop' : ($isAnalystRole ? 'analyst-sidebar-backdrop' : ($isPlayerRole ? 'player-sidebar-backdrop' : 'sidebar-backdrop')) }}';

const appConfirmDialog = document.getElementById('app-confirm-dialog');
const appConfirmIconWrap = document.getElementById('app-confirm-icon-wrap');
const appConfirmIcon = document.getElementById('app-confirm-icon');
const appConfirmAccept = document.getElementById('app-confirm-accept');
const appConfirmAcceptIcon = document.getElementById('app-confirm-accept-icon');
let appConfirmResolver = null;
let appConfirmPreviousFocus = null;

function finishAppConfirmation(confirmed) {
    if (!appConfirmResolver) return;

    const resolve = appConfirmResolver;
    appConfirmResolver = null;
    if (appConfirmDialog.open) appConfirmDialog.close();
    resolve(confirmed);

    if (appConfirmPreviousFocus && appConfirmPreviousFocus.isConnected) {
        appConfirmPreviousFocus.focus();
    }
}

window.showConfirmDialog = function ({
    title = 'Konfirmasi tindakan',
    message = '',
    confirmText = 'Ya, lanjutkan',
    tone = 'danger',
    icon = tone === 'danger' ? 'triangle-alert' : 'circle-help'
} = {}) {
    if (!appConfirmDialog || appConfirmDialog.open) return Promise.resolve(false);

    document.getElementById('app-confirm-title').textContent = title;
    document.getElementById('app-confirm-message').textContent = message;
    document.getElementById('app-confirm-accept-label').textContent = confirmText;
    appConfirmIcon.dataset.lucide = icon;
    appConfirmAcceptIcon.dataset.lucide = tone === 'danger' ? 'trash-2' : 'check';

    const isDanger = tone === 'danger';
    appConfirmIconWrap.classList.toggle('border-rose-100', isDanger);
    appConfirmIconWrap.classList.toggle('bg-rose-50', isDanger);
    appConfirmIconWrap.classList.toggle('text-rose-600', isDanger);
    appConfirmIconWrap.classList.toggle('border-blue-100', !isDanger);
    appConfirmIconWrap.classList.toggle('bg-blue-50', !isDanger);
    appConfirmIconWrap.classList.toggle('text-blue-600', !isDanger);
    appConfirmAccept.classList.toggle('bg-rose-600', isDanger);
    appConfirmAccept.classList.toggle('hover:bg-rose-700', isDanger);
    appConfirmAccept.classList.toggle('focus:ring-rose-500', isDanger);
    appConfirmAccept.classList.toggle('bg-[#4062D6]', !isDanger);
    appConfirmAccept.classList.toggle('hover:bg-[#3251b5]', !isDanger);
    appConfirmAccept.classList.toggle('focus:ring-blue-500', !isDanger);

    appConfirmPreviousFocus = document.activeElement;
    return new Promise(resolve => {
        appConfirmResolver = resolve;
        appConfirmDialog.showModal();
        if (window.lucide) window.lucide.createIcons();
        document.getElementById('app-confirm-cancel').focus();
    });
};

document.getElementById('app-confirm-cancel').addEventListener('click', () => finishAppConfirmation(false));
appConfirmAccept.addEventListener('click', () => finishAppConfirmation(true));
appConfirmDialog.addEventListener('cancel', event => {
    event.preventDefault();
    finishAppConfirmation(false);
});
appConfirmDialog.addEventListener('click', event => {
    if (event.target === appConfirmDialog) finishAppConfirmation(false);
});

const confirmedForms = new WeakSet();
document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (confirmedForms.has(form)) {
        confirmedForms.delete(form);
        return;
    }

    event.preventDefault();
    const submitter = event.submitter;
    window.showConfirmDialog({
        title: form.dataset.confirmTitle || 'Konfirmasi tindakan',
        message: form.dataset.confirm,
        confirmText: form.dataset.confirmAccept || 'Ya, lanjutkan',
        tone: form.dataset.confirmTone || 'danger',
        icon: form.dataset.confirmIcon || undefined
    }).then(confirmed => {
        if (!confirmed) return;
        confirmedForms.add(form);
        if (submitter && submitter.form === form) form.requestSubmit(submitter);
        else form.requestSubmit();
    });
});

function toggleSidebar(forceOpen) {
const sidebar = document.getElementById('sidebar');
if (sidebar.classList.contains('fixed') && !window.matchMedia(desktopSidebarQuery).matches) {
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : sidebar.classList.contains('-translate-x-full');
    const backdrop = document.getElementById(sidebarBackdropId);
    sidebar.classList.toggle('-translate-x-full', !shouldOpen);
    if (backdrop) backdrop.classList.toggle('hidden', !shouldOpen);
    document.body.classList.toggle('overflow-hidden', shouldOpen);
    return;
}
sidebar.classList.toggle('w-64');
sidebar.classList.toggle('w-20');
sidebar.classList.toggle('is-collapsed');
if (sidebar.classList.contains('is-collapsed')) {
localStorage.setItem('sidebar_state', 'collapsed');
} else {
localStorage.setItem('sidebar_state', 'expanded');
}
}

function syncSidebarForViewport() {
    const sidebar = document.getElementById('sidebar');
    const isDesktop = window.matchMedia(desktopSidebarQuery).matches;
    const backdrop = document.getElementById(sidebarBackdropId);

    if (!isDesktop) {
        sidebar.classList.remove('w-20', 'is-collapsed');
        sidebar.classList.add('w-64', '-translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        return;
    }

    sidebar.classList.remove('-translate-x-full');
    if (localStorage.getItem('sidebar_state') === 'collapsed') {
        sidebar.classList.remove('w-64');
        sidebar.classList.add('w-20', 'is-collapsed');
    } else {
        sidebar.classList.remove('w-20', 'is-collapsed');
        sidebar.classList.add('w-64');
    }
    if (backdrop) backdrop.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

window.addEventListener('resize', syncSidebarForViewport);
syncSidebarForViewport();

document.addEventListener('keydown', function (event) {
if (event.key === 'Escape' && document.getElementById(sidebarBackdropId) && !window.matchMedia(desktopSidebarQuery).matches) toggleSidebar(false);
});

function dismissAppNotification(notification) {
    if (!notification.isConnected) return;
    notification.classList.add('translate-x-2', 'opacity-0');
    window.setTimeout(() => notification.remove(), 300);
}

window.showAppNotification = function (message, type = 'info', action = null) {
    const styles = {
        info: { icon: 'info', accent: 'border-blue-500', iconColor: 'text-blue-600', title: 'Perlu diperhatikan' },
        warning: { icon: 'alert-triangle', accent: 'border-amber-500', iconColor: 'text-amber-600', title: 'Periksa kembali' },
        success: { icon: 'circle-check', accent: 'border-emerald-500', iconColor: 'text-emerald-600', title: 'Berhasil' },
        error: { icon: 'circle-x', accent: 'border-red-500', iconColor: 'text-red-600', title: 'Gagal' }
    };
    const style = styles[type] || styles.info;
    const toast = document.createElement('div');
    toast.className = `flex items-start gap-3 rounded-xl border-l-4 ${style.accent} bg-white p-4 shadow-lg ring-1 ring-black/5 transition duration-300`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const icon = document.createElement('i');
    icon.setAttribute('data-lucide', style.icon);
    icon.className = `mt-0.5 h-5 w-5 shrink-0 ${style.iconColor}`;

    const content = document.createElement('div');
    content.className = 'min-w-0 flex-1';
    const title = document.createElement('p');
    title.className = 'text-sm font-bold text-slate-800';
    title.textContent = style.title;
    const description = document.createElement('p');
    description.className = 'mt-0.5 text-sm text-slate-600';
    description.textContent = message;
    content.append(title, description);
    if (action) {
        const actionButton = document.createElement('button');
        actionButton.type = 'button';
        actionButton.className = 'mt-2 text-sm font-bold text-blue-700 hover:text-blue-900';
        actionButton.textContent = action.label;
        actionButton.addEventListener('click', () => {
            dismissAppNotification(toast);
            action.onClick();
        });
        content.appendChild(actionButton);
    }

    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.className = 'rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600';
    dismiss.setAttribute('aria-label', 'Tutup notifikasi');
    dismiss.textContent = '×';
    dismiss.addEventListener('click', () => dismissAppNotification(toast));

    toast.append(icon, content, dismiss);
    document.getElementById('app-notification-container').appendChild(toast);
    if (window.lucide) window.lucide.createIcons();
    window.setTimeout(() => dismissAppNotification(toast), 5000);
    return toast;
};

@if($flashNotification)
window.showAppNotification(@json($flashNotification['message']), @json($flashNotification['type']));
@endif

// Inisialisasi Lucide Icons
document.addEventListener("DOMContentLoaded", function() {
    lucide.createIcons();
});
</script>
</body>
</html>