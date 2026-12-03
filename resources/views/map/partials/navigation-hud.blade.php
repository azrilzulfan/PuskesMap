{{-- Banner Lanjutkan Sesi Navigasi (Muncul Bila Tab Sempat Dimuat Ulang di Mobile) --}}
<div
    id="nav-resume-banner"
    role="status"
    aria-live="polite"
    class="hidden fixed inset-x-3 top-[max(0.75rem,env(safe-area-inset-top))] z-30 mx-auto max-w-[460px]"
>
    <div class="flex items-center justify-between gap-2.5 rounded-[20px] border border-[var(--accent)]/30 bg-[var(--base)] p-3 shadow-[var(--shadow)]">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--accent-tint)] text-[var(--accent)]" aria-hidden="true">
                <x-lucide-navigation class="size-4" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-bold text-[var(--text)]">Lanjutkan navigasi?</p>
                <p id="nav-resume-dest" class="truncate text-xs text-[var(--text-muted)]">Puskesmas tujuan</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <button
                type="button"
                id="btn-nav-resume-dismiss"
                aria-label="Abaikan sesi navigasi sebelumnya"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text-muted)] hover:text-[var(--text)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-x class="size-4" aria-hidden="true" />
            </button>
            <button
                type="button"
                id="btn-nav-resume-confirm"
                class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--accent)] px-3.5 py-2 text-xs font-semibold text-[var(--base)] hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Lanjutkan
            </button>
        </div>
    </div>
</div>

{{-- Panel Pratinjau Rute In-App (Mobile: Bottom Sheet Ringkas Bisa Digeser/Diperluas, Desktop: Panel Kiri 400px) --}}
<aside
    id="nav-preview-panel"
    aria-label="Panel pratinjau rute menuju Puskesmas"
    class="hidden fixed inset-x-2.5 bottom-[max(0.625rem,env(safe-area-inset-bottom))] z-30 flex max-h-[82dvh] flex-col overflow-hidden rounded-[22px] border border-[var(--border)] bg-[var(--base)] shadow-[var(--shadow)] md:inset-x-auto md:top-4 md:bottom-4 md:left-4 md:max-h-none md:w-[400px]"
