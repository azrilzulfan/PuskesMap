<?php

use App\Enums\CrowdStatus;
use App\Models\Kecamatan;
use App\Models\KunjunganPasien;
use App\Models\Operasional;
use App\Models\Puskesmas;
use App\Models\TenagaMedis;
use App\Models\User;

test('map page returns successful response for public users', function () {
    $response = $this->get(route('peta'));

    $response->assertOk();
    $response->assertSee('Peta Interaktif Puskesmas');
    $response->assertSee('Daftar Faskes');
    $response->assertSee('Rekomendasi');
    $response->assertSee('Rekomendasi Puskesmas');
    $response->assertSee('Terbaik dari titik acuan');
    $response->assertSee('modal-faskes-detail');
    $response->assertSee('modal-nakes-grid');
    $response->assertSee('filter-active-badge');
    $response->assertSee('ref-precision-status');
    $response->assertSee('ref-precision-coords');
    $response->assertSee('btn-geo-radius');
    $response->assertSee('id="map-floating-card"', false);
    $response->assertSee('id="map-drawer"', false);
    $response->assertSee('id="btn-toggle-drawer"', false);
    $response->assertSee('data-filter-chip="buka_sekarang"', false);
    $response->assertSee('Buka Sekarang');
    $response->assertSee('id="gis-reset-view"', false);
    $response->assertSee('viewport-fit=cover', false);
    $response->assertSee('Lewati ke peta dan daftar puskesmas');
    $response->assertSee('id="main-content"', false);
    $response->assertSee('aria-controls="subtab-content-faskes"', false);
    $response->assertSee('aria-controls="subtab-content-maut"', false);
    $response->assertSee('role="dialog"', false);
    $response->assertSee('aria-modal="true"', false);
    $response->assertSee('id="nav-preview-panel"', false);
    $response->assertSee('id="nav-live-banner"', false);
    $response->assertSee('id="nav-live-hud"', false);
    $response->assertSee('id="btn-start-live-nav"', false);
    $response->assertSee('id="modal-route-btn"', false);
    $response->assertSee('Mulai Navigasi Live');
    $response->assertDontSee('id="left-filter-panel"', false);
    $response->assertDontSee('id="map-sidebar"', false);
    $response->assertDontSee('BPJS');

    // Pastikan fitur analitik internal Dinkes tidak tampil di halaman publik
    $response->assertDontSee('DASBOR ANALITIK SPASIAL DINAS KESEHATAN');
    $response->assertDontSee('Beban Wilayah (PSW)');
    $response->assertDontSee('panel-dinkes');
    $response->assertDontSee('tab-nav-dinkes');
});

test('legacy map route redirects to peta route', function () {
    $response = $this->get('/map');

    $response->assertRedirect(route('peta'));
});

test('map page loads database facilities and translates crowd status labels for frontend js', function () {
    $kecamatan = Kecamatan::factory()->withPolygon()->create([
        'nama_kecamatan' => 'Bogor Barat',
        'jumlah_penduduk' => 238420,
    ]);

    $facility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P32710001',
        'nama_puskesmas' => 'Puskesmas Uji Peta',
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $facility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facility->id]);
    KunjunganPasien::factory()->create([
        'puskesmas_id' => $facility->id,
        'total_pasien_bulanan' => 425,
        'kapasitas_maksimal_bulanan' => 850,
        'persentase_keramaian' => 50.0,
        'status_kepadatan' => CrowdStatus::Rendah,
    ]);

    $response = $this->get(route('peta'));

    $response->assertOk()
        ->assertSee('Puskesmas Uji Peta')
        ->assertSee('"Dokter":3', false)
        ->assertSee('"Farmasi":2', false)
        ->assertSee('"crowd":"Sepi"', false);
});

