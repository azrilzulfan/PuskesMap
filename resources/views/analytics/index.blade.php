@php
    $coverageByDistrict = collect($coverage['per_kecamatan'] ?? [])->keyBy('kecamatan_id');
    $coveragePct = (float) ($coverageScope['persentase_terlayani'] ?? $coverage['summary']['persentase_terlayani'] ?? 0);
    $hasActiveFilters = $selectedKecamatanId !== null || abs($bufferKm - 1.5) >= 0.01 || (int) $tahun !== 2025;
    $isAdminUser = (bool) auth()->user()?->isAdmin();
@endphp

<x-dashboard-shell
    title="Dasbor Analitik Spasial Dinas Kesehatan - PuskesMap"
    :greeting="'Halo, '.(auth()->user()?->name ?? 'Dinas Kesehatan').'!'"
    subtitle="Dasbor Analitik Spasial Dinas Kesehatan — Jangkauan Layanan, Pemerataan & Beban Kerja Kota Bogor"
    :search-action="route('analitik.index')"
    search-name="tahun"
    :search-value="(string) $tahun"
    search-placeholder="Tahun kunjungan (mis. 2025)..."
    search-type="number"
    :search-params="['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $bufferKm]"
>
    <x-slot:headerActions>
        <a href="{{ route('analitik.export.csv', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $bufferKm, 'tahun' => $tahun]) }}"
           title="Unduh Laporan CSV"
           aria-label="Unduh CSV"
           class="inline-flex h-12 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-xs font-bold text-primary-dark shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition hover:bg-surface-mint">
            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
            </svg>
            <span>Unduh CSV</span>
        </a>
        <a href="{{ route('analitik.export.pdf', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $bufferKm, 'tahun' => $tahun]) }}"
           title="Unduh Laporan PDF"
           aria-label="Unduh PDF"
           class="inline-flex h-12 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white px-4 text-xs font-bold text-accent-strong shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition hover:bg-card-peach/40">
            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
            </svg>
            <span>Unduh PDF</span>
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
        {{-- Cakupan Buffer --}}
        <article class="flex items-center justify-between gap-3 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div>
                <p class="text-xs font-semibold text-muted">Terlayani ({{ $bufferKm }} km)</p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $coveragePct }}%</p>
            </div>
            <div class="flex h-10 items-end gap-1.5" aria-hidden="true">
                <span class="w-1.5 h-5 rounded-full bg-surface-mint"></span>
                <span class="w-1.5 h-8 rounded-full bg-primary-dark"></span>
                <span class="w-1.5 h-6 rounded-full bg-primary/60"></span>
                <span class="w-1.5 h-10 rounded-full bg-primary"></span>
                <span class="w-1.5 h-4 rounded-full bg-primary-dark"></span>
            </div>
        </article>

        {{-- Total Puskesmas --}}
        <article class="flex items-center justify-between gap-3 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div class="flex items-center gap-3.5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-surface-mint text-primary-dark" aria-hidden="true">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-semibold text-muted">Total Puskesmas</p>
                    <p class="mt-1 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $equity['city_totals']['puskesmas_count'] }}</p>
                </div>
            </div>
            <svg class="h-8 w-14 text-primary/45 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 56 32" aria-hidden="true">
                <path stroke-linecap="round" d="M2 28 C14 28, 18 16, 28 16 C38 16, 42 4, 54 4"/>
            </svg>
        </article>

        {{-- Area Belum Terjangkau --}}
        <article class="flex items-center gap-3.5 rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-card-peach/65 text-accent-strong" aria-hidden="true">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M12 8v4l2.5 2.5"/>
                </svg>
            </span>
            <div>
                <p class="text-xs font-semibold text-muted">Belum Terjangkau</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $coverageScope['blankspot_km2'] ?? $coverage['summary']['blankspot_km2'] }} <span class="text-sm font-bold text-muted">km&sup2;</span></p>
            </div>
        </article>

        {{-- Rata-rata Beban Kerja --}}
        <article class="flex items-center justify-between gap-3 rounded-[22px] bg-gradient-to-br from-[#138282] via-primary to-primary-dark p-5 text-white shadow-[0_14px_30px_rgba(0,121,121,0.22)]">
            <div>
                <p class="text-xs font-semibold text-white/80">Rata-rata Beban Kerja</p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-white tabular-nums">{{ number_format((float) $workload['summary']['average_score'], 2) }}</p>
            </div>
            <svg class="h-9 w-20 text-white/80 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 80 36" aria-hidden="true">
                <path stroke-linecap="round" d="M2 28 C12 6, 22 6, 30 20 C38 34, 48 10, 62 12 C70 13, 74 20, 78 24"/>
            </svg>
        </article>
    </section>

    {{-- Baris 2: Grid Bento Asimetris 6 + 3 + 3 --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kartu Kiri (6 kolom): Pemerataan & Jangkauan --}}
        <article class="lg:col-span-6 flex flex-col justify-between rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-extrabold text-ink">Pemerataan &amp; Jangkauan</h2>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-primary">
                            <span class="size-2 rounded-full bg-primary" aria-hidden="true"></span>
                            Rasio 1:30.000
                        </span>
                    </div>
                    <span class="text-xs font-semibold text-muted">Jangkauan {{ $bufferKm }} km &middot; {{ $tahun }}</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="rounded-2xl bg-[#f7fbfa] p-4 shadow-[0_4px_14px_rgba(0,121,121,0.05)]">
                        <p class="text-[11px] font-semibold text-muted">Wilayah Terlayani</p>
                        <div class="mt-1.5 flex items-baseline gap-2">
                            <span class="text-xl font-extrabold text-ink tabular-nums">{{ $coverageScope['luas_terlayani_km2'] ?? $coverage['summary']['luas_terlayani_km2'] }} km&sup2;</span>
                            <span class="text-[11px] font-bold text-primary">{{ $coveragePct }}%</span>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-[#f7fbfa] p-4 shadow-[0_4px_14px_rgba(0,121,121,0.05)]">
                        <p class="text-[11px] font-semibold text-muted">{{ ($coverageScope['is_filtered'] ?? false) ? 'Kebutuhan Ideal Kec.' : 'Kebutuhan Ideal Kota' }}</p>
                        <div class="mt-1.5 flex items-baseline gap-2">
                            <span class="text-xl font-extrabold text-ink tabular-nums">{{ $equity['city_totals']['target_count'] }} Unit</span>
                            <span class="text-[11px] font-bold text-accent-strong">Kurang {{ $equity['city_totals']['deficit'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5 h-44 w-full">
                <canvas id="equityAreaChart" aria-label="Grafik perbandingan puskesmas eksisting dan target ideal per kecamatan"></canvas>
            </div>
        </article>

        {{-- Kartu Tengah (3 kolom): Gauge Cakupan --}}
        <article class="lg:col-span-3 flex flex-col justify-between rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div>
                <h2 class="text-base font-extrabold text-ink">Cakupan {{ $coverageScope['scope_label'] ?? 'Kota' }}</h2>
                <p class="mt-0.5 text-xs font-medium text-muted">Total Penduduk Terdata</p>
                <p class="mt-2 text-2xl font-extrabold tracking-tight text-primary-dark tabular-nums">
                    {{ number_format($equity['city_totals']['population'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs font-medium text-muted">
                    {{ $coverageScope['luas_wilayah_km2'] ?? $coverage['summary']['luas_kota_km2'] }} km&sup2; luas administratif {{ $coverageScope['scope_label'] ?? 'Kota Bogor' }}
                </p>
            </div>

            <div class="relative mt-4 flex flex-col items-center">
                <div class="h-32 w-full max-w-[200px]">
                    <canvas id="coverageGaugeChart" aria-label="Gauge persentase cakupan layanan"></canvas>
                </div>
                <p class="-mt-10 text-2xl font-extrabold text-ink tabular-nums">{{ round($coveragePct) }}%</p>
                <p class="mt-1 text-[11px] font-semibold text-muted">Terjangkau {{ $bufferKm }} km</p>
            </div>
        </article>

        {{-- Kartu Kanan (3 kolom): Profil & Ringkasan Spektrum PSW --}}
        <article class="lg:col-span-3 flex flex-col items-center justify-between rounded-[24px] bg-white p-6 text-center shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div class="flex flex-col items-center pt-1">
                <div class="flex size-16 items-center justify-center rounded-full bg-surface-mint p-3 ring-4 ring-surface-mint/60">
                    <img src="{{ asset('images/logo-sm.png') }}" alt="PuskesMap" class="h-9 w-auto object-contain">
                </div>
                <h2 class="mt-3.5 text-base font-extrabold text-ink">{{ auth()->user()?->name }}</h2>
                <p class="mt-0.5 text-xs font-medium text-muted">{{ auth()->user()?->role->label() }}</p>
            </div>

            <div class="mt-5 grid w-full grid-cols-3 gap-2 border-t border-primary/10 pt-4">
                <div>
                    <p class="text-[11px] font-medium text-muted">Tinggi</p>
                    <p class="mt-0.5 text-xl font-extrabold text-accent-strong tabular-nums">{{ $workload['summary']['counts']['Tinggi'] ?? 0 }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-muted">Ideal</p>
                    <p class="mt-0.5 text-xl font-extrabold text-primary-dark tabular-nums">{{ $workload['summary']['counts']['Ideal'] ?? 0 }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-muted">Rendah</p>
                    <p class="mt-0.5 text-xl font-extrabold text-ink tabular-nums">{{ $workload['summary']['counts']['Rendah'] ?? 0 }}</p>
                </div>
            </div>
        </article>
    </section>

    {{-- Baris 3: Grid Bento Bawah 6 + 3 + 3 --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kartu Kiri (6 kolom): Filter & Ringkasan Dataset --}}
        <article class="lg:col-span-6 grid grid-cols-1 items-center gap-6 rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)] sm:grid-cols-12">
            <form method="GET" action="{{ route('analitik.index') }}" class="sm:col-span-7 space-y-3">
                <h2 class="text-base font-extrabold leading-snug text-ink">Filter Analisis &amp; Laporan</h2>
                <p class="text-xs leading-relaxed text-muted">
                    Pilih kecamatan, jarak jangkauan, atau tahun kunjungan untuk memfokuskan hasil analisis wilayah.
                </p>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label for="kecamatan_id" class="block text-[11px] font-bold text-primary-dark">Kecamatan</label>
                        <div class="relative mt-1">
                            <select id="kecamatan_id" name="kecamatan_id"
                                    class="min-h-11 w-full appearance-none rounded-xl border border-[#7B8A97] bg-input py-1.5 pl-3 pr-9 text-xs font-medium text-ink focus:bg-white focus:border-primary cursor-pointer">
                                <option value="">Seluruh Kota Bogor</option>
                                @foreach ($districts as $district)
                                    <option value="{{ $district->id }}" @selected($selectedKecamatanId === $district->id)>
                                        {{ $district->nama_kecamatan }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-muted" aria-hidden="true">
                                <x-lucide-chevron-down class="size-4" />
                            </span>
                        </div>
                    </div>
                    <div>
                        <label for="buffer_km" class="block text-[11px] font-bold text-primary-dark">Jarak Jangkauan</label>
                        <div class="relative mt-1">
                            <select id="buffer_km" name="buffer_km"
                                    class="min-h-11 w-full appearance-none rounded-xl border border-[#7B8A97] bg-input py-1.5 pl-3 pr-9 text-xs font-medium text-ink focus:bg-white focus:border-primary cursor-pointer">
                                <option value="1.5" @selected(abs($bufferKm - 1.5) < 0.01)>1,5 km (Dekat)</option>
                                <option value="3.0" @selected(abs($bufferKm - 3.0) < 0.01)>3,0 km (Kota)</option>
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-muted" aria-hidden="true">
                                <x-lucide-chevron-down class="size-4" />
                            </span>
                        </div>
                    </div>
                    <div>
                        <label for="tahun" class="block text-[11px] font-bold text-primary-dark">Tahun</label>
                        <div class="relative mt-1">
                            <select id="tahun" name="tahun"
                                    class="min-h-11 w-full appearance-none rounded-xl border border-[#7B8A97] bg-input py-1.5 pl-3 pr-9 text-xs font-medium text-ink focus:bg-white focus:border-primary cursor-pointer">
                                @foreach ($availableYears as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) $tahun === (int) $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-muted" aria-hidden="true">
                                <x-lucide-chevron-down class="size-4" />
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-gradient-to-r from-primary to-primary-dark px-5 py-2 text-xs font-extrabold text-white shadow-xs transition hover:opacity-95 cursor-pointer">
                        Terapkan Filter
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('analitik.index') }}"
                           class="inline-flex min-h-11 items-center justify-center rounded-xl border border-primary/20 bg-white px-4 py-2 text-xs font-bold text-ink transition hover:bg-surface-mint">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Ilustrasi Tumpukan Kartu Wilayah --}}
            <div class="sm:col-span-5 relative flex h-44 items-center justify-center overflow-hidden rounded-2xl bg-surface-mint/60 p-4" aria-hidden="true">
                <div class="relative w-full max-w-[180px] h-28">
                    <div class="absolute inset-0 -rotate-12 translate-y-2 rounded-2xl bg-surface-sky p-3 shadow-sm">
                        <p class="text-[10px] font-bold text-primary-dark">Jaringan Jalan</p>
                    </div>
                    <div class="absolute inset-0 -rotate-6 translate-y-1 rounded-2xl bg-primary p-3.5 text-white shadow-md">
                        <p class="text-[10px] font-semibold text-white/80">Kota Bogor</p>
                        <p class="mt-2 text-sm font-extrabold">{{ count($equity['districts'] ?? []) }} Kecamatan</p>
                    </div>
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-ink to-primary-dark p-4 text-white shadow-lg flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-card-peach uppercase tracking-wider">PuskesMap</span>
                            <span class="size-2.5 rounded-full bg-accent"></span>
                        </div>
                        <div>
                            <p class="text-lg font-extrabold tabular-nums">{{ $equity['city_totals']['puskesmas_count'] }} Puskesmas</p>
                            <p class="text-[10px] text-white/75">Dataset Resmi {{ $tahun }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </article>

        {{-- Kartu Tengah (3 kolom): Zona Akses Jalan --}}
        <article class="lg:col-span-3 flex flex-col justify-between rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <h2 class="text-base font-extrabold text-ink">Zona Akses Jalan</h2>

            <ul class="mt-4 space-y-3">
                @forelse (array_slice($roadAccess['summary'], 0, 4) as $zone)
                    <li class="flex items-center justify-between gap-2 border-l-[3px] {{ $loop->even ? 'border-accent' : 'border-primary' }} pl-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-extrabold text-ink">{{ $zone['kategori_jangkauan'] }}</p>
                            <p class="text-[11px] font-medium text-muted tabular-nums">{{ $zone['total_zones'] }} poligon zona</p>
                        </div>
                        <span class="shrink-0 text-xs font-extrabold text-primary-dark tabular-nums">
                            {{ $zone['total_area_km2'] }} km&sup2;
                        </span>
                    </li>
                @empty
                    <li class="text-xs text-muted">Belum ada data zona aksesibilitas jalan.</li>
                @endforelse
            </ul>
        </article>

        {{-- Kartu Kanan (3 kolom): Tautan ke Peta Spasial Internal --}}
        <article class="lg:col-span-3 flex flex-col items-center justify-between rounded-[24px] bg-white p-6 text-center shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <span class="mt-1 flex size-14 items-center justify-center rounded-full bg-surface-mint text-primary-dark" aria-hidden="true">
                <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.6-6-10.5a6 6 0 1112 0C18 15.4 12 21 12 21z"/>
                    <circle cx="12" cy="10.5" r="2.2" fill="currentColor" stroke="none"/>
                </svg>
            </span>

            <div class="mt-3">
                <h2 class="text-base font-extrabold text-ink">Peta Spasial Internal</h2>
                <p class="mt-1 text-xs font-medium text-muted">Lihat sebaran wilayah belum terjangkau, beban kerja &amp; rekomendasi prioritas</p>
            </div>

            <a href="{{ route('analitik.peta', ['kecamatan_id' => $selectedKecamatanId, 'buffer_km' => $bufferKm, 'tahun' => $tahun]) }}"
               class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-gradient-to-r from-primary to-primary-dark px-5 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:opacity-95">
                Buka Peta Internal
            </a>
        </article>
    </section>

    {{-- Baris 4: Tabel Pemerataan & Jangkauan Per Kecamatan --}}
    <section class="overflow-hidden rounded-[24px] bg-white shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-primary/10 px-6 py-4">
            <div>
                <h2 class="text-base font-extrabold text-ink">Pemerataan &amp; Jangkauan Per Kecamatan</h2>
                <p class="text-xs text-muted">Standar kecukupan 1:30.000 penduduk, luas terjangkau jarak {{ $bufferKm }} km, dan rata-rata beban kerja. Klik nama kecamatan untuk fokus wilayah.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-primary/10 text-left text-xs">
                <thead class="bg-surface-mint/70 text-[11px] font-extrabold uppercase tracking-wider text-primary-dark">
                    <tr>
                        <th class="px-6 py-3.5">Kecamatan</th>
                        <th class="px-4 py-3.5 text-right">Penduduk</th>
                        <th class="px-4 py-3.5 text-right">Tersedia</th>
                        <th class="px-4 py-3.5 text-right">Target Ideal</th>
                        <th class="px-4 py-3.5">Status Rasio</th>
                        <th class="px-4 py-3.5 text-right">Terlayani</th>
                        <th class="px-4 py-3.5 text-right">Belum Terjangkau</th>
                        <th class="px-4 py-3.5 text-right">Beban Kerja</th>
                        <th class="px-6 py-3.5">Kategori Beban</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($equity['districts'] as $district)
                        @php
                            $distCov = $coverageByDistrict->get($district['id']);
                            $isSelectedDistrict = $selectedKecamatanId === $district['id'];
                            $spec = $district['psw_spectrum'];
                            $specTone = match ($spec) {
                                'Tinggi' => 'text-accent-strong font-extrabold',
                                'Ideal' => 'text-primary-dark font-bold',
                                default => 'text-muted font-semibold',
                            };
                        @endphp
                        <tr class="transition-colors {{ $isSelectedDistrict ? 'bg-surface-mint/60' : 'hover:bg-surface-mint/35' }}">
                            <td class="px-6 py-3.5 font-extrabold text-ink">
                                <a href="{{ route('analitik.index', ['kecamatan_id' => $isSelectedDistrict ? null : $district['id'], 'buffer_km' => $bufferKm, 'tahun' => $tahun]) }}"
                                   title="{{ $isSelectedDistrict ? 'Tampilkan seluruh Kota Bogor' : 'Fokus analisis '.$district['nama_kecamatan'] }}"
                                   class="inline-flex items-center gap-1.5 hover:text-primary-dark">
                                    <span>{{ $district['nama_kecamatan'] }}</span>
                                    @if ($isSelectedDistrict)
                                        <span class="text-[10px] font-bold text-primary-dark">(Aktif)</span>
                                    @endif
                                </a>
                            </td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ number_format($district['jumlah_penduduk'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 tabular-nums-cell font-bold">{{ $district['puskesmas_count'] }}</td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ $district['target_count'] }}</td>
                            <td class="px-4 py-3.5 font-bold {{ $district['deficit'] > 0 ? 'text-accent-strong' : 'text-primary-dark' }}">
                                {{ $district['ratio_status'] }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ $distCov ? $distCov['persentase_terlayani'].'%' : '-' }}</td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ $distCov ? $distCov['blankspot_km2'].' km²' : '-' }}</td>
                            <td class="px-4 py-3.5 tabular-nums-cell font-extrabold text-primary-dark">{{ number_format((float) $district['avg_psw_score'], 2) }}</td>
                            <td class="px-6 py-3.5 {{ $specTone }}">{{ $spec }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Baris 5: Tabel Peringkat Beban Kerja Puskesmas --}}
    <section id="tabel-psw" class="overflow-hidden rounded-[24px] bg-white shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-primary/10 px-6 py-4">
            <div>
                <h2 class="text-base font-extrabold text-ink">Peringkat Beban Kerja Puskesmas</h2>
                <p class="text-xs text-muted">Diurutkan dari tingkat beban kerja tertinggi untuk prioritas penambahan tenaga kesehatan &amp; kapasitas.</p>
            </div>
            <span class="text-xs font-bold text-primary-dark tabular-nums">{{ $facilities->total() }} fasilitas</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-primary/10 text-left text-xs">
                <thead class="bg-surface-mint/70 text-[11px] font-extrabold uppercase tracking-wider text-primary-dark">
                    <tr>
                        <th class="px-6 py-3.5">Kode</th>
                        <th class="px-4 py-3.5">Puskesmas</th>
                        <th class="px-4 py-3.5">Kecamatan</th>
                        <th class="px-4 py-3.5">Layanan</th>
                        <th class="px-4 py-3.5 text-right">Tenaga Kes.</th>
                        <th class="px-4 py-3.5 text-right">Pasien/Bln</th>
                        <th class="px-4 py-3.5 text-right">Keramaian</th>
                        <th class="px-4 py-3.5 text-right">Beban Kerja</th>
                        <th class="px-6 py-3.5">Kategori Beban</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($facilities as $item)
                        @php
                            $pswVal = (float) ($item->skor_psw ?? 0);
                            $spectrumLabel = \App\Enums\WorkloadSpectrum::fromScore($pswVal)->value;
                            $spectrumTone = match ($spectrumLabel) {
                                'Tinggi' => 'text-accent-strong font-extrabold',
                                'Ideal' => 'text-primary-dark font-bold',
                                default => 'text-muted font-semibold',
                            };
                        @endphp
                        <tr class="hover:bg-surface-mint/35 transition-colors">
                            <td class="px-6 py-3.5 font-mono text-[11px] text-muted">{{ $item->kode_puskesmas }}</td>
                            <td class="px-4 py-3.5 font-extrabold text-ink">
                                @if ($isAdminUser)
                                    <a href="{{ route('admin.operasional.edit', $item) }}" class="hover:text-primary-dark hover:underline">
                                        {{ $item->nama_puskesmas }}
                                    </a>
                                @else
                                    {{ $item->nama_puskesmas }}
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-body">{{ $item->kecamatan?->nama_kecamatan }}</td>
                            <td class="px-4 py-3.5 font-semibold {{ $item->operasional?->status_igd_24jam ? 'text-accent-strong' : 'text-body' }}">
                                {{ $item->operasional?->status_igd_24jam ? 'IGD 24 Jam' : 'Reguler' }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ $item->tenagaMedis?->persentase_kelengkapan ?? 0 }}%</td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ number_format($item->latestKunjungan?->total_pasien_bulanan ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 tabular-nums-cell">{{ $item->latestKunjungan?->persentase_keramaian ?? 0 }}%</td>
                            <td class="px-4 py-3.5 tabular-nums-cell font-extrabold text-primary-dark">{{ number_format($pswVal, 2) }}</td>
                            <td class="px-6 py-3.5 {{ $spectrumTone }}">{{ $spectrumLabel }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-muted">Belum ada data Puskesmas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-primary/10 bg-surface-mint/25 px-6 py-3.5">
            {{ $facilities->links() }}
        </div>
    </section>

    @php
        $chartsPayload = [
            'districts' => $equity['districts'] ?? [],
            'coveragePct' => (float) $coveragePct,
        ];
    @endphp
    <script id="analytics-charts-data" type="application/json">@json($chartsPayload)</script>
</x-dashboard-shell>
