@php
    $coveragePct = (float) ($coverageScope['persentase_terlayani'] ?? $coverage['summary']['persentase_terlayani'] ?? 0);
    $initialBlankspotKm2 = (float) ($coverageScope['blankspot_km2'] ?? $coverage['summary']['blankspot_km2'] ?? 0);
    $isAdmin = (bool) auth()->user()?->isAdmin();
    $hasExplicitBuffer = request()->filled('buffer_km');
@endphp

<x-dashboard-shell
    title="Peta Spasial Internal - PuskesMap"
    greeting="Peta Spasial Internal"
    subtitle="Eksplorasi layer analitik Dinkes, area blankspot, spektrum PSW-Index & simulasi MAUT Evaluasi Pemda"
>
    <x-slot:headerActions>
        <a id="btn-link-analitik" href="{{ route('analitik.index', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $hasExplicitBuffer ? $bufferKm : null, 'tahun' => $tahun]) }}"
           class="inline-flex h-12 items-center gap-2 whitespace-nowrap rounded-full bg-white px-5 text-xs font-extrabold text-primary-dark shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition hover:bg-surface-mint">
            &larr; Dasbor Analitik
        </a>
        <a id="btn-export-csv" href="{{ route('analitik.export.csv', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $hasExplicitBuffer ? $bufferKm : null, 'tahun' => $tahun]) }}"
           title="Unduh CSV"
           class="inline-flex h-12 items-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-xs font-bold text-primary-dark shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition hover:bg-surface-mint">
            CSV
        </a>
        <a id="btn-export-pdf" href="{{ route('analitik.export.pdf', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $hasExplicitBuffer ? $bufferKm : null, 'tahun' => $tahun]) }}"
           title="Unduh PDF"
           class="inline-flex h-12 items-center gap-2 whitespace-nowrap rounded-full bg-gradient-to-r from-primary to-primary-dark px-5 text-xs font-extrabold text-white shadow-[0_10px_24px_rgba(0,121,121,0.2)] transition hover:opacity-95">
            Unduh PDF
        </a>
    </x-slot:headerActions>

    @if ($errors->any())
        <div role="alert" class="rounded-[20px] border-l-4 border-[#B42318] bg-white px-5 py-3.5 text-xs text-[#B42318] shadow-[0_6px_20px_rgba(0,121,121,0.06)]">
            <ul class="list-disc space-y-1 pl-4 font-semibold">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Baris 1: 4 Kartu Metrik Ringkas --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="flex items-center justify-between gap-3 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div>
                <p id="kpi-coverage-label" class="text-xs font-semibold text-muted">Terlayani ({{ $bufferKm }} km)</p>
                <p id="kpi-coverage-pct" class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $coveragePct }}%</p>
            </div>
            <div class="flex h-10 items-end gap-1.5" aria-hidden="true">
                <span class="w-1.5 h-5 rounded-full bg-surface-mint"></span>
                <span class="w-1.5 h-8 rounded-full bg-primary-dark"></span>
                <span class="w-1.5 h-6 rounded-full bg-primary/60"></span>
                <span class="w-1.5 h-10 rounded-full bg-primary"></span>
                <span class="w-1.5 h-4 rounded-full bg-primary-dark"></span>
            </div>
        </article>

        <article class="flex items-center gap-3.5 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface-mint text-primary-dark" aria-hidden="true">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14"/>
                </svg>
            </span>
            <div>
                <p class="text-xs font-semibold text-muted">Total Puskesmas</p>
                <p id="kpi-facility-count" class="mt-1 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $equity['city_totals']['puskesmas_count'] }} Unit</p>
            </div>
        </article>

        <article class="flex items-center gap-3.5 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-card-peach/65 text-accent-strong" aria-hidden="true">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M12 8v4l2.5 2.5"/>
                </svg>
            </span>
            <div>
                <p class="text-xs font-semibold text-muted">Area Blankspot</p>
                <p id="kpi-blankspot-km2" class="mt-1 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $initialBlankspotKm2 }} <span class="text-sm font-bold text-muted">km&sup2;</span></p>
            </div>
        </article>

        <article class="flex items-center justify-between gap-3 rounded-[22px] bg-gradient-to-br from-[#138282] via-primary to-primary-dark p-5 text-white shadow-[0_14px_30px_rgba(0,121,121,0.22)]">
            <div>
                <p class="text-xs font-semibold text-white/80">Rata-rata PSW</p>
                <p id="kpi-avg-psw" class="mt-1.5 text-2xl font-extrabold tracking-tight text-white tabular-nums">{{ number_format((float) $workload['summary']['average_score'], 2) }}</p>
            </div>
            <svg class="h-9 w-16 text-white/80 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 64 36" aria-hidden="true">
                <path stroke-linecap="round" d="M2 28 C12 8, 22 8, 30 22 C38 32, 48 10, 62 10"/>
            </svg>
        </article>
    </section>

    {{-- Baris 2: Area Kerja Peta (8 Kolom Peta + 4 Kolom Kontrol & Simulator MAUT Pemda) --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kanvas Peta Interaktif --}}
        <article class="lg:col-span-8 flex flex-col rounded-[24px] bg-white p-4 sm:p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div class="mb-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="basemap-osm"
                            class="min-h-11 rounded-xl bg-primary px-3.5 py-1.5 text-xs font-bold text-white transition cursor-pointer">
                        OSM Standar
                    </button>
                    <button type="button" id="basemap-grey"
                            class="min-h-11 rounded-xl bg-surface-mint px-3.5 py-1.5 text-xs font-bold text-primary-dark transition hover:bg-card-mint cursor-pointer">
                        Grey Lite
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select id="year-filter-select" aria-label="Tahun Kunjungan"
                            class="min-h-11 rounded-xl border border-[#7B8A97] bg-input px-3 py-1.5 text-xs font-semibold text-ink focus:bg-white focus:border-primary">
                        @foreach ($availableYears as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $tahun === (int) $yearOption)>Tahun {{ $yearOption }}</option>
                        @endforeach
                    </select>

                    <select id="district-focus-select" aria-label="Fokus Kecamatan"
                            class="min-h-11 rounded-xl border border-[#7B8A97] bg-input px-3 py-1.5 text-xs font-semibold text-ink focus:bg-white focus:border-primary">
                        <option value="">Seluruh Kota Bogor</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" @selected($selectedKecamatanId === $district->id)>
                                {{ $district->nama_kecamatan }}
                            </option>
                        @endforeach
                    </select>

                    <button type="button" id="btn-reset-internal-map"
                            class="min-h-11 rounded-xl bg-surface-mint px-3.5 py-1.5 text-xs font-bold text-primary-dark transition hover:bg-card-mint cursor-pointer">
                        Pusatkan Peta
                    </button>
                </div>
            </div>

            <div id="internal-map-wrap" class="relative h-[480px] lg:h-auto lg:min-h-[640px] lg:flex-1 w-full overflow-hidden rounded-[18px] border border-primary/15 bg-[#f4f7f6]">
                <div id="internal-leaflet-map" class="isolate z-0 absolute inset-0 h-full w-full" aria-label="Peta Spasial Internal Dinkes Kota Bogor"></div>

                {{-- Banner Mode Pilih Titik --}}
                <div id="pick-point-banner" class="hidden pointer-events-auto absolute top-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2.5 rounded-full bg-ink/95 px-4 py-1.5 text-[11px] font-bold text-white shadow-float backdrop-blur-md">
                    <span>Klik lokasi pada peta untuk simulasi MAUT</span>
                    <button type="button" id="btn-cancel-pick"
                            class="inline-flex min-h-11 items-center rounded-full bg-white/15 px-3 text-[11px] font-extrabold text-white hover:bg-white/25 cursor-pointer">
                        Batal
                    </button>
                </div>

                {{-- Legenda Ringkas Mengambang --}}
                <div id="map-legend-box" class="pointer-events-auto absolute bottom-3 left-3 z-20 max-w-[calc(100%-5.5rem)] rounded-2xl border border-primary/15 bg-white/95 px-3.5 py-2.5 text-[11px] shadow-float backdrop-blur-md">
                    <p id="legend-primary-title" class="font-extrabold text-ink">Legenda PSW-Index</p>
                    <div id="legend-primary-items" class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 font-semibold text-body">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#DC2626]"></span>Tinggi (&ge;0,70)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#16A34A]"></span>Ideal (0,40–0,69)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#2563EB]"></span>Rendah (&lt;0,40)</span>
                    </div>
                    <div id="legend-extra-items" class="hidden mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-primary/10 pt-1.5 font-semibold text-body"></div>
                </div>
            </div>
        </article>

        {{-- Kolom Kanan: Kontrol Layer & Simulator MAUT Pemda --}}
        <aside class="lg:col-span-4 flex flex-col gap-5">
            {{-- Card Kontrol Layer Spasial --}}
            <div class="rounded-[24px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                <div class="flex items-center justify-between gap-2 border-b border-primary/10 pb-3">
                    <h2 class="text-base font-extrabold text-ink">Layer Analitik Spasial</h2>
                    <span id="layer-loading-status" aria-live="polite" class="text-[11px] font-bold text-primary tabular-nums">Siap</span>
                </div>

                <div class="mt-4 space-y-2.5 text-xs font-bold text-ink">
                    <label class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-[#f7fbfa] px-3.5 py-2.5 transition hover:bg-surface-mint/60 cursor-pointer">
                        <span>Batas &amp; Ekuitas Kecamatan</span>
                        <input id="toggle-equity" type="checkbox" checked class="size-4 accent-primary cursor-pointer">
                    </label>

                    <label class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-[#f7fbfa] px-3.5 py-2.5 transition hover:bg-surface-mint/60 cursor-pointer">
                        <span>Spektrum Beban PSW-Index</span>
                        <input id="toggle-psw" type="checkbox" checked class="size-4 accent-primary cursor-pointer">
                    </label>

                    <div class="rounded-xl bg-[#f7fbfa] px-3.5 py-2.5 space-y-2">
                        <label class="flex min-h-11 items-center justify-between gap-2 cursor-pointer">
                            <span>Service Area &amp; Blankspot</span>
                            <input id="toggle-coverage" type="checkbox" class="size-4 accent-primary cursor-pointer">
                        </label>
                        <div class="flex items-center gap-2">
                            <select id="coverage-buffer-select" aria-label="Radius Buffer Service Area"
                                    class="min-h-11 w-full rounded-xl border border-[#7B8A97] bg-white px-2.5 py-1 text-xs font-semibold text-ink focus:border-primary">
                                <option value="1.5" @selected(abs($bufferKm - 1.5) < 0.01)>Buffer 1.5 km (Jalan Kaki)</option>
                                <option value="3.0" @selected(abs($bufferKm - 3.0) < 0.01)>Buffer 3.0 km (Kota)</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-[#f7fbfa] px-3.5 py-2.5 transition hover:bg-surface-mint/60 cursor-pointer">
                        <span>Zona Jangkauan Jalan (37 Poligon)</span>
                        <input id="toggle-road-access" type="checkbox" class="size-4 accent-primary cursor-pointer">
                    </label>

                    <label class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-[#f7fbfa] px-3.5 py-2.5 transition hover:bg-surface-mint/60 cursor-pointer">
                        <span>Jaringan Jalan Utama (941 Ruas)</span>
                        <input id="toggle-jalan-utama" type="checkbox" class="size-4 accent-primary cursor-pointer">
                    </label>
                </div>
            </div>

            {{-- Card Simulator MAUT Pemda & Detail Fasilitas --}}
            <div class="flex-1 flex flex-col justify-between rounded-[24px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                <div>
                    <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Simulasi MAUT Internal</h2>
                    <p class="mt-2.5 text-xs text-muted">
                        Klik titik di peta atau uji titik pusat kota untuk mengevaluasi peringkat Top-3 termasuk skenario khusus Pemda.
                    </p>

                    <div class="mt-3.5 grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="maut-scenario" class="block text-[11px] font-bold text-primary-dark">Skenario</label>
                            <select id="maut-scenario"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-[#7B8A97] bg-input px-2.5 py-1.5 text-xs font-semibold text-ink focus:bg-white focus:border-primary">
                                <option value="pemda" selected>Evaluasi Pemda</option>
                                <option value="darurat">Kedaruratan</option>
                                <option value="reguler">Layanan Reguler</option>
                            </select>
                        </div>
                        <div>
                            <label for="maut-radius" class="block text-[11px] font-bold text-primary-dark">Radius</label>
                            <select id="maut-radius"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-[#7B8A97] bg-input px-2.5 py-1.5 text-xs font-semibold text-ink focus:bg-white focus:border-primary">
                                <option value="3000" selected>3 km</option>
                                <option value="1000">1 km</option>
                                <option value="5000">5 km</option>
                                <option value="">Seluruh Kota</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 flex gap-2">
                        <button type="button" id="btn-pick-point"
                                class="min-h-11 flex-1 rounded-xl bg-surface-mint px-3 py-2 text-xs font-extrabold text-primary-dark transition hover:bg-card-mint cursor-pointer">
                            Pilih Titik di Peta
                        </button>
                        <button type="button" id="btn-run-center-maut"
                                class="min-h-11 flex-1 rounded-xl bg-gradient-to-r from-primary to-primary-dark px-3 py-2 text-xs font-extrabold text-white shadow-xs transition hover:opacity-95 cursor-pointer">
                            Uji Pusat Bogor
                        </button>
                    </div>

                    <div id="maut-results" aria-live="polite" class="mt-4 space-y-2.5 text-xs">
                        <p class="rounded-xl bg-[#f7fbfa] p-3 text-muted">Belum ada simulasi dijalankan. Klik pin Puskesmas atau jalankan simulasi MAUT.</p>
                    </div>
                </div>

                {{-- Panel Info Pin Terpilih --}}
                <div id="selected-facility-box" class="mt-4 hidden rounded-2xl border border-primary/15 bg-surface-mint/50 p-4 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-primary-dark" id="sel-code"></p>
                            <h3 class="mt-0.5 text-sm font-extrabold text-ink" id="sel-name"></h3>
                        </div>
                        <button type="button" id="btn-close-facility-box"
                                title="Tutup detail fasilitas"
                                aria-label="Tutup detail fasilitas"
                                class="flex size-11 -mr-1.5 -mt-1.5 shrink-0 items-center justify-center rounded-full bg-white text-muted transition hover:text-ink cursor-pointer">
                            &times;
                        </button>
                    </div>
                    <p class="mt-0.5 text-muted" id="sel-meta"></p>
                    <div class="mt-2.5 grid grid-cols-3 gap-2 border-t border-primary/15 pt-2.5 tabular-nums">
                        <div>
                            <span class="block text-[10px] text-muted">Skor PSW</span>
                            <span class="font-extrabold text-primary-dark" id="sel-psw"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] text-muted">Nakes</span>
                            <span class="font-extrabold text-ink" id="sel-nakes"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] text-muted">Pasien/Bln</span>
                            <span class="font-extrabold text-ink" id="sel-visits"></span>
                        </div>
                    </div>
                    @if ($isAdmin)
                        <a id="sel-admin-link" href="#"
                           class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-3 py-1.5 text-[11px] font-extrabold text-white transition hover:bg-primary-dark">
                            Edit Operasional &amp; Nakes
                        </a>
                    @endif
                </div>
            </div>
        </aside>
    </section>

    @php
        $mapConfig = [
            'activeYear' => (int) $tahun,
            'hasExplicitBuffer' => $hasExplicitBuffer,
            'bufferKm' => (float) $bufferKm,
            'selectedDistrictId' => $selectedKecamatanId,
            'isAdminUser' => $isAdmin,
            'bogorCenter' => $bogorCenter,
            'coverage' => $coverage,
            'equity' => $equity,
            'workload' => $workload,
            'urls' => [
                'analytics' => route('analitik.index'),
                'csv' => route('analitik.export.csv'),
                'pdf' => route('analitik.export.pdf'),
                'puskesmas' => route('api.v1.puskesmas.index'),
                'rekomendasi' => route('api.v1.rekomendasi'),
                'coverage' => route('api.v1.analisis.coverage'),
                'equity' => route('api.v1.analisis.equity'),
                'workload' => route('api.v1.analisis.workload'),
                'roadAccess' => route('api.v1.analisis.road-access'),
                'jalanUtama' => asset('geojson/jalan_utama.geojson'),
                'operasionalTemplate' => route('admin.operasional.edit', ['puskesmas' => '__ID__']),
                'detailTemplate' => route('puskesmas.show', ['kode_puskesmas' => '__KODE__']),
            ],
        ];
    @endphp
    <script id="analytics-map-config" type="application/json">@json($mapConfig)</script>
</x-dashboard-shell>
