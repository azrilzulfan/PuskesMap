<?php

namespace App\Http\Controllers;

use App\Enums\CrowdStatus;
use App\Enums\WorkloadSpectrum;
use App\Models\Kecamatan;
use App\Models\Operasional;
use App\Models\Puskesmas;
use App\Models\TenagaMedis;
use App\Services\SpatialAnalysisService;
use App\Support\MapPayloadPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MapController extends Controller
{
    public function __construct(
        private readonly SpatialAnalysisService $spatialAnalysis,
    ) {}

    public function landing(): View
    {
        $cachedPayload = Cache::get('sdss:landing:puskesmas');

        if (! is_array($cachedPayload)) {
            $facilities = $this->spatialAnalysis->getFilteredFacilities();
            $presented = MapPayloadPresenter::presentFacilities($facilities);
            $schedules = [];

            foreach ($facilities as $facility) {
                $schedules[$facility->kode_puskesmas] = [
                    'has_operasional' => $facility->operasional !== null,
                    'igd' => (bool) ($facility->operasional?->status_igd_24jam ?? false),
                    'open' => $facility->operasional?->jam_buka,
                    'close' => $facility->operasional?->jam_tutup,
                ];
            }

            $cachedPayload = [
                'facilities' => $presented,
                'schedules' => $schedules,
            ];

            if ($presented !== []) {
                Cache::forever('sdss:landing:puskesmas', $cachedPayload);
            }
        }

        $schedules = $cachedPayload['schedules'] ?? [];
        $puskesmas = array_map(static function (array $item) use ($schedules): array {
            $sched = $schedules[$item['code']] ?? null;
            if (is_array($sched)) {
                $item['is_open'] = ($sched['has_operasional'] ?? true)
                    ? Operasional::checkOpenWindow(
                        (bool) ($sched['igd'] ?? false),
                        $sched['open'] ?? null,
                        $sched['close'] ?? null,
                    )
                    : false;
            }

            $item['image_url'] = ! empty($item['image']) ? asset($item['image']) : null;
            $item['detail_url'] = route('puskesmas.show', ['kode_puskesmas' => $item['code']]);

            return $item;
        }, $cachedPayload['facilities'] ?? []);

        return view('welcome', [
            'puskesmas' => $puskesmas,
            'bogorCenter' => config('sdss.spatial.bogor_center', [
                'lat' => -6.597147,
                'lng' => 106.806039,
            ]),
        ]);
    }

    public function redirectToMap(): RedirectResponse
    {
        return redirect()->route('peta');
    }

    public function index(Request $request): View
    {
        $facilities = $this->spatialAnalysis->getFilteredFacilities();

        $puskesmas = MapPayloadPresenter::presentFacilities($facilities);
        $citySummary = MapPayloadPresenter::buildCitySummary($puskesmas);
        $districtNames = $this->spatialAnalysis->getCachedDistricts()
            ->sortBy('id')
            ->pluck('nama_kecamatan')
            ->values()
            ->all();
        $districts = array_merge(['Semua'], $districtNames);
        $user = $request->user();
        $canUsePemda = $user !== null && $user->is_active && ($user->isAdmin() || $user->isPemerintah());

        return view('peta', [
            'puskesmas' => $puskesmas,
            'citySummary' => $citySummary,
            'districts' => $districts,
            'canUsePemda' => $canUsePemda,
            'bogorCenter' => config('sdss.spatial.bogor_center', [
                'lat' => -6.597147,
                'lng' => 106.806039,
            ]),
        ]);
    }

    public function show(string $kode_puskesmas): View
    {
        $facility = Puskesmas::query()
            ->select(Puskesmas::NON_GEOM_COLUMNS)
            ->with([
                'kecamatan' => fn ($query) => $query->select(Kecamatan::NON_GEOM_COLUMNS),
                'operasional',
                'tenagaMedis',
                'kunjunganPasien' => fn ($query) => $query
                    ->orderBy('tahun')
                    ->orderBy('bulan'),
            ])
            ->withLatestKunjungan()
            ->where('kode_puskesmas', $kode_puskesmas)
            ->firstOrFail();

        $operasional = $facility->operasional;
        $tenagaMedis = $facility->tenagaMedis;
        $latestKunjungan = $facility->latestKunjungan;
        $visitHistory = $facility->kunjunganPasien
            ->sortBy([
                ['tahun', 'asc'],
                ['bulan', 'asc'],
            ])
            ->slice(-12)
            ->values();

        $pswScore = round((float) ($facility->skor_psw ?? 0.0), 2);
        $crowdStatus = $latestKunjungan?->status_kepadatan ?? CrowdStatus::Sedang;
        $professionCounts = ($tenagaMedis ?? new TenagaMedis)->professionCounts();

        return view('puskesmas.show', [
            'facility' => $facility,
            'facilityImageUrl' => MapPayloadPresenter::imageUrlFor($facility->kode_puskesmas),
            'facilityGalleryUrls' => MapPayloadPresenter::galleryUrlsFor($facility->kode_puskesmas),
            'isOpenNow' => $operasional?->isOpenAt() ?? false,
            'hoursLabel' => $operasional?->formattedHoursLabel() ?? '07.30 – 14.00',
            'professionCounts' => $professionCounts,
            'totalNakes' => array_sum($professionCounts),
            'nakesPct' => round((float) ($tenagaMedis?->persentase_kelengkapan ?? 0.0), 1),
            'nakesLabel' => $tenagaMedis?->kategori_jumlah_nakes?->value ?? 'Kurang Lengkap',
            'latestKunjungan' => $latestKunjungan,
            'crowdStatus' => $crowdStatus->value,
            'pswScore' => $pswScore,
            'pswSpectrum' => WorkloadSpectrum::fromScore($pswScore)->value,
            'visitHistory' => $visitHistory,
        ]);
    }
}
