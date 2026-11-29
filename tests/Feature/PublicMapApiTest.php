<?php

use App\Enums\NakesCategory;
use App\Models\Kecamatan;
use App\Models\KunjunganPasien;
use App\Models\Operasional;
use App\Models\Puskesmas;
use App\Models\TenagaMedis;
use App\Models\User;
use App\Services\SpatialAnalysisService;
use App\Services\WorkloadService;
use Illuminate\Support\Facades\Cache;

test('public geojson api lists and filters puskesmas with related records', function () {
    $kecA = Kecamatan::factory()->withPolygon()->create(['nama_kecamatan' => 'Bogor Tengah']);
    $kecB = Kecamatan::factory()->withPolygon()->create(['nama_kecamatan' => 'Bogor Timur']);

    $igdFacility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecA->id,
        'nama_puskesmas' => 'Puskesmas Bogor Tengah',
        'x_long' => 106.7950,
        'y_lat' => -6.5950,
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $igdFacility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $igdFacility->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $igdFacility->id, 'total_pasien_bulanan' => 2800]);

    $regularFacility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecB->id,
        'nama_puskesmas' => 'Puskesmas Bogor Timur',
        'x_long' => 106.8200,
        'y_lat' => -6.6120,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $regularFacility->id, 'status_igd_24jam' => false]);
    TenagaMedis::factory()->kurangLengkap()->create(['puskesmas_id' => $regularFacility->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $regularFacility->id, 'total_pasien_bulanan' => 4500]);

    $allResponse = $this->getJson(route('api.v1.puskesmas.index'));

    $allResponse->assertOk()
        ->assertJsonPath('type', 'FeatureCollection')
        ->assertJsonPath('count', 2)
        ->assertJsonPath('meta.kecamatan_boundaries.type', 'FeatureCollection')
        ->assertJsonCount(2, 'meta.kecamatan_boundaries.features')
        ->assertJsonPath('meta.kecamatan_boundaries.features.0.geometry.type', 'MultiPolygon')
        ->assertJsonStructure([
            'type',
            'count',
            'features' => [
                '*' => [
                    'type',
                    'geometry' => ['type', 'coordinates'],
                    'properties' => ['id', 'kode_puskesmas', 'nama_puskesmas', 'status_igd_24jam', 'persentase_kelengkapan_nakes'],
                ],
            ],
            'meta' => [
                'kecamatan_boundaries' => [
                    'type',
                    'features',
                ],
            ],
        ]);

    expect(Cache::has('sdss:kecamatan:boundaries'))->toBeTrue();
    app(SpatialAnalysisService::class)->flushSpatialCache();
    expect(Cache::has('sdss:kecamatan:boundaries'))->toBeFalse();

    $filteredResponse = $this->getJson(route('api.v1.puskesmas.index', [
        'igd_24jam' => 1,
        'kelengkapan_nakes' => NakesCategory::Lengkap->value,
    ]));

    $filteredResponse->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('features.0.properties.nama_puskesmas', 'Puskesmas Bogor Tengah')
        ->assertJsonMissingPath('features.0.properties.rawat_inap');

    $this->getJson(route('api.v1.puskesmas.show', ['puskesmas' => $igdFacility->id]))
        ->assertOk()
        ->assertJsonPath('data.nama_puskesmas', 'Puskesmas Bogor Tengah')
        ->assertJsonPath('data.operasional.status_igd_24jam', true)
        ->assertJsonMissingPath('data.operasional.rawat_inap');

    $this->getJson(route('api.v1.puskesmas.show', ['puskesmas' => 999999]))
        ->assertNotFound();

    $this->getJson(route('api.v1.puskesmas.index', [
        'kecamatan_id' => $kecA->id,
        'jam_operasional' => 'buka_sekarang',
    ]))->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('features.0.properties.nama_puskesmas', 'Puskesmas Bogor Tengah');

    $this->getJson(route('api.v1.puskesmas.index', [
        'jam_operasional' => 'pagi',
    ]))->assertOk()
        ->assertJsonPath('count', 2);

    $this->getJson(route('api.v1.puskesmas.nearest', ['lat' => -6.595, 'lng' => 106.795, 'limit' => 99]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('limit');

    $this->getJson(route('api.v1.puskesmas.radius', ['lat' => -6.595, 'lng' => 106.795, 'radius' => 50]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('radius');
});

test('nearest and radius spatial endpoints use geodesic postgis distance and buffer geometry', function () {
    $kec = Kecamatan::factory()->withPolygon()->create();

    $near = Puskesmas::factory()->create([
        'kecamatan_id' => $kec->id,
        'nama_puskesmas' => 'Puskesmas Terdekat',
        'x_long' => 106.7960,
        'y_lat' => -6.5960,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $near->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $near->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $near->id]);

    $far = Puskesmas::factory()->create([
        'kecamatan_id' => $kec->id,
        'nama_puskesmas' => 'Puskesmas Jauh',
        'x_long' => 106.8450,
        'y_lat' => -6.6450,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $far->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $far->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $far->id]);

    $nearestResponse = $this->getJson(route('api.v1.puskesmas.nearest', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'limit' => 2,
    ]));

    $nearestResponse->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('features.0.properties.nama_puskesmas', 'Puskesmas Terdekat');

    $radiusResponse = $this->getJson(route('api.v1.puskesmas.radius', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'radius' => 1000,
    ]));

    $radiusResponse->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('features.0.properties.nama_puskesmas', 'Puskesmas Terdekat')
        ->assertJsonPath('meta.buffer_geometry.type', 'Polygon');
});

