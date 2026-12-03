import { escapeHtml } from '../map/utils.js';
import { drawStreetRoute } from '../shared/routing.js';

const POPUP_OPTIONS = {
    maxWidth: 290,
    autoPanPaddingTopLeft: [16, 60],
    autoPanPaddingBottomRight: [16, 110],
};

const SPECTRUM_COLORS = {
    Tinggi: '#DC2626',
    Ideal: '#16A34A',
    Rendah: '#2563EB',
};

const ROAD_COLORS = {
    'Sangat Dekat': '#0A6663',
    Dekat: '#157347',
    Sedang: '#2563EB',
    Jauh: '#B54708',
    'Sangat Jauh': '#B42318',
};

/**
 * Inisialisasi peta tematik internal Dinkes & simulator MAUT Pemda pada /analitik/peta.
 */
export function initAnalyticsMap() {
    const L = window.L;
    const configEl = document.getElementById('analytics-map-config');
    const mapContainer = document.getElementById('internal-leaflet-map');
    if (!L || !configEl || !mapContainer) {
        return;
    }

    let config;
    try {
        config = JSON.parse(configEl.textContent || '{}');
    } catch {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urls = config.urls || {};
    const bogorCenter = config.bogorCenter || { lat: -6.597147, lng: 106.806039 };
    const isAdminUser = Boolean(config.isAdminUser);

    let activeYear = Number(config.activeYear || 2025);
    let hasExplicitBuffer = Boolean(config.hasExplicitBuffer);
    let selectedDistrict = config.selectedDistrictId ? String(config.selectedDistrictId) : '';
    let activeDistrictGeo = null;
    let pickMode = false;
    let selectedFacilityId = null;
    let lastMautOrigin = null;
    let lastMautRecs = [];

    let currentCoverage = config.coverage || {};
    let currentEquity = config.equity || {};
    let currentWorkload = config.workload || {};
    let districtBoundaries = null;
    let allFacilityFeatures = [];
    let currentFacilityFeatures = [];
    const pswMarkerById = new Map();

    const controllers = {
        coverage: null,
        roadAccess: null,
        jalanUtama: null,
        maut: null,
        mautRoute: null,
        year: null,
        facilities: null,
    };

    function nextSignal(key) {
        if (controllers[key]) {
            controllers[key].abort();
        }
        controllers[key] = new AbortController();

        return controllers[key].signal;
    }

    function abortAllPending() {
        Object.keys(controllers).forEach((key) => {
            if (controllers[key]) {
                controllers[key].abort();
                controllers[key] = null;
            }
        });
    }

    const els = {
        kpiCoverageLabel: document.getElementById('kpi-coverage-label'),
        kpiCoveragePct: document.getElementById('kpi-coverage-pct'),
        kpiFacilityCount: document.getElementById('kpi-facility-count'),
        kpiBlankspotKm2: document.getElementById('kpi-blankspot-km2'),
        kpiAvgPsw: document.getElementById('kpi-avg-psw'),
        btnLinkAnalitik: document.getElementById('btn-link-analitik'),
        btnExportCsv: document.getElementById('btn-export-csv'),
        btnExportPdf: document.getElementById('btn-export-pdf'),
        basemapOsm: document.getElementById('basemap-osm'),
        basemapGrey: document.getElementById('basemap-grey'),
        yearSelect: document.getElementById('year-filter-select'),
        districtSelect: document.getElementById('district-focus-select'),
        btnReset: document.getElementById('btn-reset-internal-map'),
        pickBanner: document.getElementById('pick-point-banner'),
        btnCancelPick: document.getElementById('btn-cancel-pick'),
        legendTitle: document.getElementById('legend-primary-title'),
        legendPrimary: document.getElementById('legend-primary-items'),
        legendExtra: document.getElementById('legend-extra-items'),
        loadingStatus: document.getElementById('layer-loading-status'),
        toggleEquity: document.getElementById('toggle-equity'),
        togglePsw: document.getElementById('toggle-psw'),
        toggleCoverage: document.getElementById('toggle-coverage'),
        coverageBufferSelect: document.getElementById('coverage-buffer-select'),
        toggleRoadAccess: document.getElementById('toggle-road-access'),
        toggleJalanUtama: document.getElementById('toggle-jalan-utama'),
        mautScenario: document.getElementById('maut-scenario'),
        mautRadius: document.getElementById('maut-radius'),
        btnPickPoint: document.getElementById('btn-pick-point'),
        btnRunCenterMaut: document.getElementById('btn-run-center-maut'),
        mautResults: document.getElementById('maut-results'),
        selBox: document.getElementById('selected-facility-box'),
        btnCloseSelBox: document.getElementById('btn-close-facility-box'),
        selCode: document.getElementById('sel-code'),
        selName: document.getElementById('sel-name'),
        selMeta: document.getElementById('sel-meta'),
        selPsw: document.getElementById('sel-psw'),
        selNakes: document.getElementById('sel-nakes'),
        selVisits: document.getElementById('sel-visits'),
        selAdminLink: document.getElementById('sel-admin-link'),
    };

    const map = L.map(mapContainer, {
        center: [Number(bogorCenter.lat), Number(bogorCenter.lng)],
        zoom: 12,
        zoomControl: true,
    });

    // Pisahkan pane layer agar poligon cakupan/jalan tidak pernah menutupi klik pada titik Puskesmas.
    const paneZIndexes = {
        equityPane: 405,
        coveragePane: 410,
        roadAccessPane: 415,
        jalanUtamaPane: 420,
        routePane: 430,
        pswMarkersPane: 445,
        mautOverlayPane: 455,
    };
    Object.entries(paneZIndexes).forEach(([paneName, zIndex]) => {
        const pane = map.createPane(paneName);
        pane.style.zIndex = String(zIndex);
    });

    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    });

    // Pakai OSM dengan filter grayscale CSS agar mode abu-abu bebas watermark API key.
    const greyLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
        className: 'basemap-grey-tiles',
    });

    osmLayer.addTo(map);

    const groups = {
        equity: L.layerGroup().addTo(map),
        coverage: L.layerGroup(),
        roadAccess: L.layerGroup(),
        jalanUtama: L.layerGroup(),
        pswMarkers: L.layerGroup().addTo(map),
        mautRoute: L.layerGroup().addTo(map),
        mautOverlay: L.layerGroup().addTo(map),
    };

    function setLoading(text) {
        if (els.loadingStatus) {
            els.loadingStatus.textContent = text;
        }
    }

    function setActiveBasemap(mode) {
        if (mode === 'grey') {
            if (map.hasLayer(osmLayer)) map.removeLayer(osmLayer);
            if (!map.hasLayer(greyLayer)) greyLayer.addTo(map);
        } else {
            if (map.hasLayer(greyLayer)) map.removeLayer(greyLayer);
            if (!map.hasLayer(osmLayer)) osmLayer.addTo(map);
        }

        const activeClasses = ['bg-[var(--accent)]', 'text-white'];
        const inactiveClasses = ['bg-surface-mint', 'text-primary-dark', 'hover:bg-card-mint'];

        if (els.basemapOsm && els.basemapGrey) {
            if (mode === 'grey') {
                els.basemapGrey.classList.add(...activeClasses);
                els.basemapGrey.classList.remove(...inactiveClasses);
                els.basemapOsm.classList.remove(...activeClasses);
                els.basemapOsm.classList.add(...inactiveClasses);
            } else {
                els.basemapOsm.classList.add(...activeClasses);
                els.basemapOsm.classList.remove(...inactiveClasses);
                els.basemapGrey.classList.remove(...activeClasses);
                els.basemapGrey.classList.add(...inactiveClasses);
            }
        }
    }

    function syncHeaderExportLinks() {
        const bufferKm = els.coverageBufferSelect?.value || '1.5';
        const params = new URLSearchParams();
        if (selectedDistrict) {
            params.set('kecamatan_id', selectedDistrict);
        }
        if (hasExplicitBuffer) {
            params.set('buffer_km', bufferKm);
        }
        if (activeYear) {
            params.set('tahun', String(activeYear));
        }

        const qs = params.toString();
        const suffix = qs ? `?${qs}` : '';

        if (els.btnLinkAnalitik && urls.analytics) {
            els.btnLinkAnalitik.href = `${urls.analytics}${suffix}`;
        }
        if (els.btnExportCsv && urls.csv) {
            els.btnExportCsv.href = `${urls.csv}${suffix}`;
        }
        if (els.btnExportPdf && urls.pdf) {
            els.btnExportPdf.href = `${urls.pdf}${suffix}`;
        }

        const pageUrl = `${window.location.pathname}${suffix}`;
        window.history.replaceState({}, '', pageUrl);
    }

    function updateCoverageKpis(coveragePayload) {
        const bufferKm = Number(els.coverageBufferSelect?.value || 1.5);
        const districts = coveragePayload?.per_kecamatan || [];
        let coveredPct = Number(coveragePayload?.summary?.persentase_terlayani || 0);
        let blankspotKm2 = Number(coveragePayload?.summary?.blankspot_km2 || 0);
        let scopeSuffix = '';

        if (selectedDistrict) {
            const matched = districts.find((d) => String(d.kecamatan_id) === String(selectedDistrict));
            if (matched) {
                coveredPct = Number(matched.persentase_terlayani || 0);
                blankspotKm2 = Number(matched.blankspot_km2 || 0);
                scopeSuffix = ` · ${matched.nama_kecamatan}`;
            }
        }

        if (els.kpiCoverageLabel) {
            els.kpiCoverageLabel.textContent = `Terlayani (${bufferKm.toFixed(1)} km${scopeSuffix})`;
        }
        if (els.kpiCoveragePct) {
            els.kpiCoveragePct.textContent = `${coveredPct.toFixed(1)}%`;
        }
        if (els.kpiBlankspotKm2) {
            els.kpiBlankspotKm2.innerHTML = `${blankspotKm2.toFixed(2)} <span class="text-sm font-bold text-[var(--text-muted)]">km&sup2;</span>`;
        }
    }

    function updateWorkloadKpis(workloadPayload, equityPayload) {
        const totalFacilities = selectedDistrict
            ? (workloadPayload?.features || []).length
            : Number(equityPayload?.city_totals?.puskesmas_count ?? (workloadPayload?.features || []).length);

        const avgPsw = Number(workloadPayload?.summary?.average_score ?? 0);

        if (els.kpiFacilityCount) {
            els.kpiFacilityCount.textContent = `${totalFacilities} Unit`;
        }
        if (els.kpiAvgPsw) {
            els.kpiAvgPsw.textContent = avgPsw.toFixed(2);
        }
    }

    function legendChip(colorHex, label, square = false) {
        const radiusClass = square ? 'rounded-sm' : 'rounded-full';

        return `<span class="inline-flex items-center gap-1.5"><span class="size-2.5 ${radiusClass}" style="background:${escapeHtml(colorHex)}"></span>${escapeHtml(label)}</span>`;
    }

    function updateLegend() {
        const pswActive = Boolean(els.togglePsw?.checked);
        const equityActive = Boolean(els.toggleEquity?.checked);
        const coverageActive = Boolean(els.toggleCoverage?.checked);
        const roadActive = Boolean(els.toggleRoadAccess?.checked);
        const jalanActive = Boolean(els.toggleJalanUtama?.checked);

        if (els.legendTitle && els.legendPrimary) {
            if (pswActive) {
                els.legendTitle.textContent = `Legenda Beban Kerja (${activeYear})`;
                els.legendPrimary.innerHTML = [
                    legendChip(SPECTRUM_COLORS.Tinggi, 'Tinggi (>= 0,70)'),
                    legendChip(SPECTRUM_COLORS.Ideal, 'Ideal (0,40–0,69)'),
                    legendChip(SPECTRUM_COLORS.Rendah, 'Rendah (< 0,40)'),
                ].join('');
            } else if (equityActive) {
                els.legendTitle.textContent = 'Legenda Pemerataan Kecamatan (1:30.000)';
                els.legendPrimary.innerHTML = [
                    legendChip('#0A6663', 'Tercukupi (Kurang 0)', true),
                    legendChip('#B54708', 'Kurang Fasilitas', true),
                ].join('');
            } else {
                els.legendTitle.textContent = 'Legenda Peta Analisis';
                els.legendPrimary.innerHTML = '<span class="text-[var(--text-muted)]">Aktifkan salah satu lapisan peta untuk melihat simbol.</span>';
            }
        }

        if (!els.legendExtra) {
            return;
        }

        const extraItems = [];
        if (pswActive && equityActive) {
            extraItems.push(legendChip('#0A6663', 'Rasio Tercukupi', true));
            extraItems.push(legendChip('#B54708', 'Rasio Kurang', true));
        }
        if (coverageActive) {
            const bufferKm = Number(els.coverageBufferSelect?.value || 1.5).toFixed(1).replace('.', ',');
            extraItems.push(legendChip('#0A6663', `Terjangkau ${bufferKm} km`, true));
            extraItems.push(legendChip('#B42318', 'Belum Terjangkau', true));
        }
        if (roadActive) {
            Object.entries(ROAD_COLORS).forEach(([label, color]) => {
                extraItems.push(legendChip(color, `Jalan: ${label}`, true));
            });
        }
        if (jalanActive) {
            extraItems.push(legendChip('#4E5D6C', 'Ruas Jalan Utama', true));
        }

        if (extraItems.length > 0) {
            els.legendExtra.innerHTML = extraItems.join('');
            els.legendExtra.classList.remove('hidden');
        } else {
            els.legendExtra.innerHTML = '';
            els.legendExtra.classList.add('hidden');
        }
    }

    function renderEquityLayer() {
        groups.equity.clearLayers();
        if (!els.toggleEquity?.checked || !districtBoundaries?.features?.length) {
            activeDistrictGeo = null;

            return;
        }

        const equityByDistrict = new Map(
            (currentEquity?.districts || []).map((d) => [Number(d.id), d]),
        );

        const featuresToDraw = selectedDistrict
            ? districtBoundaries.features.filter((f) => String(f.properties?.id) === String(selectedDistrict))
            : districtBoundaries.features;

        activeDistrictGeo = L.geoJSON(
            { type: 'FeatureCollection', features: featuresToDraw },
            {
                pane: 'equityPane',
                style: (feature) => {
                    const eq = equityByDistrict.get(Number(feature.properties?.id));
                    const hasDeficit = Number(eq?.deficit ?? 0) > 0;

                    return {
                        color: hasDeficit ? '#B54708' : '#0A6663',
                        weight: 2,
                        fillColor: hasDeficit ? '#FEF3E6' : '#E8F4F2',
                        fillOpacity: 0.28,
                    };
                },
                onEachFeature: (feature, layer) => {
                    const eq = equityByDistrict.get(Number(feature.properties?.id));
                    const name = escapeHtml(feature.properties?.nama_kecamatan || '-');
                    const pop = Number(feature.properties?.jumlah_penduduk || 0).toLocaleString('id-ID');
                    const existing = Number(eq?.puskesmas_count ?? 0);
                    const target = Number(eq?.target_count ?? 0);
                    const deficit = Number(eq?.deficit ?? 0);
                    const avgPsw = Number(eq?.avg_psw_score ?? 0).toFixed(2);

                    layer.bindPopup(
                        `<div class="p-3.5 pr-8 min-w-[210px] text-xs leading-relaxed">
                            <p class="font-bold text-[#111C24]">Kec. ${name}</p>
                            <p class="mt-1">Penduduk: <strong>${pop}</strong> jiwa</p>
                            <p>Tersedia / Target: <strong>${existing} / ${target}</strong> (${deficit > 0 ? `Kurang ${deficit}` : 'Ideal'})</p>
                            <p>Rata-rata Beban (${activeYear}): <strong>${avgPsw}</strong></p>
                        </div>`,
                        POPUP_OPTIONS,
                    );

                    layer.on('click', (e) => {
                        if (pickMode) {
                            layer.closePopup();
                            runMautSimulation(e.latlng.lat, e.latlng.lng);
                        }
                    });
                },
            },
        ).addTo(groups.equity);
    }

    function showFacilityDetailBox(props) {
        if (!els.selBox || !props) {
            return;
        }

        selectedFacilityId = Number(props.id);
        const pswScore = props.skor_psw !== null && props.skor_psw !== undefined ? Number(props.skor_psw).toFixed(2) : '-';
        const spectrum = props.spektrum_beban || '-';
        const nakesPct = props.persentase_kelengkapan_nakes !== null && props.persentase_kelengkapan_nakes !== undefined
            ? `${Number(props.persentase_kelengkapan_nakes).toFixed(1)}%`
            : '-';
        const visits = props.total_pasien_bulanan !== null && props.total_pasien_bulanan !== undefined
            ? Number(props.total_pasien_bulanan).toLocaleString('id-ID')
            : '-';

        if (els.selCode) els.selCode.textContent = props.kode_puskesmas || '-';
        if (els.selName) els.selName.textContent = props.nama_puskesmas || '-';
        if (els.selMeta) els.selMeta.textContent = `${props.nama_kecamatan || '-'} · ${props.alamat || '-'}`;
        if (els.selPsw) els.selPsw.textContent = `${pswScore} (${spectrum})`;
        if (els.selNakes) els.selNakes.textContent = `${nakesPct} (${props.kategori_jumlah_nakes || '-'})`;
        if (els.selVisits) els.selVisits.textContent = `${visits} (${props.status_kepadatan || '-'})`;

        if (els.selAdminLink) {
            if (isAdminUser && urls.operasionalTemplate) {
                els.selAdminLink.href = urls.operasionalTemplate.replace('__ID__', encodeURIComponent(String(props.id)));
                els.selAdminLink.textContent = 'Kelola Data Puskesmas';
            } else if (urls.detailTemplate) {
                els.selAdminLink.href = urls.detailTemplate.replace('__KODE__', encodeURIComponent(String(props.kode_puskesmas || '')));
                els.selAdminLink.textContent = 'Lihat Profil Lengkap';
            }
        }

        els.selBox.classList.remove('hidden');
    }

    function buildFacilityPopupHtml(props) {
        const spectrum = props.spektrum_beban || 'Ideal';
        const pswVal = Number(props.skor_psw ?? 0).toFixed(2);
        const nakesVal = Number(props.persentase_kelengkapan_nakes ?? 0).toFixed(1);
        const visitsVal = Number(props.total_pasien_bulanan ?? 0).toLocaleString('id-ID');

        return `<div class="p-3.5 pr-8 min-w-[220px] text-xs leading-relaxed">
            <p class="font-bold text-[#111C24]">${escapeHtml(props.nama_puskesmas || '-')}</p>
            <p class="text-[#4E5D6C]">Kec. ${escapeHtml(props.nama_kecamatan || '-')}</p>
            <p class="mt-1.5">Beban Kerja (${activeYear}): <strong>${pswVal}</strong> (${escapeHtml(spectrum)})</p>
            <p>Tenaga Kes.: <strong>${nakesVal}%</strong> &middot; Pasien/bln: <strong>${visitsVal}</strong></p>
        </div>`;
    }

    function renderPswMarkers() {
        groups.pswMarkers.clearLayers();
        pswMarkerById.clear();
        if (!els.togglePsw?.checked) {
            return;
        }

        const pswMap = new Map(
            (currentWorkload?.features || []).map((f) => [Number(f.properties?.id), f.properties]),
        );

        const featuresToDraw = selectedDistrict
            ? allFacilityFeatures.filter((f) => String(f.properties?.kecamatan_id) === String(selectedDistrict))
            : allFacilityFeatures;

        currentFacilityFeatures = featuresToDraw;

        featuresToDraw.forEach((feature) => {
            const props = { ...(feature.properties || {}) };
            const workloadProps = pswMap.get(Number(props.id));
            if (workloadProps) {
                props.skor_psw = workloadProps.skor_psw;
                props.spektrum_beban = workloadProps.spektrum;
            }

            const coords = feature.geometry?.coordinates || [0, 0];
            const lat = Number(coords[1]);
            const lng = Number(coords[0]);
            const spectrum = props.spektrum_beban || 'Ideal';
            const fillColor = SPECTRUM_COLORS[spectrum] || SPECTRUM_COLORS.Ideal;

            const marker = L.circleMarker([lat, lng], {
                pane: 'pswMarkersPane',
                radius: 8,
                color: '#FFFFFF',
                weight: 2,
                fillColor,
                fillOpacity: 0.95,
            });

            marker.bindPopup(buildFacilityPopupHtml(props), POPUP_OPTIONS);

            marker.on('click', (e) => {
                if (pickMode) {
                    marker.closePopup();
                    runMautSimulation(e.latlng.lat, e.latlng.lng);

                    return;
                }
                showFacilityDetailBox(props);
            });

            marker.addTo(groups.pswMarkers);
            pswMarkerById.set(Number(props.id), marker);

            if (selectedFacilityId !== null && Number(props.id) === selectedFacilityId && !els.selBox?.classList.contains('hidden')) {
                showFacilityDetailBox(props);
            }
        });
    }

    async function fetchCoveragePayload(signal) {
        const bufferKm = els.coverageBufferSelect?.value || '1.5';
        const params = new URLSearchParams({ buffer_km: bufferKm });
        if (selectedDistrict) {
            params.set('kecamatan_id', selectedDistrict);
        }

        const res = await fetch(`${urls.coverage}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal,
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }

        return res.json();
    }

    async function refreshCoverageKpiOnly() {
        const signal = nextSignal('coverage');
        setLoading('Menghitung cakupan...');
        try {
            const payload = await fetchCoveragePayload(signal);
            currentCoverage = payload;
            updateCoverageKpis(payload);
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            setLoading('Gagal muat cakupan');
        }
    }

    async function toggleCoverageLayer() {
        groups.coverage.clearLayers();
        map.closePopup();
        if (!els.toggleCoverage?.checked) {
            if (map.hasLayer(groups.coverage)) {
                map.removeLayer(groups.coverage);
            }
            updateLegend();

            return;
        }

        const signal = nextSignal('coverage');
        setLoading('Memuat lapisan jangkauan...');
        try {
            const payload = await fetchCoveragePayload(signal);
            currentCoverage = payload;
            updateCoverageKpis(payload);

            L.geoJSON(payload, {
                pane: 'coveragePane',
                style: (feature) => {
                    const isBlankspot = feature.properties?.layer === 'blankspot_zone';

                    return {
                        color: isBlankspot ? '#B42318' : '#0A6663',
                        weight: isBlankspot ? 1.5 : 1,
                        fillColor: isBlankspot ? '#B42318' : '#0A6663',
                        fillOpacity: isBlankspot ? 0.22 : 0.16,
                    };
                },
                onEachFeature: (feature, layer) => {
                    const isBlankspot = feature.properties?.layer === 'blankspot_zone';
                    const title = isBlankspot ? 'Wilayah Belum Terjangkau' : 'Area Terjangkau';
                    const areaKm2 = Number(feature.properties?.area_km2 || 0).toFixed(2);
                    const districtLabel = feature.properties?.nama_kecamatan
                        ? `Kec. ${escapeHtml(feature.properties.nama_kecamatan)}`
                        : 'Kota Bogor';
                    layer.bindPopup(
                        `<div class="p-3.5 pr-8 min-w-[200px] text-xs leading-relaxed">
                            <p class="font-bold text-[#111C24]">${title}</p>
                            <p class="mt-0.5 text-[#4E5D6C]">${districtLabel} &middot; <strong>${areaKm2} km&sup2;</strong></p>
                        </div>`,
                        POPUP_OPTIONS,
                    );
                    layer.on('click', (e) => {
                        if (pickMode) {
                            layer.closePopup();
                            runMautSimulation(e.latlng.lat, e.latlng.lng);
                        }
                    });
                },
            }).addTo(groups.coverage);

            groups.coverage.addTo(map);
            updateLegend();
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            if (els.toggleCoverage) els.toggleCoverage.checked = false;
            updateLegend();
            setLoading('Gagal muat jangkauan');
        }
    }

    async function toggleRoadAccessLayer() {
        groups.roadAccess.clearLayers();
        map.closePopup();
        if (!els.toggleRoadAccess?.checked) {
            if (map.hasLayer(groups.roadAccess)) {
                map.removeLayer(groups.roadAccess);
            }
            updateLegend();

            return;
        }

        const signal = nextSignal('roadAccess');
        setLoading('Memuat zona akses jalan...');
        try {
            const endpoint = selectedDistrict
                ? `${urls.roadAccess}?kecamatan_id=${encodeURIComponent(selectedDistrict)}`
                : urls.roadAccess;

            const res = await fetch(endpoint, { headers: { Accept: 'application/json' }, signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const payload = await res.json();

            L.geoJSON(payload, {
                pane: 'roadAccessPane',
                style: (feature) => {
                    const cat = feature.properties?.kategori_jangkauan || 'Sedang';
                    const color = ROAD_COLORS[cat] || '#2563EB';

                    return {
                        color,
                        weight: 1.2,
                        fillColor: color,
                        fillOpacity: 0.28,
                    };
                },
                onEachFeature: (feature, layer) => {
                    const props = feature.properties || {};
                    layer.bindPopup(
                        `<div class="p-3.5 pr-8 min-w-[210px] text-xs leading-relaxed">
                            <p class="font-bold text-[#111C24]">Akses Jalan: ${escapeHtml(props.kategori_jangkauan || '-')}</p>
                            <p class="mt-0.5">Kecamatan: ${escapeHtml(props.nama_kecamatan || '-')}</p>
                            <p>Jarak ke faskes ${Number(props.jangkauan_faskes || 0)} m &middot; Jalan ${Number(props.jangkauan_jalan || 0)} m</p>
                        </div>`,
                        POPUP_OPTIONS,
                    );
                    layer.on('click', (e) => {
                        if (pickMode) {
                            layer.closePopup();
                            runMautSimulation(e.latlng.lat, e.latlng.lng);
                        }
                    });
                },
            }).addTo(groups.roadAccess);

            groups.roadAccess.addTo(map);
            updateLegend();
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            if (els.toggleRoadAccess) els.toggleRoadAccess.checked = false;
            updateLegend();
            setLoading('Gagal muat akses jalan');
        }
    }

    async function toggleJalanUtamaLayer() {
        groups.jalanUtama.clearLayers();
        if (!els.toggleJalanUtama?.checked) {
            if (map.hasLayer(groups.jalanUtama)) {
                map.removeLayer(groups.jalanUtama);
            }
            updateLegend();

            return;
        }

        const signal = nextSignal('jalanUtama');
        setLoading('Memuat jaringan jalan utama...');
        try {
            const res = await fetch(urls.jalanUtama || '/geojson/jalan_utama.geojson', { signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const geojson = await res.json();

            L.geoJSON(geojson, {
                pane: 'jalanUtamaPane',
                interactive: false,
                style: {
                    color: '#4E5D6C',
                    weight: 1.5,
                    opacity: 0.7,
                },
            }).addTo(groups.jalanUtama);

            groups.jalanUtama.addTo(map);
            updateLegend();
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            if (els.toggleJalanUtama) els.toggleJalanUtama.checked = false;
            updateLegend();
            setLoading('Gagal muat ruas jalan');
        }
    }

    async function loadFacilitiesAndBoundaries() {
        const signal = nextSignal('facilities');
        setLoading('Memuat data fasilitas...');
        try {
            const res = await fetch(`${urls.puskesmas}?tahun=${encodeURIComponent(String(activeYear))}`, {
                headers: { Accept: 'application/json' },
                signal,
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const payload = await res.json();

            allFacilityFeatures = payload.features || [];
            districtBoundaries = payload.meta?.kecamatan_boundaries || null;

            renderEquityLayer();
            renderPswMarkers();
            focusMapToDistrictOrCity();
            updateLegend();
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            setLoading('Gagal muat data peta');
        }
    }

    async function reloadYearData(newYear) {
        activeYear = Number(newYear);
        map.closePopup();
        syncHeaderExportLinks();
        controllers.facilities?.abort();
        const signal = nextSignal('year');
        setLoading(`Memuat data tahun ${activeYear}...`);

        try {
            const districtQuery = selectedDistrict ? `&kecamatan_id=${encodeURIComponent(selectedDistrict)}` : '';
            const boundaryParam = districtBoundaries ? '&include_boundaries=0' : '';
            const [facRes, eqRes, wlRes] = await Promise.all([
                fetch(`${urls.puskesmas}?tahun=${encodeURIComponent(String(activeYear))}${boundaryParam}`, {
                    headers: { Accept: 'application/json' },
                    signal,
                }),
                fetch(`${urls.equity}?tahun=${encodeURIComponent(String(activeYear))}${districtQuery}`, {
                    headers: { Accept: 'application/json' },
                    signal,
                }),
                fetch(`${urls.workload}?tahun=${encodeURIComponent(String(activeYear))}${districtQuery}`, {
                    headers: { Accept: 'application/json' },
                    signal,
                }),
            ]);

            if (!facRes.ok || !eqRes.ok || !wlRes.ok) {
                throw new Error('Gagal menyinkronkan data tahun.');
            }

            const [facData, eqData, wlData] = await Promise.all([facRes.json(), eqRes.json(), wlRes.json()]);

            allFacilityFeatures = facData.features || [];
            if (facData.meta?.kecamatan_boundaries) {
                districtBoundaries = facData.meta.kecamatan_boundaries;
            }
            currentEquity = eqData;
            currentWorkload = wlData;

            renderEquityLayer();
            renderPswMarkers();
            updateWorkloadKpis(currentWorkload, currentEquity);
            updateLegend();
            setLoading('Siap');
        } catch (err) {
            if (err?.name === 'AbortError') return;
            setLoading('Gagal sinkron tahun');
        }
    }

    function focusMapToDistrictOrCity() {
        if (selectedDistrict && activeDistrictGeo && activeDistrictGeo.getBounds().isValid()) {
            map.fitBounds(activeDistrictGeo.getBounds(), { padding: [24, 24] });

            return;
        }
        map.setView([Number(bogorCenter.lat), Number(bogorCenter.lng)], 12);
    }

    async function refreshDistrictDependentData() {
        map.closePopup();
        syncHeaderExportLinks();
        renderEquityLayer();
        renderPswMarkers();
        focusMapToDistrictOrCity();

        const signal = nextSignal('year');
        const districtQuery = selectedDistrict ? `&kecamatan_id=${encodeURIComponent(selectedDistrict)}` : '';

        try {
            const [eqRes, wlRes] = await Promise.all([
                fetch(`${urls.equity}?tahun=${encodeURIComponent(String(activeYear))}${districtQuery}`, {
                    headers: { Accept: 'application/json' },
                    signal,
                }),
                fetch(`${urls.workload}?tahun=${encodeURIComponent(String(activeYear))}${districtQuery}`, {
                    headers: { Accept: 'application/json' },
                    signal,
                }),
            ]);
            if (eqRes.ok && wlRes.ok) {
                currentEquity = await eqRes.json();
                currentWorkload = await wlRes.json();
                renderEquityLayer();
                renderPswMarkers();
                updateWorkloadKpis(currentWorkload, currentEquity);
            }
        } catch (err) {
            if (err?.name === 'AbortError') return;
        }

        if (els.toggleCoverage?.checked) {
            await toggleCoverageLayer();
        } else {
            await refreshCoverageKpiOnly();
        }

        if (els.toggleRoadAccess?.checked) {
            await toggleRoadAccessLayer();
        }

        updateLegend();
    }

    function setPickMode(enabled) {
        pickMode = Boolean(enabled);
        if (pickMode) {
            map.closePopup();
        }
        if (els.pickBanner) {
            els.pickBanner.classList.toggle('hidden', !pickMode);
        }
        if (mapContainer) {
            mapContainer.style.cursor = pickMode ? 'crosshair' : '';
        }
    }

    function resolveFeaturePropsForMaut(id, fallbackRec = null) {
        const matched = allFacilityFeatures.find((f) => Number(f.properties?.id) === Number(id));
        if (matched?.properties) {
            const props = { ...matched.properties };
            const workloadProps = (currentWorkload?.features || []).find((f) => Number(f.properties?.id) === Number(id))?.properties;
            if (workloadProps) {
                props.skor_psw = workloadProps.skor_psw;
                props.spektrum_beban = workloadProps.spektrum;
            }

            return props;
        }

        const f = fallbackRec?.facility;
        if (!f) {
            return null;
        }

        return {
            id: Number(f.id),
            kode_puskesmas: f.kode_puskesmas,
            nama_puskesmas: f.nama_puskesmas,
            nama_kecamatan: f.kecamatan?.nama_kecamatan || '-',
            alamat: f.alamat || '-',
            skor_psw: f.skor_psw,
            spektrum_beban: f.spektrum_beban,
            persentase_kelengkapan_nakes: f.tenaga_medis?.persentase_kelengkapan,
            kategori_jumlah_nakes: f.tenaga_medis?.kategori_jumlah_nakes,
            total_pasien_bulanan: f.kunjungan_terbaru?.total_pasien_bulanan,
            status_kepadatan: f.kunjungan_terbaru?.status_kepadatan,
        };
    }

    function focusMautFacility(id, lat, lng, fallbackRec = null, { rank = null, score = null, distanceKm = null } = {}) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        const resolvedProps = resolveFeaturePropsForMaut(id, fallbackRec);
        if (resolvedProps) {
            showFacilityDetailBox(resolvedProps);
        }

        // Tandai kartu MAUT yang sedang dipilih.
        els.mautResults?.querySelectorAll('button[data-maut-id]').forEach((cardBtn) => {
            const isSelected = Number(cardBtn.dataset.mautId) === Number(id);
            cardBtn.classList.toggle('border-[var(--accent)]', isSelected);
            cardBtn.classList.toggle('bg-[var(--accent-tint)]', isSelected);
            cardBtn.classList.toggle('border-[var(--border)]', !isSelected);
            cardBtn.classList.toggle('bg-[var(--base)]', !isSelected);
        });

        // Gambar rute jalan dari titik acuan simulasi menuju Puskesmas yang dipilih.
        if (lastMautOrigin) {
            const routeSignal = nextSignal('mautRoute');
            drawStreetRoute({
                targetGroup: groups.mautRoute,
                fromCoords: [lastMautOrigin.lat, lastMautOrigin.lng],
                toCoords: [lat, lng],
                color: '#067DCF',
                weight: 4,
                pane: 'routePane',
                signal: routeSignal,
            });
        }

        const openTargetPopup = () => {
            const existingMarker = pswMarkerById.get(Number(id));
            if (existingMarker && map.hasLayer(existingMarker)) {
                existingMarker.openPopup();
                return;
            }

            const title = escapeHtml(resolvedProps?.nama_puskesmas || fallbackRec?.facility?.nama_puskesmas || 'Puskesmas');
            const district = escapeHtml(resolvedProps?.nama_kecamatan || fallbackRec?.facility?.kecamatan?.nama_kecamatan || '-');
            const rankBadge = rank ? `<span class="inline-block mb-1 rounded-full bg-[#E8F4F2] px-2 py-0.5 text-[10px] font-bold text-[#0A6663]">Rekomendasi #${rank}${score !== null ? ` · Skor ${Number(score).toFixed(3)}` : ''}</span>` : '';
            const distLine = distanceKm !== null ? `<p class="mt-1">Jarak lurus: <strong>${Number(distanceKm).toFixed(2)} km</strong></p>` : '';

            L.popup(POPUP_OPTIONS)
                .setLatLng([lat, lng])
                .setContent(
                    `<div class="p-3.5 pr-8 min-w-[210px] text-xs leading-relaxed">
                        ${rankBadge}
                        <p class="font-bold text-[#111C24]">${title}</p>
                        <p class="text-[#4E5D6C]">Kec. ${district}</p>
                        ${distLine}
                    </div>`,
                )
                .openOn(map);
        };

        let popupOpened = false;
        const safeOpenTargetPopup = () => {
            if (popupOpened) {
                return;
            }
            popupOpened = true;
            openTargetPopup();
        };

        map.flyTo([lat, lng], Math.max(map.getZoom(), 14), { duration: 0.55 });
        map.once('moveend', safeOpenTargetPopup);
        setTimeout(safeOpenTargetPopup, 620);
    }

    async function runMautSimulation(lat, lng) {
        setPickMode(false);
        map.closePopup();
        const signal = nextSignal('maut');
        const scenario = els.mautScenario?.value || 'pemda';
        const radiusRaw = els.mautRadius?.value;
        const radius = radiusRaw ? Number(radiusRaw) : null;
        lastMautOrigin = { lat, lng };
        lastMautRecs = [];

        if (els.mautResults) {
            els.mautResults.innerHTML = '<p class="rounded-xl bg-[#f7fbfa] p-3 text-xs font-medium text-[var(--accent)]">Menghitung rekomendasi prioritas...</p>';
        }

        groups.mautRoute.clearLayers();
        groups.mautOverlay.clearLayers();
        L.circleMarker([lat, lng], {
            pane: 'mautOverlayPane',
            radius: 7,
            color: '#FFFFFF',
            weight: 2,
            fillColor: '#067DCF',
            fillOpacity: 1,
        }).bindPopup(
            '<div class="p-3 pr-8 text-xs font-semibold">Titik Acuan Simulasi</div>',
            POPUP_OPTIONS,
        ).addTo(groups.mautOverlay);

        if (radius) {
            L.circle([lat, lng], {
                pane: 'mautOverlayPane',
                radius,
                color: '#067DCF',
                weight: 1.5,
                fillColor: '#067DCF',
                fillOpacity: 0.08,
                interactive: false,
            }).addTo(groups.mautOverlay);
        }

        try {
            const payloadBody = { lat, lng, scenario };
            if (radius) {
                payloadBody.radius = radius;
            }

            const res = await fetch(urls.rekomendasi, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payloadBody),
                signal,
            });

            const body = await res.json();
            if (!res.ok) {
                throw new Error(body?.message || 'Titik berada di luar wilayah Kota Bogor atau gagal menghitung rekomendasi.');
            }

            const recs = Array.isArray(body?.recommendations) ? body.recommendations : [];
            lastMautRecs = recs;
            if (!els.mautResults) {
                return;
            }

            if (recs.length === 0) {
                const areaLabel = radius ? `${(radius / 1000).toFixed(1)} km` : 'Kota Bogor';
                els.mautResults.innerHTML = `<p role="alert" class="rounded-xl bg-[#f7fbfa] p-3 text-xs font-medium text-[var(--warm)]">Tidak ada Puskesmas memenuhi syarat dalam radius ${areaLabel}.</p>`;

                return;
            }

            els.mautResults.innerHTML = recs.map((item, idx) => {
                const f = item.facility || {};
                const rank = Number(item.rank ?? idx + 1);
                const distKm = Number(item.distance_km ?? 0).toFixed(2);
                const mautScore = Number(item.score ?? 0).toFixed(3);
                const pswScore = Number(f.skor_psw ?? 0).toFixed(2);
                const nakesPct = Number(f.tenaga_medis?.persentase_kelengkapan ?? 0).toFixed(1);

                return `<button type="button" data-maut-id="${Number(f.id)}" data-maut-rank="${rank}" data-maut-score="${mautScore}" data-maut-dist="${distKm}" data-lat="${Number(f.coordinates?.latitude || lat)}" data-lng="${Number(f.coordinates?.longitude || lng)}"
                    class="w-full min-h-11 rounded-[16px] border border-[var(--border)] bg-[var(--base)] p-3 text-left transition hover:border-[var(--accent)] hover:bg-[var(--accent-tint)] cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${rank === 1 ? 'bg-[var(--warm-tint)] text-[var(--warm)]' : 'bg-[var(--accent-tint)] text-[var(--accent)]'}">#${rank} · Skor ${mautScore}</span>
                        <span class="text-xs font-semibold text-[var(--text-muted)] tabular-nums">${distKm} km</span>
                    </div>
                    <p class="mt-1.5 text-xs font-semibold text-[var(--text)]">${escapeHtml(f.nama_puskesmas || '-')}</p>
                    <p class="mt-0.5 text-[11px] text-[var(--text-muted)]">Beban Kerja ${pswScore} · Tenaga Kes. ${nakesPct}%</p>
                </button>`;
            }).join('');

            const topRec = recs[0];
            const top = topRec?.facility;
            if (top?.coordinates) {
                focusMautFacility(
                    Number(top.id),
                    Number(top.coordinates.latitude),
                    Number(top.coordinates.longitude),
                    topRec,
                    {
                        rank: Number(topRec.rank ?? 1),
                        score: Number(topRec.score ?? 0),
                        distanceKm: Number(topRec.distance_km ?? 0),
                    },
                );
            }
        } catch (err) {
            if (err?.name === 'AbortError') return;
            if (els.mautResults) {
                els.mautResults.innerHTML = `<p role="alert" class="text-xs font-medium text-[var(--error)]">${escapeHtml(err?.message || 'Gagal menjalankan rekomendasi prioritas.')}</p>`;
            }
        }
    }

    // Event bindings
    els.basemapOsm?.addEventListener('click', () => setActiveBasemap('osm'));
    els.basemapGrey?.addEventListener('click', () => setActiveBasemap('grey'));

    els.yearSelect?.addEventListener('change', (e) => {
        reloadYearData(e.target.value);
    });

    els.districtSelect?.addEventListener('change', (e) => {
        selectedDistrict = e.target.value || '';
        refreshDistrictDependentData();
    });

    els.coverageBufferSelect?.addEventListener('change', () => {
        hasExplicitBuffer = true;
        syncHeaderExportLinks();
        if (els.toggleCoverage?.checked) {
            toggleCoverageLayer();
        } else {
            refreshCoverageKpiOnly();
        }
    });

    els.toggleEquity?.addEventListener('change', () => {
        renderEquityLayer();
        updateLegend();
    });

    els.togglePsw?.addEventListener('change', () => {
        renderPswMarkers();
        updateLegend();
    });

    els.toggleCoverage?.addEventListener('change', toggleCoverageLayer);
    els.toggleRoadAccess?.addEventListener('change', toggleRoadAccessLayer);
    els.toggleJalanUtama?.addEventListener('change', toggleJalanUtamaLayer);

    els.btnPickPoint?.addEventListener('click', () => setPickMode(true));
    els.btnCancelPick?.addEventListener('click', () => setPickMode(false));

    els.btnRunCenterMaut?.addEventListener('click', () => {
        const center = map.getCenter();
        runMautSimulation(center.lat, center.lng);
    });

    els.mautResults?.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-maut-id]');
        if (!btn) return;
        const lat = Number(btn.dataset.lat);
        const lng = Number(btn.dataset.lng);
        const id = Number(btn.dataset.mautId);
        const rank = btn.dataset.mautRank ? Number(btn.dataset.mautRank) : null;
        const score = btn.dataset.mautScore ? Number(btn.dataset.mautScore) : null;
        const dist = btn.dataset.mautDist ? Number(btn.dataset.mautDist) : null;
        const matchedRec = lastMautRecs.find((item) => Number(item.facility?.id) === id) || null;
        focusMautFacility(id, lat, lng, matchedRec, { rank, score, distanceKm: dist });
    });

    els.btnCloseSelBox?.addEventListener('click', () => {
        els.selBox?.classList.add('hidden');
        selectedFacilityId = null;
    });

    map.on('click', (e) => {
        if (!pickMode) return;
        runMautSimulation(e.latlng.lat, e.latlng.lng);
    });

    els.btnReset?.addEventListener('click', () => {
        abortAllPending();
        map.closePopup();
        setPickMode(false);
        selectedDistrict = '';
        hasExplicitBuffer = false;
        selectedFacilityId = null;
        lastMautOrigin = null;
        lastMautRecs = [];

        if (els.districtSelect) els.districtSelect.value = '';
        if (els.coverageBufferSelect) els.coverageBufferSelect.value = '1.5';
        if (els.toggleEquity) els.toggleEquity.checked = true;
        if (els.togglePsw) els.togglePsw.checked = true;
        if (els.toggleCoverage) els.toggleCoverage.checked = false;
        if (els.toggleRoadAccess) els.toggleRoadAccess.checked = false;
        if (els.toggleJalanUtama) els.toggleJalanUtama.checked = false;
        if (els.mautResults) {
            els.mautResults.innerHTML = '<p class="rounded-xl bg-[#f7fbfa] p-3 text-muted">Belum ada simulasi dijalankan. Klik titik Puskesmas di peta atau jalankan rekomendasi.</p>';
        }
        els.selBox?.classList.add('hidden');

        groups.coverage.clearLayers();
        groups.roadAccess.clearLayers();
        groups.jalanUtama.clearLayers();
        groups.mautRoute.clearLayers();
        groups.mautOverlay.clearLayers();

        syncHeaderExportLinks();
        refreshDistrictDependentData();
        setActiveBasemap('osm');
        setLoading('Siap');
    });

    setActiveBasemap('osm');
    updateCoverageKpis(currentCoverage);
    updateWorkloadKpis(currentWorkload, currentEquity);
    updateLegend();
    loadFacilitiesAndBoundaries();
}
