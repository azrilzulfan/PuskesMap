import L from "leaflet";
import { createDetailModalController } from "./detail-modal.js";
import { createFilterController } from "./filters.js";
import { createGeolocationController } from "./geolocation.js";
import { createMarkerManager } from "./markers.js";
import { createMautController } from "./maut-panel.js";
import { createNavigationController } from "./navigation.js";
import { collapseDrawerOnMobile } from "./utils.js";

// Koordinator utama WebGIS & Spatial Decision Support System (/peta).
export function initPuskesMapSDSS() {
    const faskesDataEl = document.getElementById("puskesmas-data");
    if (!faskesDataEl) return;

    let puskesmasList = [];
    try {
        puskesmasList = JSON.parse(faskesDataEl.textContent || "[]");
    } catch (error) {
        console.error("Gagal membaca payload data Puskesmas:", error);
        return;
    }

    let mapConfig = {
        bogorCenter: { lat: -6.597147, lng: 106.806039 },
        canUsePemda: false,
        rekomendasiUrl: "/api/v1/rekomendasi",
    };
    const mapConfigEl = document.getElementById("map-config");
    if (mapConfigEl) {
        try {
            mapConfig = { ...mapConfig, ...JSON.parse(mapConfigEl.textContent || "{}") };
        } catch (error) {
            console.warn("Gagal membaca map-config, memakai nilai bawaan:", error);
        }
    }

    const BOGOR_CENTER = [
        Number(mapConfig.bogorCenter?.lat ?? -6.597147),
        Number(mapConfig.bogorCenter?.lng ?? 106.806039),
    ];
    const DEFAULT_ZOOM = 13;
    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    const puskesmasById = new Map(
        puskesmasList.map((item) => [String(item.id), item]),
    );

    // Inisialisasi kanvas peta Leaflet dan basemap OSM Standar vs Grey Lite.
    const map = L.map("leaflet-map", {
        zoomControl: false,
        attributionControl: false,
    }).setView(BOGOR_CENTER, DEFAULT_ZOOM);

    L.control
        .attribution({ position: "bottomright" })
        .addAttribution(
            '&copy; <a href="https://openstreetmap.org" class="text-[var(--accent)] hover:underline">OpenStreetMap</a> · PuskesMap SDSS',
        )
        .addTo(map);

    const osmLayer = L.tileLayer(
        "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            maxZoom: 19,
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors · PuskesMap',
        },
    ).addTo(map);

    const greyLayer = L.tileLayer(
        "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            maxZoom: 19,
            className: "basemap-grey-tiles",
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors · Grey Lite',
        },
    );

    const basemapOsmBtn = document.getElementById("btn-basemap-osm");
    const basemapGreyBtn = document.getElementById("btn-basemap-grey");

    const setBasemap = (mode) => {
        const useGrey = mode === "grey";
        if (useGrey) {
            if (map.hasLayer(osmLayer)) map.removeLayer(osmLayer);
            if (!map.hasLayer(greyLayer)) greyLayer.addTo(map);
        } else {
            if (map.hasLayer(greyLayer)) map.removeLayer(greyLayer);
            if (!map.hasLayer(osmLayer)) osmLayer.addTo(map);
        }

        if (basemapOsmBtn) {
            basemapOsmBtn.setAttribute("aria-pressed", String(!useGrey));
            basemapOsmBtn.classList.toggle("bg-[var(--accent)]", !useGrey);
            basemapOsmBtn.classList.toggle("text-[var(--base)]", !useGrey);
            basemapOsmBtn.classList.toggle("font-semibold", !useGrey);
            basemapOsmBtn.classList.toggle("bg-[var(--base)]", useGrey);
            basemapOsmBtn.classList.toggle("text-[var(--text)]", useGrey);
            basemapOsmBtn.classList.toggle("font-medium", useGrey);
        }

        if (basemapGreyBtn) {
            basemapGreyBtn.setAttribute("aria-pressed", String(useGrey));
            basemapGreyBtn.classList.toggle("bg-[var(--accent)]", useGrey);
            basemapGreyBtn.classList.toggle("text-[var(--base)]", useGrey);
            basemapGreyBtn.classList.toggle("font-semibold", useGrey);
            basemapGreyBtn.classList.toggle("bg-[var(--base)]", !useGrey);
            basemapGreyBtn.classList.toggle("text-[var(--text)]", !useGrey);
            basemapGreyBtn.classList.toggle("font-medium", !useGrey);
        }
    };

    basemapOsmBtn?.addEventListener("click", () => setBasemap("osm"));
    basemapGreyBtn?.addEventListener("click", () => setBasemap("grey"));

    map.whenReady(() => {
        map.invalidateSize();
        setTimeout(() => map.invalidateSize(), 300);
    });

    // Referensi pengendali antar-modul (dihubungkan setelah konstruksi agar tanpa ketergantungan sirkular).
    let geoController;
    let filterController;
    let detailController;
    let mautController;
    let markerManager;
    let navigationController;

    const mapDrawerEl = document.getElementById("map-drawer");
    const mapToolbarEl = document.querySelector('[role="toolbar"][aria-label="Kontrol peta"]');

    const spotlightFacility = (
        id,
        { badgeText = "Terbaik #1", zoom = 15, closeMobileDrawer = true } = {},
    ) => {
        const item = puskesmasById.get(String(id));
        if (!item) return;

        if (navigationController?.isActive()) {
            navigationController.closeNavigation();
        }

        // Pastikan pin tetap tampil di peta meskipun sebelumnya tersembunyi oleh filter aktif.
        markerManager.ensureMarkerVisible(item.id);
        markerManager.highlightMarkerPin(item.id);
        filterController.highlightCard(item.id);
        detailController.showFloatingCard(item, badgeText);
        markerManager.drawGeodesicLineTo(geoController.getReferenceCoords(), item);
        map.flyTo([item.lat, item.lng], zoom, { duration: 1.0 });

        if (closeMobileDrawer) {
            collapseDrawerOnMobile();
        }
    };

    markerManager = createMarkerManager({
        map,
        puskesmasList,
        onSelectFacility: (item) => {
            if (navigationController?.getState() === "navigating") {
                return;
            }
            if (navigationController?.isActive()) {
                navigationController.closeNavigation();
            }
            markerManager.highlightMarkerPin(item.id);
            filterController.highlightCard(item.id);
            detailController.showFloatingCard(item, "Terpilih");
            markerManager.drawGeodesicLineTo(geoController.getReferenceCoords(), item);
            collapseDrawerOnMobile();
        },
    });

    detailController = createDetailModalController({
        puskesmasById,
        getReferenceCoords: () => geoController.getReferenceCoords(),
        onFloatingCardClosed: () => {
            markerManager.highlightMarkerPin(null);
            filterController.highlightCard(null);
            markerManager.clearGeodesicLine();
        },
        onStartRoutePreview: (item) => {
            navigationController?.openRoutePreview(item);
        },
    });

    const syncToolbarVisibility = (navState) => {
        const isLiveOrArrived = navState === "navigating" || navState === "arrived";
        const isMobilePreview = navState === "preview" && window.innerWidth < 768;
        mapToolbarEl?.classList.toggle("hidden", isLiveOrArrived || isMobilePreview);
    };

    navigationController = createNavigationController({
        map,
        markerManager,
        puskesmasById,
        getReferenceCoords: () => geoController.getReferenceCoords(),
        getReferenceLabel: () => geoController.getReferenceLabel(),
        onPauseGeoWatch: () => geoController.pauseWatch(),
        onSyncReferenceCoords: (coords, accuracy) => {
            geoController.syncCoordsSilently(coords, accuracy);
        },
        onStateChange: (navState) => {
            const isNavOpen = navState !== "idle";

            mapDrawerEl?.classList.toggle("hidden", isNavOpen);
            syncToolbarVisibility(navState);

            if (isNavOpen) {
                detailController.hideFloatingCard(false);
            }
        },
    });

    window.addEventListener("resize", () => {
        if (navigationController) {
            syncToolbarVisibility(navigationController.getState());
        }
    });

    const resetAllState = () => {
        navigationController?.closeNavigation();
        detailController.hideFloatingCard(false);
        markerManager.highlightMarkerPin(null);
        markerManager.clearGeodesicLine();
        mautController.resetResults();
        activateSubtab("faskes");
        filterController.resetFilters();
        geoController.stopGpsAndResetPoint();
        map.flyTo(BOGOR_CENTER, DEFAULT_ZOOM, { duration: 1.0 });
    };

    filterController = createFilterController({
        puskesmasById,
        getReferenceCoords: () => geoController.getReferenceCoords(),
        onMarkerVisibilityChange: (id, isVisible) =>
            markerManager.setMarkerVisible(id, isVisible),
        onFocusFacility: (id) =>
            spotlightFacility(id, {
                badgeText: "Terpilih",
                zoom: 16,
                closeMobileDrawer: true,
            }),
        onOpenDetail: (id) => detailController.openDetailModal(id),
        onResetAll: resetAllState,
    });

    const subtabBtnFaskes = document.getElementById("subtab-btn-faskes");
    const subtabBtnMaut = document.getElementById("subtab-btn-maut");
    const subtabContentFaskes = document.getElementById("subtab-content-faskes");
    const subtabContentMaut = document.getElementById("subtab-content-maut");
    const backToFaskesBtn = document.getElementById("btn-back-to-faskes");

    const activateSubtab = (mode) => {
        const isFaskes = mode === "faskes";

        if (subtabBtnFaskes) {
            subtabBtnFaskes.setAttribute("aria-pressed", String(isFaskes));
            subtabBtnFaskes.classList.toggle("bg-[var(--accent)]", isFaskes);
            subtabBtnFaskes.classList.toggle("text-[var(--base)]", isFaskes);
            subtabBtnFaskes.classList.toggle("hover:bg-[var(--accent-hover)]", isFaskes);
            subtabBtnFaskes.classList.toggle("border", !isFaskes);
            subtabBtnFaskes.classList.toggle("border-[var(--border-control)]", !isFaskes);
            subtabBtnFaskes.classList.toggle("bg-[var(--base)]", !isFaskes);
            subtabBtnFaskes.classList.toggle("text-[var(--text)]", !isFaskes);
            subtabBtnFaskes.classList.toggle("hover:bg-[var(--surface)]", !isFaskes);
        }

        if (subtabBtnMaut) {
            subtabBtnMaut.setAttribute("aria-pressed", String(!isFaskes));
            subtabBtnMaut.classList.toggle("bg-[var(--accent)]", !isFaskes);
            subtabBtnMaut.classList.toggle("text-[var(--base)]", !isFaskes);
            subtabBtnMaut.classList.toggle("hover:bg-[var(--accent-hover)]", !isFaskes);
            subtabBtnMaut.classList.toggle("border", isFaskes);
            subtabBtnMaut.classList.toggle("border-[var(--border-control)]", isFaskes);
            subtabBtnMaut.classList.toggle("bg-[var(--base)]", isFaskes);
            subtabBtnMaut.classList.toggle("text-[var(--text)]", isFaskes);
            subtabBtnMaut.classList.toggle("hover:bg-[var(--surface)]", isFaskes);
        }

        subtabContentFaskes?.classList.toggle("hidden", !isFaskes);
        subtabContentMaut?.classList.toggle("hidden", isFaskes);

        if (!isFaskes && !mautController.hasRenderedResults()) {
            mautController.runMautEngine(false);
        }
    };

    mautController = createMautController({
        rekomendasiUrl: mapConfig.rekomendasiUrl,
        csrfToken,
        canUsePemda: Boolean(mapConfig.canUsePemda),
        getReferenceCoords: () => geoController.getReferenceCoords(),
        getRadiusMeters: () => filterController.getRadiusMeters(),
        onExpandRadius: (nextValue) => {
            const radiusSelect = document.getElementById("select-radius");
            if (radiusSelect) {
                radiusSelect.value = nextValue;
                radiusSelect.dispatchEvent(new Event("change"));
            } else {
                mautController.runMautEngine(true);
            }
        },
        onSpotlightFacility: (id, opts) =>
            spotlightFacility(id, {
                badgeText: "Terbaik #1",
                zoom: 15,
                closeMobileDrawer: opts?.closeMobileDrawer ?? true,
            }),
        onOpenDetail: (id) => detailController.openDetailModal(id),
        onResetCenter: resetAllState,
    });

    geoController = createGeolocationController({
        map,
        markerManager,
        puskesmasList,
        bogorCenter: BOGOR_CENTER,
        onReferencePointUpdated: ({ coords, mode, nearestItem }) => {
            filterController.updateDistances(coords);
            filterController.sortCards();
            const visibleCount = filterController.applyFilters();

            if (
                nearestItem &&
                mode !== "default" &&
                detailController.isFloatingCardVisible()
            ) {
                detailController.showFloatingCard(
                    nearestItem,
                    mode === "gps" ? "Terdekat (GPS)" : "Terdekat",
                );
                markerManager.drawGeodesicLineTo(coords, nearestItem);
            }

            if (
                subtabContentMaut &&
                !subtabContentMaut.classList.contains("hidden")
            ) {
                mautController.runMautEngine(false);
            }

            if (navigationController?.getState() === "preview") {
                navigationController.refreshOriginFromReference();
            }

            return visibleCount;
        },
    });

    const radiusSelect = document.getElementById("select-radius");
    radiusSelect?.addEventListener("change", () => {
        filterController.applyFilters();
        const radiusMeters = filterController.getRadiusMeters();
        if (radiusMeters) {
            markerManager.drawUserRadius(
                geoController.getReferenceCoords(),
                radiusMeters,
                true,
            );
        } else {
            markerManager.clearUserRadius();
        }

        if (
            subtabContentMaut &&
            !subtabContentMaut.classList.contains("hidden")
        ) {
            mautController.runMautEngine(false);
        }
    });

    subtabBtnFaskes?.addEventListener("click", () => activateSubtab("faskes"));
    subtabBtnMaut?.addEventListener("click", () => activateSubtab("maut"));
    backToFaskesBtn?.addEventListener("click", () => activateSubtab("faskes"));

    document
        .getElementById("gis-zoom-in")
        ?.addEventListener("click", () => map.zoomIn());
    document
        .getElementById("gis-zoom-out")
        ?.addEventListener("click", () => map.zoomOut());
    document
        .getElementById("gis-reset-view")
        ?.addEventListener("click", resetAllState);

    // Inisialisasi titik acuan awal ke pusat Kota Bogor tanpa membuka floating card.
    geoController.setReferencePoint(BOGOR_CENTER, "Pusat Kota Bogor", false, {
        mode: "default",
    });

    // Dukung deep-link ?rute={kode_puskesmas} dari halaman profil untuk langsung membuka Pratinjau Rute.
    const routeParam = new URLSearchParams(window.location.search).get("rute");
    if (routeParam) {
        const normalized = routeParam.trim().toLowerCase();
        const matched = puskesmasList.find(
            (item) =>
                String(item.code || "").toLowerCase() === normalized ||
                String(item.id) === normalized,
        );
        if (matched) {
            navigationController.openRoutePreview(matched);
        }
    } else {
        navigationController.checkPendingResumeSession();
    }
}
