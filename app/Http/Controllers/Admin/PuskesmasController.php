<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\NakesCategory;
use App\Enums\ServiceCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePuskesmasRequest;
use App\Http\Requests\Admin\UpdatePuskesmasRequest;
use App\Models\Kecamatan;
use App\Models\Operasional;
use App\Models\Puskesmas;
use App\Models\TenagaMedis;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SpatialAnalysisService;
use App\Services\WorkloadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PuskesmasController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService,
        private readonly AuditLogService $auditLogService,
        private readonly SpatialAnalysisService $spatialAnalysis,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $kecamatanId = $request->filled('kecamatan_id') ? (int) $request->input('kecamatan_id') : null;

        $baseQuery = Puskesmas::query()
            ->when($kecamatanId !== null, fn ($query) => $query->where('puskesmas.kecamatan_id', $kecamatanId))
            ->when($search !== '', function ($query) use ($search): void {
                $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $query->where(function ($subQuery) use ($search, $operator): void {
                    $subQuery->where('puskesmas.nama_puskesmas', $operator, "%{$search}%")
                        ->orWhere('puskesmas.kode_puskesmas', $operator, "%{$search}%");
                });
            });

        $statsRow = (clone $baseQuery)
            ->leftJoin('tenaga_medis', 'tenaga_medis.puskesmas_id', '=', 'puskesmas.id')
            ->leftJoin('operasional', 'operasional.puskesmas_id', '=', 'puskesmas.id')
            ->selectRaw('COUNT(puskesmas.id) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN tenaga_medis.persentase_kelengkapan >= 100 THEN 1 ELSE 0 END), 0) AS nakes_complete_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN operasional.status_igd_24jam = true THEN 1 ELSE 0 END), 0) AS igd_count')
            ->selectRaw('COALESCE(AVG(puskesmas.skor_psw), 0) AS avg_psw')
            ->toBase()
            ->first();

        $summaryStats = [
            'total' => (int) ($statsRow->total ?? 0),
            'nakes_complete_count' => (int) ($statsRow->nakes_complete_count ?? 0),
            'igd_count' => (int) ($statsRow->igd_count ?? 0),
            'avg_psw' => round((float) ($statsRow->avg_psw ?? 0.0), 2),
        ];

        $puskesmas = (clone $baseQuery)
            ->select(Puskesmas::NON_GEOM_COLUMNS)
            ->with([
                'kecamatan' => fn ($query) => $query->select(Kecamatan::NON_GEOM_COLUMNS),
                'operasional',
                'tenagaMedis',
            ])
            ->withLatestKunjungan()
            ->orderBy('puskesmas.kode_puskesmas')
            ->paginate((int) config('sdss.pagination.default_per_page', 15))
            ->withQueryString();

        return view('admin.puskesmas.index', [
            'puskesmas' => $puskesmas,
            'summaryStats' => $summaryStats,
            'districts' => $this->spatialAnalysis->getCachedDistricts(),
            'search' => $search,
            'selectedKecamatanId' => $kecamatanId,
        ]);
    }

    public function create(): View
    {
        return view('admin.puskesmas.create', [
            'districts' => $this->spatialAnalysis->getCachedDistricts(),
            'categories' => ServiceCategory::cases(),
            'districtBoundaries' => $this->spatialAnalysis->getDistrictBoundaries(),
        ]);
    }

    public function store(StorePuskesmasRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        /** @var User $actor */
        $actor = $request->user();

        $puskesmas = DB::transaction(function () use ($validated, $actor, $request): Puskesmas {
            $puskesmas = Puskesmas::create([
                'kecamatan_id' => $validated['kecamatan_id'],
                'kode_puskesmas' => $validated['kode_puskesmas'],
                'nama_puskesmas' => $validated['nama_puskesmas'],
                'alamat' => $validated['alamat'],
                'x_long' => $validated['x_long'],
                'y_lat' => $validated['y_lat'],
                'website_url' => $validated['website_url'] ?? null,
                'kategori_layanan' => $validated['kategori_layanan'],
                'jumlah_posyandu' => $validated['jumlah_posyandu'],
                'jumlah_sekolah' => $validated['jumlah_sekolah'],
            ]);

            $isIgd = (bool) ($validated['status_igd_24jam'] ?? false);

            Operasional::create([
                'puskesmas_id' => $puskesmas->id,
                'status_igd_24jam' => $isIgd,
                'jam_buka' => $validated['jam_buka'] ?? '07:30:00',
                'jam_tutup' => $validated['jam_tutup'] ?? '14:00:00',
                'kontak_darurat' => $validated['kontak_darurat'] ?? null,
                'rawat_inap' => false,
            ]);

            TenagaMedis::create([
                'puskesmas_id' => $puskesmas->id,
                'persentase_kelengkapan' => 0.0,
                'kategori_jumlah_nakes' => NakesCategory::KurangLengkap,
            ]);

            $this->auditLogService->record(
                $actor,
                AuditAction::Insert,
                'puskesmas',
                $puskesmas->id,
                "Menambahkan Puskesmas {$puskesmas->nama_puskesmas} ({$puskesmas->kode_puskesmas}).",
                $request->ip(),
            );

            $this->workloadService->recalculateAndPersistScores();

            return $puskesmas;
        });

        $this->spatialAnalysis->flushSpatialCache();

        return redirect()
            ->route('admin.puskesmas.index')
            ->with('status', "Data Puskesmas {$puskesmas->nama_puskesmas} berhasil ditambahkan.");
    }

    public function edit(Puskesmas $puskesmas): View
    {
        $puskesmas->loadMissing([
            'kecamatan' => fn ($query) => $query->select(Kecamatan::NON_GEOM_COLUMNS),
            'operasional',
            'tenagaMedis',
        ]);

        return view('admin.puskesmas.edit', [
            'puskesmas' => $puskesmas,
            'districts' => $this->spatialAnalysis->getCachedDistricts(),
            'categories' => ServiceCategory::cases(),
            'districtBoundaries' => $this->spatialAnalysis->getDistrictBoundaries(),
        ]);
    }

    public function update(UpdatePuskesmasRequest $request, Puskesmas $puskesmas): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($puskesmas, $validated, $actor, $request): void {
            $puskesmas->update($validated);

            $this->auditLogService->record(
                $actor,
                AuditAction::Update,
                'puskesmas',
                $puskesmas->id,
                "Memperbarui profil dan koordinat Puskesmas {$puskesmas->nama_puskesmas} ({$puskesmas->kode_puskesmas}).",
                $request->ip(),
            );

            $this->workloadService->recalculateAndPersistScores();
        });

        $this->spatialAnalysis->flushSpatialCache();

        return redirect()
            ->route('admin.puskesmas.index')
            ->with('status', "Data Puskesmas {$puskesmas->nama_puskesmas} berhasil diperbarui.");
    }

    public function destroy(Request $request, Puskesmas $puskesmas): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $id = $puskesmas->id;
        $name = $puskesmas->nama_puskesmas;
        $code = $puskesmas->kode_puskesmas;

        DB::transaction(function () use ($puskesmas, $actor, $id, $name, $code, $request): void {
            $this->auditLogService->record(
                $actor,
                AuditAction::Delete,
                'puskesmas',
                $id,
                "Menghapus Puskesmas {$name} ({$code}).",
                $request->ip(),
            );

            $puskesmas->delete();
            $this->workloadService->recalculateAndPersistScores();
        });

        $this->spatialAnalysis->flushSpatialCache();

        return redirect()
            ->route('admin.puskesmas.index')
            ->with('status', "Data Puskesmas {$name} berhasil dihapus.");
    }
}