test('recommendation endpoint enforces kota bogor polygon boundary and computes maut top 3', function () {
    $kec = Kecamatan::factory()->withPolygon()->create();

    $p1 = Puskesmas::factory()->create([
        'kecamatan_id' => $kec->id,
        'nama_puskesmas' => 'Puskesmas Darurat Utama',
        'x_long' => 106.7960,
        'y_lat' => -6.5960,
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $p1->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $p1->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $p1->id, 'total_pasien_bulanan' => 2000]);

    $p2 = Puskesmas::factory()->create([
        'kecamatan_id' => $kec->id,
        'nama_puskesmas' => 'Puskesmas Reguler Terdekat',
        'x_long' => 106.7952,
        'y_lat' => -6.5952,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $p2->id, 'status_igd_24jam' => false]);
    TenagaMedis::factory()->create(['puskesmas_id' => $p2->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $p2->id, 'total_pasien_bulanan' => 1800]);

    $outsideResponse = $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.2000,
        'lng' => 106.8166,
        'scenario' => 'darurat',
    ]);

    $outsideResponse->assertUnprocessable()
        ->assertJsonValidationErrors('lat');

    $validResponse = $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'scenario' => 'darurat',
    ]);

    $validResponse->assertOk()
        ->assertJsonPath('scenario', 'darurat')
        ->assertJsonPath('total_evaluated', 1)
        ->assertJsonPath('recommendations.0.rank', 1)
        ->assertJsonPath('recommendations.0.facility.nama_puskesmas', 'Puskesmas Darurat Utama');

    $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'scenario' => 'pemda',
    ])->assertForbidden();

    $dinkesUser = User::factory()->pemerintah()->create();

    $this->actingAs($dinkesUser)
        ->postJson(route('api.v1.rekomendasi'), [
            'lat' => -6.5950,
            'lng' => 106.7950,
            'scenario' => 'pemda',
        ])
        ->assertOk()
        ->assertJsonPath('scenario', 'pemda');

    $outsideRadiusFacility = Puskesmas::factory()->create([
        'kecamatan_id' => $kec->id,
        'nama_puskesmas' => 'Puskesmas Luar Radius',
        'x_long' => 106.8450,
        'y_lat' => -6.6450,
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $outsideRadiusFacility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $outsideRadiusFacility->id]);
    KunjunganPasien::factory()->create(['puskesmas_id' => $outsideRadiusFacility->id, 'total_pasien_bulanan' => 500]);

    $filteredResponse = $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'scenario' => 'reguler',
        'radius' => 1000,
    ]);

    $filteredResponse->assertOk()
        ->assertJsonPath('radius_meters', 1000)
        ->assertJsonCount(2, 'recommendations')
        ->assertJsonPath('recommendations.0.raw.crowd', 211.76);

    $inactiveDinkes = User::factory()->pemerintah()->inactive()->create();
    $this->actingAs($inactiveDinkes)
        ->postJson(route('api.v1.rekomendasi'), [
            'lat' => -6.5950,
            'lng' => 106.7950,
            'scenario' => 'pemda',
        ])
        ->assertForbidden();

    // Remove the only IGD 24 Jam facility inside 1 km to test emergency fallback and empty-radius response.
    $p1->operasional()->update(['status_igd_24jam' => false]);

    $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'scenario' => 'darurat',
        'radius' => 1000,
    ])->assertOk()
        ->assertJsonPath('recommendations.0.facility.nama_puskesmas', 'Puskesmas Reguler Terdekat');

    $this->postJson(route('api.v1.rekomendasi'), [
        'lat' => -6.6250,
        'lng' => 106.8250,
        'scenario' => 'reguler',
        'radius' => 1000,
    ])->assertOk()
        ->assertJsonPath('total_evaluated', 0)
        ->assertJsonCount(0, 'recommendations');
});

test('public facility detail endpoint returns latest 12 months visit history ordered chronologically', function () {
    $kec = Kecamatan::factory()->create();
    $facility = Puskesmas::factory()->create(['kecamatan_id' => $kec->id]);
    Operasional::factory()->create(['puskesmas_id' => $facility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facility->id]);

    for ($month = 1; $month <= 12; $month++) {
        KunjunganPasien::factory()->create([
            'puskesmas_id' => $facility->id,
            'tahun' => 2025,
            'bulan' => $month,
            'total_pasien_bulanan' => 400 + ($month * 10),
        ]);
    }

    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facility->id,
        'tahun' => 2024,
        'bulan' => 12,
        'total_pasien_bulanan' => 300,
    ]);

    $response = $this->getJson(route('api.v1.puskesmas.show', ['puskesmas' => $facility->id]));

    $response->assertOk()
        ->assertJsonCount(12, 'data.riwayat_kunjungan')
        ->assertJsonPath('data.riwayat_kunjungan.0.tahun', 2025)
        ->assertJsonPath('data.riwayat_kunjungan.0.bulan', 1)
        ->assertJsonPath('data.riwayat_kunjungan.11.bulan', 12)
        ->assertJsonPath('data.kunjungan_terbaru.bulan', 12);
});