>
    {{-- Handle Geser Mobile untuk Memperluas / Meringkas Langkah Rute --}}
    <div
        id="nav-preview-handle"
        class="flex shrink-0 cursor-pointer flex-col items-center pt-2 pb-1 md:hidden"
        aria-hidden="true"
    >
        <span class="h-1 w-10 rounded-full bg-[var(--border-control)]/50"></span>
    </div>

    {{-- Header Panel Rute --}}
    <div class="flex shrink-0 items-center justify-between gap-2 border-b border-[var(--border)] px-3.5 py-2 md:px-4 md:py-3">
        <div class="flex min-w-0 items-center gap-2">
            <button
                type="button"
                id="btn-close-nav-preview"
                aria-label="Tutup panel rute dan kembali ke peta"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-arrow-left class="size-5" aria-hidden="true" />
            </button>
            <div class="min-w-0">
                <h2 class="truncate text-sm font-bold leading-tight text-[var(--text)] md:text-base">Petunjuk Rute</h2>
                <p class="truncate text-xs text-[var(--text-muted)]">Navigasi jalur langsung PuskesMap</p>
            </div>
        </div>
        <a
            id="nav-gmaps-backup-link"
            href="#"
            target="_blank"
            rel="noopener noreferrer"
            title="Buka di Google Maps (cadangan untuk navigasi layar mati)"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-[var(--border)] bg-[var(--base)] px-3 py-2 text-xs font-semibold text-[var(--text-muted)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--surface)] hover:text-[var(--text)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <span>Google Maps</span>
            <x-lucide-external-link class="size-3.5 shrink-0" aria-hidden="true" />
        </a>
    </div>

    {{-- Titik Asal & Tujuan Ringkas --}}
    <div class="shrink-0 space-y-1.5 border-b border-[var(--border)] bg-[var(--surface)] px-3.5 py-2.5 text-xs md:space-y-2 md:px-4 md:py-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <span class="size-2.5 shrink-0 rounded-full border-2 border-[var(--base)] bg-[var(--gis-user-pin)] shadow-sm" aria-hidden="true"></span>
                <span id="nav-origin-label" class="truncate font-semibold text-[var(--text)]">Titik Acuan Saat Ini</span>
            </div>
            <button
                type="button"
                id="nav-origin-gps-btn"
                class="inline-flex min-h-9 shrink-0 items-center gap-1 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-2.5 py-1 text-xs font-semibold text-[var(--accent)] transition-colors duration-150 hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-locate-fixed class="size-3.5 shrink-0" aria-hidden="true" />
                <span>Pakai GPS</span>
            </button>
        </div>
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <span class="size-2.5 shrink-0 rounded-full border-2 border-[var(--base)] bg-[var(--error)] shadow-sm" aria-hidden="true"></span>
                <span id="nav-dest-name" class="truncate font-semibold text-[var(--text)]">Puskesmas Tujuan</span>
            </div>
            <span id="nav-dest-badge" class="hidden shrink-0 rounded-full bg-[var(--error-tint)] px-2 py-0.5 text-[11px] font-semibold text-[var(--error)]">
                IGD 24 Jam
            </span>
        </div>
    </div>

    {{-- Pemilih Moda Transportasi --}}
    <div class="grid shrink-0 grid-cols-3 gap-1.5 border-b border-[var(--border)] px-3.5 py-2 text-xs md:gap-2 md:px-4 md:py-2.5" role="group" aria-label="Pilihan moda perjalanan">
        <button
            type="button"
            data-nav-mode="car"
            aria-pressed="true"
            class="flex min-h-11 flex-col items-center justify-center rounded-xl border border-[var(--accent)] bg-[var(--accent-tint)] px-2 py-1 font-bold text-[var(--accent)] transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <span>Mobil</span>
            <span id="nav-mode-dur-car" class="text-[11px] tabular-nums md:text-xs">—</span>
        </button>
        <button
            type="button"
            data-nav-mode="moto"
            aria-pressed="false"
            class="flex min-h-11 flex-col items-center justify-center rounded-xl border border-[var(--border)] bg-[var(--base)] px-2 py-1 font-medium text-[var(--text-muted)] transition-colors duration-150 hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <span>Motor</span>
            <span id="nav-mode-dur-moto" class="text-[11px] tabular-nums md:text-xs">—</span>
        </button>
        <button
            type="button"
            data-nav-mode="walk"
            aria-pressed="false"
            class="flex min-h-11 flex-col items-center justify-center rounded-xl border border-[var(--border)] bg-[var(--base)] px-2 py-1 font-medium text-[var(--text-muted)] transition-colors duration-150 hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <span>Jalan Kaki</span>
            <span id="nav-mode-dur-walk" class="text-[11px] tabular-nums md:text-xs">—</span>
        </button>
    </div>

    {{-- Ringkasan Rute, Opsi Alternatif, & Daftar Belokan (Dapat Diringkas di Mobile) --}}
    <div class="flex-1 space-y-2.5 overflow-y-auto overscroll-y-contain px-3.5 py-2.5 md:space-y-3 md:px-4 md:py-3">
        <p id="nav-feedback" role="status" aria-live="polite" class="hidden rounded-xl px-3 py-2 text-xs font-medium"></p>

        <div id="nav-route-options" class="hidden grid grid-cols-2 gap-2" role="group" aria-label="Pilihan rute utama dan alternatif"></div>

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[var(--surface)] px-3 py-2 text-xs md:px-3.5 md:py-2.5">
            <div class="min-w-0">
                <p class="text-sm font-bold text-[var(--text)] tabular-nums">
                    <span id="nav-summary-duration">—</span>
                    <span class="font-medium text-[var(--text-muted)]"> (<span id="nav-summary-distance">—</span>)</span>
                </p>
                <p id="nav-summary-arrival" class="mt-0.5 text-xs text-[var(--text-muted)] tabular-nums">Menghitung estimasi tiba...</p>
            </div>
            <div class="flex items-center gap-1.5">
                <span id="nav-summary-status" class="rounded-full bg-[var(--success-tint)] px-2.5 py-1 text-[11px] font-semibold text-[var(--success)]">
                    Jalur Tersambung
                </span>
                <button
                    type="button"
                    id="btn-toggle-preview-steps"
                    aria-expanded="false"
                    aria-controls="nav-steps-wrap"
                    class="inline-flex min-h-9 items-center gap-1 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-2.5 py-1 text-xs font-semibold text-[var(--text)] hover:bg-[var(--accent-tint)] cursor-pointer md:hidden focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <span id="nav-toggle-steps-label">Langkah</span>
                    <x-lucide-chevron-up id="nav-toggle-steps-icon" class="size-3.5 transition-transform duration-150" aria-hidden="true" />
                </button>
            </div>
        </div>

        {{-- Daftar Langkah Belokan (Tertutup Awal di Mobile agar Peta Rute Lega, Selalu Terlihat di Desktop) --}}
        <div id="nav-steps-wrap" class="hidden md:block">
            <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-[var(--text-muted)]">Langkah Perjalanan</h3>
            <ol id="nav-steps-list" class="space-y-2"></ol>
        </div>
    </div>

    {{-- Tombol Utama Mulai Navigasi Live --}}
    <div class="shrink-0 space-y-1.5 border-t border-[var(--border)] bg-[var(--base)] px-3.5 py-2.5 md:p-3.5">
        <button
            type="button"
            id="btn-start-live-nav"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-[var(--accent)] px-5 py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
        >
            <x-lucide-navigation class="size-4 shrink-0" aria-hidden="true" />
            <span>Mulai Navigasi Live</span>
        </button>
        <p class="text-center text-[11px] leading-snug text-[var(--text-muted)]">
            Layar dijaga tetap aktif &amp; notifikasi diperbarui otomatis. Untuk navigasi saat layar HP terkunci, gunakan tombol Google Maps.
        </p>
    </div>
</aside>

{{-- Banner Instruksi Belokan Atas (Mode Navigasi Live — Mendukung 2 Baris Nama Jalan di Mobile) --}}
<div
    id="nav-live-banner"
    role="region"
    aria-label="Instruksi belokan aktif"
    aria-live="polite"
    class="hidden fixed inset-x-2.5 top-[max(0.625rem,env(safe-area-inset-top))] z-30 mx-auto max-w-[480px] sm:inset-x-3 sm:top-[max(0.75rem,env(safe-area-inset-top))]"
>
    <div class="overflow-hidden rounded-[20px] bg-[var(--accent)] text-[var(--base)] shadow-[var(--shadow)]">
        <div class="flex items-center gap-3 p-3 sm:gap-3.5 sm:p-4">
            <div id="nav-banner-icon" class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 sm:size-12" aria-hidden="true">
                <x-lucide-navigation class="size-6" />
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="nav-banner-dist" class="text-lg font-extrabold leading-tight tracking-tight tabular-nums">—</span>
                    <span id="nav-banner-reroute" class="hidden rounded-full bg-[var(--warm-tint)] px-2.5 py-0.5 text-xs font-bold text-[var(--warm)]">
                        Menghitung ulang rute...
                    </span>
                </div>
                <p id="nav-banner-instruction" class="mt-0.5 line-clamp-2 text-sm font-semibold leading-snug text-white/95">
                    Menyiapkan navigasi...
                </p>
            </div>
        </div>
        <div class="flex items-center justify-between gap-2 bg-[var(--accent-hover)] px-3.5 py-2 text-xs text-white/90 sm:px-4">
            <span id="nav-banner-next" class="truncate">Mengikuti rute menuju Puskesmas</span>
            <span class="inline-flex shrink-0 items-center gap-1.5 font-semibold text-emerald-200 tabular-nums">
                <span class="size-2 rounded-full bg-emerald-300" aria-hidden="true"></span>
                <span id="nav-banner-gps">GPS Aktif</span>
            </span>
        </div>
    </div>
</div>

{{-- Banner Status Tiba di Tujuan --}}
<div
    id="nav-arrival-banner"
    role="status"
    aria-live="polite"
    class="hidden fixed inset-x-2.5 top-[max(0.625rem,env(safe-area-inset-top))] z-30 mx-auto max-w-[460px] sm:inset-x-3"
>
    <div class="rounded-[22px] border border-[var(--success)]/30 bg-[var(--base)] p-4 shadow-[var(--shadow)]">
        <div class="flex items-start gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[var(--success-tint)] text-[var(--success)]" aria-hidden="true">
                <x-lucide-check class="size-6" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold text-[var(--success)]">Anda telah tiba di tujuan</p>
                <h2 id="nav-arrival-name" class="mt-0.5 text-base font-extrabold text-[var(--text)]">Puskesmas Tujuan</h2>
                <p id="nav-arrival-meta" class="mt-0.5 text-xs text-[var(--text-muted)]"></p>
            </div>
        </div>
        <div class="mt-3.5 grid grid-cols-2 gap-2">
            <a
                id="nav-arrival-phone"
                href="#"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3 py-2 text-xs font-semibold text-[var(--text)] hover:bg-[var(--surface)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-phone class="size-3.5 shrink-0" aria-hidden="true" />
                <span id="nav-arrival-phone-label">Hubungi</span>
            </a>
            <button
                type="button"
                id="btn-nav-arrival-finish"
                class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--accent)] px-3 py-2 text-xs font-semibold text-[var(--base)] hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Selesai Navigasi
            </button>
        </div>
    </div>
