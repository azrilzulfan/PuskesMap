import L from "leaflet";
import { drawStreetRoute } from "../shared/routing.js";
import { escapeHtml } from "./utils.js";

// SVG resmi Lucide (cross untuk poli reguler, heart-pulse untuk IGD 24 jam) tanpa mengimpor barrel lucide.
const LUCIDE_CROSS_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h4a1 1 0 0 1 1 1v4a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2v-4a1 1 0 0 1 1-1h4a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-4a1 1 0 0 1-1-1V4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4a1 1 0 0 1-1 1z"/></svg>';

const LUCIDE_HEART_PULSE_SVG =
    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/><path d="M3.22 13H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/></svg>';

// Buat pengendali marker, pin pengguna, lingkaran radius, dan garis hubung geodetik pada peta Leaflet.
export function createMarkerManager({ map, puskesmasList, onSelectFacility }) {
    const iconCache = new Map();
    const markers = new Map();
    const itemById = new Map();

    let activeSpotlightId = null;
    let isNavigationLive = false;
    const routeLayerGroup = L.layerGroup().addTo(map);
    let routeController = null;
    let userMarker = null;
    let userRadiusCircle = null;
    let userAccuracyCircle = null;

    // Bangun dan simpan 4 varian L.divIcon (regular/igd x normal/spotlight) agar tidak berulang membuat DOM string.
    const getPinIcon = (isIgd, isSpotlight) => {
        const key = `${isIgd ? "igd" : "regular"}-${isSpotlight ? "spotlight" : "normal"}`;
        if (iconCache.has(key)) {
            return iconCache.get(key);
        }

        const variantClass = isIgd ? "puskesmas-pin-badge--igd" : "puskesmas-pin-badge--regular";
        const spotlightClass = isSpotlight ? "puskesmas-pin-badge--spotlight" : "";
        const svgMarkup = isIgd ? LUCIDE_HEART_PULSE_SVG : LUCIDE_CROSS_SVG;

        const icon = L.divIcon({
            className: "custom-puskesmas-pin",
            html: `<div class="puskesmas-pin-badge ${variantClass} ${spotlightClass}">${svgMarkup}</div>`,
            iconSize: [44, 44],
            iconAnchor: [22, 22],
            popupAnchor: [0, -22],
        });

        iconCache.set(key, icon);
        return icon;
    };

    const userLocationIcon = L.divIcon({
        className: "user-location-pin",
        html: '<div class="user-pin-badge" aria-hidden="true"></div>',
        iconSize: [24, 24],
        iconAnchor: [12, 12],
    });

    // Terapkan gaya spotlight dalam kompleksitas O(1) hanya pada pin lama dan pin baru.
    const setIconState = (facilityId, isSpotlight) => {
        const key = String(facilityId);
        const marker = markers.get(key);
        const item = itemById.get(key);
        if (!marker || !item) return;

        marker.setIcon(getPinIcon(Boolean(item.igd), isSpotlight));
        marker.setZIndexOffset(isSpotlight ? 1000 : 0);
    };

    const highlightMarkerPin = (selectedId) => {
        const nextId =
            selectedId !== null && selectedId !== undefined
                ? String(selectedId)
                : null;

        if (activeSpotlightId && activeSpotlightId !== nextId) {
            setIconState(activeSpotlightId, false);
        }

        if (nextId) {
            setIconState(nextId, true);
        }

        activeSpotlightId = nextId;
    };

    const ensureMarkerVisible = (facilityId) => {
        const marker = markers.get(String(facilityId));
        if (marker && !map.hasLayer(marker)) {
            map.addLayer(marker);
        }
    };

    const setMarkerVisible = (facilityId, isVisible) => {
        const marker = markers.get(String(facilityId));
        if (!marker) return;

        if (isVisible) {
            if (!map.hasLayer(marker)) map.addLayer(marker);
        } else if (map.hasLayer(marker)) {
            map.removeLayer(marker);
        }
    };

    const drawGeodesicLineTo = (fromCoords, item) => {
        if (routeController) {
            routeController.abort();
            routeController = null;
        }
        routeLayerGroup.clearLayers();
        if (!fromCoords || !item) return;

        routeController = new AbortController();
        drawStreetRoute({
            targetGroup: routeLayerGroup,
            fromCoords,
            toCoords: [item.lat, item.lng],
            color: "#067DCF",
            weight: 4,
            signal: routeController.signal,
        });
    };

    const clearGeodesicLine = () => {
        if (routeController) {
            routeController.abort();
            routeController = null;
        }
        routeLayerGroup.clearLayers();
    };

    const drawUserRadius = (coords, radiusMeters = 3000, fly = true) => {
        if (userRadiusCircle) {
            map.removeLayer(userRadiusCircle);
            userRadiusCircle = null;
        }

        userRadiusCircle = L.circle(coords, {
            radius: radiusMeters,
            color: "#067DCF",
            dashArray: "8, 8",
            weight: 2,
            fillColor: "#EAF4F3",
            fillOpacity: 0.28,
            interactive: false,
        }).addTo(map);

        if (fly) {
            map.flyTo(coords, 14, { duration: 1 });
        }
    };

    const clearUserRadius = () => {
        if (userRadiusCircle) {
            map.removeLayer(userRadiusCircle);
            userRadiusCircle = null;
        }
    };

    const updateUserPointLayers = ({
        coords,
        labelText,
        coordFormatted,
        accuracyMeters,
        accuracyText,
        openPopup,
        fly,
        onDragEnd,
    }) => {
        if (userAccuracyCircle) {
            map.removeLayer(userAccuracyCircle);
            userAccuracyCircle = null;
        }

        if (accuracyMeters && accuracyMeters <= 2000) {
            userAccuracyCircle = L.circle(coords, {
                radius: accuracyMeters,
                color: "#067DCF",
                weight: 1.5,
                fillColor: "#067DCF",
                fillOpacity: 0.14,
                interactive: false,
            }).addTo(map);
        }

        if (userMarker) {
            map.removeLayer(userMarker);
        }

        userMarker = L.marker(coords, {
            icon: userLocationIcon,
            draggable: true,
            title: `${labelText} (Geser pin untuk koreksi presisi)`,
            zIndexOffset: 900,
        }).addTo(map);

        userMarker.bindPopup(
            `<div class="p-3 font-sans text-[var(--text)]">
                <div class="text-xs font-semibold">${escapeHtml(labelText)}</div>
                <div class="mt-0.5 text-xs text-[var(--text-muted)] tabular-nums">${escapeHtml(coordFormatted)}${accuracyText ? ` · ${escapeHtml(accuracyText)}` : ""}</div>
                <div class="mt-1 text-xs font-medium text-[var(--accent)]">Geser pin untuk koreksi presisi</div>
            </div>`,
        );

        userMarker.on("dragend", (event) => {
            const newLatLng = event.target.getLatLng();
            onDragEnd([newLatLng.lat, newLatLng.lng]);
        });

        if (openPopup) {
            if (fly) {
                setTimeout(() => userMarker?.openPopup(), 1050);
            } else {
                userMarker.openPopup();
            }
        }
    };

    puskesmasList.forEach((item) => {
        const key = String(item.id);
        itemById.set(key, item);

        const marker = L.marker([item.lat, item.lng], {
            icon: getPinIcon(Boolean(item.igd), false),
            title: item.name,
            alt: `${item.name}, Kecamatan ${item.district}${item.igd ? ", IGD 24 Jam" : ""}`,
        }).addTo(map);

        marker.bindTooltip(item.name, {
            direction: "top",
            offset: [0, -14],
        });

        marker.on("click", () => {
            onSelectFacility(item);
        });

        markers.set(key, marker);
    });

    const setNavigationMode = (isLiveActive, targetFacilityId = null) => {
        isNavigationLive = Boolean(isLiveActive);
        const targetKey = targetFacilityId !== null && targetFacilityId !== undefined
            ? String(targetFacilityId)
            : null;

        if (userMarker) {
            if (isNavigationLive && map.hasLayer(userMarker)) {
                map.removeLayer(userMarker);
            } else if (!isNavigationLive && !map.hasLayer(userMarker)) {
                userMarker.addTo(map);
            }
        }
        if (userAccuracyCircle) {
            if (isNavigationLive && map.hasLayer(userAccuracyCircle)) {
                map.removeLayer(userAccuracyCircle);
            } else if (!isNavigationLive && !map.hasLayer(userAccuracyCircle)) {
                userAccuracyCircle.addTo(map);
            }
        }
        if (userRadiusCircle) {
            if (isNavigationLive && map.hasLayer(userRadiusCircle)) {
                map.removeLayer(userRadiusCircle);
            } else if (!isNavigationLive && !map.hasLayer(userRadiusCircle)) {
                userRadiusCircle.addTo(map);
            }
        }

        markers.forEach((marker, key) => {
            const badge = marker.getElement()?.querySelector(".puskesmas-pin-badge");
            if (!badge) return;
            const shouldDim = isNavigationLive && targetKey !== null && key !== targetKey;
            badge.classList.toggle("puskesmas-pin-badge--dimmed", shouldDim);
        });
    };

    const updateUserPointLatLng = (coords) => {
        if (userMarker && Array.isArray(coords) && coords.length === 2) {
            userMarker.setLatLng(coords);
        }
    };

    return {
        highlightMarkerPin,
        ensureMarkerVisible,
        setMarkerVisible,
        drawGeodesicLineTo,
        clearGeodesicLine,
        drawUserRadius,
        clearUserRadius,
        updateUserPointLayers,
        updateUserPointLatLng,
        setNavigationMode,
    };
}