test('nearest and radius endpoints respect tahun parameter for visits and psw scores', function () {
    $kecamatan = Kecamatan::factory()->withPolygon()->create();

    $facilityA = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P32718801',
        'nama_puskesmas' => 'Puskesmas Tahun Dekat A',
        'x_long' => 106.7955,
        'y_lat' => -6.5955,
        'jumlah_posyandu' => 20,
        'jumlah_sekolah' => 20,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $facilityA->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facilityA->id]);

    $facilityB = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P32718802',
        'nama_puskesmas' => 'Puskesmas Tahun Dekat B',
        'x_long' => 106.7970,
        'y_lat' => -6.5970,
        'jumlah_posyandu' => 20,
        'jumlah_sekolah' => 20,
    ]);
    Operasional::factory()->create(['puskesmas_id' => $facilityB->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facilityB->id]);

    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facilityA->id,
        'tahun' => 2025,
        'bulan' => 1,
        'total_pasien_bulanan' => 850,
    ]);
    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facilityB->id,
        'tahun' => 2025,
        'bulan' => 1,
        'total_pasien_bulanan' => 100,
    ]);
    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facilityA->id,
        'tahun' => 2026,
        'bulan' => 1,
        'total_pasien_bulanan' => 100,
    ]);
    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facilityB->id,
        'tahun' => 2026,
        'bulan' => 1,
        'total_pasien_bulanan' => 850,
    ]);

    // Simpan skor PSW berbasis tahun 2026 di DB untuk memastikan filter tahun tetap menghitung ulang dinamis.
    app(WorkloadService::class)->recalculateAndPersistScores(2026);

    $nearest2025 = $this->getJson(route('api.v1.puskesmas.nearest', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'limit' => 2,
        'tahun' => 2025,
    ]))->assertOk()
        ->assertJsonPath('count', 2);

    $nearestFeatures2025 = collect($nearest2025->json('features'))->keyBy('properties.kode_puskesmas');

    expect((int) $nearestFeatures2025['P32718801']['properties']['total_pasien_bulanan'])->toBe(850)
        ->and($nearestFeatures2025['P32718801']['properties']['status_kepadatan'])->toBe('Padat')
        ->and((float) $nearestFeatures2025['P32718801']['properties']['skor_psw'])->toBe(0.2)
        ->and((float) $nearestFeatures2025['P32718802']['properties']['skor_psw'])->toBe(0.0);

    $nearest2026 = $this->getJson(route('api.v1.puskesmas.nearest', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'limit' => 2,
        'tahun' => 2026,
    ]))->assertOk()
        ->assertJsonPath('count', 2);

    $nearestFeatures2026 = collect($nearest2026->json('features'))->keyBy('properties.kode_puskesmas');

    expect((int) $nearestFeatures2026['P32718801']['properties']['total_pasien_bulanan'])->toBe(100)
        ->and($nearestFeatures2026['P32718801']['properties']['status_kepadatan'])->toBe('Rendah')
        ->and((float) $nearestFeatures2026['P32718801']['properties']['skor_psw'])->toBe(0.0)
        ->and((float) $nearestFeatures2026['P32718802']['properties']['skor_psw'])->toBe(0.2);

    $radius2025 = $this->getJson(route('api.v1.puskesmas.radius', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'radius' => 3000,
        'tahun' => 2025,
    ]))->assertOk()
        ->assertJsonPath('count', 2);

    $radiusFeatures2025 = collect($radius2025->json('features'))->keyBy('properties.kode_puskesmas');

    expect((int) $radiusFeatures2025['P32718801']['properties']['total_pasien_bulanan'])->toBe(850)
        ->and($radiusFeatures2025['P32718801']['properties']['status_kepadatan'])->toBe('Padat')
        ->and((float) $radiusFeatures2025['P32718801']['properties']['skor_psw'])->toBe(0.2)
        ->and((int) $radiusFeatures2025['P32718802']['properties']['total_pasien_bulanan'])->toBe(100)
        ->and($radiusFeatures2025['P32718802']['properties']['status_kepadatan'])->toBe('Rendah')
        ->and((float) $radiusFeatures2025['P32718802']['properties']['skor_psw'])->toBe(0.0);

    $this->getJson(route('api.v1.puskesmas.nearest', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'limit' => 2,
        'tahun' => 1999,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors('tahun');

    $this->getJson(route('api.v1.puskesmas.radius', [
        'lat' => -6.5950,
        'lng' => 106.7950,
        'radius' => 3000,
        'tahun' => 1999,
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors('tahun');
});
