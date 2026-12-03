import { collapseDrawerOnMobile, formatKm, getDistanceKm } from "./utils.js";

// Pengendali geolokasi GPS perangkat, pilih titik manual di peta, dan pembaruan titik acuan.
export function createGeolocationController({
    map,
    markerManager,
    puskesmasList,
    bogorCenter,
    onReferencePointUpdated,
}) {
    const refPrecisionStatusEl = document.getElementById("ref-precision-status");
    const refPrecisionCoordsEl = document.getElementById("ref-precision-coords");
    const refPrecisionAccuracyEl = document.getElementById(
        "ref-precision-accuracy",
    );
    const refPrecisionFeedbackEl = document.getElementById(
        "ref-precision-feedback",
    );
    const geoRadiusBtn = document.getElementById("btn-geo-radius");
    const geoLabelEl = document.getElementById("btn-geo-label");
    const geoIconEl = document.getElementById("btn-geo-icon");
    const gisLocateMeBtn = document.getElementById("gis-locate-me");

    const pickPointBanner = document.getElementById("pick-point-banner");
    const pickPointBtn = document.getElementById("btn-pick-point");
    const gisPickPointBtn = document.getElementById("gis-pick-point");
    const cancelPickBtn = document.getElementById("btn-cancel-pick");
    const radiusSelect = document.getElementById("select-radius");

    let currentUserCoords = [...bogorCenter];
    let currentReferenceMode = "default";
    let currentReferenceLabel = "Pusat Kota Bogor";
    let isPickPointMode = false;
    let isLocatingGps = false;
    let gpsWatchId = null;

    const getReferenceCoords = () => currentUserCoords;
    const getReferenceLabel = () => currentReferenceLabel;

    const pauseWatch = () => {
        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        setGpsLoadingState(false);
    };

    const syncCoordsSilently = (coords, accuracy = null) => {
        currentUserCoords = [Number(coords[0]), Number(coords[1])];
        currentReferenceMode = "gps";
        currentReferenceLabel = "Lokasi GPS Saya";
        markerManager.updateUserPointLatLng?.(currentUserCoords);

        const coordFormatted = `${currentUserCoords[0].toFixed(5)}, ${currentUserCoords[1].toFixed(5)}`;
        if (refPrecisionStatusEl) refPrecisionStatusEl.textContent = currentReferenceLabel;
        if (refPrecisionCoordsEl) refPrecisionCoordsEl.textContent = coordFormatted;
        if (refPrecisionAccuracyEl && typeof accuracy === "number" && Number.isFinite(accuracy)) {
            refPrecisionAccuracyEl.textContent = `±${Math.max(1, Math.round(accuracy))} m`;
            refPrecisionAccuracyEl.classList.remove("hidden");
        }
    };

    const showReferenceFeedback = (msg = "", isWarning = true) => {
        if (!refPrecisionFeedbackEl) return;
        if (!msg) {
            refPrecisionFeedbackEl.classList.add("hidden");
            refPrecisionFeedbackEl.textContent = "";
            return;
        }
        refPrecisionFeedbackEl.textContent = msg;
        refPrecisionFeedbackEl.classList.remove(
            "hidden",
            "text-[var(--warning)]",
            "text-[var(--success)]",
        );
        refPrecisionFeedbackEl.classList.add(
            isWarning ? "text-[var(--warning)]" : "text-[var(--success)]",
        );
    };

    const togglePickPointMode = (state) => {
        isPickPointMode = Boolean(state);
        pickPointBanner?.classList.toggle("hidden", !isPickPointMode);
        document
            .getElementById("leaflet-map")
            ?.classList.toggle("cursor-crosshair", isPickPointMode);

        [pickPointBtn, gisPickPointBtn].forEach((btn) => {
            if (!btn) return;
            btn.setAttribute("aria-pressed", String(isPickPointMode));
            btn.classList.toggle("border-[var(--accent)]", isPickPointMode);
            btn.classList.toggle("bg-[var(--accent-tint)]", isPickPointMode);
        });
    };

    const setGpsLoadingState = (loading) => {
        isLocatingGps = loading;
        if (geoRadiusBtn) geoRadiusBtn.disabled = loading;
        if (gisLocateMeBtn) gisLocateMeBtn.disabled = loading;
        geoIconEl?.classList.toggle("animate-spin", loading);
        if (geoLabelEl) {
            geoLabelEl.textContent = loading ? "Mencari..." : "GPS Saya";
        }
        if (loading && refPrecisionStatusEl) {
            refPrecisionStatusEl.textContent = "Mencari GPS...";
        }
    };

    const setReferencePoint = (
        coords,
        labelText = "Titik Acuan",
        fly = true,
        options = {},
    ) => {
        const {
            accuracy = null,
            mode = "default",
            openPopup = false,
        } = options;

        currentUserCoords = [Number(coords[0]), Number(coords[1])];
        currentReferenceMode = mode;
        currentReferenceLabel = labelText;

        const coordFormatted = `${currentUserCoords[0].toFixed(5)}, ${currentUserCoords[1].toFixed(5)}`;
        const accuracyMeters =
            typeof accuracy === "number" && Number.isFinite(accuracy)
                ? Math.max(1, Math.round(accuracy))
                : null;
        const accuracyText = accuracyMeters ? `±${accuracyMeters} m` : "";

        markerManager.updateUserPointLayers({
            coords: currentUserCoords,
            labelText,
            coordFormatted,
            accuracyMeters,
            accuracyText,
            openPopup,
            fly,
            onDragEnd: (draggedCoords) => {
                showReferenceFeedback("Pin titik acuan digeser.", false);
                setReferencePoint(draggedCoords, "Titik Manual", false, {
                    mode: "manual",
                    openPopup: true,
                });
            },
        });

        if (refPrecisionStatusEl) refPrecisionStatusEl.textContent = labelText;
        if (refPrecisionCoordsEl) refPrecisionCoordsEl.textContent = coordFormatted;
        if (refPrecisionAccuracyEl) {
            if (accuracyText) {
                refPrecisionAccuracyEl.textContent = accuracyText;
                refPrecisionAccuracyEl.classList.remove("hidden");
            } else {
                refPrecisionAccuracyEl.classList.add("hidden");
                refPrecisionAccuracyEl.textContent = "";
            }
        }

        if (geoRadiusBtn) {
            const isGpsActive = mode === "gps";
            geoRadiusBtn.classList.toggle("border-[var(--accent)]", isGpsActive);
            geoRadiusBtn.classList.toggle("bg-[var(--accent-tint)]", isGpsActive);
        }

        // Perbarui jarak geodetik ke seluruh data fasilitas untuk filter/sort dan ringkasan terdekat.
        let nearestItem = null;
        let nearestDist = Infinity;

        puskesmasList.forEach((item) => {
            const distKm = getDistanceKm(
                currentUserCoords[0],
                currentUserCoords[1],
                item.lat,
                item.lng,
            );
            item.computed_distance_km = distKm;
            item.distance = formatKm(distKm);
            if (distKm < nearestDist) {
                nearestDist = distKm;
                nearestItem = item;
            }
        });

        const selectedRad =
            radiusSelect?.value !== "all"
                ? parseInt(radiusSelect?.value || "3000", 10)
                : null;

        if (selectedRad) {
            markerManager.drawUserRadius(currentUserCoords, selectedRad, fly);
        } else {
            markerManager.clearUserRadius();
            if (fly) {
                map.flyTo(currentUserCoords, 14, { duration: 1 });
            }
        }

        // Biarkan pilihan radius pengguna tetap apa adanya agar empty-state perluasan radius tetap tampil jika 0 hasil.
        const visibleCount = onReferencePointUpdated?.({
            coords: currentUserCoords,
            mode,
            nearestItem,
            nearestDist,
        });

        if (
            visibleCount === 0 &&
            selectedRad &&
            mode !== "default" &&
            nearestItem
        ) {
            showReferenceFeedback(
                `Tidak ada Puskesmas dalam radius ${selectedRad / 1000} km (terdekat ${formatKm(nearestDist)}). Perluas radius bila diperlukan.`,
                true,
            );
        }
    };

    const locateUser = () => {
        if (isLocatingGps) return;
        collapseDrawerOnMobile();

        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }

        if (!navigator.geolocation) {
            showReferenceFeedback(
                "GPS tidak didukung perangkat. Pilih titik di peta.",
                true,
            );
            togglePickPointMode(true);
            return;
        }

        showReferenceFeedback("", false);
        setGpsLoadingState(true);

        const applyGpsPosition = (pos, isRefined = false) => {
            setGpsLoadingState(false);
            const { latitude, longitude, accuracy } = pos.coords;

            setReferencePoint([latitude, longitude], "GPS Saya", !isRefined, {
                accuracy,
                mode: "gps",
                openPopup: !isRefined,
            });

            if (accuracy && accuracy > 150 && !isRefined) {
                showReferenceFeedback(
                    `Akurasi awal ±${Math.round(accuracy)} m, menyempurnakan sinyal...`,
                    false,
                );
            } else {
                showReferenceFeedback(
                    `GPS terkunci${accuracy ? ` (±${Math.round(accuracy)} m)` : ""}.`,
                    false,
                );
            }
        };

        const handleGpsError = (err) => {
            setGpsLoadingState(false);
            if (refPrecisionStatusEl) {
                refPrecisionStatusEl.textContent =
                    currentReferenceMode === "gps"
                        ? "GPS Saya"
                        : currentReferenceMode === "manual"
                          ? "Titik Peta"
                          : "Pusat Kota Bogor";
            }

            const message =
                err && err.code === 1
                    ? "Izin GPS ditolak. Ketuk peta untuk menentukan titik manual."
                    : "Sinyal GPS tidak tersedia. Ketuk peta untuk titik manual.";
            showReferenceFeedback(message, true);
            togglePickPointMode(true);
        };

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                applyGpsPosition(pos, false);

                const bestAcc = pos.coords.accuracy || 9999;
                if (bestAcc > 100 && navigator.geolocation.watchPosition) {
                    let currentBest = bestAcc;
                    gpsWatchId = navigator.geolocation.watchPosition(
                        (watchPos) => {
                            const newAcc = watchPos.coords.accuracy || 9999;
                            if (newAcc < currentBest * 0.85) {
                                currentBest = newAcc;
                                applyGpsPosition(watchPos, true);
                                if (newAcc <= 40 && gpsWatchId !== null) {
                                    navigator.geolocation.clearWatch(gpsWatchId);
                                    gpsWatchId = null;
                                }
                            }
                        },
                        () => {},
                        {
                            enableHighAccuracy: true,
                            maximumAge: 0,
                            timeout: 6000,
                        },
                    );
                    setTimeout(() => {
                        if (gpsWatchId !== null) {
                            navigator.geolocation.clearWatch(gpsWatchId);
                            gpsWatchId = null;
                        }
                    }, 6500);
                }
            },
            (highAccErr) => {
                if (highAccErr && highAccErr.code === 1) {
                    handleGpsError(highAccErr);
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (fallbackPos) => applyGpsPosition(fallbackPos, false),
                    (fallbackErr) => handleGpsError(fallbackErr),
                    {
                        enableHighAccuracy: false,
                        timeout: 10000,
                        maximumAge: 0,
                    },
                );
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const stopGpsAndResetPoint = () => {
        togglePickPointMode(false);
        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        setGpsLoadingState(false);
        showReferenceFeedback("", false);
        setReferencePoint(bogorCenter, "Pusat Kota Bogor", false, {
            mode: "default",
        });
    };

    pickPointBtn?.addEventListener("click", () => {
        const nextState = !isPickPointMode;
        togglePickPointMode(nextState);
        if (nextState) {
            collapseDrawerOnMobile();
        }
    });

    gisPickPointBtn?.addEventListener("click", () => {
        const nextState = !isPickPointMode;
        togglePickPointMode(nextState);
        if (nextState) {
            collapseDrawerOnMobile();
        }
    });

    cancelPickBtn?.addEventListener("click", () => togglePickPointMode(false));

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && isPickPointMode) {
            togglePickPointMode(false);
        }
    });

    map.on("click", (event) => {
        if (!isPickPointMode) return;
        togglePickPointMode(false);
        if (gpsWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
        showReferenceFeedback("Titik acuan diperbarui. Geser pin bila perlu.", false);
        setReferencePoint(
            [event.latlng.lat, event.latlng.lng],
            "Titik Peta",
            true,
            { mode: "manual", openPopup: true },
        );
    });

    geoRadiusBtn?.addEventListener("click", locateUser);
    gisLocateMeBtn?.addEventListener("click", locateUser);

    return {
        getReferenceCoords,
        getReferenceLabel,
        setReferencePoint,
        stopGpsAndResetPoint,
        pauseWatch,
        syncCoordsSilently,
    };
}
