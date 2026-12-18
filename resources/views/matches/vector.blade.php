@extends('layouts.app')

@section('title', 'Match Mapping Event - FFA Analytics')
@section('header', 'Match Mapping Event')
@section('subheader')
    <span class="block whitespace-normal text-sm font-semibold text-slate-500">
        Tim saya: {{ $match->title }} · Tim lawan: {{ $match->opponent ?: '-' }} · Lokasi: {{ $match->venue ?: '-' }} · Tanggal: {{ \Carbon\Carbon::parse($match->match_date)->format('M d, Y') }}
    </span>
@endsection

@section('header_action')
<div class="flex flex-wrap items-center justify-end gap-2">
    <a href="{{ route('matches.index') }}" class="px-4 py-2 bg-slate-100 text-slate-600 font-semibold rounded-lg border border-slate-200 hover:bg-slate-200 flex items-center gap-2 transition-colors">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
    </a>
    @if(auth()->user()->role === 'Analis' || session('active_role') === 'Analis')
    <form
        action="{{ route($match->vector_locked ? 'matches.vector.unlock' : 'matches.vector.lock', $match) }}"
        method="POST"
        data-confirm-title="{{ $match->vector_locked ? 'Buka kunci input vektor?' : 'Kunci input vektor?' }}"
        data-confirm="{{ $match->vector_locked ? 'Input event vektor dapat dilanjutkan kembali.' : 'Data vektor tidak dapat diubah sampai kuncinya dibuka.' }}"
        data-confirm-accept="{{ $match->vector_locked ? 'Buka kunci' : 'Kunci input' }}"
        data-confirm-tone="{{ $match->vector_locked ? 'primary' : 'danger' }}"
        data-confirm-icon="{{ $match->vector_locked ? 'unlock' : 'lock' }}"
    >
        @csrf
        <button type="submit" class="px-4 py-2 {{ $match->vector_locked ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }} border font-bold rounded-lg flex items-center gap-2 transition-colors">
            <i data-lucide="{{ $match->vector_locked ? 'unlock' : 'lock' }}" class="w-4 h-4"></i>
            {{ $match->vector_locked ? 'BUKA KUNCI VEKTOR' : 'KUNCI VEKTOR' }}
        </button>
    </form>
    @endif
</div>
@endsection

@section('content')

<style>
    [data-lucide] { flex-shrink: 0; }
</style>

