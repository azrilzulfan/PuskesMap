<section class="relative h-full w-full overflow-hidden bg-[var(--surface)]" aria-label="Kanvas Peta Puskesmas Kota Bogor">
    {{-- Kontainer Peta Leaflet Penuh --}}
    <div id="leaflet-map" class="absolute inset-0 z-10 h-full w-full"></div>

    {{-- Banner Mode Pilih Titik Manual di Peta --}}
    <div id="pick-point-banner" role="status" aria-live="polite" class="hidden fixed inset-x-3 top-[max(0.75rem,env(safe-area-inset-top))] z-30 md:inset-x-auto md:left-1/2 md:-translate-x-1/2">
        <div class="flex min-h-11 items-center justify-between gap-3 rounded-[20px] border border-[var(--accent-hover)] bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow)]">
            <span>Ketuk peta untuk menentukan titik acuan</span>
            <button
                type="button"
                id="btn-cancel-pick"
                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 py-1.5 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Batal
            </button>
        </div>
    </div>

    {{-- Toolbar Kanan Vertikal Ala OneMap Singapore --}}
    <div class="fixed right-3 top-[max(0.75rem,env(safe-area-inset-top))] sm:right-4 sm:top-4 z-20 flex flex-col items-end gap-2" role="toolbar" aria-label="Kontrol peta">
        {{-- Pemilih Basemap (OSM Standar vs Grey Lite) --}}
        <div class="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--base)] p-1 shadow-[var(--shadow)] sm:gap-1.5" role="group" aria-label="Pilihan basemap">
            <button
                type="button"
                id="btn-basemap-osm"
                aria-pressed="true"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-[var(--accent)] px-2.5 py-2 text-[11px] font-semibold text-[var(--base)] transition-colors duration-150 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 sm:px-3.5 sm:text-xs"
            >
                <x-lucide-layers class="size-4 shrink-0" aria-hidden="true" />
                <span>Peta Standar</span>
            </button>
            <button
                type="button"
                id="btn-basemap-grey"
                aria-pressed="false"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-[var(--base)] px-2.5 py-2 text-[11px] font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 sm:px-3.5 sm:text-xs"
            >
                <span>Mode Abu-abu</span>
            </button>
        </div>

        <button
            type="button"
            id="gis-locate-me"
            aria-label="Gunakan lokasi GPS saya"
            title="Lokasi GPS Saya"
            class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
        >
            <x-lucide-locate-fixed class="size-5" aria-hidden="true" />
        </button>

        <button
            type="button"
            id="gis-pick-point"
            aria-label="Pilih titik acuan di peta"
            aria-pressed="false"
            title="Pilih Titik di Peta"
            class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <x-lucide-map-pin class="size-5" aria-hidden="true" />
        </button>

        <button
            type="button"
            id="gis-reset-view"
            aria-label="Reset filter dan tampilan peta"
            title="Reset Filter & Peta"
            class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <x-lucide-rotate-ccw class="size-5" aria-hidden="true" />
        </button>

        <button
            type="button"
            id="gis-zoom-in"
            aria-label="Perbesar peta"
            title="Perbesar peta"
            class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <x-lucide-plus class="size-5" aria-hidden="true" />
        </button>

        <button
            type="button"
            id="gis-zoom-out"
            aria-label="Perkecil peta"
            title="Perkecil peta"
            class="inline-flex size-11 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] shadow-[var(--shadow)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
        >
            <x-lucide-minus class="size-5" aria-hidden="true" />
        </button>
    </div>

    {{-- Kartu Ringkas Puskesmas Terpilih (Melayang Tanpa Menutupi Kontrol) --}}
    <aside
        id="map-floating-card"
        aria-label="Ringkasan Puskesmas Terpilih"
        aria-live="polite"
        class="hidden fixed inset-x-3 bottom-[calc(6.25rem+env(safe-area-inset-bottom))] z-15 rounded-[20px] border border-[var(--border)] bg-[var(--base)] p-4 shadow-[var(--shadow)] md:inset-x-auto md:bottom-4 md:left-[432px] md:z-20 md:w-[348px] md:p-5"
    >
        <div class="flex items-start justify-between gap-2.5">
            <img
                id="float-card-image"
                src=""
                alt=""
                class="hidden size-14 shrink-0 rounded-xl border border-[var(--border)] bg-[var(--surface)] object-cover"
            >
            <div class="min-w-0 flex-1">
                <p id="float-card-badge" class="text-xs font-semibold text-[var(--warm)]"></p>
                <h2 id="float-card-name" class="mt-0.5 truncate text-base font-semibold text-[var(--text)]"></h2>
                <p id="float-card-sub" class="mt-0.5 truncate text-sm text-[var(--text-muted)] tabular-nums"></p>
            </div>
            <button
                type="button"
                id="btn-close-float-card"
                aria-label="Tutup ringkasan Puskesmas"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div id="float-card-meta" class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm"></div>

        <div class="mt-3.5 grid grid-cols-3 gap-2">
            <button
                type="button"
                id="float-card-detail-btn"
                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3 py-2 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Ringkas
            </button>
            <a
                id="float-card-profile-link"
                href="#"
                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3 py-2 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Profil
            </a>
            <button
                type="button"
                id="float-card-route-btn"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full bg-[var(--accent)] px-3 py-2 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-navigation class="size-4 shrink-0" aria-hidden="true" />
                <span>Rute</span>
            </button>
        </div>
    </aside>

    {{-- Panel Pratinjau Rute & HUD Navigasi Live GPS --}}
    @include('map.partials.navigation-hud')
</section>
