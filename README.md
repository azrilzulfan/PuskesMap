# PuskesMap — WebGIS SDSS Puskesmas Kota Bogor

Aplikasi **Spatial Decision Support System (SDSS)** berbasis **Laravel 13 (PHP 8.4)** dan **PostgreSQL + PostGIS** untuk memetakan 25 Puskesmas Induk di 6 Kecamatan Kota Bogor, menyajikan pencarian radius geodetik + perankingan **Top-3 MAUT** bagi masyarakat, serta analitik kewilayahan **PSW-Index**, rasio kecukupan `1 : 30.000` (Permenkes 19/2024 Pasal 10), dan deteksi *blank spot* bagi Dinas Kesehatan Kota Bogor.

## Teknologi Utama

- **Backend:** Laravel 13 (`PHP 8.4`), PostgreSQL + PostGIS (`ST_Distance`, `ST_DWithin`, `ST_Contains`, `ST_Buffer`, `ST_Transform` UTM 48S `EPSG:32748`, `ST_AsGeoJSON(geom, 6)`), `barryvdh/laravel-dompdf`, Pest 5.3, Laravel Pint.
- **Frontend:** Laravel Blade + `<x-ui.*>`, Tailwind CSS v4, Vite 8, Alpine.js, Leaflet.js 1.9.4, Chart.js 4, Lucide Icons.
- **Database & Deploy:** Supabase Cloud PostgreSQL/PostGIS (`ap-southeast-1`) & target deploy kontainer Docker (Vercel Container Runtime / portabel Docker Compose).

## Dokumentasi Resmi

- [Panduan Kolaborasi Tim (`docs/TEAM_GUIDE.md`)](./docs/TEAM_GUIDE.md)
- [Spesifikasi Produk (`docs/specs/PRODUCT_SPEC.md`)](./docs/specs/PRODUCT_SPEC.md)
- [Spesifikasi Teknis & API (`docs/specs/TECH_SPEC.md`)](./docs/specs/TECH_SPEC.md)
- [Spesifikasi Desain & UX (`docs/specs/DESIGN_SPEC.md`)](./docs/specs/DESIGN_SPEC.md)
- [Aturan UI & Aksesibilitas (`docs/specs/UI_RULES.md`)](./docs/specs/UI_RULES.md)
- [Panduan SQL & Validasi PostGIS (`docs/sql/00_PANDUAN.md`)](./docs/sql/00_PANDUAN.md)

## Menjalankan Lokal & Pengujian

1. Salin `.env.example` ke `.env` (koneksi database utama/Supabase) dan `.env.testing.example` ke `.env.testing` (isolasi database uji lokal `puskesmap_test` agar pengujian tidak memodifikasi database live).
2. Pasang dependensi & bangun aset:
   ```bash
   composer install
   npm.cmd install
   npm.cmd run build
   ```
3. Jalankan migrasi & seeder dataset resmi 2025–2026:
   ```bash
   php artisan migrate --seed
   ```
4. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   npm.cmd run dev
   ```
5. Jalankan verifikasi kode & tes otomatis (gunakan PostgreSQL + PostGIS di `.env.testing`):
   ```bash
   php vendor/bin/pint --test
   php artisan test
   ```
