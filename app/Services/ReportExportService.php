<?php

namespace App\Services;

use App\Enums\WorkloadSpectrum;
use App\Models\Kecamatan;
use App\Models\Puskesmas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        private readonly SpatialAnalysisService $spatialAnalysis,
        private readonly WorkloadService $workloadService,
    ) {}

    public function streamCsv(?int $kecamatanId = null, float $bufferKm = 1.5, int $tahun = 2025): StreamedResponse
    {
        $pswRows = $this->workloadService->calculatePSWIndex($tahun);
        $coverage = $this->spatialAnalysis->calculateServiceAreaSummary($bufferKm);
        $equity = $this->spatialAnalysis->getEquityAnalysis($kecamatanId, $tahun, $pswRows);
        $roadAccess = $this->spatialAnalysis->analyzeRoadAccessibilitySummary($kecamatanId);
        $rows = $this->collectFacilityReportRows($kecamatanId, $tahun, $pswRows);
        $filename = sprintf('laporan-analitik-puskesmap-%s.csv', now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($rows, $bufferKm, $tahun, $coverage, $equity, $roadAccess): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Emit UTF-8 BOM for clean spreadsheet rendering on Windows/Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Puskesmas',
                'Nama Puskesmas',
                'Kecamatan',
                'Alamat',
                'Kategori Layanan',
                'IGD 24 Jam',
                'Jam Buka',
                'Jam Tutup',
                'Kelengkapan Nakes (%)',
                'Kategori Nakes',
                'Jumlah Posyandu',
                'Jumlah Sekolah',
                'Total Pasien Bulan Terakhir',
                'Keramaian (%)',
                'Status Kepadatan',
                'Skor PSW',
                'Spektrum Beban',
                'Buffer Cakupan (km)',
                'Tahun Kunjungan',
            ], ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['kode_puskesmas'],
                    $row['nama_puskesmas'],
                    $row['nama_kecamatan'],
                    $row['alamat'],
                    $row['kategori_layanan'],
                    $row['igd_24jam'] ? 'Ya' : 'Tidak',
                    $row['jam_buka'],
                    $row['jam_tutup'],
                    number_format((float) $row['persentase_kelengkapan'], 2, '.', ''),
                    $row['kategori_jumlah_nakes'],
                    $row['jumlah_posyandu'],
                    $row['jumlah_sekolah'],
                    $row['total_pasien_bulanan'],
                    number_format((float) $row['persentase_keramaian'], 2, '.', ''),
                    $row['status_kepadatan'],
                    number_format((float) $row['skor_psw'], 2, '.', ''),
                    $row['spektrum'],
                    number_format($bufferKm, 1, '.', ''),
                    $tahun,
                ], ',', '"', '');
            }

            $coverageByDistrict = collect($coverage['per_kecamatan'] ?? [])->keyBy('kecamatan_id');

            fputcsv($handle, [], ',', '"', '');
            fputcsv($handle, ['RINGKASAN EKUITAS & CAKUPAN PER KECAMATAN'], ',', '"', '');
            fputcsv($handle, [
                'Kecamatan',
                'Penduduk',
                'Puskesmas Eksisting',
                'Target Ideal (1:30.000)',
                'Status Rasio',
                'Terlayani (%)',
                'Blankspot (km2)',
                'Rata-rata PSW',
                'Spektrum',
            ], ',', '"', '');

            foreach ($equity['districts'] as $district) {
                $distCov = $coverageByDistrict->get($district['id']);
                fputcsv($handle, [
                    $district['nama_kecamatan'],
                    $district['jumlah_penduduk'],
                    $district['puskesmas_count'],
                    $district['target_count'],
                    $district['ratio_status'],
                    $distCov ? number_format((float) $distCov['persentase_terlayani'], 1, '.', '') : '-',
                    $distCov ? number_format((float) $distCov['blankspot_km2'], 2, '.', '') : '-',
                    number_format((float) $district['avg_psw_score'], 2, '.', ''),
                    $district['psw_spectrum'],
                ], ',', '"', '');
            }

            fputcsv($handle, [], ',', '"', '');
            fputcsv($handle, ['RINGKASAN ZONA AKSESIBILITAS JALAN'], ',', '"', '');
            fputcsv($handle, ['Kategori Jangkauan', 'Jumlah Poligon Zona', 'Total Luas (km2)'], ',', '"', '');

            foreach ($roadAccess['summary'] ?? [] as $zone) {
                fputcsv($handle, [
                    $zone['kategori_jangkauan'],
                    $zone['total_zones'],
                    number_format((float) $zone['total_area_km2'], 3, '.', ''),
                ], ',', '"', '');
            }

            fputcsv($handle, [], ',', '"', '');
            fputcsv($handle, ['CATATAN METODOLOGI & TRANSPARANSI DATA'], ',', '"', '');
            fputcsv($handle, ['Kunjungan Bulanan 2025', 'Rata-rata tahunan Tabel 5 Profil Kesehatan Dinkes Kota Bogor 2025 dibagi 12 bulan (kapasitas acuan 850 pasien baru/bulan).'], ',', '"', '');
            fputcsv($handle, ['PSW-Index', '0.40 N_pop + 0.20 N_edu + 0.20 N_pos + 0.20 N_kur (Tinggi >= 0.70, Ideal 0.40-0.69, Rendah < 0.40).'], ',', '"', '');
            fputcsv($handle, ['Kalkulasi Spasial', 'Jarak radius MAUT memakai PostGIS ::geography; area cakupan & blankspot memakai buffer planar UTM Zone 48S (EPSG:32748).'], ',', '"', '');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function downloadPdf(?int $kecamatanId = null, float $bufferKm = 1.5, int $tahun = 2025): Response
    {
        $selectedDistrictName = $kecamatanId !== null
            ? $this->spatialAnalysis->getCachedDistricts()->firstWhere('id', $kecamatanId)?->nama_kecamatan
            : null;
        $pswRows = $this->workloadService->calculatePSWIndex($tahun);
        $coverage = $this->spatialAnalysis->calculateServiceAreaSummary($bufferKm);
        $coverageScope = $this->spatialAnalysis->summarizeCoverageScope($coverage, $kecamatanId, $selectedDistrictName);
        $equity = $this->spatialAnalysis->getEquityAnalysis($kecamatanId, $tahun, $pswRows);
        $workload = $this->workloadService->getWorkloadDistribution($kecamatanId, $tahun, $pswRows);
        $roadAccess = $this->spatialAnalysis->analyzeRoadAccessibilitySummary($kecamatanId);
        $facilities = $this->collectFacilityReportRows($kecamatanId, $tahun, $pswRows);

        $filename = sprintf('laporan-analitik-puskesmap-%s.pdf', now()->format('Ymd-His'));

        $pdf = Pdf::loadView('exports.analytics-report', [
            'generatedAt' => now('Asia/Jakarta')->format('d M Y H:i').' WIB',
            'selectedKecamatanId' => $kecamatanId,
            'selectedDistrictName' => $selectedDistrictName,
            'bufferKm' => $bufferKm,
            'tahun' => $tahun,
            'coverage' => $coverage,
            'coverageScope' => $coverageScope,
            'equity' => $equity,
            'workload' => $workload,
            'roadAccess' => $roadAccess,
            'facilities' => $facilities,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * @param  Collection<int, array<string, mixed>>|null  $precomputedPsw
     * @return array<int, array<string, mixed>>
     */
    private function collectFacilityReportRows(?int $kecamatanId, int $tahun, ?Collection $precomputedPsw = null): array
    {
        $pswByFacility = ($precomputedPsw ?? $this->workloadService->calculatePSWIndex($tahun))->keyBy('puskesmas_id');

        $facilities = Puskesmas::query()
            ->select(Puskesmas::NON_GEOM_COLUMNS)
            ->with([
                'kecamatan' => fn ($q) => $q->select(Kecamatan::NON_GEOM_COLUMNS),
                'operasional',
                'tenagaMedis',
            ])
            ->withLatestKunjungan($tahun)
            ->when($kecamatanId !== null, fn ($q) => $q->where('puskesmas.kecamatan_id', $kecamatanId))
            ->orderByDesc('skor_psw')
            ->orderBy('kode_puskesmas')
            ->get();

        return $facilities->map(function (Puskesmas $facility) use ($pswByFacility): array {
            $pswEntry = $pswByFacility->get($facility->id);
            $score = (float) ($pswEntry['skor_psw'] ?? $facility->skor_psw ?? 0.0);
            $spectrum = (string) ($pswEntry['spektrum'] ?? WorkloadSpectrum::fromScore($score)->value);

            return [
                'kode_puskesmas' => $facility->kode_puskesmas,
                'nama_puskesmas' => $facility->nama_puskesmas,
                'nama_kecamatan' => $facility->kecamatan?->nama_kecamatan ?? '-',
                'alamat' => $facility->alamat,
                'kategori_layanan' => $facility->kategori_layanan->value,
                'igd_24jam' => (bool) ($facility->operasional?->status_igd_24jam ?? false),
                'jam_buka' => (string) ($facility->operasional?->jam_buka ?? '07:30:00'),
                'jam_tutup' => (string) ($facility->operasional?->jam_tutup ?? '14:00:00'),
                'persentase_kelengkapan' => (float) ($facility->tenagaMedis?->persentase_kelengkapan ?? 0.0),
                'kategori_jumlah_nakes' => $facility->tenagaMedis?->kategori_jumlah_nakes?->value ?? '-',
                'jumlah_posyandu' => $facility->jumlah_posyandu,
                'jumlah_sekolah' => $facility->jumlah_sekolah,
                'total_pasien_bulanan' => (int) ($facility->latestKunjungan?->total_pasien_bulanan ?? 0),
                'persentase_keramaian' => (float) ($facility->latestKunjungan?->persentase_keramaian ?? 0.0),
                'status_kepadatan' => $facility->latestKunjungan?->status_kepadatan?->value ?? '-',
                'skor_psw' => round($score, 2),
                'spektrum' => $spectrum,
            ];
        })->sort(function (array $a, array $b): int {
            $scoreCmp = $b['skor_psw'] <=> $a['skor_psw'];
            if ($scoreCmp !== 0) {
                return $scoreCmp;
            }

            return strcmp($a['kode_puskesmas'], $b['kode_puskesmas']);
        })->values()->all();
    }
}
