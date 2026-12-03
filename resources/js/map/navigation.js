import L from "leaflet";
import {
    TRAVEL_MODES,
    computeBearing,
    fetchNavigationRoutes,
    formatArrivalWib,
    formatDistanceId,
    formatDurationId,
    getManeuverIconSvg,
    haversineMeters,
    projectPointOntoRoute,
    renderNavigationRoutes,
} from "../shared/routing.js";
import { escapeHtml } from "./utils.js";

const OFF_ROUTE_THRESHOLD_METERS = 45;
const OFF_ROUTE_MAX_ACCURACY_METERS = 55;
const REROUTE_COOLDOWN_MS = 8000;
const ARRIVAL_THRESHOLD_METERS = 35;
const NOTIFICATION_THROTTLE_MS = 12000;
const SESSION_STORAGE_KEY = "puskesmap_active_nav_v1";
const SESSION_MAX_AGE_MS = 30 * 60 * 1000;

/**
 * Pengendali Navigasi Rute In-App (Pratinjau Rute Ramah Mobile + Pelacakan Lokasi Live + Notifikasi SW).
 */
export function createNavigationController({
    map,
    markerManager,
    puskesmasById,
    getReferenceCoords,
    getReferenceLabel,
    onPauseGeoWatch,
    onSyncReferenceCoords,
    onStateChange,
}) {
    const resumeBanner = document.getElementById("nav-resume-banner");
    const resumeDestEl = document.getElementById("nav-resume-dest");
    const resumeConfirmBtn = document.getElementById("btn-nav-resume-confirm");
    const resumeDismissBtn = document.getElementById("btn-nav-resume-dismiss");

    const previewPanel = document.getElementById("nav-preview-panel");
    const previewHandle = document.getElementById("nav-preview-handle");
    const closePreviewBtn = document.getElementById("btn-close-nav-preview");
    const gmapsBackupLink = document.getElementById("nav-gmaps-backup-link");
    const originLabelEl = document.getElementById("nav-origin-label");
    const originGpsBtn = document.getElementById("nav-origin-gps-btn");
    const destNameEl = document.getElementById("nav-dest-name");
    const destBadgeEl = document.getElementById("nav-dest-badge");
    const routeOptionsEl = document.getElementById("nav-route-options");
    const summaryDurationEl = document.getElementById("nav-summary-duration");
    const summaryDistanceEl = document.getElementById("nav-summary-distance");
    const summaryArrivalEl = document.getElementById("nav-summary-arrival");
    const summaryStatusEl = document.getElementById("nav-summary-status");
    const feedbackEl = document.getElementById("nav-feedback");
    const togglePreviewStepsBtn = document.getElementById("btn-toggle-preview-steps");
    const togglePreviewStepsLabel = document.getElementById("nav-toggle-steps-label");
    const togglePreviewStepsIcon = document.getElementById("nav-toggle-steps-icon");
    const stepsWrapEl = document.getElementById("nav-steps-wrap");
    const stepsListEl = document.getElementById("nav-steps-list");
    const startLiveBtn = document.getElementById("btn-start-live-nav");
    const modeButtons = Array.from(document.querySelectorAll("[data-nav-mode]"));

    const liveBanner = document.getElementById("nav-live-banner");
    const bannerIconEl = document.getElementById("nav-banner-icon");
    const bannerDistEl = document.getElementById("nav-banner-dist");
    const bannerRerouteEl = document.getElementById("nav-banner-reroute");
    const bannerInstructionEl = document.getElementById("nav-banner-instruction");
    const bannerNextEl = document.getElementById("nav-banner-next");
    const bannerGpsEl = document.getElementById("nav-banner-gps");

    const liveQuickActions = document.getElementById("nav-live-quick-actions");
    const overviewBtn = document.getElementById("btn-nav-overview");
    const recenterBtn = document.getElementById("btn-nav-recenter");

    const liveHud = document.getElementById("nav-live-hud");
    const progressBarEl = document.getElementById("nav-progress-bar");
    const wakeLockBadgeEl = document.getElementById("nav-wakelock-badge");
    const hudEtaEl = document.getElementById("nav-hud-eta");
    const hudDistEl = document.getElementById("nav-hud-dist");
    const hudArrivalEl = document.getElementById("nav-hud-arrival");
    const hudDestEl = document.getElementById("nav-hud-dest");
    const notifyBtn = document.getElementById("btn-nav-notify");
    const notifyIconOff = document.getElementById("nav-notify-off");
    const notifyIconOn = document.getElementById("nav-notify-on");
    const voiceBtn = document.getElementById("btn-nav-voice");
    const voiceIconOff = document.getElementById("nav-voice-off");
    const voiceIconOn = document.getElementById("nav-voice-on");
    const liveStepsBtn = document.getElementById("btn-nav-live-steps");
    const liveStepsSheet = document.getElementById("nav-live-steps-sheet");
    const liveStepsHandle = document.getElementById("nav-live-steps-handle");
    const liveStepsListEl = document.getElementById("nav-live-steps-list");
    const closeLiveStepsBtn = document.getElementById("btn-close-live-steps");
    const stopLiveBtn = document.getElementById("btn-stop-live-nav");

    const arrivalBanner = document.getElementById("nav-arrival-banner");
    const arrivalNameEl = document.getElementById("nav-arrival-name");
    const arrivalMetaEl = document.getElementById("nav-arrival-meta");
    const arrivalPhoneLink = document.getElementById("nav-arrival-phone");
    const arrivalPhoneLabel = document.getElementById("nav-arrival-phone-label");
    const arrivalFinishBtn = document.getElementById("btn-nav-arrival-finish");

    const navRouteGroup = L.layerGroup().addTo(map);
    const liveLayerGroup = L.layerGroup().addTo(map);

    let state = "idle"; // 'idle' | 'preview' | 'navigating' | 'arrived'
    let activeItem = null;
    let activeMode = "car";
    let routesByMode = {};
    let currentRoutes = [];
    let selectedRouteIndex = 0;
    let fetchController = null;
    let previewStepsExpanded = false;

    let watchId = null;
    let liveMarker = null;
    let liveAccuracyCircle = null;
    let lastLiveCoords = null;
    let lastHeadingDeg = 0;
    let autoFollow = true;
    let isOverviewMode = false;
    let voiceEnabled = false;
    let notificationsEnabled = false;
    let lastSpokenStepKey = null;
    let lastNotifiedStepKey = null;
    let lastNotifiedAt = 0;
    let lastNotificationPayload = null;
    let isRerouting = false;
    let lastRerouteAt = 0;
    let wakeLockSentinel = null;
    let swRegistration = null;
    let pendingResumeSession = null;

    const getState = () => state;
    const isActive = () => state !== "idle";

    // Daftarkan Service Worker ringan untuk notifikasi navigasi Android/Desktop & PWA
    const registerServiceWorker = async () => {
        if (!("serviceWorker" in navigator)) return null;
        try {
            swRegistration = await navigator.serviceWorker.register("/sw.js", { scope: "/" });
            navigator.serviceWorker.addEventListener("message", (event) => {
                if (event.data?.type === "PUSKESMAP_STOP_NAVIGATION" && state === "navigating") {
                    stopLiveNavigation(false);
                }
            });
            return swRegistration;
        } catch {
            return null;
        }
    };
    registerServiceWorker();

    const saveActiveSession = () => {
        if (!activeItem) return;
        try {
            localStorage.setItem(
                SESSION_STORAGE_KEY,
                JSON.stringify({
                    facilityId: activeItem.id,
                    facilityCode: activeItem.code,
                    facilityName: activeItem.name,
                    mode: activeMode,
                    savedAt: Date.now(),
                }),
            );
        } catch {
            // Abaikan bila storage tidak tersedia (mode privat)
        }
    };

    const clearSavedSession = () => {
        try {
            localStorage.removeItem(SESSION_STORAGE_KEY);
        } catch {
            // Abaikan
        }
    };

    const readSavedSession = () => {
        try {
            const raw = localStorage.getItem(SESSION_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed?.savedAt || Date.now() - Number(parsed.savedAt) > SESSION_MAX_AGE_MS) {
                clearSavedSession();
                return null;
            }
            return parsed;
        } catch {
            return null;
        }
    };

    const updateNotifyButtonUi = () => {
        if (!notifyBtn) return;
        notifyBtn.setAttribute("aria-pressed", String(notificationsEnabled));
        notifyIconOff?.classList.toggle("hidden", notificationsEnabled);
        notifyIconOn?.classList.toggle("hidden", !notificationsEnabled);
        notifyBtn.classList.toggle("bg-[var(--accent-tint)]", notificationsEnabled);
        notifyBtn.classList.toggle("text-[var(--accent)]", notificationsEnabled);
        notifyBtn.classList.toggle("border-[var(--accent)]", notificationsEnabled);
    };

    const ensureNotificationPermission = async (promptIfDefault = true) => {
        if (typeof Notification === "undefined") {
            notificationsEnabled = false;
            updateNotifyButtonUi();
            return false;
        }

        if (Notification.permission === "granted") {
            notificationsEnabled = true;
            updateNotifyButtonUi();
            return true;
        }

        if (Notification.permission === "denied" || !promptIfDefault) {
            notificationsEnabled = false;
            updateNotifyButtonUi();
            return false;
        }

        try {
            const result = await Notification.requestPermission();
            notificationsEnabled = result === "granted";
            updateNotifyButtonUi();
            return notificationsEnabled;
        } catch {
            notificationsEnabled = false;
            updateNotifyButtonUi();
            return false;
        }
    };

    const pushLiveNotification = async ({ title, body, renotify = false, isArrived = false, force = false }) => {
        lastNotificationPayload = { title, body, isArrived };
        if (!notificationsEnabled || typeof Notification === "undefined" || Notification.permission !== "granted") {
            return;
        }

        const now = Date.now();
        if (!force && !renotify && now - lastNotifiedAt < NOTIFICATION_THROTTLE_MS) {
            return;
        }
        lastNotifiedAt = now;

        const targetUrl = activeItem?.code
            ? `/peta?rute=${encodeURIComponent(activeItem.code)}`
            : "/peta";

        const message = {
            type: "NAV_NOTIFICATION_UPDATE",
            title,
            body,
            renotify,
            isArrived,
            requireInteraction: isArrived,
            url: targetUrl,
        };

        try {
            const reg = swRegistration || (await navigator.serviceWorker?.ready);
            if (reg?.active) {
                reg.active.postMessage(message);
                return;
            }
            if (reg?.showNotification) {
                await reg.showNotification(title, {
                    body,
                    icon: "/images/logo-sm.png",
                    badge: "/images/logo-sm.png",
                    tag: "puskesmap-live-nav",
                    renotify,
                    silent: !renotify,
                    data: { url: targetUrl },
                });
                return;
            }
        } catch {
            // Fallback desktop notification
        }

        try {
            new Notification(title, {
                body,
                icon: "/images/logo-sm.png",
                tag: "puskesmap-live-nav",
                silent: !renotify,
            });
        } catch {
            // Android Chrome mewajibkan SW; abaikan jika gagal
        }
    };

    const clearLiveNotification = async () => {
        lastNotificationPayload = null;
        lastNotifiedStepKey = null;
        try {
            const reg = swRegistration || (await navigator.serviceWorker?.ready);
            if (reg?.active) {
                reg.active.postMessage({ type: "NAV_NOTIFICATION_CLEAR" });
                return;
            }
            if (reg?.getNotifications) {
                const list = await reg.getNotifications({ tag: "puskesmap-live-nav" });
                list.forEach((n) => n.close());
            }
        } catch {
            // Abaikan
        }
    };

    const setPreviewStepsExpanded = (expanded) => {
        previewStepsExpanded = Boolean(expanded);
        if (stepsWrapEl) {
            stepsWrapEl.classList.toggle("hidden", !previewStepsExpanded);
        }
        if (togglePreviewStepsBtn) {
            togglePreviewStepsBtn.setAttribute("aria-expanded", String(previewStepsExpanded));
        }
        if (togglePreviewStepsIcon) {
            togglePreviewStepsIcon.classList.toggle("rotate-180", previewStepsExpanded);
        }
        const route = getActiveRoute();
        if (togglePreviewStepsLabel) {
            const count = route?.steps?.length || 0;
            togglePreviewStepsLabel.textContent = previewStepsExpanded
                ? "Tutup"
                : count > 0
                  ? `Langkah (${count})`
                  : "Langkah";
        }
    };

    const showFeedback = (message = "", tone = "info") => {
        if (!feedbackEl) return;
        if (!message) {
            feedbackEl.textContent = "";
            feedbackEl.classList.add("hidden");
            return;
        }
        feedbackEl.textContent = message;
        feedbackEl.classList.remove(
            "hidden",
            "bg-[var(--error-tint)]",
            "text-[var(--error)]",
            "bg-[var(--warning-tint)]",
            "text-[var(--warning)]",
            "bg-[var(--accent-tint)]",
            "text-[var(--accent)]",
        );
        if (tone === "error") {
            feedbackEl.classList.add("bg-[var(--error-tint)]", "text-[var(--error)]");
        } else if (tone === "warning") {
            feedbackEl.classList.add("bg-[var(--warning-tint)]", "text-[var(--warning)]");
        } else {
            feedbackEl.classList.add("bg-[var(--accent-tint)]", "text-[var(--accent)]");
        }
    };

    const speakInstruction = (text) => {
        if (!voiceEnabled || !text || typeof window.speechSynthesis === "undefined") {
            return;
        }
        try {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = "id-ID";
            utterance.rate = 1.02;
            window.speechSynthesis.speak(utterance);
        } catch {
            // Abaikan bila TTS tidak tersedia pada browser
        }
    };

    const setWakeLockUi = (held) => {
        if (!wakeLockBadgeEl) return;
        wakeLockBadgeEl.classList.toggle("hidden", !held);
        wakeLockBadgeEl.classList.toggle("inline-flex", held);
    };

    const requestWakeLock = async () => {
        if (!("wakeLock" in navigator) || wakeLockSentinel) return;
        try {
            wakeLockSentinel = await navigator.wakeLock.request("screen");
            setWakeLockUi(true);
            wakeLockSentinel.addEventListener("release", () => {
                wakeLockSentinel = null;
                setWakeLockUi(false);
            });
        } catch {
            setWakeLockUi(false);
        }
    };

    const releaseWakeLock = async () => {
        if (!wakeLockSentinel) {
            setWakeLockUi(false);
            return;
        }
        try {
            await wakeLockSentinel.release();
        } catch {
            // Abaikan error pelepasan
        } finally {
            wakeLockSentinel = null;
            setWakeLockUi(false);
        }
    };

    // Tangani perpindahan layar mati / latar belakang dan pemulihan instan saat dibuka kembali
    document.addEventListener("visibilitychange", () => {
        if (state !== "navigating") return;

        if (document.visibilityState === "hidden") {
            if (lastNotificationPayload) {
                pushLiveNotification({
                    title: lastNotificationPayload.title,
                    body: `${lastNotificationPayload.body} · Buka PuskesMap agar GPS terus diperbarui`,
                    renotify: false,
                    force: true,
                });
            }
            return;
        }

        if (document.visibilityState === "visible") {
            requestWakeLock();
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (state !== "navigating") return;
                        const coords = [pos.coords.latitude, pos.coords.longitude];
                        onSyncReferenceCoords?.(coords, pos.coords.accuracy);
                        updateLiveProgressUi(coords, pos.coords.accuracy);
                    },
                    () => {},
                    { enableHighAccuracy: true, timeout: 6000, maximumAge: 0 },
                );
            }
        }
    });

    const stopWatchPosition = () => {
        if (watchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        liveLayerGroup.clearLayers();
        liveMarker = null;
        liveAccuracyCircle = null;
        releaseWakeLock();
        clearLiveNotification();
        if (typeof window.speechSynthesis !== "undefined") {
            window.speechSynthesis.cancel();
        }
    };

    const buildLiveMarkerIcon = (headingDeg) =>
        L.divIcon({
            className: "live-nav-marker",
            html: `<div class="live-nav-wrap" aria-hidden="true">
                <div class="live-nav-heading-cone" style="transform: rotate(${Math.round(headingDeg)}deg)"></div>
                <div class="live-nav-pulse"></div>
                <div class="live-nav-dot"></div>
            </div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 18],
        });

    const updateLiveMarker = (coords, headingDeg, accuracyMeters) => {
        if (liveAccuracyCircle) {
            liveAccuracyCircle.setLatLng(coords);
            if (accuracyMeters && accuracyMeters <= 250) {
                liveAccuracyCircle.setRadius(accuracyMeters);
            }
        } else if (accuracyMeters && accuracyMeters <= 250) {
            liveAccuracyCircle = L.circle(coords, {
                radius: accuracyMeters,
                color: "#067DCF",
                weight: 1.2,
                fillColor: "#067DCF",
                fillOpacity: 0.14,
                interactive: false,
            }).addTo(liveLayerGroup);
        }

        if (!liveMarker) {
            liveMarker = L.marker(coords, {
                icon: buildLiveMarkerIcon(headingDeg),
                interactive: false,
                zIndexOffset: 1200,
            }).addTo(liveLayerGroup);
        } else {
            liveMarker.setLatLng(coords);
            const cone = liveMarker.getElement()?.querySelector(".live-nav-heading-cone");
            if (cone) {
                cone.style.transform = `rotate(${Math.round(headingDeg)}deg)`;
            }
        }
    };

    // Geser titik pandang kamera sedikit ke bawah agar jalur jalan di depan pengguna lebih luas terlihat
    const focusLiveCamera = (coords) => {
        const targetZoom = Math.max(map.getZoom(), 16);
        const projected = map.project(coords, targetZoom);
        const mapHeight = map.getSize().y || window.innerHeight;
        const verticalOffset = window.innerWidth < 768 ? Math.round(mapHeight * 0.08) : 0;
        const offsetLatLng = map.unproject([projected.x, projected.y - verticalOffset], targetZoom);
        map.setView(offsetLatLng, targetZoom, { animate: true, duration: 0.45 });
    };

    const getActiveRoute = () => currentRoutes[selectedRouteIndex] || currentRoutes[0] || null;

    const renderStepsMarkup = (steps = [], activeStepIndex = -1) =>
        steps
            .map((step, idx) => {
                const isActiveStep = idx === activeStepIndex;
                const borderClass = isActiveStep
                    ? "border-[var(--accent)] bg-[var(--accent-tint)]"
                    : "border-[var(--border)] bg-[var(--base)]";
                const distLabel =
                    step.maneuverType === "arrive"
                        ? "Tujuan akhir"
                        : formatDistanceId(step.distanceMeters);

                return `
                    <li class="flex items-start gap-2.5 rounded-xl border ${borderClass} px-3 py-2.5">
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--accent-tint)] text-[var(--accent)]">
                            ${getManeuverIconSvg(step.iconType, "size-4")}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold leading-snug text-[var(--text)]">${escapeHtml(step.instruction)}</p>
                            <p class="mt-0.5 text-xs text-[var(--text-muted)] tabular-nums">${escapeHtml(distLabel)}</p>
                        </div>
                    </li>
                `;
            })
            .join("");

    const updateModeButtonsUi = () => {
        modeButtons.forEach((btn) => {
            const modeId = btn.dataset.navMode;
            const isSelected = modeId === activeMode;
            btn.setAttribute("aria-pressed", String(isSelected));
            btn.classList.toggle("border-[var(--accent)]", isSelected);
            btn.classList.toggle("bg-[var(--accent-tint)]", isSelected);
            btn.classList.toggle("text-[var(--accent)]", isSelected);
            btn.classList.toggle("font-bold", isSelected);
            btn.classList.toggle("border-[var(--border)]", !isSelected);
            btn.classList.toggle("bg-[var(--base)]", !isSelected);
            btn.classList.toggle("text-[var(--text-muted)]", !isSelected);
            btn.classList.toggle("font-medium", !isSelected);

            const cached = routesByMode[modeId]?.[0];
            const durSpan = document.getElementById(`nav-mode-dur-${modeId}`);
            if (durSpan) {
                durSpan.textContent = cached ? formatDurationId(cached.durationMin) : "—";
            }
        });
    };

    const renderRouteOptionsUi = () => {
        if (!routeOptionsEl) return;
        if (currentRoutes.length <= 1) {
            routeOptionsEl.classList.add("hidden");
            routeOptionsEl.innerHTML = "";
            return;
        }

        routeOptionsEl.classList.remove("hidden");
        routeOptionsEl.innerHTML = currentRoutes
            .map((route, idx) => {
                const isSelected = idx === selectedRouteIndex;
                const badge = idx === 0 ? "Tercepat" : `Alternatif ${idx}`;
                const cardClass = isSelected
                    ? "border-2 border-[#067DCF] bg-[#EFF8FF]"
                    : "border border-[var(--border)] bg-[var(--base)] hover:bg-[var(--surface)]";
                const badgeClass = isSelected ? "font-bold text-[#067DCF]" : "font-medium text-[var(--text-muted)]";

                return `
                    <button
                        type="button"
                        data-select-route="${idx}"
                        aria-pressed="${String(isSelected)}"
                        class="min-h-11 rounded-xl ${cardClass} p-2 text-left transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 md:p-2.5"
                    >
                        <div class="flex items-center justify-between gap-1.5 text-xs">
                            <span class="${badgeClass}">${badge}</span>
                            <span class="font-bold text-[var(--text)] tabular-nums">${escapeHtml(formatDurationId(route.durationMin))}</span>
                        </div>
                        <p class="mt-0.5 truncate text-[11px] text-[var(--text-muted)] tabular-nums md:text-xs">
                            ${escapeHtml(formatDistanceId(route.distanceMeters))} · ${escapeHtml(route.via)}
                        </p>
                    </button>
                `;
            })
            .join("");

        routeOptionsEl.querySelectorAll("[data-select-route]").forEach((btn) => {
            btn.addEventListener("click", () => {
                selectedRouteIndex = Number(btn.dataset.selectRoute || 0);
                renderPreviewData();
                drawCurrentRouteOnMap(true);
            });
        });
    };

    const renderPreviewData = () => {
        const route = getActiveRoute();
        updateModeButtonsUi();
        renderRouteOptionsUi();

        if (!route) return;

        if (summaryDurationEl) {
            summaryDurationEl.textContent = formatDurationId(route.durationMin);
        }
        if (summaryDistanceEl) {
            summaryDistanceEl.textContent = formatDistanceId(route.distanceMeters);
        }
        if (summaryArrivalEl) {
            summaryArrivalEl.textContent = `Perkiraan tiba ${formatArrivalWib(route.durationMin)}`;
        }
        if (summaryStatusEl) {
            summaryStatusEl.textContent = route.isRoadRoute ? "Jalur Tersambung" : "Mode Garis Lurus";
            summaryStatusEl.classList.toggle("bg-[var(--success-tint)]", route.isRoadRoute);
            summaryStatusEl.classList.toggle("text-[var(--success)]", route.isRoadRoute);
            summaryStatusEl.classList.toggle("bg-[var(--warning-tint)]", !route.isRoadRoute);
            summaryStatusEl.classList.toggle("text-[var(--warning)]", !route.isRoadRoute);
        }

        if (stepsListEl) {
            stepsListEl.innerHTML = renderStepsMarkup(route.steps);
        }
        if (liveStepsListEl) {
            liveStepsListEl.innerHTML = renderStepsMarkup(route.steps);
        }
        if (togglePreviewStepsLabel && !previewStepsExpanded) {
            const count = route.steps?.length || 0;
            togglePreviewStepsLabel.textContent = count > 0 ? `Langkah (${count})` : "Langkah";
        }
    };

    const fitRouteBounds = (route, forLiveOverview = false) => {
        if (!route?.coords?.length) return;
        const bounds = L.latLngBounds(route.coords);
        if (!bounds.isValid()) return;

        const isDesktop = window.innerWidth >= 768;
        if (forLiveOverview) {
            const topPad = (liveBanner?.getBoundingClientRect().height || 110) + 28;
            const bottomPad = (liveHud?.getBoundingClientRect().height || 120) + 32;
            map.fitBounds(bounds, {
                paddingTopLeft: [36, topPad],
                paddingBottomRight: [68, bottomPad],
                maxZoom: 16,
                animate: true,
            });
            return;
        }

        const mobileSheetHeight = !isDesktop && previewPanel && !previewPanel.classList.contains("hidden")
            ? Math.min(Math.round(previewPanel.getBoundingClientRect().height) + 24, Math.round(window.innerHeight * 0.65))
            : 280;

        map.fitBounds(bounds, {
            paddingTopLeft: isDesktop ? [432, 56] : [28, 44],
            paddingBottomRight: isDesktop ? [80, 56] : [28, mobileSheetHeight],
            maxZoom: 16,
            animate: true,
        });
    };

    const drawCurrentRouteOnMap = (shouldFit = false) => {
        renderNavigationRoutes({
            targetGroup: navRouteGroup,
            routes: currentRoutes,
            selectedIndex: selectedRouteIndex,
            onSelectAlternative:
                state === "preview"
                    ? (idx) => {
                          selectedRouteIndex = idx;
                          renderPreviewData();
                          drawCurrentRouteOnMap(false);
                      }
                    : null,
        });

        if (shouldFit) {
            requestAnimationFrame(() => fitRouteBounds(getActiveRoute()));
        }
    };

    const loadRoutesForMode = async (mode, fromCoords = null, { fit = true, skipCache = false } = {}) => {
        if (!activeItem) return null;
        if (fetchController) {
            fetchController.abort();
        }
        fetchController = new AbortController();

        const origin = fromCoords || getReferenceCoords();
        const dest = [activeItem.lat, activeItem.lng];

        if (startLiveBtn && state === "preview") {
            startLiveBtn.disabled = true;
        }
        if (state === "preview") {
            showFeedback("Menghitung jalur jalan terbaik...", "info");
        }

        const routes = await fetchNavigationRoutes({
            fromCoords: origin,
            toCoords: dest,
            mode,
            destinationName: activeItem.name,
            signal: fetchController.signal,
            skipCache,
        });

        if (!routes) return null;

        routesByMode[mode] = routes;
        currentRoutes = routes;
        selectedRouteIndex = 0;

        if (mode === "car" && !routesByMode.moto) {
            routesByMode.moto = routes.map((r) => {
                const motoSec = Math.max(30, Math.round(r.durationSeconds * TRAVEL_MODES.moto.durationFactor));
                return {
                    ...r,
                    durationSeconds: motoSec,
                    durationMin: Math.max(1, Math.round(motoSec / 60)),
                };
            });
        }

        if (startLiveBtn) {
            startLiveBtn.disabled = false;
        }

        if (routes[0]?.isRoadRoute === false) {
            showFeedback(
                "Layanan jalur jalan sedang sibuk. Menampilkan perkiraan garis lurus sementara.",
                "warning",
            );
        } else {
            showFeedback("");
        }

        renderPreviewData();
        drawCurrentRouteOnMap(fit);

        return routes;
    };

    const updateOverviewButtonUi = () => {
        if (!overviewBtn) return;
        overviewBtn.setAttribute("aria-pressed", String(isOverviewMode));
        overviewBtn.classList.toggle("bg-[var(--accent)]", isOverviewMode);
        overviewBtn.classList.toggle("text-[var(--base)]", isOverviewMode);
        overviewBtn.classList.toggle("border-[var(--accent)]", isOverviewMode);
        overviewBtn.classList.toggle("bg-[var(--base)]", !isOverviewMode);
        overviewBtn.classList.toggle("text-[var(--text)]", !isOverviewMode);
        overviewBtn.classList.toggle("border-[var(--border)]", !isOverviewMode);
    };

    const setVisibilityByState = () => {
        const isPreview = state === "preview";
        const isNavigating = state === "navigating";
        const isArrived = state === "arrived";

        previewPanel?.classList.toggle("hidden", !isPreview);
        liveBanner?.classList.toggle("hidden", !isNavigating);
        liveHud?.classList.toggle("hidden", !isNavigating);
        liveQuickActions?.classList.toggle("hidden", !isNavigating);
        arrivalBanner?.classList.toggle("hidden", !isArrived);
        recenterBtn?.classList.toggle("hidden", !(isNavigating && !autoFollow));

        if (state !== "idle") {
            resumeBanner?.classList.add("hidden");
        }

        if (!isNavigating) {
            liveStepsSheet?.classList.add("hidden");
            isOverviewMode = false;
            updateOverviewButtonUi();
        }

        markerManager.setNavigationMode?.(isNavigating || isArrived, activeItem?.id ?? null);
        onStateChange?.(state, activeItem);
    };

    const syncOriginHeader = () => {
        if (originLabelEl) {
            originLabelEl.textContent = getReferenceLabel?.() || "Titik Acuan Saat Ini";
        }
        if (activeItem && gmapsBackupLink) {
            const origin = getReferenceCoords();
            gmapsBackupLink.href = `https://www.google.com/maps/dir/?api=1&origin=${encodeURIComponent(origin[0])},${encodeURIComponent(origin[1])}&destination=${encodeURIComponent(activeItem.lat)},${encodeURIComponent(activeItem.lng)}`;
        }
    };

    const openRoutePreview = async (item, { autoStartLive = false, mode = null } = {}) => {
        if (!item) return;

        stopWatchPosition();
        markerManager.clearGeodesicLine();

        activeItem = item;
        if (mode && TRAVEL_MODES[mode]) {
            activeMode = mode;
        }
        routesByMode = {};
        currentRoutes = [];
        selectedRouteIndex = 0;
        state = "preview";

        // Mulai dalam mode peek ringkas di mobile agar rute di peta terlihat lega
        setPreviewStepsExpanded(false);

        if (destNameEl) destNameEl.textContent = item.name || "Puskesmas Tujuan";
        if (destBadgeEl) {
            destBadgeEl.classList.toggle("hidden", !item.igd);
        }
        if (hudDestEl) hudDestEl.textContent = item.name || "Puskesmas Tujuan";

        syncOriginHeader();
        markerManager.ensureMarkerVisible(item.id);
        markerManager.highlightMarkerPin(item.id);
        setVisibilityByState();

        await loadRoutesForMode(activeMode, null, { fit: true });

        const origin = getReferenceCoords();
        fetchNavigationRoutes({
            fromCoords: origin,
            toCoords: [item.lat, item.lng],
            mode: "walk",
            destinationName: item.name,
        }).then((walkRoutes) => {
            if (walkRoutes && state === "preview" && activeItem?.id === item.id) {
                routesByMode.walk = walkRoutes;
                updateModeButtonsUi();
            }
        });

        if (autoStartLive && state === "preview") {
            startLiveNavigation();
        }
    };

    const updateLiveProgressUi = (coords, accuracyMeters) => {
        const route = getActiveRoute();
        if (!route || !activeItem) return;

        const directDistToDest = haversineMeters(coords[0], coords[1], activeItem.lat, activeItem.lng);
        if (directDistToDest <= ARRIVAL_THRESHOLD_METERS) {
            triggerArrival();
            return;
        }

        const projection = projectPointOntoRoute(coords, route.coords);
        if (!projection) return;

        let heading = lastHeadingDeg;
        if (lastLiveCoords && haversineMeters(lastLiveCoords[0], lastLiveCoords[1], coords[0], coords[1]) >= 4) {
            heading = computeBearing(lastLiveCoords, coords);
        } else if (Number.isFinite(projection.segmentBearing)) {
            heading = projection.segmentBearing;
        }
        lastHeadingDeg = heading;
        lastLiveCoords = coords;

        const markerCoords =
            projection.crossTrackMeters <= 25 ? projection.snappedPoint : coords;
        updateLiveMarker(markerCoords, heading, accuracyMeters);

        renderNavigationRoutes({
            targetGroup: navRouteGroup,
            routes: [route],
            selectedIndex: 0,
            passedCoords: projection.passedCoords,
            remainingCoords: projection.remainingCoords,
        });

        const remainingRatio = projection.totalMeters > 0
            ? projection.remainingMeters / projection.totalMeters
            : 0;
        const remainingMin = Math.max(1, Math.ceil((route.durationSeconds * remainingRatio) / 60));
        const remDistLabel = formatDistanceId(projection.remainingMeters);
        const etaLabel = formatDurationId(remainingMin);
        const arrivalLabel = formatArrivalWib(remainingMin);

        if (progressBarEl) {
            progressBarEl.style.width = `${Math.max(4, Math.min(100, Math.round(projection.progress * 100)))}%`;
        }
        if (hudEtaEl) hudEtaEl.textContent = etaLabel;
        if (hudDistEl) hudDistEl.textContent = remDistLabel;
        if (hudArrivalEl) hudArrivalEl.textContent = `Tiba ${arrivalLabel}`;
        if (bannerGpsEl) {
            bannerGpsEl.textContent = accuracyMeters ? `GPS ±${Math.round(accuracyMeters)} m` : "GPS Aktif";
        }

        const steps = route.steps || [];
        let activeIdx = 0;
        for (let i = 0; i < steps.length; i++) {
            if (projection.passedMeters >= steps[i].startMeters - 12) {
                activeIdx = i;
            }
        }

        const currentStep = steps[activeIdx] || steps[0];
        const nextStep = steps[activeIdx + 1] || null;
        const distToNext = nextStep
            ? Math.max(5, nextStep.startMeters - projection.passedMeters)
            : projection.remainingMeters;

        const displayStep =
            nextStep && distToNext <= 220 && currentStep?.maneuverType !== "arrive"
                ? nextStep
                : currentStep;

        if (displayStep) {
            const distToNextLabel = formatDistanceId(distToNext);
            if (bannerIconEl) {
                bannerIconEl.innerHTML = getManeuverIconSvg(displayStep.iconType, "size-7");
            }
            if (bannerDistEl) bannerDistEl.textContent = distToNextLabel;
            if (bannerInstructionEl) bannerInstructionEl.textContent = displayStep.instruction;

            const modeCfg = TRAVEL_MODES[activeMode] || TRAVEL_MODES.car;
            const stepKey = `${selectedRouteIndex}:${displayStep.index}`;
            if (
                voiceEnabled &&
                distToNext <= modeCfg.announceThresholdMeters &&
                lastSpokenStepKey !== stepKey
            ) {
                lastSpokenStepKey = stepKey;
                speakInstruction(`Dalam ${distToNextLabel}, ${displayStep.instruction}`);
            }

            const stepChanged = lastNotifiedStepKey !== stepKey;
            if (stepChanged) {
                lastNotifiedStepKey = stepKey;
            }
            pushLiveNotification({
                title: `${distToNextLabel} · ${displayStep.instruction}`,
                body: `Menuju ${activeItem.name} · Sisa ${remDistLabel} (${etaLabel}, tiba ${arrivalLabel})`,
                renotify: stepChanged && distToNext <= modeCfg.announceThresholdMeters,
                force: stepChanged,
            });
        }

        if (bannerNextEl) {
            const upcoming = displayStep === nextStep ? steps[activeIdx + 2] : nextStep;
            bannerNextEl.textContent = upcoming
                ? `Selanjutnya: ${upcoming.instruction}`
                : `Menuju ${activeItem.name}`;
        }

        if (liveStepsListEl) {
            liveStepsListEl.innerHTML = renderStepsMarkup(steps, activeIdx);
        }

        if (autoFollow && !isOverviewMode) {
            focusLiveCamera(markerCoords);
        }

        const now = Date.now();
        const isGoodAccuracy = !accuracyMeters || accuracyMeters <= OFF_ROUTE_MAX_ACCURACY_METERS;
        if (
            projection.crossTrackMeters > OFF_ROUTE_THRESHOLD_METERS &&
            isGoodAccuracy &&
            !isRerouting &&
            now - lastRerouteAt >= REROUTE_COOLDOWN_MS
        ) {
            triggerOffRouteReroute(coords);
        }
    };

    const triggerOffRouteReroute = async (liveCoords) => {
        isRerouting = true;
        lastRerouteAt = Date.now();
        bannerRerouteEl?.classList.remove("hidden");

        try {
            const newRoutes = await loadRoutesForMode(activeMode, liveCoords, {
                fit: false,
                skipCache: true,
            });
            if (newRoutes && state === "navigating") {
                lastSpokenStepKey = null;
                lastNotifiedStepKey = null;
                speakInstruction("Rute diperbarui mengikuti posisi Anda.");
                updateLiveProgressUi(liveCoords, null);
            }
        } finally {
            isRerouting = false;
            bannerRerouteEl?.classList.add("hidden");
        }
    };

    const triggerArrival = () => {
        const destName = activeItem?.name || "Puskesmas Tujuan";
        const destAddress = activeItem?.address || "";

        if (watchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        liveLayerGroup.clearLayers();
        liveMarker = null;
        liveAccuracyCircle = null;
        releaseWakeLock();
        clearSavedSession();

        state = "arrived";

        if (arrivalNameEl) arrivalNameEl.textContent = destName;
        if (arrivalMetaEl) {
            arrivalMetaEl.textContent = `${destAddress}${activeItem?.igd ? " · IGD Siaga 24 Jam" : ""}`;
        }
        if (arrivalPhoneLink) {
            const rawPhone = activeItem?.phone || "";
            const digits = String(rawPhone).replace(/[^0-9+]/g, "");
            if (digits.length >= 6) {
                arrivalPhoneLink.href = `tel:${digits}`;
                if (arrivalPhoneLabel) arrivalPhoneLabel.textContent = rawPhone;
                arrivalPhoneLink.classList.remove("hidden");
            } else {
                arrivalPhoneLink.classList.add("hidden");
            }
        }

        speakInstruction(`Anda telah tiba di ${destName}.`);
        pushLiveNotification({
            title: `Tiba di ${destName}`,
            body: destAddress || "Anda telah sampai di lokasi Puskesmas tujuan.",
            renotify: true,
            isArrived: true,
            force: true,
        });
        setVisibilityByState();
    };

    const startLiveNavigation = async () => {
        if (!activeItem) return;

        if (!navigator.geolocation) {
            showFeedback(
                "Browser ini tidak mendukung pelacakan GPS live. Anda tetap dapat mengikuti daftar langkah atau membuka Google Maps.",
                "error",
            );
            return;
        }

        onPauseGeoWatch?.();
        state = "navigating";
        autoFollow = true;
        isOverviewMode = false;
        lastLiveCoords = null;
        lastSpokenStepKey = null;
        lastNotifiedStepKey = null;
        isRerouting = false;
        saveActiveSession();
        setVisibilityByState();
        requestWakeLock();

        // Minta izin notifikasi secara ramah agar status navigasi tampil di bilah notifikasi HP
        ensureNotificationPermission(true).then((granted) => {
            if (!granted || state !== "navigating") return;
            const activeRoute = getActiveRoute();
            const first = activeRoute?.steps?.[0];
            pushLiveNotification({
                title: `Navigasi ke ${activeItem.name}`,
                body: first
                    ? `${first.instruction} · Estimasi ${formatDurationId(activeRoute.durationMin)} (${formatDistanceId(activeRoute.distanceMeters)})`
                    : "Pelacakan lokasi live aktif.",
                force: true,
            });
        });

        const initialCoords = getReferenceCoords();
        const route = getActiveRoute();
        if (route) {
            const firstStep = route.steps?.[0];
            if (bannerIconEl && firstStep) {
                bannerIconEl.innerHTML = getManeuverIconSvg(firstStep.iconType, "size-7");
            }
            if (bannerDistEl) {
                bannerDistEl.textContent = firstStep
                    ? formatDistanceId(firstStep.distanceMeters)
                    : formatDistanceId(route.distanceMeters);
            }
            if (bannerInstructionEl) {
                bannerInstructionEl.textContent = firstStep?.instruction || `Menuju ${activeItem.name}`;
            }
            if (bannerNextEl) {
                bannerNextEl.textContent = route.steps?.[1]
                    ? `Selanjutnya: ${route.steps[1].instruction}`
                    : `Menuju ${activeItem.name}`;
            }
            if (bannerGpsEl) bannerGpsEl.textContent = "Mengunci GPS...";
            if (hudEtaEl) hudEtaEl.textContent = formatDurationId(route.durationMin);
            if (hudDistEl) hudDistEl.textContent = formatDistanceId(route.distanceMeters);
            if (hudArrivalEl) hudArrivalEl.textContent = `Tiba ${formatArrivalWib(route.durationMin)}`;
            if (progressBarEl) progressBarEl.style.width = "4%";

            updateLiveMarker(initialCoords, 0, null);
            focusLiveCamera(initialCoords);
        }

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (state !== "navigating") return;
                const { latitude, longitude, accuracy, heading, speed } = pos.coords;
                const coords = [latitude, longitude];

                if (
                    typeof heading === "number" &&
                    Number.isFinite(heading) &&
                    typeof speed === "number" &&
                    speed > 0.8
                ) {
                    lastHeadingDeg = heading;
                }

                onSyncReferenceCoords?.(coords, accuracy);

                if (!lastLiveCoords) {
                    const currentOrigin = getActiveRoute()?.coords?.[0];
                    if (
                        currentOrigin &&
                        haversineMeters(currentOrigin[0], currentOrigin[1], coords[0], coords[1]) > 60
                    ) {
                        lastLiveCoords = coords;
                        triggerOffRouteReroute(coords);
                        return;
                    }
                }

                updateLiveProgressUi(coords, accuracy);
            },
            (err) => {
                if (state !== "navigating") return;
                const msg =
                    err?.code === 1
                        ? "Izin GPS ditolak. Aktifkan izin lokasi browser untuk navigasi live, atau gunakan tombol Google Maps."
                        : "Sinyal GPS belum tersedia. Pastikan GPS aktif atau gunakan koneksi HTTPS.";
                stopWatchPosition();
                clearSavedSession();
                state = "preview";
                setVisibilityByState();
                showFeedback(msg, "error");
            },
            {
                enableHighAccuracy: true,
                maximumAge: 1000,
                timeout: 10000,
            },
        );
    };

    const stopLiveNavigation = (returnToPreview = true) => {
        stopWatchPosition();
        clearSavedSession();
        if (returnToPreview && activeItem) {
            state = "preview";
            setVisibilityByState();
            drawCurrentRouteOnMap(true);
            return;
        }
        closeNavigation();
    };

    const closeNavigation = () => {
        if (fetchController) {
            fetchController.abort();
            fetchController = null;
        }
        stopWatchPosition();
        clearSavedSession();
        navRouteGroup.clearLayers();
        state = "idle";
        activeItem = null;
        routesByMode = {};
        currentRoutes = [];
        selectedRouteIndex = 0;
        showFeedback("");
        setVisibilityByState();
    };

    const refreshOriginFromReference = () => {
        if (state !== "preview" || !activeItem) return;
        syncOriginHeader();
        routesByMode = {};
        loadRoutesForMode(activeMode, null, { fit: true });
    };

    const checkPendingResumeSession = () => {
        if (state !== "idle" || !puskesmasById) return;
        const saved = readSavedSession();
        if (!saved) return;
        const matched = puskesmasById.get(String(saved.facilityId));
        if (!matched) {
            clearSavedSession();
            return;
        }
        pendingResumeSession = { item: matched, mode: saved.mode || "car" };
        if (resumeDestEl) {
            resumeDestEl.textContent = matched.name || saved.facilityName || "Puskesmas tujuan";
        }
        resumeBanner?.classList.remove("hidden");
    };

    // Gestur sentuh geser naik/turun pada handle bottom sheet mobile
    const attachSwipeHandle = (handleEl, onSwipeUp, onSwipeDown) => {
        if (!handleEl) return;
        let startY = null;
        handleEl.addEventListener(
            "touchstart",
            (e) => {
                startY = e.touches?.[0]?.clientY ?? null;
            },
            { passive: true },
        );
        handleEl.addEventListener(
            "touchend",
            (e) => {
                if (startY === null) return;
                const endY = e.changedTouches?.[0]?.clientY ?? startY;
                const dy = endY - startY;
                startY = null;
                if (dy < -28) onSwipeUp?.();
                else if (dy > 28) onSwipeDown?.();
            },
            { passive: true },
        );
    };

    attachSwipeHandle(
        previewHandle,
        () => setPreviewStepsExpanded(true),
        () => setPreviewStepsExpanded(false),
    );
    previewHandle?.addEventListener("click", () => setPreviewStepsExpanded(!previewStepsExpanded));

    attachSwipeHandle(
        liveStepsHandle,
        null,
        () => liveStepsSheet?.classList.add("hidden"),
    );

    togglePreviewStepsBtn?.addEventListener("click", () => {
        setPreviewStepsExpanded(!previewStepsExpanded);
        if (!previewStepsExpanded) {
            requestAnimationFrame(() => fitRouteBounds(getActiveRoute()));
        }
    });

    resumeConfirmBtn?.addEventListener("click", () => {
        resumeBanner?.classList.add("hidden");
        if (pendingResumeSession?.item) {
            openRoutePreview(pendingResumeSession.item, {
                autoStartLive: true,
                mode: pendingResumeSession.mode,
            });
        }
    });

    resumeDismissBtn?.addEventListener("click", () => {
        resumeBanner?.classList.add("hidden");
        pendingResumeSession = null;
        clearSavedSession();
    });

    closePreviewBtn?.addEventListener("click", () => closeNavigation());
    startLiveBtn?.addEventListener("click", () => startLiveNavigation());
    stopLiveBtn?.addEventListener("click", () => stopLiveNavigation(true));
    arrivalFinishBtn?.addEventListener("click", () => closeNavigation());

    originGpsBtn?.addEventListener("click", () => {
        if (!navigator.geolocation) {
            showFeedback("Perangkat tidak mendukung GPS.", "warning");
            return;
        }
        showFeedback("Mengambil posisi GPS terbaru...", "info");
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const coords = [pos.coords.latitude, pos.coords.longitude];
                onSyncReferenceCoords?.(coords, pos.coords.accuracy);
                syncOriginHeader();
                routesByMode = {};
                loadRoutesForMode(activeMode, coords, { fit: true });
            },
            () => {
                showFeedback("Gagal mengakses GPS. Pastikan izin lokasi diaktifkan.", "warning");
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 },
        );
    });

    modeButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            const nextMode = btn.dataset.navMode;
            if (!nextMode || nextMode === activeMode || !activeItem) return;
            activeMode = nextMode;

            if (routesByMode[activeMode]?.length) {
                currentRoutes = routesByMode[activeMode];
                selectedRouteIndex = 0;
                renderPreviewData();
                drawCurrentRouteOnMap(true);
            } else {
                loadRoutesForMode(activeMode, null, { fit: true });
            }
        });
    });

    notifyBtn?.addEventListener("click", async () => {
        if (notificationsEnabled) {
            notificationsEnabled = false;
            updateNotifyButtonUi();
            clearLiveNotification();
            return;
        }
        const granted = await ensureNotificationPermission(true);
        if (granted && lastNotificationPayload) {
            pushLiveNotification({ ...lastNotificationPayload, force: true });
        }
    });

    voiceBtn?.addEventListener("click", () => {
        voiceEnabled = !voiceEnabled;
        voiceBtn.setAttribute("aria-pressed", String(voiceEnabled));
        voiceIconOff?.classList.toggle("hidden", voiceEnabled);
        voiceIconOn?.classList.toggle("hidden", !voiceEnabled);
        voiceBtn.classList.toggle("bg-[var(--accent-tint)]", voiceEnabled);
        voiceBtn.classList.toggle("text-[var(--accent)]", voiceEnabled);
        voiceBtn.classList.toggle("border-[var(--accent)]", voiceEnabled);

        if (voiceEnabled) {
            speakInstruction("Panduan suara diaktifkan.");
        } else if (typeof window.speechSynthesis !== "undefined") {
            window.speechSynthesis.cancel();
        }
    });

    liveStepsBtn?.addEventListener("click", () => {
        liveStepsSheet?.classList.toggle("hidden");
    });

    closeLiveStepsBtn?.addEventListener("click", () => {
        liveStepsSheet?.classList.add("hidden");
    });

    overviewBtn?.addEventListener("click", () => {
        if (state !== "navigating") return;
        isOverviewMode = !isOverviewMode;
        updateOverviewButtonUi();
        if (isOverviewMode) {
            autoFollow = false;
            recenterBtn?.classList.remove("hidden");
            fitRouteBounds(getActiveRoute(), true);
        } else {
            autoFollow = true;
            recenterBtn?.classList.add("hidden");
            focusLiveCamera(lastLiveCoords || getReferenceCoords());
        }
    });

    map.on("dragstart", () => {
        if (state === "navigating" && autoFollow) {
            autoFollow = false;
            recenterBtn?.classList.remove("hidden");
        }
    });

    recenterBtn?.addEventListener("click", () => {
        autoFollow = true;
        isOverviewMode = false;
        updateOverviewButtonUi();
        recenterBtn?.classList.add("hidden");
        focusLiveCamera(lastLiveCoords || getReferenceCoords());
    });

    // Inisialisasi ikon notifikasi bila izin sudah pernah diberikan sebelumnya
    if (typeof Notification !== "undefined" && Notification.permission === "granted") {
        notificationsEnabled = true;
        updateNotifyButtonUi();
    }

    return {
        getState,
        isActive,
        openRoutePreview,
        startLiveNavigation,
        stopLiveNavigation,
        closeNavigation,
        refreshOriginFromReference,
        checkPendingResumeSession,
    };
}
