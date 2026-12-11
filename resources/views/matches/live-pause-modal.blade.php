<div id="live-pause-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="live-pause-title" aria-describedby="live-pause-description">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-white/70 bg-white shadow-2xl shadow-slate-950/25">
        <div class="flex items-start gap-4 border-b border-blue-100 bg-gradient-to-br from-blue-50 via-white to-white p-5 sm:p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-[#4062D6] ring-1 ring-blue-200">
                <i data-lucide="pause" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#4062D6]">Konfirmasi jeda</p>
                <h2 id="live-pause-title" class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">Jeda Live sekarang?</h2>
            </div>
            <button type="button" onclick="closeLivePauseModal()" aria-label="Tutup konfirmasi jeda" class="rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
        <div class="p-5 sm:p-6">
            <p id="live-pause-description" class="text-sm leading-relaxed text-slate-600">
                Jam pertandingan, Live Analisis, dan Vector akan berhenti sementara agar pencatatan tetap sinkron.
            </p>
            <div class="mt-4 flex items-center gap-3 rounded-2xl border border-blue-100 bg-blue-50 px-4 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#4062D6] shadow-sm">
                    <i data-lucide="clock-3" class="h-4 w-4"></i>
                </span>
                <div>
                    <p class="text-sm font-bold text-[#183262]">Maksimal 15 menit</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-blue-800">LIVE akan menyala kembali otomatis. Anda juga bisa melanjutkan lebih awal.</p>
                </div>
            </div>
            <p id="live-pause-error" role="alert" class="mt-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700"></p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" id="live-pause-cancel" onclick="closeLivePauseModal()" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    Batal
                </button>
                <button type="button" onclick="confirmLivePause()" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#4062D6] px-4 text-sm font-bold text-white shadow-sm transition hover:bg-[#3251b5] focus:outline-none focus:ring-2 focus:ring-[#4062D6] focus:ring-offset-2">
                    <i data-lucide="pause" class="h-4 w-4"></i>
                    Ya, Jeda Live
                </button>
            </div>
        </div>
    </div>
</div>
