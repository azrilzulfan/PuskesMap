<x-dashboard-shell title="Sumber Data & Metodologi - PuskesMap" greeting="Sumber Data & Metodologi"
    subtitle="Rujukan resmi data kewilayahan, fasilitas kesehatan, serta cara perhitungan indikator PuskesMap Kota Bogor">
    {{-- Baris 1: Ringkasan Cakupan Dataset --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <p class="text-xs font-semibold text-muted">Wilayah Administratif</p>
            <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $counts['kecamatan'] }}
                <span class="text-sm font-bold text-muted">Kecamatan</span></p>
            <p class="mt-1 text-[11px] font-medium text-muted tabular-nums">
                {{ number_format($counts['penduduk'], 0, ',', '.') }} jiwa terdata</p>
        </article>

        <article class="rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <p class="text-xs font-semibold text-muted">Fasilitas Terpetakan</p>
            <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">{{ $counts['puskesmas'] }}
                <span class="text-sm font-bold text-muted">Puskesmas Induk</span></p>
            <p class="mt-1 text-[11px] font-medium text-muted">Terakreditasi &amp; terverifikasi</p>
        </article>

        <article class="rounded-[22px] bg-white p-5 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
            <p class="text-xs font-semibold text-muted">Rekam Kunjungan Bulanan</p>
            <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">
                {{ number_format($counts['kunjungan'], 0, ',', '.') }} <span
                    class="text-sm font-bold text-muted">Periode</span></p>
            <p class="mt-1 text-[11px] font-medium text-muted">Tahun aktif: {{ implode(', ', $availableYears) }}</p>
        </article>

        <article
            class="rounded-[22px] bg-gradient-to-br from-[#138282] via-primary to-primary-dark p-5 text-white shadow-[0_14px_30px_rgba(0,121,121,0.22)]">
            <p class="text-xs font-semibold text-white/80">Jaringan Aksesibilitas</p>
            <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-white tabular-nums">{{ $counts['zona_jalan'] }}
                <span class="text-sm font-bold text-white/80">Zona Jalan</span></p>
            <p class="mt-1 text-[11px] font-medium text-white/80">941 ruas jalan utama Kota Bogor</p>
        </article>
    </section>

    {{-- Baris 2: Daftar Sumber Data Resmi --}}
    <section class="overflow-hidden rounded-[24px] bg-white shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
        <div class="border-b border-primary/10 px-6 py-4">
            <h2 class="text-base font-extrabold text-ink">Daftar Sumber Data Resmi</h2>
            <p class="mt-0.5 text-xs text-muted">Seluruh data pada PuskesMap bersumber dari dokumen resmi Pemerintah
                Kota Bogor, Dinas Kesehatan, dan peta terbuka.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-primary/10 text-left text-xs">
                <thead class="bg-surface-mint/70 text-[11px] font-extrabold uppercase tracking-wider text-primary-dark">
                    <tr>
                        <th class="px-6 py-3.5">Kelompok Data</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Rujukan &amp; Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Batas Kecamatan &amp; Kependudukan</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Resmi</td>
                        <td class="px-6 py-3.5 text-body">Batas wilayah 6 kecamatan dari peta administrasi Kota Bogor,
                            luas wilayah dari Profil Kesehatan 2023 Bab I (BPS), dan jumlah penduduk dari Profil
                            Kesehatan Kota Bogor 2025 Tabel 1 (total 1.156.543 jiwa).</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Profil &amp; Lokasi 25 Puskesmas</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Resmi</td>
                        <td class="px-6 py-3.5 text-body">Titik koordinat 25 Puskesmas Induk divalidasi masuk ke wilayah
                            kecamatannya; alamat resmi dari portal Pemerintah Kota Bogor dan status layanan dari Profil
                            Kesehatan 2025 Tabel 4 &amp; Tabel 96.</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Jam Layanan, UGD 24 Jam &amp; Kontak</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Resmi</td>
                        <td class="px-6 py-3.5 text-body">Layanan Bogor Smart Health Dinas Kesehatan Kota Bogor 2026 (6
                            Puskesmas UGD 24 jam, jam poli reguler WIB, nomor kontak darurat, serta tautan resmi 25
                            Puskesmas).</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">9 Profesi Tenaga Kesehatan</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Resmi</td>
                        <td class="px-6 py-3.5 text-body">Rekapitulasi tenaga kesehatan Dinas Kesehatan Kota Bogor
                            (pembaruan Januari 2026) mengacu standar 9 profesi inti Permenkes No. 43 Tahun 2019 &amp;
                            Permenkes No. 19 Tahun 2024 Pasal 10.</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Kunjungan Pasien Bulanan</td>
                        <td class="px-4 py-3.5 font-bold text-accent-strong">Estimasi Terukur</td>
                        <td class="px-6 py-3.5 text-body">Profil Kesehatan Kota Bogor 2025 Tabel 5 (174.861 kunjungan
                            pasien baru/tahun) dibagi rata 12 bulan dengan kapasitas acuan 850 pasien baru/bulan.</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Wilayah Binaan (Posyandu &amp; Sekolah)</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Resmi</td>
                        <td class="px-6 py-3.5 text-body">Profil Kesehatan Kota Bogor 2025 Tabel 12 (1.000 Posyandu
                            Aktif) dan Tabel 47 (707 Sekolah binaan tingkat SD–SMA).</td>
                    </tr>
                    <tr class="hover:bg-surface-mint/35 transition-colors">
                        <td class="px-6 py-3.5 font-extrabold text-ink">Zona Akses &amp; Jaringan Jalan</td>
                        <td class="px-4 py-3.5 font-bold text-primary-dark">Data Peta</td>
                        <td class="px-6 py-3.5 text-body">37 zona tingkat akses jalan dari dataset jangkauan fasilitas
                            kesehatan dan 941 ruas jalan utama Kota Bogor dari OpenStreetMap.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Baris 3: Penjelasan Istilah & Rumus Perhitungan --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <article class="rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)] space-y-3">
            <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Cara Hitung Indeks Beban Kerja
                Puskesmas</h2>
            <p class="text-xs leading-relaxed text-body">
                Indeks Beban Kerja mengukur seberapa padat tanggung jawab suatu Puskesmas dibandingkan seluruh Puskesmas
                lain di Kota Bogor (rentang skor <strong>0,00 sampai 1,00</strong>):
            </p>
            <ul class="space-y-1.5 text-xs text-muted list-disc pl-4">
                <li><strong>40% Beban Penduduk:</strong> Jumlah penduduk kecamatan dibagi jumlah Puskesmas di kecamatan
                    tersebut.</li>
                <li><strong>20% Sekolah Binaan:</strong> Banyaknya sekolah (SD–SMA) di wilayah kerja Puskesmas.</li>
                <li><strong>20% Posyandu Binaan:</strong> Banyaknya Posyandu aktif di wilayah kerja Puskesmas.</li>
                <li><strong>20% Rata-rata Kunjungan:</strong> Rata-rata jumlah kunjungan pasien per bulan pada tahun
                    terpilih.</li>
            </ul>
            <p class="rounded-xl bg-surface-mint/60 px-3.5 py-2.5 text-xs font-semibold text-primary-dark">
                Kategori Beban: Tinggi (&ge; 0,70) · Ideal (0,40–0,69) · Rendah (&lt; 0,40)
            </p>
        </article>

        <article class="rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)] space-y-3">
            <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Standar Pemerataan &amp;
                Jangkauan Wilayah</h2>
            <ul class="space-y-2 text-xs leading-relaxed text-body">
                <li>
                    <strong>Standar Rasio Penduduk (1 : 30.000):</strong> Mengacu pada Permenkes No. 19 Tahun 2024,
                    idealnya 1 Puskesmas melayani maksimal 30.000 jiwa. Kekurangan unit dihitung dari pembulatan ke atas
                    total penduduk kecamatan dibagi 30.000.
                </li>
                <li>
                    <strong>Area Terjangkau &amp; Belum Terjangkau:</strong> Menghitung luas wilayah yang berada di
                    dalam maupun di luar radius jangkauan 1,5 km (jarak jalan kaki) atau 3,0 km (jangkauan skala kota)
                    dari seluruh Puskesmas.
                </li>
                <li>
                    <strong>Kepadatan Kunjungan Bulanan:</strong> Dibagi menjadi <em>Rendah</em> (&lt; 60%),
                    <em>Sedang</em> (60%–85%), dan <em>Padat</em> (&gt; 85%) dari kapasitas acuan 850 pasien baru per
                    bulan.
                </li>
            </ul>
        </article>
    </section>
</x-dashboard-shell>