</div>

{{-- Kontrol Cepat Melayang Sisi Kanan Saat Navigasi Live (Overview Rute & Pusatkan Ulang) --}}
<div
    id="nav-live-quick-actions"
    class="hidden fixed right-2.5 bottom-[calc(8.75rem+env(safe-area-inset-bottom))] z-30 flex flex-col items-end gap-2 sm:right-4"
>
    <button
        type="button"
        id="btn-nav-overview"
        aria-pressed="false"
        aria-label="Lihat seluruh jalur rute"
        title="Lihat Seluruh Rute"
        class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
    >
        <x-lucide-route class="size-5" aria-hidden="true" />
    </button>

    <button
        type="button"
        id="btn-nav-recenter"
        class="hidden inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-[var(--accent)] bg-[var(--base)] px-3.5 py-2 text-xs font-bold text-[var(--accent)] shadow-[var(--shadow)] transition-colors duration-150 hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
    >
        <x-lucide-locate-fixed class="size-4 shrink-0" aria-hidden="true" />
        <span>Pusatkan</span>
    </button>
</div>

{{-- Lembar Daftar Langkah Saat Navigasi Live --}}
<div
    id="nav-live-steps-sheet"
    class="hidden fixed inset-x-2.5 bottom-[calc(8.5rem+env(safe-area-inset-bottom))] z-30 mx-auto flex max-h-[40dvh] max-w-[480px] flex-col overflow-hidden rounded-[20px] border border-[var(--border)] bg-[var(--base)] shadow-[var(--shadow)] sm:inset-x-3"
