function isPointInRing(lng, lat, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const xi = Number(ring[i][0]);
        const yi = Number(ring[i][1]);
        const xj = Number(ring[j][0]);
        const yj = Number(ring[j][1]);

        const intersects = ((yi > lat) !== (yj > lat))
            && (lng < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi);
        if (intersects) {
            inside = !inside;
        }
    }

    return inside;
}

function isPointInPolygonRings(lng, lat, rings) {
    if (!Array.isArray(rings) || rings.length === 0) {
        return false;
    }
    if (!isPointInRing(lng, lat, rings[0])) {
        return false;
    }
    for (let i = 1; i < rings.length; i++) {
        if (isPointInRing(lng, lat, rings[i])) {
            return false;
        }
    }

    return true;
}

function isPointInGeometry(lng, lat, geometry) {
    if (!geometry || !Array.isArray(geometry.coordinates)) {
        return false;
    }
    if (geometry.type === 'Polygon') {
        return isPointInPolygonRings(lng, lat, geometry.coordinates);
    }
    if (geometry.type === 'MultiPolygon') {
        return geometry.coordinates.some((poly) => isPointInPolygonRings(lng, lat, poly));
    }

    return false;
}

/**
 * Inisialisasi peta koordinat Admin (/admin/puskesmas/create & edit)
 * lengkap dengan 6 poligon kecamatan dan umpan balik validasi titik visual.
 */
export function initAdminCoordPicker() {
    const L = window.L;
    const mapEl = document.getElementById('admin-coord-map');
    const latInput = document.getElementById('y_lat');
    const lngInput = document.getElementById('x_long');
    if (!L || !mapEl || !latInput || !lngInput) {
        return;
    }

    const districtSelect = document.getElementById('kecamatan_id');
    const centerBtn = document.getElementById('btn-center-coord-map');
    const statusEl = document.getElementById('coord-boundary-status');
    const boundariesEl = document.getElementById('admin-coord-boundaries');

    let boundaries = null;
    if (boundariesEl) {
        try {
            boundaries = JSON.parse(boundariesEl.textContent || '{}');
        } catch {
            boundaries = null;
        }
    }

    const featuresWithGeom = (boundaries?.features || []).filter((f) => f?.geometry && Array.isArray(f.geometry.coordinates));

    const initialLat = Number.parseFloat(latInput.value);
    const initialLng = Number.parseFloat(lngInput.value);
    const hasInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);
    const startLat = hasInitial ? initialLat : -6.597147;
    const startLng = hasInitial ? initialLng : 106.806039;

    const map = L.map(mapEl).setView([startLat, startLng], hasInitial ? 14 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    let boundaryLayer = null;

    function renderDistrictPolygons() {
        if (boundaryLayer) {
            map.removeLayer(boundaryLayer);
            boundaryLayer = null;
        }
        if (featuresWithGeom.length === 0) {
            return;
        }

        const selectedId = districtSelect?.value ? String(districtSelect.value) : '';

        boundaryLayer = L.geoJSON(
            { type: 'FeatureCollection', features: featuresWithGeom },
            {
                style: (feature) => {
                    const isSelected = selectedId !== '' && String(feature.properties?.id) === selectedId;

                    return {
                        color: isSelected ? '#0A6663' : '#7B8A97',
                        weight: isSelected ? 2.5 : 1.2,
                        fillColor: isSelected ? '#0A6663' : '#7B8A97',
                        fillOpacity: isSelected ? 0.16 : 0.05,
                    };
                },
            },
        ).addTo(map);

        if (!hasInitial && boundaryLayer.getBounds().isValid()) {
            map.fitBounds(boundaryLayer.getBounds(), { padding: [16, 16] });
        }
    }

    function updateBoundaryStatus(lat, lng) {
        if (!statusEl) {
            return;
        }

        if (featuresWithGeom.length === 0) {
            statusEl.textContent = 'Pratinjau siap; validasi poligon ST_Contains dilakukan saat menyimpan.';
            statusEl.className = 'mt-2 text-xs text-[var(--text-muted)]';

            return;
        }

        const matchedFeature = featuresWithGeom.find((f) => isPointInGeometry(lng, lat, f.geometry));
        const selectedId = districtSelect?.value ? String(districtSelect.value) : '';
        const selectedOptionText = districtSelect?.selectedOptions?.[0]?.textContent?.trim() || '';

        if (!matchedFeature) {
            statusEl.textContent = 'Koordinat berada di luar batas administratif Kota Bogor.';
            statusEl.className = 'mt-2 text-xs font-medium text-[var(--error)]';

            return;
        }

        const matchedId = String(matchedFeature.properties?.id || '');
        const matchedName = matchedFeature.properties?.nama_kecamatan || '';

        if (selectedId !== '' && matchedId !== selectedId) {
            statusEl.textContent = `Titik jatuh di Kec. ${matchedName}, berbeda dari pilihan (${selectedOptionText}).`;
            statusEl.className = 'mt-2 text-xs font-medium text-[var(--warm)]';

            return;
        }

        statusEl.textContent = `Titik valid di dalam wilayah Kec. ${matchedName}.`;
        statusEl.className = 'mt-2 text-xs font-medium text-[var(--success)]';
    }

    const pinIcon = L.divIcon({
        className: 'puskesmap-coord-pin',
        html: '<div style="width:28px;height:28px;border-radius:9999px;background:#0A6663;border:3px solid #FFFFFF;box-shadow:0 4px 12px rgba(17,28,36,0.28);display:flex;align-items:center;justify-content:center;"><span style="width:8px;height:8px;border-radius:9999px;background:#FFFFFF;"></span></div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
    });

    const marker = L.marker([startLat, startLng], { draggable: true, icon: pinIcon }).addTo(map);

    function setCoords(lat, lng, shouldPan = false) {
        latInput.value = Number(lat).toFixed(6);
        lngInput.value = Number(lng).toFixed(6);
        marker.setLatLng([lat, lng]);
        if (shouldPan) {
            map.setView([lat, lng], Math.max(map.getZoom(), 14));
        }
        updateBoundaryStatus(lat, lng);
    }

    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        setCoords(pos.lat, pos.lng, false);
    });

    map.on('click', (e) => {
        setCoords(e.latlng.lat, e.latlng.lng, false);
    });

    const handleManualCoordInput = () => {
        const lat = Number.parseFloat(latInput.value);
        const lng = Number.parseFloat(lngInput.value);
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            marker.setLatLng([lat, lng]);
            map.panTo([lat, lng]);
            updateBoundaryStatus(lat, lng);
        }
    };

    latInput.addEventListener('change', handleManualCoordInput);
    lngInput.addEventListener('change', handleManualCoordInput);

    districtSelect?.addEventListener('change', () => {
        renderDistrictPolygons();
        const pos = marker.getLatLng();
        updateBoundaryStatus(pos.lat, pos.lng);
    });

    centerBtn?.addEventListener('click', () => {
        const lat = Number.parseFloat(latInput.value);
        const lng = Number.parseFloat(lngInput.value);
        const targetLat = Number.isFinite(lat) ? lat : startLat;
        const targetLng = Number.isFinite(lng) ? lng : startLng;
        map.setView([targetLat, targetLng], 14);
    });

    renderDistrictPolygons();
    updateBoundaryStatus(startLat, startLng);
}