<div class="grid grid-cols-1 gap-4 xl:h-[calc(100vh-12rem)] xl:min-h-0 xl:grid-cols-12">
    <section class="flex min-w-0 flex-col gap-4 xl:col-span-7">
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center gap-3 overflow-x-auto">
                <span class="shrink-0 text-xs font-bold tracking-wider text-slate-400">PLAYER</span>
                @foreach($startingEleven as $player)
                <button id="btn-player-{{ $player->id }}" onclick="setPlayer({{ $player->id }}, @js($player->jersey_number), @js($player->name))" class="player-btn h-9 min-w-9 shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-2 text-sm font-bold text-slate-600 transition-colors hover:border-blue-200 hover:bg-blue-50">
                    {{ $player->jersey_number ?? '-' }}
                </button>
                @endforeach
                @if($substitutePlayers->isNotEmpty())
                <span aria-hidden="true" class="shrink-0 px-1 text-slate-300">|</span>
                <span class="shrink-0 text-[10px] font-bold tracking-wider text-slate-400">CADANGAN</span>
                @foreach($substitutePlayers as $player)
                <button id="btn-player-{{ $player->id }}" onclick="setPlayer({{ $player->id }}, @js($player->jersey_number), @js($player->name))" class="player-btn h-9 min-w-9 shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-2 text-sm font-bold text-slate-600 transition-colors hover:border-blue-200 hover:bg-blue-50">
                    {{ $player->jersey_number ?? '-' }}
                </button>
                @endforeach
                @endif
            </div>
        </div>

        <div class="relative flex min-h-[400px] flex-1 flex-col xl:min-h-0">
            <div class="relative flex-1 overflow-hidden rounded-xl border-4 border-white bg-[#164a27] shadow-lg" id="pitch-container">
                <div class="relative mx-auto h-full w-[88%] bg-[#164a27]" id="pitch-surface">
                    <div class="pointer-events-none absolute inset-[5%] rounded border-2 border-white/40"></div>
                    <div class="pointer-events-none absolute bottom-[5%] left-1/2 top-[5%] border-l-2 border-white/40"></div>
                    <div class="pointer-events-none absolute left-1/2 top-1/2 aspect-square w-[18%] -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white/40"></div>
                    <div class="pointer-events-none absolute left-1/2 top-1/2 h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white/40"></div>
                    <div class="pointer-events-none absolute bottom-[25%] left-[5%] top-[25%] w-[21%] border-2 border-l-0 border-white/40"></div>
                    <div class="pointer-events-none absolute bottom-[37%] left-[5%] top-[37%] w-[8%] border-2 border-l-0 border-white/40"></div>
                    <div class="pointer-events-none absolute bottom-[25%] right-[5%] top-[25%] w-[21%] border-2 border-r-0 border-white/40"></div>
                    <div class="pointer-events-none absolute bottom-[37%] right-[5%] top-[37%] w-[8%] border-2 border-r-0 border-white/40"></div>
                    <div id="goal-mouth-left" aria-hidden="true" class="pointer-events-none absolute left-0 top-[40%] z-[1] h-[20%] w-[5%] border-y-2 border-l-2 border-white/60"></div>
                    <div id="goal-mouth-right" aria-hidden="true" class="pointer-events-none absolute right-0 top-[40%] z-[1] h-[20%] w-[5%] border-y-2 border-r-2 border-white/60"></div>
                    <canvas id="vectorCanvas" class="absolute inset-0 z-10 h-full w-full touch-none cursor-crosshair"></canvas>
                </div>
            </div>
            <div id="vector-legend" class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 rounded-lg bg-slate-900 px-4 py-3 text-[10px] font-semibold text-slate-300 sm:grid-cols-3 lg:grid-cols-4">
                <span class="col-span-full text-slate-400">SHOT: garis utuh · PASS: garis putus-putus · CROSS: garis melengkung</span>
                <span class="col-span-full text-emerald-300">62-POINT GRID · Klik titik awal, lalu klik titik akhir</span>
            </div>
        </div>
    </section>

    <section class="flex min-h-0 min-w-0 flex-col gap-3 xl:col-span-5">
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <div class="group/live-mode relative" tabindex="0" role="group" aria-label="Mode LIVE pertandingan" aria-describedby="live-mode-help">
                    <span id="live-mode-status" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-bold text-slate-600 transition-colors">
                        <span class="h-2 w-2 rounded-full bg-slate-400" id="live-mode-indicator"></span>
                        <span id="live-mode-label">LIVE OFF</span>
                    </span>
                    <div id="live-mode-toggle-container" class="{{ in_array($clockState['period'], ['first_half', 'halftime', 'second_half'], true) ? 'inline-flex' : 'hidden' }}">
                    <button type="button" id="live-mode-toggle" onclick="toggleLiveMode()" aria-label="Selesaikan babak 1" aria-describedby="live-mode-help" disabled title="Selesaikan babak 1, mulai babak 2, atau selesaikan pertandingan" class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700 transition-colors hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-60">
                        <i id="live-mode-period-icon" data-lucide="flag" class="h-3.5 w-3.5"></i>
                        <span id="live-mode-action-label">Selesaikan babak 1</span>
                    </button>
                    </div>
                    <span id="live-mode-help" role="tooltip" class="pointer-events-none invisible absolute left-1/2 top-full z-30 mt-2 w-64 -translate-x-1/2 rounded-lg bg-slate-900 px-3 py-2 text-center text-[11px] font-medium leading-relaxed text-white opacity-0 shadow-lg transition-opacity group-hover/live-mode:visible group-hover/live-mode:opacity-100 group-focus/live-mode:visible group-focus/live-mode:opacity-100">
                        Babak 1 dimulai otomatis saat kick-off dan berakhir maksimal pada menit 55. Babak 2 dimulai pada menit 45 dan berakhir pada menit 100.
                    </span>
                </div>
                <span class="ml-auto text-xs font-bold tracking-wider text-slate-400">EVENT</span>
                <button id="btn-action-SHOT" onclick="setAction('SHOT')" class="action-btn rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 transition-colors hover:bg-red-50 hover:text-red-600">SHOT</button>
                <button id="btn-action-PASS" onclick="setAction('PASS')" class="action-btn rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 transition-colors hover:bg-green-50 hover:text-green-600">PASS</button>
                <button id="btn-action-CROSS" onclick="setAction('CROSS')" class="action-btn rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 transition-colors hover:bg-purple-50 hover:text-purple-600">CROSS</button>
            </div>
            <div id="vector-match-clock" data-kickoff-at="{{ $match->match_date->copy()->timezone('Asia/Jakarta')->toIso8601String() }}" data-state-url="{{ route('matches.clock', $match) }}" data-toggle-url="{{ route('matches.clock.toggle', $match) }}" data-can-control="{{ session('active_role', auth()->user()->role) === 'Analis' ? 'true' : 'false' }}" class="mt-3 flex min-w-0 items-center justify-between gap-3 border-t border-slate-100 pt-3">
                <div class="min-w-0 flex-1">
                    <p id="vector-match-clock-label" class="whitespace-nowrap text-[9px] font-bold uppercase tracking-[0.08em] text-slate-400">Waktu WIB · LIVE OFF</p>
                    <p id="vector-match-clock-caption" class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] text-slate-500">
                        <span id="vector-match-clock-caption-text">Jam Indonesia Barat</span>
                    </p>
                </div>
                <time id="vector-match-clock-value" class="font-mono text-xl font-black tabular-nums text-[#183262]" aria-live="off">--:--:--</time>
            </div>
            <div id="event-subtypes" class="mt-3 hidden border-t border-slate-100 pt-3">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div id="subtype-title" class="mb-2 text-[10px] font-bold tracking-wider text-slate-400">PILIH SUBTYPE</div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div id="subtype-buttons" class="flex flex-wrap gap-2"></div>
                            <div id="selected-event-actions" class="ml-auto hidden shrink-0 items-center gap-2">
                                <button type="button" id="edit-selected-event" class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[10px] font-bold text-blue-700 transition-colors hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-40">
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    <span>Edit</span>
                                </button>
                                <button type="button" id="delete-selected-event" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[10px] font-bold text-rose-700 transition-colors hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div id="vector-edit-notice" class="mt-3 hidden items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-800">
                <span id="vector-edit-instructions">Mode edit aktif. Pilih titik awal dan akhir baru pada lapangan.</span>
                <button type="button" onclick="cancelVectorEdit()" class="shrink-0 rounded-md border border-blue-200 bg-white px-2.5 py-1.5 font-semibold hover:bg-blue-100">Batal</button>
            </div>
        </div>

        <div class="flex min-h-[500px] flex-1 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:min-h-0">
            <div class="flex h-14 shrink-0 items-center gap-2 bg-gradient-to-r from-[#263a8b] to-[#4a7bf0] px-4">
                <span class="truncate text-sm font-bold text-white" id="active-indicator">Pilih pemain untuk melihat ringkasan</span>
            </div>
            <div class="flex shrink-0 border-b border-slate-100 bg-slate-50 p-2">
                <button type="button" id="tab-live-mapping" onclick="setPanel('mapping')" class="panel-tab flex-1 rounded-lg bg-white py-2 text-xs font-bold text-slate-700 shadow-sm">
                    <i data-lucide="map-pin" class="mr-1 inline h-3.5 w-3.5"></i>Live Mapping
                </button>
                <button type="button" id="tab-vector-summary" onclick="setPanel('summary')" class="panel-tab flex-1 rounded-lg py-2 text-xs font-bold text-slate-400 transition-colors hover:text-blue-600">
                    <i data-lucide="chart-column" class="mr-1 inline h-3.5 w-3.5"></i>Vector Summary
                </button>
            </div>

            <div id="mapping-panel" class="flex min-h-0 flex-1 flex-col overflow-hidden p-3">
                <p id="event-list-hint" class="mb-2 hidden text-[10px] font-medium text-slate-400">Klik kartu event untuk menampilkan tombol Edit dan Hapus di samping pilihan subtype.</p>
                <div id="event-list" class="flex max-h-[60vh] flex-col gap-2 overflow-y-auto overscroll-contain pr-1 xl:max-h-[664px]"></div>
                <div id="empty-event-list" class="flex h-40 flex-col items-center justify-center gap-2 text-center text-xs text-slate-400">
                    <i data-lucide="mouse-pointer-click" class="h-7 w-7 text-slate-300"></i>
                    Pilih pemain dan event, lalu gambar vektor di lapangan.
                </div>
            </div>

            <div id="summary-panel" class="hidden flex-1 overflow-y-auto p-3">
                <div class="mb-2 text-[9px] font-bold tracking-[0.18em] text-slate-500" id="summary-player-label">VECTOR MAP</div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-[#164a27]">
                        <canvas id="summary-canvas" class="block h-[210px] w-full"></canvas>
                    </div>
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-1 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-sm">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-[5px] border-red-400 text-[10px] font-extrabold text-red-500" id="shot-percentage">0%</div>
                            <div><div class="text-xs font-semibold text-slate-500">Shot Accuracy</div><div class="text-[11px] text-slate-400" id="shot-ratio">0/0 on target</div></div>
                        </div>
                        <div class="flex flex-1 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-sm">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-[5px] border-blue-500 text-[10px] font-extrabold text-blue-600" id="pass-count">0</div>
                            <div><div class="text-xs font-semibold text-slate-500">Passes</div><div class="text-[11px] text-slate-400" id="pass-ratio">0 successful</div></div>
                        </div>
                        <div class="flex flex-1 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-sm">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-[5px] border-purple-500 text-[10px] font-extrabold text-purple-600" id="cross-count">0</div>
                            <div><div class="text-xs font-semibold text-slate-500">Crosses</div><div class="text-[11px] text-slate-400" id="cross-ratio">0 successful</div></div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="mb-2 text-[10px] font-bold tracking-[0.18em] text-slate-500">EVENT BREAKDOWN</div>
                    <div class="space-y-2.5 text-[10px]">
                        <div><div class="mb-1 flex justify-between text-slate-400"><span>Shots</span><span class="font-bold text-red-500" id="shot-total">0</span></div><div class="h-1.5 rounded-full bg-slate-100"><div id="shot-bar" class="h-1.5 rounded-full bg-red-400" style="width:0%"></div></div></div>
                        <div><div class="mb-1 flex justify-between text-slate-400"><span>Passes</span><span class="font-bold text-blue-500" id="pass-total">0</span></div><div class="h-1.5 rounded-full bg-slate-100"><div id="pass-bar" class="h-1.5 rounded-full bg-blue-500" style="width:0%"></div></div></div>
                        <div><div class="mb-1 flex justify-between text-slate-400"><span>Crosses</span><span class="font-bold text-purple-500" id="cross-total">0</span></div><div class="h-1.5 rounded-full bg-slate-100"><div id="cross-bar" class="h-1.5 rounded-full bg-purple-500" style="width:0%"></div></div></div>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 gap-2 border-t border-slate-100 bg-slate-50 p-3">
                <a href="{{ route('reports.match.pdf', $match->id) }}" target="_blank" class="flex flex-1 items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-blue-700 py-2.5 text-sm font-bold text-white shadow-sm transition hover:brightness-110">
                    <i data-lucide="download" class="h-4 w-4"></i>EXPORT
                </a>
                <button type="button" id="btn-save-vectors" onclick="submitVectors()" class="flex flex-1 items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-emerald-500 to-green-700 py-2.5 text-sm font-bold text-white shadow-sm transition hover:brightness-110">
                    <i data-lucide="save" class="h-4 w-4"></i>SAVE
                </button>
            </div>
        </div>
    </section>
</div>

<div id="manual-minute-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="manual-minute-title">
    <form class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl" onsubmit="confirmManualMinute(event)">
        <h2 id="manual-minute-title" class="text-lg font-bold text-slate-800">Masukkan Menit Pertandingan</h2>
        <p class="mt-1 text-sm text-slate-500">Masukkan menit saat aksi ini terjadi.</p>
        <label for="manual-minute-input" class="mt-4 block text-sm font-semibold text-slate-700">Menit</label>
        <input type="number" id="manual-minute-input" min="0" step="1" required autofocus class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="cancelManualMinute()" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Waktu</button>
        </div>
    </form>
</div>

@include('matches.live-period-modals')

<script src="https://unpkg.com/lucide@latest"></script>

<script>
const EVENT_CONFIG = {
    SHOT: {
        title: 'SHOT SUBTYPE',
        defaultSubtype: 'ON_TARGET',
        subtypes: [
            { key: 'ON_TARGET', label: 'ON TARGET', color: '#4ade80', badge: 'bg-emerald-100 text-emerald-700 ring-emerald-300' },
            { key: 'OFF_TARGET', label: 'OFF TARGET', color: '#ef4444', badge: 'bg-red-100 text-red-700 ring-red-300' },
            { key: 'BLOCKED', label: 'BLOCKED', color: '#fbbf24', badge: 'bg-amber-100 text-amber-700 ring-amber-300' },
            { key: 'GOAL', label: 'GOAL', color: '#3b82f6', badge: 'bg-blue-100 text-blue-700 ring-blue-300' },
        ]
    },
    PASS: {
        title: 'PASS SUBTYPE',
        defaultSubtype: 'SUCCESS',
        subtypes: [
            { key: 'SUCCESS', label: 'SUCCESS', color: '#22c55e', badge: 'bg-green-100 text-green-700 ring-green-300' },
            { key: 'UNSUCCESS', label: 'UNSUCCESS', color: '#ef4444', badge: 'bg-red-100 text-red-700 ring-red-300' },
            { key: 'ASSIST', label: 'ASSIST', color: '#3b82f6', badge: 'bg-blue-100 text-blue-700 ring-blue-300' },
        ]
    },
    CROSS: {
        title: 'CROSS SUBTYPE',
        defaultSubtype: 'SUCCESS',
        subtypes: [
            { key: 'SUCCESS', label: 'SUCCESS', color: '#a855f7', badge: 'bg-purple-100 text-purple-700 ring-purple-300' },
            { key: 'UNSUCCESS', label: 'UNSUCCESS', color: '#9a3412', badge: 'bg-orange-100 text-orange-900 ring-orange-300' },
        ]
    }
};

let selectedPlayerId = null;
let selectedPlayerName = '';
let selectedAction = null;
let selectedSubtype = null;
let selectedEventVector = null;
let liveClockState = @js($clockState);
let liveClockReceivedAt = Date.now();
let liveClockSyncInFlight = false;
let liveClockToggleInFlight = false;
let liveMode = Boolean(liveClockState.is_live);
let currentStartPoint = null;
let activeDrag = null;
let gridPoints = [];
let pendingVectors = [];
let pendingManualVector = null;
let editingVector = null;
let vectorEditSaving = false;
const GOAL_SIDE_POINT_ROWS = [1, 2, 3, 4, 5, 6];
const EXTRA_GOAL_POINTS = [
    ...GOAL_SIDE_POINT_ROWS.map(row => ({ x: 2, y: (row / 7) * 100 })),
    ...GOAL_SIDE_POINT_ROWS.map(row => ({ x: 98, y: (row / 7) * 100 })),
    { x: 5, y: 50, type: 'goal' },
    { x: 95, y: 50, type: 'goal' }
];
const savedVectors = @js($vectors);

const canvas = document.getElementById('vectorCanvas');
const ctx = canvas.getContext('2d');
const summaryCanvas = document.getElementById('summary-canvas');
const summaryCtx = summaryCanvas.getContext('2d');
const vectorLocked = @js((bool) $match->vector_locked);
const eventList = document.getElementById('event-list');
const eventListHint = document.getElementById('event-list-hint');
const emptyEventList = document.getElementById('empty-event-list');
const selectedEventActions = document.getElementById('selected-event-actions');
const editSelectedEventButton = document.getElementById('edit-selected-event');
const deleteSelectedEventButton = document.getElementById('delete-selected-event');
const indicator = document.getElementById('active-indicator');
const manualMinuteModal = document.getElementById('manual-minute-modal');
const manualMinuteInput = document.getElementById('manual-minute-input');
const firstHalfModal = document.getElementById('end-first-half-modal');
const firstHalfError = document.getElementById('end-first-half-error');
const finishMatchModal = document.getElementById('finish-match-confirm-modal');
const finishMatchError = document.getElementById('finish-match-error');
const matchFinishedModal = document.getElementById('match-finished-modal');
const matchFinishedError = document.getElementById('match-finished-error');
const vectorUpdateUrl = @js(route('matches.updateVector', [$match->id, '__VECTOR_ID__']));
const vectorDeleteUrl = @js(route('matches.deleteVector', [$match->id, '__VECTOR_ID__']));
const vectorRestoreUrl = @js(route('matches.restoreVector', [$match->id, '__VECTOR_ID__']));

editSelectedEventButton.addEventListener('click', () => {
    if (!selectedEventVector) return;
    const isPending = !selectedEventVector.id;
    beginVectorEdit(isPending ? selectedEventVector.local_id : selectedEventVector.id, isPending);
});
deleteSelectedEventButton.addEventListener('click', () => {
    if (!selectedEventVector) return;
    deleteVector(selectedEventVector.id || selectedEventVector.local_id, !selectedEventVector.id);
});

function renderIcons() {
    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
}

const vectorMatchClock = document.getElementById('vector-match-clock');
const vectorMatchKickoff = new Date(vectorMatchClock.dataset.kickoffAt).getTime();
const vectorClockCaptionText = document.getElementById('vector-match-clock-caption-text');
const canControlLiveClock = vectorMatchClock.dataset.canControl === 'true';
const vectorCsrfToken = @js(csrf_token());
const vectorWibFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23'
});

