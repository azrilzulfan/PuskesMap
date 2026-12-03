<?php

namespace App\Http\Controllers;

use App\Models\JangkauanJalan;
use App\Models\Kecamatan;
use App\Models\KunjunganPasien;
use App\Models\Puskesmas;
use App\Services\ReportExportService;
use App\Services\SpatialAnalysisService;
use App\Services\WorkloadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly SpatialAnalysisService $spatialAnalysis,
        private readonly WorkloadService $workloadService,
        private readonly ReportExportService $reportExportService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->validateFilters($request);
        $kecamatanId = $filters['kecamatan_id'];
        $bufferKm = $filters['buffer_km'];
        $tahun = $filters['tahun'];

        $districts = $this->spatialAnalysis->getCachedDistricts();
        $selectedDistrictName = $kecamatanId !== null
            ? $districts->firstWhere('id', $kecamatanId)?->nama_kecamatan
            : null;
        $coverage = $this->spatialAnalysis->calculateServiceAreaSummary($bufferKm);
        $coverageScope = $this->spatialAnalysis->summarizeCoverageScope($coverage, $kecamatanId, $selectedDistrictName);
        $pswRows = $this->workloadService->calculatePSWIndex($tahun);
        $equity = $this->spatialAnalysis->getEquityAnalysis($kecamatanId, $tahun, $pswRows);
        $workload = $this->workloadService->getWorkloadDistribution($kecamatanId, $tahun, $pswRows);
        $roadAccess = $this->spatialAnalysis->analyzeRoadAccessibilitySummary($kecamatanId);

        $pswByFacility = collect($workload['features'] ?? [])
            ->mapWithKeys(fn (array $feature): array => [
                (int) $feature['properties']['id'] => (float) $feature['properties']['skor_psw'],
            ]);

        $perPage = max(1, (int) config('sdss.pagination.default_per_page', 15));
        $currentPage = Paginator::resolveCurrentPage();

        // Sort across all matching facilities using the requested year's PSW score before slicing pages.
        $sortedFacilities = Puskesmas::query()
            ->select(Puskesmas::NON_GEOM_COLUMNS)
            ->with([
                'kecamatan' => fn ($query) => $query->select(Kecamatan::NON_GEOM_COLUMNS),
                'operasional',
                'tenagaMedis',
            ])
            ->withLatestKunjungan($tahun)
            ->when($kecamatanId !== null, fn ($query) => $query->where('puskesmas.kecamatan_id', $kecamatanId))
            ->get()
            ->each(function (Puskesmas $facility) use ($pswByFacility): void {
                if ($pswByFacility->has($facility->id)) {
                    $facility->setAttribute('skor_psw', $pswByFacility->get($facility->id));
                }
            })
            ->sort(function (Puskesmas $a, Puskesmas $b): int {
                $scoreCmp = (float) ($b->skor_psw ?? 0.0) <=> (float) ($a->skor_psw ?? 0.0);
                if ($scoreCmp !== 0) {
                    return $scoreCmp;
                }

                return strcmp($a->kode_puskesmas, $b->kode_puskesmas);
            })
            ->values();

        $facilities = (new LengthAwarePaginator(
            $sortedFacilities->forPage($currentPage, $perPage)->values(),
            $sortedFacilities->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url()],
        ))->withQueryString();

        return view('analytics.index', [
            'districts' => $districts,
            'selectedKecamatanId' => $kecamatanId,
            'bufferKm' => $bufferKm,
            'tahun' => $tahun,
            'availableYears' => $this->availableYears($tahun),
            'coverage' => $coverage,
            'coverageScope' => $coverageScope,
            'equity' => $equity,
            'workload' => $workload,
            'roadAccess' => $roadAccess,
            'facilities' => $facilities,
        ]);
    }

    public function map(Request $request): View
    {
        $filters = $this->validateFilters($request);
        $kecamatanId = $filters['kecamatan_id'];
        $bufferKm = $filters['buffer_km'];
        $tahun = $filters['tahun'];

        $districts = $this->spatialAnalysis->getCachedDistricts();
        $selectedDistrictName = $kecamatanId !== null
            ? $districts->firstWhere('id', $kecamatanId)?->nama_kecamatan
            : null;
        $coverage = $this->spatialAnalysis->calculateServiceAreaSummary($bufferKm);
        $coverageScope = $this->spatialAnalysis->summarizeCoverageScope($coverage, $kecamatanId, $selectedDistrictName);
        $pswRows = $this->workloadService->calculatePSWIndex($tahun);
        $equity = $this->spatialAnalysis->getEquityAnalysis($kecamatanId, $tahun, $pswRows);
        $workload = $this->workloadService->getWorkloadDistribution($kecamatanId, $tahun, $pswRows);

        return view('analytics.map', [
            'districts' => $districts,
            'selectedKecamatanId' => $kecamatanId,
            'bufferKm' => $bufferKm,
            'tahun' => $tahun,
            'availableYears' => $this->availableYears($tahun),
            'coverage' => $coverage,
            'coverageScope' => $coverageScope,
            'equity' => $equity,
            'workload' => $workload,
            'bogorCenter' => config('sdss.spatial.bogor_center', [
                'lat' => -6.597147,
                'lng' => 106.806039,
            ]),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validateFilters($request);

        return $this->reportExportService->streamCsv(
            $filters['kecamatan_id'],
            $filters['buffer_km'],
            $filters['tahun'],
        );
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request);

        return $this->reportExportService->downloadPdf(
            $filters['kecamatan_id'],
            $filters['buffer_km'],
            $filters['tahun'],
        );
    }

    public function sources(): View
    {
        $summary = Cache::rememberForever('sdss:sources:summary', function (): array {
            $districtStats = Kecamatan::query()
                ->selectRaw('COUNT(*) AS total, COALESCE(SUM(jumlah_penduduk), 0) AS penduduk')
                ->toBase()
                ->first();

            return [
                'counts' => [
                    'kecamatan' => (int) ($districtStats->total ?? 0),
                    'puskesmas' => Puskesmas::query()->count(),
                    'kunjungan' => KunjunganPasien::query()->count(),
                    'zona_jalan' => JangkauanJalan::query()->count(),
                    'penduduk' => (int) ($districtStats->penduduk ?? 0),
                ],
                'availableYears' => $this->availableYears(2025),
            ];
        });

        return view('analytics.sources', $summary);
    }

    /**
     * @return array{kecamatan_id: int|null, buffer_km: float, tahun: int}
     */
    private function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'buffer_km' => ['nullable', 'numeric', Rule::in(['1.5', '3', '3.0'])],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        return [
            'kecamatan_id' => isset($validated['kecamatan_id']) ? (int) $validated['kecamatan_id'] : null,
            'buffer_km' => isset($validated['buffer_km']) ? (float) $validated['buffer_km'] : 1.5,
            'tahun' => isset($validated['tahun']) ? (int) $validated['tahun'] : 2025,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(int $selectedYear): array
    {
        return KunjunganPasien::query()
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn (mixed $year): int => (int) $year)
            ->merge([2025, 2026, $selectedYear])
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
