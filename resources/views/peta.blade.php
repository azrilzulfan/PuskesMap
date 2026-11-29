@component('layouts.map', ['title' => 'Peta Interaktif Puskesmas Kota Bogor - PuskesMap'])
    <main id="main-content" tabindex="-1" class="relative h-dvh w-screen overflow-hidden bg-[var(--surface)]">
        {{-- Kanvas Peta Penuh OneMap & Kontrol Kanan --}}
        @include('map.partials.map-canvas')

        {{-- Single Contextual Left Drawer (Bottom Sheet di Layar Kecil) --}}
        @include('map.partials.drawer')
    </main>

    {{-- Modal Detail Puskesmas & Kelengkapan 9 Nakes --}}
    @include('map.partials.detail-modal')

    {{-- Payload JSON Data Puskesmas & Konfigurasi API untuk Modul JS Peta --}}
    <script id="puskesmas-data" type="application/json">
        {!! json_encode($puskesmas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
    </script>
    <script id="map-config" type="application/json">
        {!! json_encode([
            'bogorCenter' => $bogorCenter,
            'canUsePemda' => $canUsePemda,
            'rekomendasiUrl' => route('api.v1.rekomendasi'),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
    </script>
@endcomponent