function getMatchElapsedAt(timestamp) {
    if (timestamp < vectorMatchKickoff) return -1;
    if (!liveClockState || liveClockState.period === 'upcoming') return -1;
    if (!liveClockState.is_live || timestamp < liveClockReceivedAt) return liveClockState.match_elapsed_seconds;

    const elapsedSinceSync = Math.floor((timestamp - liveClockReceivedAt) / 1000);
    const periodLimit = liveClockState.period === 'first_half' ? 55 * 60 : 100 * 60;

    return Math.min(liveClockState.match_elapsed_seconds + elapsedSinceSync, periodLimit);
}

function updateVectorMatchClock() {
    const now = Date.now();
    const elapsedSeconds = getMatchElapsedAt(now);
    liveMode = Boolean(liveClockState.is_live);
    const isInMatch = elapsedSeconds >= 0;
    const value = document.getElementById('vector-match-clock-value');
    const label = document.getElementById('vector-match-clock-label');

    updateLiveModeControl();

    if (isInMatch) {
        const matchSeconds = Math.floor(Math.min(elapsedSeconds, 100 * 60));
        const minutes = String(Math.floor(matchSeconds / 60)).padStart(2, '0');
        const seconds = String(Math.floor(matchSeconds % 60)).padStart(2, '0');
        value.textContent = `${minutes}:${seconds}`;
        const periodLabels = {
            first_half: 'Babak 1',
            halftime: 'Istirahat',
            second_half: 'Babak 2',
            finished: 'Pertandingan selesai'
        };
        label.textContent = `${periodLabels[liveClockState.period] || 'Waktu pertandingan'} · LIVE ${liveMode ? 'ON' : 'OFF'}`;
        vectorClockCaptionText.textContent = {
            first_half: 'Babak 1 otomatis berakhir pada menit 55',
            halftime: 'Babak 1 selesai · babak 2 dimulai dari menit 45',
            second_half: 'Babak 2 otomatis berakhir pada menit 100',
            finished: 'Pertandingan selesai · masukkan skor akhir'
        }[liveClockState.period] || '';
    } else {
        value.textContent = vectorWibFormatter.format(now);
        label.textContent = 'Waktu WIB · LIVE OFF';
        vectorClockCaptionText.textContent = 'Jam Indonesia Barat';
    }

    if (liveClockState?.needs_final_score) {
        const openingModal = matchFinishedModal.classList.contains('hidden');
        matchFinishedModal.classList.remove('hidden');
        matchFinishedModal.classList.add('flex');
        if (openingModal) renderIcons();
    } else {
        matchFinishedModal.classList.add('hidden');
        matchFinishedModal.classList.remove('flex');
    }
}

