@component('layouts.app', ['title' => $facility->nama_puskesmas.' - Profil Puskesmas | PuskesMap', 'bodyBg' => 'bg-[#eef3f2]', 'bodyClass' => 'text-ink font-sans'])
@php
    $galleryUrls = ! empty($facilityGalleryUrls)
        ? array_values($facilityGalleryUrls)
        : (! empty($facilityImageUrl) ? [$facilityImageUrl] : []);

    $crowdDisplay = match ($crowdStatus) {
        'Rendah' => 'Sepi (Antrean lengang)',
        'Padat' => 'Ramai (Cukup padat)',
        default => 'Sedang (Normal)',
    };

    $crowdVariant = match ($crowdStatus) {
        'Padat' => 'warning',
        'Sedang' => 'accent',
        default => 'success',
    };

    $friendlyServiceLabels = [
        'Dokter' => 'Dokter Umum',
        'Dokter Gigi' => 'Dokter Gigi',
        'Perawat' => 'Perawat',
        'Bidan' => 'Bidan / KIA',
        'Farmasi' => 'Apotek / Obat',
        'Tenaga Gizi' => 'Konsultasi Gizi',
        'ATLM' => 'Laboratorium',
        'Tenaga Kesmas' => 'Promosi Kesehatan',
        'Tenaga Kesling' => 'Kesehatan Lingkungan',
    ];

    $availableServices = [];
    $unavailableServices = [];
    foreach ($professionCounts as $profession => $count) {
        $label = $friendlyServiceLabels[$profession] ?? $profession;
        if ((int) $count > 0) {
            $availableServices[] = $label;
        } else {
            $unavailableServices[] = $label;
        }
    }

    $totalServices = count($availableServices) + count($unavailableServices);
    $availableCount = count($availableServices);
    $phoneRaw = (string) ($facility->operasional?->kontak_darurat ?? '');
    $phoneDigits = preg_replace('/[^0-9+]/', '', $phoneRaw) ?? '';
    $isIgd = (bool) ($facility->operasional?->status_igd_24jam ?? false);
    $regularHours = str_replace(':', '.', substr((string) ($facility->operasional?->jam_buka ?? '07:30'), 0, 5))
        .' – '.str_replace(':', '.', substr((string) ($facility->operasional?->jam_tutup ?? '14:00'), 0, 5)).' WIB';
@endphp