>
    <div id="nav-live-steps-handle" class="flex shrink-0 cursor-pointer justify-center pt-2 pb-0.5 md:hidden" aria-hidden="true">
        <span class="h-1 w-10 rounded-full bg-[var(--border-control)]/50"></span>
    </div>
    <div class="flex items-center justify-between gap-2 border-b border-[var(--border)] px-4 py-2">
        <h3 class="text-xs font-bold uppercase tracking-wide text-[var(--text)]">Daftar Langkah Rute</h3>
        <button
            type="button"
            id="btn-close-live-steps"
            aria-label="Tutup daftar langkah"
            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full text-[var(--text-muted)] hover:bg-[var(--surface)] hover:text-[var(--text)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <x-lucide-x class="size-4" aria-hidden="true" />
        </button>
    </div>
    <ol id="nav-live-steps-list" class="flex-1 space-y-2 overflow-y-auto overscroll-y-contain p-3"></ol>
</div>

{{-- HUD Bawah Navigasi Live (ETA, Sisa Jarak, WakeLock/Notif Badge, & Tombol Aksi Ramah Jempol) --}}
<div
    id="nav-live-hud"
    role="region"
    aria-label="Ringkasan perjalanan live"
    class="hidden fixed inset-x-2.5 bottom-[max(0.625rem,env(safe-area-inset-bottom))] z-30 mx-auto max-w-[480px] sm:inset-x-3 sm:bottom-[max(0.75rem,env(safe-area-inset-bottom))]"
>
    <div class="rounded-[22px] border border-[var(--border)] bg-[var(--base)]/95 p-3 shadow-[var(--shadow)] backdrop-blur-md sm:p-3.5">
        <div class="mb-2 flex items-center justify-between gap-2">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[var(--border)]">
                <div id="nav-progress-bar" class="h-full rounded-full bg-[var(--gis-user-pin)] transition-all duration-300 motion-reduce:transition-none" style="width: 4%;"></div>
            </div>
            <span id="nav-wakelock-badge" class="hidden shrink-0 items-center gap-1 rounded-full bg-[var(--accent-tint)] px-2 py-0.5 text-[11px] font-semibold text-[var(--accent)]">
                <x-lucide-sun class="size-3 shrink-0" aria-hidden="true" />
                <span>Layar Aktif</span>
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline gap-2">
                    <span id="nav-hud-eta" class="text-lg font-extrabold text-[var(--success)] tabular-nums sm:text-xl">—</span>
                    <span id="nav-hud-dist" class="text-sm font-bold text-[var(--text)] tabular-nums">—</span>
                </div>
                <p class="truncate text-xs text-[var(--text-muted)] tabular-nums">
                    <span id="nav-hud-arrival">—</span> · <span id="nav-hud-dest">Puskesmas</span>
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <button
                    type="button"
                    id="btn-nav-live-steps"
                    aria-label="Lihat daftar langkah rute"
                    title="Daftar Langkah"
                    class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text)] transition-colors duration-150 hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <x-lucide-list class="size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    id="btn-nav-notify"
                    aria-pressed="false"
                    aria-label="Aktifkan atau matikan notifikasi navigasi"
                    title="Notifikasi Navigasi"
                    class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text-muted)] transition-colors duration-150 hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <x-lucide-bell-off id="nav-notify-off" class="size-5" aria-hidden="true" />
                    <x-lucide-bell id="nav-notify-on" class="hidden size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    id="btn-nav-voice"
                    aria-pressed="false"
                    aria-label="Aktifkan atau matikan panduan suara"
                    title="Panduan Suara"
                    class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text-muted)] transition-colors duration-150 hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <x-lucide-volume-x id="nav-voice-off" class="size-5" aria-hidden="true" />
                    <x-lucide-volume-2 id="nav-voice-on" class="hidden size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    id="btn-stop-live-nav"
                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--error)] px-3.5 py-2 text-xs font-bold text-[var(--base)] transition-colors duration-150 hover:bg-[var(--error-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--error)] focus-visible:outline-offset-2"
                >
                    Selesai
                </button>
            </div>
        </div>
    </div>
</div>