function updateLiveModeControl() {
    const toggle = document.getElementById('live-mode-toggle');
    const status = document.getElementById('live-mode-status');
    const indicatorEl = document.getElementById('live-mode-indicator');
    const label = document.getElementById('live-mode-label');
    const actionLabel = document.getElementById('live-mode-action-label');
    const period = liveClockState.period;
    const canAct = ['first_half', 'halftime', 'second_half'].includes(period);
    const toggleContainer = document.getElementById('live-mode-toggle-container');
    toggleContainer.classList.toggle('hidden', !canAct);
    toggleContainer.classList.toggle('inline-flex', canAct);
    const canToggle = canControlLiveClock && canAct;
    toggle.disabled = !canToggle || liveClockToggleInFlight;
    toggle.setAttribute('aria-disabled', String(toggle.disabled));
    const actionText = {
        first_half: 'Selesaikan babak 1',
        halftime: 'Mulai babak 2',
        second_half: 'Selesaikan pertandingan'
    }[period] || '';
    const visibleActionText = period === 'second_half' ? 'Selesai' : actionText;
    toggle.title = actionText;
    toggle.setAttribute('aria-label', actionText);
    actionLabel.textContent = visibleActionText;
    document.getElementById('live-mode-help').textContent = 'Babak 1 dimulai otomatis saat kick-off dan berakhir maksimal pada menit 55. Babak 2 dimulai pada menit 45 dan berakhir pada menit 100.';
    status.classList.toggle('bg-emerald-100', liveMode);
    status.classList.toggle('text-emerald-700', liveMode);
    status.classList.toggle('border-emerald-300', liveMode);
    status.classList.toggle('bg-slate-100', !liveMode);
    status.classList.toggle('text-slate-600', !liveMode);
    status.classList.toggle('border-slate-200', !liveMode);
    indicatorEl.classList.toggle('bg-emerald-500', liveMode);
    indicatorEl.classList.toggle('animate-pulse', liveMode);
    indicatorEl.classList.toggle('bg-slate-400', !liveMode);
    label.textContent = liveMode ? 'LIVE ON' : 'LIVE OFF';
}

async function syncLiveClock() {
    if (liveClockSyncInFlight) return;
    liveClockSyncInFlight = true;

    try {
        const response = await fetch(vectorMatchClock.dataset.stateUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        if (!response.ok) throw new Error(`Gagal menyinkronkan jam pertandingan (${response.status}).`);

        liveClockState = await response.json();
        liveClockReceivedAt = Date.now();
        updateVectorMatchClock();
    } catch (error) {
        console.error(error);
        showNotification(error.message || 'Gagal menyinkronkan waktu pertandingan.', 'error');
    } finally {
        liveClockSyncInFlight = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderIcons();
    updateEventList();
    updateSummary();
    updateVectorMatchClock();
    syncLiveClock();
    setInterval(() => {
        updateVectorMatchClock();
        syncLiveClock();
    }, 1000);
});

function calculateGrid() {
    gridPoints = [];
    const cols = 8;
    const rows = 6;
    const spacingX = canvas.width / (cols + 1);
    const spacingY = canvas.height / (rows + 1);

    for (let i = 1; i <= cols; i++) {
        for (let j = 1; j <= rows; j++) {
            gridPoints.push({ x: i * spacingX, y: j * spacingY });
        }
    }

    EXTRA_GOAL_POINTS.forEach(point => {
        gridPoints.push({
            x: (point.x / 100) * canvas.width,
            y: (point.y / 100) * canvas.height,
            type: point.type || 'outside-goal'
        });
    });
}

function drawGrid() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    gridPoints.forEach(p => {
        ctx.fillStyle = 'rgba(255, 255, 255, 0.2)';
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.55)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.arc(p.x, p.y, 6, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();
    });
}

function redrawAll() {
    drawGrid();
    getSelectedPlayerVectors().forEach(v => {
        const start = getPointFromPct(v.start_x, v.start_y);
        const end = getPointFromPct(v.end_x, v.end_y);
        drawVectorArrow(ctx, start.x, start.y, end.x, end.y, v.action_type, v.subtype);
    });

    if (activeDrag && selectedAction) {
        ctx.save();
        ctx.globalAlpha = 0.75;
        drawVectorArrow(
            ctx,
            activeDrag.start.x,
            activeDrag.start.y,
            activeDrag.end.x,
            activeDrag.end.y,
            selectedAction,
            selectedSubtype
        );
        ctx.restore();
    }

    if (currentStartPoint) {
        const start = getPointFromPct(currentStartPoint.x, currentStartPoint.y);
        ctx.beginPath();
        ctx.arc(start.x, start.y, 10, 0, Math.PI * 2);
        ctx.fillStyle = '#facc15';
        ctx.fill();
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.stroke();
    }

}

function resizeCanvas() {
    const rect = canvas.getBoundingClientRect();
    canvas.width = Math.round(rect.width);
    canvas.height = Math.round(rect.height);
    calculateGrid();
    redrawAll();
    drawSummary();
}

window.addEventListener('resize', resizeCanvas);
if ('ResizeObserver' in window) {
    const pitchResizeObserver = new ResizeObserver(resizeCanvas);
    pitchResizeObserver.observe(document.getElementById('pitch-surface'));
}
setTimeout(resizeCanvas, 100);

function setPlayer(id, number, name) {
    currentStartPoint = null;
    if (!editingVector || String(editingVector.vector.player_id) !== String(id)) {
        selectedEventVector = null;
    }
    selectedPlayerId = id;
    selectedPlayerName = name;
    document.querySelectorAll('.player-btn').forEach(btn => {
        btn.classList.remove('bg-blue-500', 'text-white', 'border-blue-600');
        btn.classList.add('bg-slate-50', 'text-slate-600');
    });
    const activeBtn = document.getElementById('btn-player-' + id);
    if (activeBtn) {
        activeBtn.classList.remove('bg-slate-50', 'text-slate-600');
        activeBtn.classList.add('bg-blue-500', 'text-white', 'border-blue-600');
    }
    updateIndicator();
    updateSummary();
    updateEventList();
    redrawAll();
}

function renderSubtypeButtons() {
    const container = document.getElementById('event-subtypes');
    const btnWrapper = document.getElementById('subtype-buttons');
    btnWrapper.innerHTML = '';
    const config = EVENT_CONFIG[selectedAction];
    if (!config) {
        container.classList.add('hidden');
        return;
    }

    container.classList.remove('hidden');
    document.getElementById('subtype-title').textContent = config.title;
    config.subtypes.forEach(item => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = selectedAction;
        button.dataset.subtype = item.key;
        button.textContent = item.label;
        button.className = 'subtype-btn inline-flex items-center justify-center rounded-lg border px-3 py-2 text-[10px] font-bold transition-colors';
        button.addEventListener('click', () => setSubtype(item.key));
        btnWrapper.appendChild(button);
    });

    updateSubtypeSelection();
}

function renderVectorLegend() {
    const legend = document.getElementById('vector-legend');
    legend.innerHTML = '';
    const entries = [
        ['SHOT', 'ON_TARGET', 'Shot · On target', 'solid'],
        ['SHOT', 'OFF_TARGET', 'Shot · Off target', 'solid'],
        ['SHOT', 'BLOCKED', 'Shot · Blocked', 'solid'],
        ['SHOT', 'GOAL', 'Shot · Goal', 'solid'],
        ['PASS', 'SUCCESS', 'Pass · Success', 'dashed'],
        ['PASS', 'UNSUCCESS', 'Pass · Unsuccess', 'dashed'],
        ['PASS', 'ASSIST', 'Pass · Assist', 'dashed'],
        ['CROSS', 'SUCCESS', 'Cross · Success', 'curve'],
        ['CROSS', 'UNSUCCESS', 'Cross · Unsuccess', 'curve'],
    ];

    entries.forEach(([action, subtype, label, style]) => {
        const entry = document.createElement('span');
        entry.className = 'inline-flex items-center gap-2';
        if (style === 'curve') {
            const curve = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            curve.setAttribute('viewBox', '0 0 26 12');
            curve.setAttribute('aria-hidden', 'true');
            curve.classList.add('h-3', 'w-6', 'shrink-0');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', subtype === 'SUCCESS' ? 'M1 10 Q13 1 25 6' : 'M1 2 Q13 11 25 6');
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', getActionColor(action, subtype));
            path.setAttribute('stroke-width', '2');
            path.setAttribute('stroke-linecap', 'round');
            curve.appendChild(path);
            entry.appendChild(curve);
        } else {
            const line = document.createElement('i');
            line.className = style === 'dashed'
                ? 'w-6 border-t-2 border-dashed'
                : 'h-0.5 w-6 rounded';
            line.style.borderColor = getActionColor(action, subtype);
            line.style.backgroundColor = style === 'solid' ? getActionColor(action, subtype) : 'transparent';
            entry.appendChild(line);
        }
        entry.appendChild(document.createTextNode(label));
        legend.appendChild(entry);
    });

    const instructions = document.createElement('span');
    instructions.className = 'col-span-full text-emerald-300';
    instructions.textContent = '62-POINT GRID · Klik dua titik atau seret dari awal ke akhir';
    legend.appendChild(instructions);
}