test('public map page hides pemda scenario and rawat inap filter while authenticated dinkes sees pemda', function () {
    $kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Bogor Tengah']);

    $igdFacility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P3271040101',
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $igdFacility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $igdFacility->id]);

    $guestResponse = $this->get(route('peta'));
    $guestResponse->assertOk()
        ->assertSee('IGD 24 Jam (1)')
        ->assertSee('id="btn-basemap-osm"', false)
        ->assertSee('id="btn-basemap-grey"', false)
        ->assertDontSee('Rawat Inap')
        ->assertDontSee('value="pemda"', false)
        ->assertDontSee('Evaluasi Pemda');

    $dinkesUser = User::factory()->pemerintah()->create();
    $this->actingAs($dinkesUser)
        ->get(route('peta'))
        ->assertOk()
        ->assertSee('value="pemda"', false)
        ->assertSee('Evaluasi Pemda');
});

test('puskesmas detail page displays visitor-friendly profile, minimalist photo switcher, and available services', function () {
    $kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Tanah Sareal']);

    $facility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P3271060101',
        'nama_puskesmas' => 'Puskesmas Tanah Sareal',
        'website_url' => 'https://dinkes.kotabogor.go.id/puskesmas-tanah-sareal',
        'jumlah_posyandu' => 30,
        'jumlah_sekolah' => 18,
        'skor_psw' => 0.31,
    ]);
    Operasional::factory()->igd24Jam()->create([
        'puskesmas_id' => $facility->id,
        'kontak_darurat' => '0251-8312345',
    ]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facility->id]);

    for ($month = 1; $month <= 12; $month++) {
        KunjunganPasien::factory()->create([
            'puskesmas_id' => $facility->id,
            'tahun' => 2025,
            'bulan' => $month,
            'total_pasien_bulanan' => 500 + $month,
        ]);
    }

    $response = $this->get(route('puskesmas.show', ['kode_puskesmas' => 'P3271060101']));

    $response->assertOk()
        ->assertSee('viewport-fit=cover', false)
        ->assertSee('Lewati ke konten utama')
        ->assertSee('id="main-content"', false)
        ->assertSee('Puskesmas Tanah Sareal')
        ->assertSee('P3271060101')
        ->assertSee('Kec. Tanah Sareal')
        ->assertSee('0251-8312345')
        ->assertSee('https://dinkes.kotabogor.go.id/puskesmas-tanah-sareal', false)
        ->assertSee('images/puskesmas/21_Tanah sereal/21.jpg', false)
        ->assertSee('Foto sebelumnya')
        ->assertSee('Foto selanjutnya')
        ->assertSee('touch-pan-y', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('Layanan Kesehatan Tersedia')
        ->assertSee('Dokter Umum')
        ->assertDontSee('id="visitTrendChart"', false)
        ->assertDontSee('Indeks Beban Kerja');

    $this->get('/puskesmas/TIDAK_ADA')->assertNotFound();
});

test('puskesmas detail page links route button to in-app map route preview and deep-link loads cleanly', function () {
    $kecamatan = Kecamatan::factory()->create(['nama_kecamatan' => 'Bogor Tengah']);

    $facility = Puskesmas::factory()->create([
        'kecamatan_id' => $kecamatan->id,
        'kode_puskesmas' => 'P3271040101',
        'nama_puskesmas' => 'Puskesmas Bogor Tengah',
    ]);
    Operasional::factory()->igd24Jam()->create(['puskesmas_id' => $facility->id]);
    TenagaMedis::factory()->create(['puskesmas_id' => $facility->id]);

    $this->get(route('puskesmas.show', ['kode_puskesmas' => 'P3271040101']))
        ->assertOk()
        ->assertSee(route('peta', ['rute' => 'P3271040101']), false)
        ->assertSee('Petunjuk Rute');

    $this->get(route('peta', ['rute' => 'P3271040101']))
        ->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('id="nav-preview-panel"', false)
        ->assertSee('id="nav-preview-handle"', false)
        ->assertSee('id="btn-toggle-preview-steps"', false)
        ->assertSee('id="nav-live-banner"', false)
        ->assertSee('id="nav-live-hud"', false)
        ->assertSee('id="btn-start-live-nav"', false)
        ->assertSee('id="btn-nav-notify"', false)
        ->assertSee('id="btn-nav-overview"', false)
        ->assertSee('id="btn-nav-recenter"', false)
        ->assertSee('id="nav-resume-banner"', false)
        ->assertSee('Puskesmas Bogor Tengah');
});