<main id="main-content" tabindex="-1" class="mx-auto max-w-[1160px] px-4 py-6 pb-[max(2rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-8 lg:px-8 space-y-5">
    {{-- Baris Navigasi Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('home') }}"
               aria-label="Beranda PuskesMap"
               class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-extrabold text-primary shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition-colors duration-150 motion-reduce:transition-none hover:bg-surface-mint focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                <img src="{{ asset('images/logo-sm.png') }}" alt="Logo PuskesMap" class="size-6 shrink-0 object-contain">
                <span>PuskesMap</span>
            </a>

            <a href="{{ route('peta') }}"
               class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-2 text-xs font-bold text-ink shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition-colors duration-150 motion-reduce:transition-none hover:bg-surface-mint hover:text-primary-dark focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                <span>Kembali ke Peta</span>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($facility->website_url)
                <a href="{{ $facility->website_url }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-2 text-xs font-bold text-primary-dark shadow-[0_6px_20px_rgba(0,121,121,0.06)] transition-colors duration-150 motion-reduce:transition-none hover:bg-surface-mint focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                    <x-lucide-external-link class="size-4" aria-hidden="true" />
                    <span>Portal Dinkes</span>
                </a>
            @endif
            <a href="{{ route('peta', ['rute' => $facility->kode_puskesmas]) }}"
               class="inline-flex min-h-11 items-center gap-2 rounded-full bg-gradient-to-r from-primary to-primary-dark px-5 py-2 text-xs font-extrabold text-white shadow-[0_10px_24px_rgba(0,121,121,0.2)] transition-opacity duration-150 motion-reduce:transition-none hover:opacity-95 focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                <x-lucide-navigation class="size-4" aria-hidden="true" />
                <span>Petunjuk Rute</span>
            </a>
        </div>
    </div>

    {{-- Baris 1: Bento Hero (Galeri Foto Minimalis + Identitas & Ringkasan Pengunjung) --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kolom Kiri (5 kolom): Galeri Foto Minimalis dengan Tombol Sebelum & Selanjutnya --}}
        <div
            x-data="{
                images: {{ \Illuminate\Support\Js::from($galleryUrls) }},
                index: 0,
                touchStartX: null,
                prev() {
                    if (this.images.length <= 1) return;
                    this.index = (this.index - 1 + this.images.length) % this.images.length;
                },
                next() {
                    if (this.images.length <= 1) return;
                    this.index = (this.index + 1) % this.images.length;
                },
                onTouchStart(e) {
                    this.touchStartX = e.touches?.[0]?.clientX ?? null;
                },
                onTouchEnd(e) {
                    if (this.touchStartX === null) return;
                    const endX = e.changedTouches?.[0]?.clientX ?? this.touchStartX;
                    const dx = endX - this.touchStartX;
                    this.touchStartX = null;
                    if (Math.abs(dx) < 36) return;
                    if (dx > 0) this.prev();
                    else this.next();
                }
            }"
            @keydown.left.prevent="prev()"
            @keydown.right.prevent="next()"
            tabindex="0"
            role="region"
            aria-label="Galeri foto {{ $facility->nama_puskesmas }}"
            class="lg:col-span-5 flex flex-col justify-between rounded-[24px] bg-white p-3.5 shadow-[0_8px_24px_rgba(0,121,121,0.06)] focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
        >
            @if (count($galleryUrls) > 0)
                <p class="sr-only" aria-live="polite" x-text="'Menampilkan foto ' + (index + 1) + ' dari ' + images.length"></p>
                <div
                    @touchstart.passive="onTouchStart($event)"
                    @touchend.passive="onTouchEnd($event)"
                    class="relative aspect-[16/11] w-full touch-pan-y overflow-hidden rounded-[18px] bg-surface-mint"
                >
                    <img
                        src="{{ $galleryUrls[0] }}"
                        alt="Foto {{ $facility->nama_puskesmas }}"
                        :src="images[index]"
                        :alt="'Foto {{ addslashes($facility->nama_puskesmas) }} (' + (index + 1) + ' dari ' + images.length + ')'"
                        class="h-full w-full object-cover transition-opacity duration-200 motion-reduce:transition-none"
                    >

                    @if (count($galleryUrls) > 1)
                        <button
                            type="button"
                            @click="prev()"
                            aria-label="Foto sebelumnya"
                            title="Foto sebelumnya"
                            class="absolute left-2.5 top-1/2 -translate-y-1/2 inline-flex size-11 items-center justify-center rounded-full bg-white/90 text-ink shadow-md backdrop-blur-sm transition hover:bg-white hover:text-primary-dark cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
                        >
                            <x-lucide-chevron-left class="size-5" aria-hidden="true" />
                        </button>

                        <button
                            type="button"
                            @click="next()"
                            aria-label="Foto selanjutnya"
                            title="Foto selanjutnya"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 inline-flex size-11 items-center justify-center rounded-full bg-white/90 text-ink shadow-md backdrop-blur-sm transition hover:bg-white hover:text-primary-dark cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
                        >
                            <x-lucide-chevron-right class="size-5" aria-hidden="true" />
                        </button>

                        <div class="pointer-events-none absolute bottom-2.5 right-2.5 rounded-full bg-ink/80 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur-sm tabular-nums">
                            <span x-text="(index + 1) + ' / ' + images.length">1 / {{ count($galleryUrls) }}</span>
                        </div>
                    @endif
                </div>

                @if (count($galleryUrls) > 1)
                    <div class="mt-1 flex items-center justify-between gap-2 px-1">
                        <div class="flex flex-wrap items-center">
                            @foreach ($galleryUrls as $dotIdx => $dotUrl)
                                <button
                                    type="button"
                                    @click="index = {{ $dotIdx }}"
                                    aria-label="Lihat foto {{ $dotIdx + 1 }}"
                                    :aria-current="index === {{ $dotIdx }} ? 'true' : 'false'"
                                    class="inline-flex min-h-11 min-w-7 items-center justify-center px-1 cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-0 rounded-full"
                                >
                                    <span
                                        :class="index === {{ $dotIdx }} ? 'w-5 bg-primary' : 'w-2 bg-primary/30 hover:bg-primary/50'"
                                        class="block h-2 rounded-full transition-all duration-200"
                                    ></span>
                                </button>
                            @endforeach
                        </div>
                        <span class="shrink-0 text-[11px] font-medium text-muted">Geser atau ketuk panah</span>
                    </div>
                @endif
            @else
                <div class="flex aspect-[16/11] w-full flex-col items-center justify-center rounded-[18px] bg-surface-mint text-primary-dark">
                    <x-lucide-building-2 class="size-10 opacity-60" aria-hidden="true" />
                    <p class="mt-2 text-xs font-semibold">Foto fasilitas belum tersedia</p>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan (7 kolom): Identitas Puskesmas & 3 Kartu Informasi Utama --}}
        <div class="lg:col-span-7 flex flex-col justify-between gap-4">
            <header class="rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.06)] space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-surface-mint px-3 py-0.5 text-xs font-bold text-primary-dark">
                                Kec. {{ $facility->kecamatan?->nama_kecamatan ?? '-' }}
                            </span>
                            <span class="font-mono text-xs font-medium text-muted">
                                {{ $facility->kode_puskesmas }}
                            </span>
                        </div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-ink [text-wrap:balance] sm:text-[28px]">
                            {{ $facility->nama_puskesmas }}
                        </h1>
                        <p class="max-w-[65ch] text-sm leading-relaxed text-muted [text-wrap:pretty]">
                            {{ $facility->alamat }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-ui.badge :variant="$isOpenNow ? 'success' : 'neutral'">
                            {{ $isOpenNow ? 'Sedang Buka (WIB)' : 'Sedang Tutup (WIB)' }}
                        </x-ui.badge>
                        @if ($isIgd)
                            <x-ui.badge variant="error">IGD 24 Jam</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">Poli Reguler</x-ui.badge>
                        @endif
                    </div>
                </div>
            </header>

            {{-- 3 Kartu Bento Ringkas untuk Pengunjung Umum --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="flex items-center gap-3.5 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-mint text-primary-dark" aria-hidden="true">
                        <x-lucide-clock class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-muted">Jam Layanan</p>
                        <p class="mt-0.5 text-sm font-extrabold leading-snug text-ink">{{ $hoursLabel }}</p>
                    </div>
                </article>

                <article class="flex items-center gap-3.5 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-card-peach/65 text-accent-strong" aria-hidden="true">
                        <x-lucide-users class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-muted">Suasana Antrean</p>
                        <p class="mt-0.5 text-sm font-extrabold leading-snug text-ink">{{ $crowdDisplay }}</p>
                    </div>
                </article>

                <article class="flex items-center justify-between gap-2 rounded-[22px] bg-gradient-to-br from-[#138282] via-primary to-primary-dark p-4 text-white shadow-[0_14px_30px_rgba(0,121,121,0.22)]">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-white/80">Kesiapan Layanan</p>
                        <p class="mt-0.5 text-base font-extrabold leading-snug text-white">
                            {{ $isIgd ? 'IGD Siaga 24 Jam' : 'Poli Rawat Jalan' }}
                        </p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-white" aria-hidden="true">
                        <x-lucide-heart-pulse class="size-5" />
                    </span>
                </article>
            </div>
        </div>
    </section>

    {{-- Baris 2: Bento Asimetris (Informasi Kontak & Jadwal + Layanan Kesehatan Tersedia) --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Kartu Kiri (5 kolom): Kontak & Jadwal Kunjungan --}}
        <article class="lg:col-span-5 flex flex-col justify-between gap-4 rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div class="space-y-4">
                <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Kontak &amp; Jadwal Layanan</h2>

                <dl class="space-y-3.5 text-sm">
                    <div>
                        <dt class="text-xs font-bold text-muted">Telepon / Kontak Resmi</dt>
                        <dd class="mt-1">
                            @if (strlen($phoneDigits) >= 6)
                                <a href="tel:{{ $phoneDigits }}" class="inline-flex min-h-11 items-center gap-1.5 py-2 -my-2 rounded-lg font-extrabold text-primary-dark hover:underline tabular-nums focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                                    <x-lucide-phone class="size-4 shrink-0" aria-hidden="true" />
                                    <span>{{ $phoneRaw }}</span>
                                </a>
                            @else
                                <span class="font-semibold text-ink tabular-nums">{{ $phoneRaw ?: '-' }}</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-bold text-muted">Jadwal Poli Reguler</dt>
                        <dd class="mt-1 text-xs leading-relaxed text-ink">
                            Senin–Kamis: <strong class="tabular-nums">{{ $regularHours }}</strong><br>
                            Jumat: <strong class="tabular-nums">07.30 – 14.30 WIB</strong> · Sabtu: <strong class="tabular-nums">07.30 – 12.00 WIB</strong>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-bold text-muted">Titik Koordinat</dt>
                        <dd class="mt-1 font-mono text-xs font-semibold text-muted tabular-nums">
                            {{ number_format((float) $facility->y_lat, 6) }}, {{ number_format((float) $facility->x_long, 6) }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl bg-[#f7fbfa] px-4 py-3 text-xs font-semibold text-primary-dark">
                @if ($isIgd)
                    Layanan Gawat Darurat (IGD) tetap buka 24 jam termasuk hari Minggu dan hari libur.
                @else
                    Pada hari Minggu poli reguler tutup. Untuk kondisi darurat, silakan menuju Puskesmas dengan layanan IGD 24 Jam terdekat.
                @endif
            </div>
        </article>

        {{-- Kartu Kanan (7 kolom): Layanan Kesehatan yang Tersedia --}}
        <article class="lg:col-span-7 flex flex-col justify-between gap-4 rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-primary/10 pb-3">
                    <h2 class="text-base font-extrabold text-ink">Layanan Kesehatan Tersedia</h2>
                    <x-ui.badge :variant="$availableCount >= $totalServices ? 'success' : 'warning'">
                        {{ $availableCount >= $totalServices ? 'Semua Layanan Tersedia' : "{$availableCount} dari {$totalServices} Layanan Tersedia" }}
                    </x-ui.badge>
                </div>

                <p class="text-xs leading-relaxed text-muted">
                    Berikut daftar layanan pemeriksaan dan konsultasi kesehatan yang tersedia untuk masyarakat di Puskesmas ini:
                </p>

                <div class="flex flex-wrap gap-2.5">
                    @foreach ($availableServices as $serviceName)
                        <span class="inline-flex items-center gap-2 rounded-full bg-surface-mint px-4 py-2 text-xs font-bold text-primary-dark">
                            <span class="size-2 rounded-full bg-[var(--success)]" aria-hidden="true"></span>
                            <span>{{ $serviceName }}</span>
                        </span>
                    @endforeach

                    @foreach ($unavailableServices as $serviceName)
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#f4f7f6] px-4 py-2 text-xs font-medium text-muted line-through decoration-muted/50">
                            <span>{{ $serviceName }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-primary/10 pt-3 text-xs text-muted">
                <span>Ingin membandingkan dengan Puskesmas terdekat lainnya?</span>
                <a href="{{ route('peta') }}" class="inline-flex min-h-11 items-center rounded-full px-2 -mr-2 font-extrabold text-primary-dark hover:underline focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2">
                    Cari Rekomendasi di Peta &rarr;
                </a>
            </div>
        </article>
    </section>
</main>
@endcomponent