function setAction(action) {
    if (!EVENT_CONFIG[action]) return;
    const actionChanged = selectedAction !== action;
    if (actionChanged) currentStartPoint = null;
    selectedAction = action;
    document.querySelectorAll('.action-btn').forEach(btn => {
        btn.classList.remove('bg-red-500', 'bg-green-500', 'bg-purple-500', 'text-white');
        btn.classList.add('bg-slate-50', 'text-slate-600');
    });
    const activeBtn = document.getElementById('btn-action-' + action);
    activeBtn.classList.remove('bg-slate-50', 'text-slate-600');
    if(action === 'SHOT') activeBtn.classList.add('bg-red-500', 'text-white');
    if(action === 'PASS') activeBtn.classList.add('bg-green-500', 'text-white');
    if(action === 'CROSS') activeBtn.classList.add('bg-purple-500', 'text-white');
    if (actionChanged || !selectedSubtype) {
        selectedSubtype = EVENT_CONFIG[action].defaultSubtype;
    }
    renderSubtypeButtons();
    updateIndicator();
    redrawAll();
}

function setSubtype(subtype) {
    const config = EVENT_CONFIG[selectedAction];
    if (!config || !config.subtypes.some(item => item.key === subtype)) return;
    if (selectedSubtype !== subtype) currentStartPoint = null;
    selectedSubtype = subtype;
    updateSubtypeSelection();
    redrawAll();
}

function updateSubtypeSelection() {
    const config = EVENT_CONFIG[selectedAction];
    if (!config) return;
    document.querySelectorAll('.subtype-btn').forEach(button => {
        const isSelected = button.dataset.action === selectedAction && button.dataset.subtype === selectedSubtype;
        const item = config.subtypes.find(subtype => subtype.key === button.dataset.subtype);
        button.className = `subtype-btn inline-flex items-center justify-center rounded-lg border px-3 py-2 text-[10px] font-bold transition-colors ${
            isSelected && item ? `border-transparent ring-1 ${item.badge}` : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'
        }`;
    });
}

renderVectorLegend();

function setPanel(panel) {
    const showSummary = panel === 'summary';
    document.getElementById('mapping-panel').classList.toggle('hidden', showSummary);
    document.getElementById('summary-panel').classList.toggle('hidden', !showSummary);
    document.getElementById('tab-live-mapping').className = `panel-tab flex-1 rounded-lg py-2 text-xs font-bold ${showSummary ? 'text-slate-400 hover:text-blue-600' : 'bg-white text-slate-700 shadow-sm'}`;
    document.getElementById('tab-vector-summary').className = `panel-tab flex-1 rounded-lg py-2 text-xs font-bold ${showSummary ? 'bg-blue-100 text-blue-600 shadow-sm' : 'text-slate-400 hover:text-blue-600'}`;
    if (showSummary) {
        updateSummary();
        requestAnimationFrame(drawSummary);
    }
}

function toggleLiveMode() {
    if (liveClockToggleInFlight) return;
    if (liveClockState.period === 'halftime') {
        setLivePeriodAction('start_second_half');
    } else if (liveClockState.period === 'first_half') {
        firstHalfError.classList.add('hidden');
        firstHalfError.textContent = '';
        firstHalfModal.classList.remove('hidden');
        firstHalfModal.classList.add('flex');
        renderIcons();
        document.getElementById('end-first-half-cancel').focus();
    } else if (liveClockState.period === 'second_half') {
        finishMatchError.classList.add('hidden');
        finishMatchError.textContent = '';
        finishMatchModal.classList.remove('hidden');
        finishMatchModal.classList.add('flex');
        renderIcons();
        document.getElementById('finish-match-cancel').focus();
    }
}

function closeFirstHalfModal() {
    firstHalfModal.classList.add('hidden');
    firstHalfModal.classList.remove('flex');
    document.getElementById('live-mode-toggle').focus();
}

async function confirmEndFirstHalf() {
    if (await setLivePeriodAction('end_first_half')) closeFirstHalfModal();
}

function closeFinishMatchModal() {
    finishMatchModal.classList.add('hidden');
    finishMatchModal.classList.remove('flex');
    document.getElementById('live-mode-toggle').focus();
}

async function confirmFinishMatch() {
    if (await setLivePeriodAction('finish_match')) closeFinishMatchModal();
}

async function setLivePeriodAction(action, extra = {}) {
    if (liveClockToggleInFlight) return;
    liveClockToggleInFlight = true;
    updateLiveModeControl();
    firstHalfError.classList.add('hidden');
    firstHalfError.textContent = '';

    try {
        const response = await fetch(vectorMatchClock.dataset.toggleUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': vectorCsrfToken
            },
            body: JSON.stringify({ action, ...extra })
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || `Gagal mengubah babak pertandingan (${response.status}).`);
        liveClockState = data;
        liveClockReceivedAt = Date.now();
        updateVectorMatchClock();
        return true;
    } catch (error) {
        console.error(error);
        const message = error.message || 'Gagal mengubah babak pertandingan.';
        if (action === 'end_first_half') {
            firstHalfError.textContent = message;
            firstHalfError.classList.remove('hidden');
        } else if (action === 'finish_match') {
            finishMatchError.textContent = message;
            finishMatchError.classList.remove('hidden');
        } else if (action === 'save_final_score') {
            matchFinishedError.textContent = message;
            matchFinishedError.classList.remove('hidden');
        } else {
            showNotification(message, 'error');
        }
        return false;
    } finally {
        liveClockToggleInFlight = false;
        updateLiveModeControl();
    }
}

async function saveFinalMatchScore() {
    const homeScore = document.getElementById('final-home-score');
    const awayScore = document.getElementById('final-away-score');
    if (!homeScore.reportValidity() || !awayScore.reportValidity()) return;

    const saveButton = document.getElementById('save-final-score');
    saveButton.disabled = true;
    matchFinishedError.classList.add('hidden');
    matchFinishedError.textContent = '';
    const succeeded = await setLivePeriodAction('save_final_score', {
        home_score: Number(homeScore.value),
        away_score: Number(awayScore.value)
    });
    if (succeeded) {
        matchFinishedModal.classList.add('hidden');
        matchFinishedModal.classList.remove('flex');
    }
    saveButton.disabled = false;
}

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !firstHalfModal.classList.contains('hidden')) {
        closeFirstHalfModal();
    } else if (event.key === 'Escape' && !finishMatchModal.classList.contains('hidden')) {
        closeFinishMatchModal();
    }
});

function updateIndicator() {
    indicator.textContent = selectedPlayerName || 'Pilih pemain untuk melihat ringkasan';
}

function getActionColor(action, subtype = null) {
    const config = EVENT_CONFIG[action];
    if (config) {
        const normalizedSubtype = subtype === 'UNSUCCESSFUL' ? 'UNSUCCESS' : subtype === 'KEY_PASS' ? 'SUCCESS' : subtype;
        const found = config.subtypes.find(s => s.key === normalizedSubtype);
        if (found) return found.color;
        return config.subtypes[0].color;
    }
    if (action === 'PASS') {
        if (subtype === 'UNSUCCESS') return '#ef4444';
        if (subtype === 'ASSIST') return '#3b82f6';
        return '#22c55e';
    }
    if (action === 'CROSS') return subtype === 'UNSUCCESS' ? '#9a3412' : '#a855f7';
    return '#ffffff';
}

