<x-ui.drawer id="map-drawer" label="Panel navigasi, filter, dan rekomendasi Puskesmas" :initially-open="true">
    <x-slot:header>
        <div class="flex items-center gap-3">
            <a
                href="{{ route('home') }}"
                aria-label="Kembali ke Beranda"
                title="Kembali ke Beranda"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--surface)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-arrow-left class="size-5" aria-hidden="true" />
            </a>
            <div class="flex min-w-0 items-center gap-2.5">
                <img
                    src="{{ asset('images/logo-sm.png') }}"
                    alt="Logo PuskesMap"
                    class="size-8 shrink-0 object-contain"
                >
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold leading-tight text-[var(--text)]">
                        Peta Interaktif Puskesmas
                    </h1>
                    <p class="mt-0.5 text-sm text-[var(--text-muted)]">
                        <span id="puskesmas-counter" aria-live="polite" class="font-semibold text-[var(--text)] tabular-nums">{{ count($puskesmas) }}</span>
                        Puskesmas · Kota Bogor
                    </p>
                </div>
            </div>
        </div>
    </x-slot:header>

    <div class="flex flex-1 flex-col gap-4">
        {{-- Pemilih Mode Kerja: Daftar Faskes vs Mesin Rekomendasi MAUT --}}
        <div class="grid grid-cols-2 gap-2" role="group" aria-label="Mode panel peta">
            <button
                type="button"
                id="subtab-btn-faskes"
                aria-pressed="true"
                aria-controls="subtab-content-faskes"
                class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Daftar Faskes
            </button>
            <button
                type="button"
                id="subtab-btn-maut"
                aria-pressed="false"
                aria-controls="subtab-content-maut"
                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Rekomendasi
            </button>
        </div>

        {{-- Region Titik Acuan & Radius Geodetik (Berlaku untuk Daftar Faskes & Rekomendasi MAUT) --}}
        <section aria-label="Titik acuan dan radius pencarian" class="space-y-3 rounded-[20px] bg-[var(--surface)] p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-[var(--text)]">Titik Acuan</h2>
                        <span id="ref-precision-accuracy" class="hidden rounded-full bg-[var(--success-tint)] px-2.5 py-0.5 text-xs font-medium text-[var(--success)] tabular-nums"></span>
                    </div>
                    <p id="ref-precision-status" class="mt-0.5 truncate text-sm font-medium text-[var(--text)]">Pusat Kota Bogor</p>
                    <p id="ref-precision-coords" class="text-xs text-[var(--text-muted)] tabular-nums">{{ number_format((float) ($bogorCenter['lat'] ?? -6.597147), 5) }}, {{ number_format((float) ($bogorCenter['lng'] ?? 106.806039), 5) }}</p>
                </div>
                <button
                    type="button"
                    data-reset-filters
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full px-3 text-sm font-medium text-[var(--accent)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    Reset Filter
                </button>
            </div>

            <p id="ref-precision-feedback" role="status" aria-live="polite" class="hidden text-xs font-medium"></p>

            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    id="btn-geo-radius"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3.5 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:border-[var(--border)] disabled:cursor-not-allowed"
                >
                    <x-lucide-locate-fixed id="btn-geo-icon" class="size-4 shrink-0" aria-hidden="true" />
                    <span id="btn-geo-label">GPS Saya</span>
                </button>
                <button
                    type="button"
                    id="btn-pick-point"
                    aria-pressed="false"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3.5 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <x-lucide-map-pin class="size-4 shrink-0" aria-hidden="true" />
                    <span id="pick-point-label">Pilih di Peta</span>
                </button>
            </div>

            <div>
                <label for="select-radius" class="mb-2 block text-sm font-medium text-[var(--text)]">
                    Radius Jangkauan
                </label>
                <div class="relative">
                    <select
                        id="select-radius"
                        class="min-h-11 w-full appearance-none rounded-xl border border-[var(--border-control)] bg-[var(--base)] py-2 pl-4 pr-10 text-base text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 cursor-pointer"
                    >
                        <option value="1000">1,0 km</option>
                        <option value="3000" selected>3,0 km</option>
                        <option value="5000">5,0 km</option>
                        <option value="all">Semua Wilayah</option>
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[var(--text-muted)]" aria-hidden="true">
                        <x-lucide-chevron-down class="size-4" />
                    </span>
                </div>
            </div>
        </section>

        {{-- Mode A: Eksplorasi & Daftar Puskesmas --}}
        <section id="subtab-content-faskes" aria-label="Filter dan daftar Puskesmas" class="flex flex-1 flex-col gap-4">
            <div>
                <label for="sidebar-search" class="mb-2 block text-sm font-medium text-[var(--text)]">
                    Cari Puskesmas atau Alamat
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-[var(--text-muted)]" aria-hidden="true">
                        <x-lucide-search class="size-4" />
                    </span>
                    <input
                        type="text"
                        id="sidebar-search"
                        placeholder="Contoh: Tanah Sareal, Merdeka..."
                        class="min-h-11 w-full rounded-full border border-[var(--border-control)] bg-[var(--base)] pl-11 pr-12 py-2.5 text-base text-[var(--text)] placeholder:text-[var(--text-muted)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                    <button
                        type="button"
                        id="btn-clear-search"
                        aria-label="Hapus kata kunci pencarian"
                        class="hidden absolute inset-y-0 right-1 inline-flex min-h-11 min-w-11 items-center justify-center rounded-full text-[var(--text-muted)] hover:text-[var(--text)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        <x-lucide-x class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <div>
                    <label for="select-district" class="mb-2 block text-sm font-medium text-[var(--text)]">
                        Kecamatan
                    </label>
                    <div class="relative">
                        <select
                            id="select-district"
                            class="min-h-11 w-full appearance-none rounded-xl border border-[var(--border-control)] bg-[var(--base)] py-2 pl-4 pr-10 text-base text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 cursor-pointer"
                        >
                            @foreach ($districts as $d)
                                <option value="{{ $d }}">{{ $d === 'Semua' ? 'Semua Kecamatan' : 'Kec. ' . $d }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[var(--text-muted)]" aria-hidden="true">
                            <x-lucide-chevron-down class="size-4" />
                        </span>
                    </div>
                </div>

                <div>
                    <label for="select-sort" class="mb-2 block text-sm font-medium text-[var(--text)]">
                        Urutkan
                    </label>
                    <div class="relative">
                        <select
                            id="select-sort"
                            class="min-h-11 w-full appearance-none rounded-xl border border-[var(--border-control)] bg-[var(--base)] py-2 pl-4 pr-10 text-base text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 cursor-pointer"
                        >
                            <option value="distance">Terdekat</option>
                            <option value="nakes">Kelengkapan Nakes</option>
                            <option value="igd">IGD 24 Jam</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[var(--text-muted)]" aria-hidden="true">
                            <x-lucide-chevron-down class="size-4" />
                        </span>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-medium text-[var(--text)]">Filter Layanan</span>
                    <span id="filter-active-badge" class="text-xs font-medium text-[var(--text-muted)]">Semua tampil</span>
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter Kriteria Layanan Puskesmas">
                    <button
                        type="button"
                        data-filter-chip="all"
                        aria-pressed="true"
                        class="filter-chip inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--accent)] bg-[var(--accent)] px-4 text-sm font-medium text-[var(--base)] transition-colors duration-150 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        data-filter-chip="buka_sekarang"
                        aria-pressed="false"
                        class="filter-chip inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        Buka Sekarang
                    </button>
                    <button
                        type="button"
                        data-filter-chip="igd"
                        aria-pressed="false"
                        class="filter-chip inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        IGD 24 Jam ({{ $citySummary['total_igd'] ?? 0 }})
                    </button>
                    <button
                        type="button"
                        data-filter-chip="nakes"
                        aria-pressed="false"
                        class="filter-chip inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        9 Nakes 100%
                    </button>
                </div>
            </div>

            <div id="puskesmas-list" class="space-y-3">
                @foreach ($puskesmas as $item)
                    <article
                        data-faskes-card
                        data-id="{{ $item['id'] }}"
                        data-name="{{ $item['name'] }}"
                        data-district="{{ $item['district'] }}"
                        data-address="{{ $item['address'] }}"
                        data-lat="{{ $item['lat'] }}"
                        data-lng="{{ $item['lng'] }}"
                        data-igd="{{ $item['igd'] ? '1' : '0' }}"
                        data-nakes="{{ $item['nakes_score'] }}"
                        data-distance="{{ $item['distance'] }}"
                        class="rounded-[20px] border border-[var(--border)] bg-[var(--base)] p-4 shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--accent)] cursor-pointer"
                    >
                        <div class="flex items-start gap-3">
                            @if (! empty($item['image_url']))
                                <img
                                    src="{{ $item['image_url'] }}"
                                    alt="Foto {{ $item['name'] }}"
                                    loading="lazy"
                                    class="size-16 shrink-0 rounded-xl border border-[var(--border)] bg-[var(--surface)] object-cover"
                                >
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-base font-semibold leading-snug text-[var(--text)]">
                                        {{ $item['name'] }}
                                    </h3>
                                    @if ($item['igd'])
                                        <x-ui.badge variant="error" :pill="true" class="shrink-0">
                                            IGD 24 Jam
                                        </x-ui.badge>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm text-[var(--text-muted)]">
                                    Kec. {{ $item['district'] }} · {{ $item['address'] }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            <span
                                data-card-open-status
                                class="font-medium {{ $item['is_open'] ? 'text-[var(--success)]' : 'text-[var(--text-muted)]' }}"
                            >
                                {{ $item['is_open'] ? 'Buka' : 'Tutup' }}
                            </span>
                            <span class="text-[var(--text-muted)]">{{ $item['hours'] }}</span>
                            <span data-card-distance class="font-semibold text-[var(--text)] tabular-nums">{{ $item['distance'] }}</span>
                            <span class="text-[var(--text-muted)] tabular-nums">Nakes {{ number_format((float) $item['nakes_score'], 0) }}%</span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-focus-btn
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 py-2 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Sorot di Peta
                            </button>
                            <button
                                type="button"
                                data-detail-modal-btn="{{ $item['id'] }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 py-2 text-sm font-medium text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Ringkas
                            </button>
                            <a
                                href="{{ $item['detail_url'] }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full px-4 py-2 text-sm font-medium text-[var(--accent)] hover:bg-[var(--accent-tint)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Profil
                            </a>
                        </div>
                    </article>
                @endforeach

                <div id="sidebar-empty" class="hidden space-y-3 py-8 text-center">
                    <x-lucide-map-pin-off class="mx-auto size-8 text-[var(--text-muted)]" aria-hidden="true" />
                    <h3 class="text-base font-semibold text-[var(--text)]">Tidak ada Puskesmas yang cocok</h3>
                    <p id="sidebar-empty-hint" class="text-sm text-[var(--text-muted)]">
                        Ubah kata kunci, filter layanan, atau perluas radius pencarian.
                    </p>
                    <button
                        type="button"
                        data-reset-filters
                        class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-5 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                    >
                        Reset Filter
                    </button>
                </div>
            </div>
        </section>

        {{-- Mode B: Mesin Rekomendasi Multikriteria MAUT --}}
        <section id="subtab-content-maut" aria-label="Rekomendasi Puskesmas MAUT" class="hidden flex-1 flex-col gap-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-[var(--text)]">Rekomendasi Puskesmas</h2>
                    <p class="text-sm text-[var(--text-muted)]">Terbaik dari titik acuan berdasarkan jarak, layanan &amp; kesiapan</p>
                </div>
                <button
                    type="button"
                    id="btn-back-to-faskes"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full px-3 text-sm font-medium text-[var(--accent)] hover:bg-[var(--accent-tint)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    Lihat Daftar
                </button>
            </div>

            <fieldset class="space-y-2">
                <legend class="mb-2 text-sm font-medium text-[var(--text)]">Prioritas Pencarian</legend>

                <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-[var(--border)] bg-[var(--base)] p-3.5 shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--accent)]">
                    <input type="radio" name="maut-scenario" value="darurat" checked class="mt-1 size-4 accent-[var(--accent)]">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-[var(--text)]">Kedaruratan</span>
                        <span class="block text-xs text-[var(--text-muted)]">Jarak 40% · IGD 30% · Jam 15% · Nakes 15%</span>
                    </span>
                </label>

                <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-[var(--border)] bg-[var(--base)] p-3.5 shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--accent)]">
                    <input type="radio" name="maut-scenario" value="reguler" class="mt-1 size-4 accent-[var(--accent)]">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-[var(--text)]">Layanan Reguler</span>
                        <span class="block text-xs text-[var(--text-muted)]">Jam 30% · Jarak 20% · Nakes 20% · Antrean 20% · IGD 10%</span>
                    </span>
                </label>

                @if ($canUsePemda)
                    <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-[var(--border)] bg-[var(--base)] p-3.5 shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--accent)]">
                        <input type="radio" name="maut-scenario" value="pemda" class="mt-1 size-4 accent-[var(--accent)]">
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-[var(--text)]">Evaluasi Pemda</span>
                            <span class="block text-xs text-[var(--text-muted)]">Nakes 30% · Jarak 20% · Antrean 20% · IGD 15% · Jam 15%</span>
                        </span>
                    </label>
                @endif
            </fieldset>

            <button
                type="button"
                id="btn-run-maut"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-[var(--accent)] px-5 py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
            >
                <span id="btn-run-maut-label">Cari Terbaik</span>
                <x-lucide-arrow-right class="size-4 shrink-0" aria-hidden="true" />
            </button>

            <div id="maut-results" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-[var(--text)]">Top 3 Rekomendasi</h3>
                    <span id="maut-evaluated-badge" class="text-xs font-medium text-[var(--text-muted)] tabular-nums"></span>
                </div>
                <div id="maut-cards-container" class="space-y-3" aria-live="polite"></div>
            </div>
        </section>
    </div>
</x-ui.drawer>
