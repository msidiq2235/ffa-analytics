<div id="end-first-half-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="end-first-half-title" aria-describedby="end-first-half-description">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-white/70 bg-white shadow-2xl shadow-slate-950/25">
        <div class="flex items-start gap-4 border-b border-blue-100 bg-gradient-to-br from-blue-50 via-white to-white p-5 sm:p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-[#4062D6] ring-1 ring-blue-200">
                <i data-lucide="flag" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#4062D6]">Konfirmasi babak</p>
                <h2 id="end-first-half-title" class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">Selesaikan babak 1?</h2>
            </div>
            <button type="button" onclick="closeFirstHalfModal()" aria-label="Tutup konfirmasi babak" class="rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
        <div class="p-5 sm:p-6">
            <p id="end-first-half-description" class="text-sm leading-relaxed text-slate-600">
                Live akan dimatikan dan jam pertandingan berhenti sampai babak 2 dimulai. Lanjutkan?
            </p>
            <p id="end-first-half-error" role="alert" class="mt-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700"></p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" id="end-first-half-cancel" onclick="closeFirstHalfModal()" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500">Tidak</button>
                <button type="button" onclick="confirmEndFirstHalf()" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#4062D6] px-4 text-sm font-bold text-white shadow-sm transition hover:bg-[#3251b5] focus:outline-none focus:ring-2 focus:ring-[#4062D6] focus:ring-offset-2">
                    <i data-lucide="check" class="h-4 w-4"></i>
                    Ya, Selesaikan Babak 1
                </button>
            </div>
        </div>
    </div>
</div>

<div id="finish-match-confirm-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="finish-match-confirm-title" aria-describedby="finish-match-confirm-description">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-white/70 bg-white shadow-2xl shadow-slate-950/25">
        <div class="flex items-start gap-4 border-b border-amber-100 bg-gradient-to-br from-amber-50 via-white to-white p-5 sm:p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                <i data-lucide="flag" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-amber-700">Konfirmasi pertandingan</p>
                <h2 id="finish-match-confirm-title" class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">Selesaikan pertandingan?</h2>
            </div>
            <button type="button" onclick="closeFinishMatchModal()" aria-label="Tutup konfirmasi pertandingan" class="rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
        <div class="p-5 sm:p-6">
            <p id="finish-match-confirm-description" class="text-sm leading-relaxed text-slate-600">Live akan dimatikan dan pertandingan ditandai selesai. Anda akan diminta mengisi skor akhir. Lanjutkan?</p>
            <p id="finish-match-error" role="alert" class="mt-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700"></p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" id="finish-match-cancel" onclick="closeFinishMatchModal()" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500">Tidak</button>
                <button type="button" onclick="confirmFinishMatch()" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 text-sm font-bold text-white shadow-sm transition hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-2">
                    <i data-lucide="check" class="h-4 w-4"></i>
                    Ya, Selesaikan Pertandingan
                </button>
            </div>
        </div>
    </div>
</div>

<div id="match-finished-modal" class="fixed inset-0 z-[80] {{ $clockState['needs_final_score'] ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="match-finished-title" aria-describedby="match-finished-description">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-white/70 bg-white shadow-2xl shadow-slate-950/25">
        <div class="flex items-start gap-4 border-b border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-white p-5 sm:p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                <i data-lucide="trophy" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-700">Pertandingan selesai</p>
                <h2 id="match-finished-title" class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">Pertandingan telah selesai</h2>
            </div>
        </div>
        <div class="p-5 sm:p-6">
            <p id="match-finished-description" class="text-sm leading-relaxed text-slate-600">Masukkan skor akhir untuk menyimpan hasil pertandingan.</p>
            <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-end gap-3">
                <label class="block min-w-0">
                    <span class="mb-1.5 block truncate text-xs font-bold text-slate-700">{{ $match->title }}</span>
                    <input id="final-home-score" type="number" min="0" max="99" inputmode="numeric" required aria-label="Skor {{ $match->title }}" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-center text-2xl font-black tabular-nums text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </label>
                <span class="pb-3 text-xl font-black text-slate-300">-</span>
                <label class="block min-w-0">
                    <span class="mb-1.5 block truncate text-xs font-bold text-slate-700">{{ $match->opponent ?: 'Lawan' }}</span>
                    <input id="final-away-score" type="number" min="0" max="99" inputmode="numeric" required aria-label="Skor {{ $match->opponent ?: 'Lawan' }}" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-center text-2xl font-black tabular-nums text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </label>
            </div>
            <p id="match-finished-error" role="alert" class="mt-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700"></p>
            <button id="save-final-score" type="button" onclick="saveFinalMatchScore()" class="mt-6 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                <i data-lucide="save" class="h-4 w-4"></i>
                Simpan Skor Akhir
            </button>
        </div>
    </div>
</div>