function getAllVectors() {
    return [...savedVectors, ...pendingVectors];
}

function getSelectedPlayerVectors() {
    const vectors = getAllVectors();
    return selectedPlayerId
        ? vectors.filter(vector => String(vector.player_id) === String(selectedPlayerId))
        : vectors;
}

function refreshVectorDisplay() {
    updateEventList();
    updateSummary();
    redrawAll();
}

function getVectorUrl(template, id) {
    return template.replace('__VECTOR_ID__', encodeURIComponent(String(id)));
}

function updateEventList() {
    const vectors = getSelectedPlayerVectors();
    eventList.innerHTML = '';
    emptyEventList.classList.toggle('hidden', vectors.length > 0);
    eventListHint.classList.toggle('hidden', vectors.length === 0);

    vectors.slice().reverse().forEach((v) => {
        const color = getActionColor(v.action_type, v.subtype);
        const subLabel = v.subtype ? v.subtype.replace(/_/g, ' ') : '-';
        const timeText = getVectorMinuteText(v);
        const isPending = !v.id;
        const isSelected = selectedEventVector === v;
        const row = document.createElement('div');
        row.dataset.vectorKey = isPending ? `draft-${v.local_id}` : `saved-${v.id}`;
        row.tabIndex = 0;
        row.setAttribute('role', 'group');
        row.setAttribute('aria-current', String(isSelected));
        row.setAttribute('aria-label', `Event ${v.action_type} ${subLabel}. Pilih kartu untuk menampilkan aksi.`);
        row.title = 'Pilih kartu untuk menampilkan aksi edit dan hapus';
        row.className = `flex h-12 shrink-0 cursor-pointer items-center justify-between gap-2 rounded-lg border px-2 py-2 text-xs transition-colors ${
            isSelected || (editingVector && editingVector.vector === v)
                ? 'border-blue-300 bg-blue-50 ring-1 ring-blue-100'
                : 'border-slate-200 bg-slate-50 hover:border-blue-200 hover:bg-blue-50/60'
        }`;
        row.addEventListener('click', (event) => {
            selectVectorCard(v);
        });
        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.code === 'Space') {
                event.preventDefault();
                selectVectorCard(v);
            }
        });

        const details = document.createElement('div');
        details.className = 'flex min-w-0 flex-1 items-center gap-2.5';
        const dot = document.createElement('span');
        dot.className = 'h-3 w-3 shrink-0 rounded-full';
        dot.style.backgroundColor = color;
        const text = document.createElement('div');
        text.className = 'min-w-0 flex-1';
        const titleLine = document.createElement('div');
        titleLine.className = 'flex min-w-0 items-center gap-1.5';
        const title = document.createElement('span');
        title.className = 'shrink-0 font-bold text-slate-700';
        title.textContent = v.action_type;
        const subtype = document.createElement('span');
        subtype.className = 'min-w-0 truncate rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600';
        subtype.textContent = subLabel;
        const info = document.createElement('div');
        info.className = 'truncate text-[10px] text-slate-400';
        info.textContent = `${v.player_name || v.playerName || ''} · Menit ${timeText}`;

        titleLine.append(title, subtype);
        text.append(titleLine, info);
        details.append(dot, text);

        const actions = document.createElement('div');
        actions.className = 'flex shrink-0 items-center gap-1';
        const status = document.createElement('span');
        status.className = isPending
            ? 'rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700'
            : 'rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700';
        status.textContent = isPending ? 'Draft' : 'Saved';
        actions.appendChild(status);
        row.append(details, actions);
        eventList.appendChild(row);
    });
    updateSelectedEventActions();
    renderIcons();
}

function updateSelectedEventActions() {
    const hasSelection = Boolean(selectedEventVector);
    selectedEventActions.classList.toggle('hidden', !hasSelection);
    selectedEventActions.classList.toggle('flex', hasSelection);
    editSelectedEventButton.disabled = vectorLocked || !hasSelection;
    deleteSelectedEventButton.disabled = vectorLocked || !hasSelection;

    if (hasSelection) {
        const subtype = selectedEventVector.subtype?.replace(/_/g, ' ') || '-';
        editSelectedEventButton.setAttribute('aria-label', `Edit ${selectedEventVector.action_type} ${subtype}`);
        deleteSelectedEventButton.setAttribute('aria-label', `Hapus ${selectedEventVector.action_type} ${subtype}`);
    }
}

function selectVectorCard(vector) {
    selectedEventVector = selectedEventVector === vector ? null : vector;
    if (selectedEventVector) {
        setAction(vector.action_type);
        setSubtype(vector.subtype);
    }
    updateEventList();

    const key = vector.id ? `saved-${vector.id}` : `draft-${vector.local_id}`;
    Array.from(eventList.children)
        .find(row => row.dataset.vectorKey === key)
        ?.focus();
}

function beginVectorEdit(id, isDraft) {
    if (vectorLocked) return showNotification('Input vektor sedang dikunci dan tidak dapat diubah.', 'warning');
    const vector = (isDraft ? pendingVectors : savedVectors)
        .find(item => String(isDraft ? item.local_id : item.id) === String(id));
    if (!vector) return showNotification('Event vektor tidak ditemukan.', 'error');

    selectedEventVector = vector;
    editingVector = { vector, isDraft };
    setPlayer(vector.player_id, null, vector.player_name || vector.playerName || '');
    setAction(vector.action_type);
    setSubtype(vector.subtype);
    document.getElementById('vector-edit-notice').classList.remove('hidden');
    document.getElementById('vector-edit-notice').classList.add('flex');
    document.getElementById('vector-edit-instructions').textContent =
        `Edit ${vector.action_type} · pilih titik awal dan titik akhir baru pada lapangan. Waktu input tetap.`;
    updateEventList();
}

function finishVectorEdit() {
    editingVector = null;
    vectorEditSaving = false;
    currentStartPoint = null;
    document.getElementById('vector-edit-notice').classList.add('hidden');
    document.getElementById('vector-edit-notice').classList.remove('flex');
    updateIndicator();
}

function cancelVectorEdit() {
    if (vectorEditSaving) return;
    finishVectorEdit();
    updateEventList();
    redrawAll();
}

async function saveVectorEdit(original, updated) {
    if (vectorLocked || vectorEditSaving) return;
    vectorEditSaving = true;
    try {
        const response = await fetch(getVectorUrl(vectorUpdateUrl, original.id), {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                player_id: updated.player_id,
                action_type: updated.action_type,
                subtype: updated.subtype,
                start_x: updated.start_x,
                start_y: updated.start_y,
                end_x: updated.end_x,
                end_y: updated.end_y
            })
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Gagal memperbarui event vektor.');

        Object.assign(original, result.data, {
            player_name: updated.playerName || updated.player_name,
            playerName: updated.playerName || updated.player_name
        });
        finishVectorEdit();
        refreshVectorDisplay();
        showNotification('Event vektor berhasil diperbarui.', 'success');
    } catch (error) {
        vectorEditSaving = false;
        showNotification(error.message || 'Gagal memperbarui event vektor.', 'error');
    }
}

async function deleteVector(id, isDraft) {
    if (vectorLocked) return showNotification('Input vektor sedang dikunci dan tidak dapat diubah.', 'warning');
    const collection = isDraft ? pendingVectors : savedVectors;
    const index = collection.findIndex(item => String(isDraft ? item.local_id : item.id) === String(id));
    if (index < 0) return showNotification('Event vektor tidak ditemukan.', 'error');
    const vector = collection[index];
    const label = `${vector.action_type} · ${vector.subtype || '-'} · ${vector.player_name || vector.playerName || 'Pemain'}`;
    const confirmed = await window.showConfirmDialog({
        title: 'Hapus event vektor?',
        message: `Event ini akan dihapus:\n${label}`,
        confirmText: 'Ya, hapus event',
        icon: 'trash-2'
    });
    if (!confirmed) return;

    if (!isDraft) {
        try {
            const response = await fetch(getVectorUrl(vectorDeleteUrl, vector.id), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Gagal menghapus event vektor.');
        } catch (error) {
            return showNotification(error.message || 'Gagal menghapus event vektor.', 'error');
        }
    }

    collection.splice(index, 1);
    if (selectedEventVector === vector) selectedEventVector = null;
    if (editingVector && editingVector.vector === vector) finishVectorEdit();
    refreshVectorDisplay();
    showNotification('Event vektor dihapus.', 'success', {
        label: 'Urungkan',
        onClick: () => restoreDeletedVector(vector, isDraft)
    });
}

async function restoreDeletedVector(vector, isDraft) {
    if (vectorLocked) return showNotification('Input vektor sedang dikunci; event tidak dapat dipulihkan.', 'warning');
    if (isDraft) {
        pendingVectors.push(vector);
        refreshVectorDisplay();
        return showNotification('Penghapusan draft dibatalkan.', 'success');
    }

    try {
        const response = await fetch(getVectorUrl(vectorRestoreUrl, vector.id), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Gagal memulihkan event vektor.');

        savedVectors.push(vector);
        savedVectors.sort((left, right) => new Date(left.created_at) - new Date(right.created_at));
        refreshVectorDisplay();
        showNotification('Event vektor berhasil dipulihkan.', 'success');
    } catch (error) {
        showNotification(error.message || 'Gagal memulihkan event vektor.', 'error');
    }
}

function getVectorMinuteText(vector) {
    if (vector.match_minute !== null && vector.match_minute !== undefined) {
        return `${vector.match_minute}'`;
    }

    if (!vector.input_time) return '-';

    const inputTimestamp = new Date(vector.input_time).getTime();
    const elapsedMinutes = Math.floor(getMatchElapsedAt(inputTimestamp) / 60);

    if (elapsedMinutes < 0) {
        return `${vectorWibFormatter.format(inputTimestamp)} WIB`;
    }

    return `${Math.min(elapsedMinutes, 100)}'`;
}

function updateSummary() {
    const vectors = getSelectedPlayerVectors();
    const shots = vectors.filter(v => v.action_type === 'SHOT');
    const onTarget = shots.filter(v => ['ON_TARGET', 'GOAL'].includes(v.subtype)).length;

    const passes = vectors.filter(v => v.action_type === 'PASS');
    const passSuccess = passes.filter(v => ['SUCCESS', 'ASSIST', 'KEY_PASS'].includes(v.subtype)).length;

    const crosses = vectors.filter(v => v.action_type === 'CROSS');
    const crossSuccess = crosses.filter(v => v.subtype === 'SUCCESS').length;

    const shotPercentage = shots.length ? Math.round((onTarget / shots.length) * 100) : 0;
    const maxTotal = Math.max(shots.length, passes.length, crosses.length, 1);

    document.getElementById('summary-player-label').textContent = selectedPlayerName
        ? `VECTOR MAP — ${selectedPlayerName.toUpperCase()}`
        : 'VECTOR MAP — ALL PLAYERS';
    document.getElementById('shot-percentage').textContent = `${shotPercentage}%`;
    document.getElementById('shot-ratio').textContent = `${onTarget}/${shots.length} on target`;
    document.getElementById('pass-count').textContent = passes.length;
    document.getElementById('pass-ratio').textContent = `${passSuccess}/${passes.length} successful`;
    document.getElementById('cross-count').textContent = crosses.length;
    document.getElementById('cross-ratio').textContent = `${crossSuccess}/${crosses.length} successful`;
    document.getElementById('shot-total').textContent = shots.length;
    document.getElementById('pass-total').textContent = passes.length;
    document.getElementById('cross-total').textContent = crosses.length;
    document.getElementById('shot-bar').style.width = `${(shots.length / maxTotal) * 100}%`;
    document.getElementById('pass-bar').style.width = `${(passes.length / maxTotal) * 100}%`;
    document.getElementById('cross-bar').style.width = `${(crosses.length / maxTotal) * 100}%`;
    drawSummary();
}

function drawSummary() {
    if (!summaryCanvas || !summaryCanvas.offsetWidth) return;
    summaryCanvas.width = summaryCanvas.offsetWidth;
    summaryCanvas.height = summaryCanvas.offsetHeight;
    const width = summaryCanvas.width;
    const height = summaryCanvas.height;
    const pitchLeft = width * 0.06;
    const pitchWidth = width * 0.88;

    summaryCtx.clearRect(0, 0, width, height);
    summaryCtx.fillStyle = '#164a27';
    summaryCtx.fillRect(0, 0, width, height);
    summaryCtx.strokeStyle = 'rgba(255,255,255,0.35)';
    summaryCtx.lineWidth = 1;
    summaryCtx.strokeRect(pitchLeft + pitchWidth * 0.05, height * 0.06, pitchWidth * 0.9, height * 0.88);
    summaryCtx.beginPath();
    summaryCtx.moveTo(width / 2, height * 0.06);
    summaryCtx.lineTo(width / 2, height * 0.94);
    summaryCtx.stroke();
    summaryCtx.beginPath();
    summaryCtx.arc(width / 2, height / 2, Math.min(width, height) * 0.12, 0, Math.PI * 2);
    summaryCtx.stroke();
    summaryCtx.strokeRect(pitchLeft + pitchWidth * 0.05, height * 0.32, pitchWidth * 0.21, height * 0.36);
    summaryCtx.strokeRect(pitchLeft + pitchWidth * 0.74, height * 0.32, pitchWidth * 0.21, height * 0.36);
    const goalTop = height * 0.4;
    const goalHeight = height * 0.2;
    summaryCtx.strokeRect(pitchLeft, goalTop, pitchWidth * 0.05, goalHeight);
    summaryCtx.strokeRect(pitchLeft + pitchWidth * 0.95, goalTop, pitchWidth * 0.05, goalHeight);

    summaryCtx.fillStyle = 'rgba(255,255,255,0.3)';
    for (let column = 1; column <= 8; column++) {
        for (let row = 1; row <= 6; row++) {
            summaryCtx.beginPath();
            summaryCtx.arc(pitchLeft + ((column * pitchWidth) / 9), (row * height) / 7, 2, 0, Math.PI * 2);
            summaryCtx.fill();
        }
    }
    EXTRA_GOAL_POINTS.forEach(point => {
        summaryCtx.beginPath();
        summaryCtx.arc(pitchLeft + (point.x / 100) * pitchWidth, (point.y / 100) * height, 2.5, 0, Math.PI * 2);
        summaryCtx.fillStyle = 'rgba(255,255,255,0.8)';
        summaryCtx.fill();
    });

    const vectors = getSelectedPlayerVectors();
    vectors.forEach(vector => {
        const fromX = pitchLeft + (vector.start_x / 100) * pitchWidth;
        const fromY = (vector.start_y / 100) * height;
        const toX = pitchLeft + (vector.end_x / 100) * pitchWidth;
        const toY = (vector.end_y / 100) * height;
        drawVectorArrow(
            summaryCtx,
            fromX,
            fromY,
            toX,
            toY,
            vector.action_type,
            vector.subtype,
            2,
            7
        );
    });
}

function getNearestPoint(x, y) {
    let nearest = null;
    let minDistance = 50;
    gridPoints.forEach(p => {
        const dist = Math.hypot(p.x - x, p.y - y);
        if (dist < minDistance) {
            minDistance = dist;
            nearest = p;
        }
    });
    return nearest;
}

function getPointFromPct(pctX, pctY) {
    return {
        x: (pctX / 100) * canvas.width,
        y: (pctY / 100) * canvas.height
    };
}

function drawVectorArrow(context, fromX, fromY, toX, toY, action, subtype, lineWidth = 4, headLength = 12) {
    const dx = toX - fromX;
    const dy = toY - fromY;
    const distance = Math.hypot(dx, dy);
    if (!distance) return;

    const color = getActionColor(action, subtype);
    let angle = Math.atan2(dy, dx);
    context.save();
    context.strokeStyle = color;
    context.fillStyle = color;
    context.lineWidth = lineWidth;
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.beginPath();
    context.moveTo(fromX, fromY);

    if (action === 'CROSS') {
        const curveDirection = subtype === 'UNSUCCESS' ? -1 : 1;
        const curveAmount = Math.min(distance * 0.22, Math.min(context.canvas.width, context.canvas.height) * 0.12);
        const controlX = (fromX + toX) / 2 - (dy / distance) * curveAmount * curveDirection;
        const controlY = (fromY + toY) / 2 + (dx / distance) * curveAmount * curveDirection;
        context.quadraticCurveTo(controlX, controlY, toX, toY);
        angle = Math.atan2(toY - controlY, toX - controlX);
    } else {
        context.lineTo(toX, toY);
        if (action === 'PASS') context.setLineDash([lineWidth * 2.5, lineWidth * 1.8]);
    }

    context.stroke();
    context.setLineDash([]);
    context.beginPath();
    context.moveTo(toX, toY);
    context.lineTo(
        toX - headLength * Math.cos(angle - Math.PI / 6),
        toY - headLength * Math.sin(angle - Math.PI / 6)
    );
    context.moveTo(toX, toY);
    context.lineTo(
        toX - headLength * Math.cos(angle + Math.PI / 6),
        toY - headLength * Math.sin(angle + Math.PI / 6)
    );
    context.stroke();
    context.restore();
}

function getCanvasPosition(e) {
    const rect = canvas.getBoundingClientRect();
    return {
        x: (e.clientX - rect.left) * (canvas.width / rect.width),
        y: (e.clientY - rect.top) * (canvas.height / rect.height)
    };
}

function addVector(startPoint, endPoint, playerId, playerName, action, subtype = selectedSubtype) {
    if (!startPoint || !endPoint || (startPoint.x === endPoint.x && startPoint.y === endPoint.y)) return false;

    const resolvedSubtype = subtype || (EVENT_CONFIG[action]?.defaultSubtype ?? null);
    const vector = {
        local_id: `${Date.now()}-${Math.random()}`,
        player_id: playerId,
        playerName: playerName,
        action_type: action,
        subtype: resolvedSubtype,
        start_x: (startPoint.x / canvas.width) * 100,
        start_y: (startPoint.y / canvas.height) * 100,
        end_x: (endPoint.x / canvas.width) * 100,
        end_y: (endPoint.y / canvas.height) * 100
    };

    if (editingVector) {
        const updatedVector = { ...editingVector.vector, ...vector };
        if (editingVector.isDraft) {
            Object.assign(editingVector.vector, updatedVector);
            finishVectorEdit();
            refreshVectorDisplay();
            showNotification('Draft vektor berhasil diperbarui.', 'success');
        } else {
            void saveVectorEdit(editingVector.vector, updatedVector);
        }
        return true;
    }

    if (liveMode) {
        vector.timestamp_mode = 'live';
        vector.input_time = new Date().toISOString();
        vector.match_minute = null;
        pendingVectors.push(vector);
        updateEventList();
        updateSummary();
        redrawAll();
        return true;
    }

    pendingManualVector = vector;
    manualMinuteInput.value = '';
    manualMinuteModal.classList.remove('hidden');
    manualMinuteModal.classList.add('flex');
    requestAnimationFrame(() => manualMinuteInput.focus());
    return true;
}

function confirmManualMinute(event) {
    event.preventDefault();
    if (!pendingManualVector || manualMinuteInput.value === '') return;

    pendingManualVector.timestamp_mode = 'manual';
    pendingManualVector.input_time = null;
    pendingManualVector.match_minute = Number(manualMinuteInput.value);
    pendingVectors.push(pendingManualVector);
    pendingManualVector = null;
    closeManualMinuteModal();
    updateEventList();
    updateSummary();
    redrawAll();
}

function cancelManualMinute() {
    pendingManualVector = null;
    closeManualMinuteModal();
}

function closeManualMinuteModal() {
    manualMinuteModal.classList.add('hidden');
    manualMinuteModal.classList.remove('flex');
}

function showNotification(message, type = 'info', action = null) {
    return window.showAppNotification(message, type, action);
}

canvas.addEventListener('pointerdown', (e) => {
    if (e.button !== 0) return;
    if (vectorLocked) {
        return showNotification('Input vektor sedang dikunci. Buka kunci untuk melanjutkan input.', 'warning');
    }
    if (!selectedPlayerId || !selectedAction || !selectedSubtype) {
        return showNotification('Pilih pemain, event, dan subevent terlebih dahulu.', 'warning');
    }

    const pos = getCanvasPosition(e);
    const nearest = getNearestPoint(pos.x, pos.y);
    if (!nearest) {
        return showNotification('Klik salah satu titik pada grid untuk menentukan posisi.', 'info');
    }

    e.preventDefault();
    canvas.setPointerCapture(e.pointerId);
    const completesClickSelection = Boolean(currentStartPoint);
    const start = completesClickSelection
        ? getPointFromPct(currentStartPoint.x, currentStartPoint.y)
        : nearest;
    activeDrag = {
        pointerId: e.pointerId,
        start,
        end: nearest,
        startClientX: e.clientX,
        startClientY: e.clientY,
        moved: false,
        completesClickSelection
    };
    redrawAll();
});

canvas.addEventListener('pointermove', (e) => {
    if (!activeDrag || activeDrag.pointerId !== e.pointerId) return;

    const pos = getCanvasPosition(e);
    const nearest = getNearestPoint(pos.x, pos.y);
    if (!nearest) return;

    activeDrag.end = nearest;
    activeDrag.moved = activeDrag.moved || Math.hypot(
        e.clientX - activeDrag.startClientX,
        e.clientY - activeDrag.startClientY
    ) > 6;
    redrawAll();
});

canvas.addEventListener('pointerup', (e) => {
    if (!activeDrag || activeDrag.pointerId !== e.pointerId) return;

    const drag = activeDrag;
    const pos = getCanvasPosition(e);
    const endPoint = getNearestPoint(pos.x, pos.y) || drag.end;
    drag.moved = drag.moved || Math.hypot(
        e.clientX - drag.startClientX,
        e.clientY - drag.startClientY
    ) > 6;
    activeDrag = null;

    if (Math.hypot(endPoint.x - drag.start.x, endPoint.y - drag.start.y) < 1) {
        if (drag.completesClickSelection) {
            showNotification('Pilih titik akhir yang berbeda dari titik awal.', 'info');
        } else {
            currentStartPoint = {
                x: (drag.start.x / canvas.width) * 100,
                y: (drag.start.y / canvas.height) * 100
            };
            indicator.textContent = `${selectedPlayerName} · Titik awal dipilih, klik atau seret ke titik akhir`;
        }
        redrawAll();
        return;
    }

    if (!drag.completesClickSelection && !drag.moved) {
        currentStartPoint = {
            x: (drag.start.x / canvas.width) * 100,
            y: (drag.start.y / canvas.height) * 100
        };
        indicator.textContent = `${selectedPlayerName} · Titik awal dipilih, klik atau seret ke titik akhir`;
        redrawAll();
        return;
    }

    const startPoint = drag.completesClickSelection
        ? getPointFromPct(currentStartPoint.x, currentStartPoint.y)
        : drag.start;
    currentStartPoint = null;
    addVector(startPoint, endPoint, selectedPlayerId, selectedPlayerName, selectedAction, selectedSubtype);
    updateIndicator();
    redrawAll();
});

canvas.addEventListener('pointercancel', (e) => {
    if (!activeDrag || activeDrag.pointerId !== e.pointerId) return;
    activeDrag = null;
    redrawAll();
});

async function submitVectors() {
    if (vectorLocked) {
        return showNotification('Input vektor sedang dikunci dan tidak dapat disimpan.', 'warning');
    }
    if (pendingVectors.length === 0) {
        return showNotification('Tidak ada data vektor baru untuk disimpan.', 'info');
    }

    const saveBtn = document.getElementById('btn-save-vectors');
    saveBtn.disabled = true;
    saveBtn.classList.add('opacity-60', 'cursor-not-allowed');

    try {
        while (pendingVectors.length > 0) {
            const payload = pendingVectors[0];
            const response = await fetch('{{ route('matches.storeVector', $match->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                const err = await response.json().catch(() => ({}));
                throw new Error(err.message || 'Gagal menyimpan data vektor ke server.');
            }

            const result = await response.json();
            savedVectors.push({
                ...result.data,
                player_name: payload.playerName
            });
            pendingVectors.shift();
        }

        updateEventList();
        updateSummary();
        redrawAll();
        showNotification('Semua data vektor berhasil disimpan ke database!', 'success');
    } catch (error) {
        showNotification(error.message || 'Terjadi kesalahan saat menyimpan vektor.', 'error');
    } finally {
        saveBtn.disabled = false;
        saveBtn.classList.remove('opacity-60', 'cursor-not-allowed');
    }
}

updateEventList();
updateSummary();
</script>
@endsection