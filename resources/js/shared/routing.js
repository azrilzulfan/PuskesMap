import L from "leaflet";

const routeCache = new Map();
const navRouteCache = new Map();

export const TRAVEL_MODES = {
    car: {
        id: "car",
        label: "Mobil",
        osrmProfile: "driving",
        durationFactor: 1.0,
        fallbackSpeedKmh: 28,
        announceThresholdMeters: 120,
    },
    moto: {
        id: "moto",
        label: "Motor",
        osrmProfile: "driving",
        durationFactor: 0.78,
        fallbackSpeedKmh: 34,
        announceThresholdMeters: 110,
    },
    walk: {
        id: "walk",
        label: "Jalan Kaki",
        osrmProfile: "foot",
        durationFactor: 1.0,
        fallbackSpeedKmh: 4.8,
        announceThresholdMeters: 45,
    },
};

function buildCacheKey(fromCoords, toCoords, suffix = "") {
    const base = `${Number(fromCoords[0]).toFixed(5)},${Number(fromCoords[1]).toFixed(5)}->${Number(toCoords[0]).toFixed(5)},${Number(toCoords[1]).toFixed(5)}`;
    return suffix ? `${base}:${suffix}` : base;
}

export function haversineMeters(lat1, lng1, lat2, lng2) {
    const R = 6371000;
    const toRad = Math.PI / 180;
    const dLat = (lat2 - lat1) * toRad;
    const dLng = (lng2 - lng1) * toRad;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * toRad) *
            Math.cos(lat2 * toRad) *
            Math.sin(dLng / 2) *
            Math.sin(dLng / 2);

    return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

export function computeBearing(fromCoords, toCoords) {
    const toRad = Math.PI / 180;
    const lat1 = Number(fromCoords[0]) * toRad;
    const lat2 = Number(toCoords[0]) * toRad;
    const dLng = (Number(toCoords[1]) - Number(fromCoords[1])) * toRad;

    const y = Math.sin(dLng) * Math.cos(lat2);
    const x =
        Math.cos(lat1) * Math.sin(lat2) -
        Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng);
    const deg = (Math.atan2(y, x) * 180) / Math.PI;

    return (deg + 360) % 360;
}

export function formatDistanceId(meters) {
    const value = Math.max(0, Number(meters) || 0);
    if (value < 950) {
        const rounded = value < 50 ? Math.max(5, Math.round(value / 5) * 5) : Math.round(value / 10) * 10;
        return `${rounded} m`;
    }

    return `${(value / 1000).toFixed(1).replace(".", ",")} km`;
}

export function formatDurationId(minutes) {
    const mins = Math.max(1, Math.round(Number(minutes) || 1));
    if (mins < 60) {
        return `${mins} mnt`;
    }
    const hrs = Math.floor(mins / 60);
    const rem = mins % 60;
    return rem > 0 ? `${hrs} jam ${rem} mnt` : `${hrs} jam`;
}

export function formatArrivalWib(durationMinutes, now = new Date()) {
    const wibMs = now.getTime() + 7 * 3600 * 1000 + Math.max(1, Math.round(durationMinutes || 1)) * 60 * 1000;
    const wib = new Date(wibMs);
    const hh = String(wib.getUTCHours()).padStart(2, "0");
    const mm = String(wib.getUTCMinutes()).padStart(2, "0");

    return `${hh}.${mm} WIB`;
}

function resolveIconType(maneuverType, modifier) {
    if (maneuverType === "arrive") return "arrive";
    if (maneuverType === "roundabout" || maneuverType === "rotary" || maneuverType === "roundabout turn") {
        return "roundabout";
    }

    switch (modifier) {
        case "left":
        case "sharp left":
            return "left";
        case "slight left":
            return "slight-left";
        case "right":
        case "sharp right":
            return "right";
        case "slight right":
            return "slight-right";
        case "uturn":
            return "uturn";
        default:
            return "straight";
    }
}

function translateModifier(modifier) {
    switch (modifier) {
        case "left":
            return "Belok kiri";
        case "sharp left":
            return "Belok tajam ke kiri";
        case "slight left":
            return "Serong kiri";
        case "right":
            return "Belok kanan";
        case "sharp right":
            return "Belok tajam ke kanan";
        case "slight right":
            return "Serong kanan";
        case "uturn":
            return "Putar balik";
        default:
            return "Lurus terus";
    }
}

export function formatManeuverInstruction(step, destinationName = "Puskesmas tujuan") {
    const maneuver = step?.maneuver || {};
    const type = maneuver.type || "continue";
    const modifier = maneuver.modifier || "straight";
    const street = typeof step?.name === "string" && step.name.trim() !== "" ? step.name.trim() : "";
    const streetClause = street ? ` ke ${street}` : "";
    const onStreetClause = street ? ` di ${street}` : "";
    const iconType = resolveIconType(type, modifier);

    let instruction = "Lurus terus mengikuti jalur";

    if (type === "depart") {
        instruction = street ? `Mulai perjalanan menuju ${street}` : "Mulai perjalanan mengikuti jalur";
    } else if (type === "arrive") {
        const side =
            modifier === "left"
                ? " (tujuan di sebelah kiri)"
                : modifier === "right"
                  ? " (tujuan di sebelah kanan)"
                  : "";
        instruction = `Tiba di ${destinationName}${side}`;
    } else if (type === "roundabout" || type === "rotary" || type === "roundabout turn") {
        const exitNum = Number(maneuver.exit || 0);
        const exitLabel = exitNum > 0 ? `ambil jalur keluar ke-${exitNum}` : "lanjutkan keluar bundaran";
        instruction = `Di bundaran, ${exitLabel}${streetClause}`;
    } else if (type === "fork") {
        const dir = modifier.includes("left") ? "Ambil jalur kiri" : modifier.includes("right") ? "Ambil jalur kanan" : "Tetap di jalur utama";
        instruction = `${dir} di persimpangan${streetClause}`;
    } else if (type === "merge") {
        instruction = `Gabung ke jalur utama${streetClause}`;
    } else if (type === "end of road") {
        instruction = `Di ujung jalan, ${translateModifier(modifier).toLowerCase()}${streetClause}`;
    } else if (type === "new name" || type === "continue") {
        instruction =
            modifier === "straight"
                ? `Lurus terus${onStreetClause || streetClause}`
                : `${translateModifier(modifier)}${streetClause}`;
    } else {
        instruction = `${translateModifier(modifier)}${streetClause}`;
    }

    return { instruction, iconType };
}

export function getManeuverIconSvg(iconType, sizeClass = "size-6") {
    switch (iconType) {
        case "left":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19v-6a4 4 0 0 0-4-4H5"/><path d="m9 5-4 4 4 4"/></svg>`;
        case "slight-left":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19v-5L7 6"/><path d="M7 12V6h6"/></svg>`;
        case "right":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 19v-6a4 4 0 0 1 4-4h6"/><path d="m15 5 4 4-4 4"/></svg>`;
        case "slight-right":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 19v-5l8-8"/><path d="M11 6h6v6"/></svg>`;
        case "uturn":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>`;
        case "roundabout":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 16v5"/><path d="M12 8V3"/><path d="m9 6 3-3 3 3"/></svg>`;
        case "arrive":
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>`;
        default:
            return `<svg class="${sizeClass}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>`;
    }
}

/**
 * Proyeksi koordinat GPS pengguna ke segmen terdekat pada polyline rute untuk snap,
 * deteksi keluar jalur (cross-track distance), dan pemisahan jalur dilewati vs tersisa.
 */
export function projectPointOntoRoute(point, routeCoords) {
    if (!Array.isArray(routeCoords) || routeCoords.length < 2) {
        return null;
    }

    const pLat = Number(point[0]);
    const pLng = Number(point[1]);
    const cosLat = Math.cos((pLat * Math.PI) / 180);
    const metersPerDegLat = 111320;
    const metersPerDegLng = 111320 * Math.max(0.1, cosLat);

    let bestDistSq = Infinity;
    let bestSegIdx = 0;
    let bestT = 0;
    let bestSnapped = routeCoords[0];

    const segLengths = [];
    let totalMeters = 0;

    for (let i = 0; i < routeCoords.length - 1; i++) {
        const a = routeCoords[i];
        const b = routeCoords[i + 1];
        const segLen = haversineMeters(a[0], a[1], b[0], b[1]);
        segLengths.push(segLen);
        totalMeters += segLen;

        const ax = (a[1] - pLng) * metersPerDegLng;
        const ay = (a[0] - pLat) * metersPerDegLat;
        const bx = (b[1] - pLng) * metersPerDegLng;
        const by = (b[0] - pLat) * metersPerDegLat;

        const dx = bx - ax;
        const dy = by - ay;
        const lenSq = dx * dx + dy * dy;

        let t = 0;
        if (lenSq > 1e-9) {
            t = Math.max(0, Math.min(1, -(ax * dx + ay * dy) / lenSq));
        }

        const projX = ax + t * dx;
        const projY = ay + t * dy;
        const distSq = projX * projX + projY * projY;

        if (distSq < bestDistSq) {
            bestDistSq = distSq;
            bestSegIdx = i;
            bestT = t;
            bestSnapped = [
                a[0] + (b[0] - a[0]) * t,
                a[1] + (b[1] - a[1]) * t,
            ];
        }
    }

    let passedMeters = 0;
    for (let i = 0; i < bestSegIdx; i++) {
        passedMeters += segLengths[i];
    }
    passedMeters += segLengths[bestSegIdx] * bestT;

    const remainingMeters = Math.max(0, totalMeters - passedMeters);
    const progress = totalMeters > 0 ? Math.max(0, Math.min(1, passedMeters / totalMeters)) : 1;

    const passedCoords = routeCoords.slice(0, bestSegIdx + 1);
    passedCoords.push(bestSnapped);

    const remainingCoords = [bestSnapped, ...routeCoords.slice(bestSegIdx + 1)];
    const segStart = routeCoords[bestSegIdx];
    const segEnd = routeCoords[bestSegIdx + 1];
    const segmentBearing = computeBearing(segStart, segEnd);

    return {
        snappedPoint: bestSnapped,
        crossTrackMeters: Math.sqrt(bestDistSq),
        segmentIndex: bestSegIdx,
        passedCoords,
        remainingCoords,
        passedMeters,
        remainingMeters,
        totalMeters,
        progress,
        segmentBearing,
    };
}

/**
 * Hitung jarak kumulatif tiap titik koordinat dari awal rute (dalam meter)
 * agar langkah turn-by-turn dapat diselaraskan secara akurat terhadap progres pengguna.
 */
function buildCumulativeDistances(coords) {
    const cum = [0];
    for (let i = 1; i < coords.length; i++) {
        cum.push(cum[i - 1] + haversineMeters(coords[i - 1][0], coords[i - 1][1], coords[i][0], coords[i][1]));
    }
    return cum;
}

function parseOsrmRoute(rawRoute, from, to, modeConfig, destinationName) {
    const rawCoords = rawRoute?.geometry?.coordinates;
    if (!Array.isArray(rawCoords) || rawCoords.length < 2) {
        return null;
    }

    const coords = rawCoords.map(([lng, lat]) => [Number(lat), Number(lng)]);
    if (haversineMeters(from[0], from[1], coords[0][0], coords[0][1]) > 5) {
        coords.unshift(from);
    }
    const last = coords[coords.length - 1];
    if (haversineMeters(to[0], to[1], last[0], last[1]) > 5) {
        coords.push(to);
    }

    const distanceMeters = Math.max(1, Number(rawRoute.distance || 0));
    const adjustedDurationSeconds = Math.max(
        30,
        Math.round(Number(rawRoute.duration || 60) * modeConfig.durationFactor),
    );

    const leg = Array.isArray(rawRoute.legs) ? rawRoute.legs[0] : null;
    const rawSteps = Array.isArray(leg?.steps) ? leg.steps : [];
    const cumDists = buildCumulativeDistances(coords);
    const totalPolyMeters = cumDists[cumDists.length - 1] || distanceMeters;

    let runningMeters = 0;
    const steps = rawSteps.map((step, index) => {
        const { instruction, iconType } = formatManeuverInstruction(step, destinationName);
        const stepLoc = Array.isArray(step?.maneuver?.location)
            ? [Number(step.maneuver.location[1]), Number(step.maneuver.location[0])]
            : coords[Math.min(index, coords.length - 1)];

        const stepStartMeters = runningMeters;
        const stepDistMeters = Math.max(0, Number(step.distance || 0));
        runningMeters += stepDistMeters;

        return {
            index,
            instruction,
            iconType,
            maneuverType: step?.maneuver?.type || "continue",
            modifier: step?.maneuver?.modifier || "straight",
            streetName: typeof step?.name === "string" ? step.name.trim() : "",
            distanceMeters: stepDistMeters,
            durationSeconds: Math.round(Number(step.duration || 0) * modeConfig.durationFactor),
            startMeters: Math.min(stepStartMeters, totalPolyMeters),
            endMeters: Math.min(runningMeters, totalPolyMeters),
            location: stepLoc,
        };
    });

    const summary = typeof leg?.summary === "string" && leg.summary.trim() !== ""
        ? leg.summary.trim()
        : steps.find((s) => s.streetName)?.streetName || "Rute Jalan Utama";

    return {
        coords,
        distanceMeters,
        distanceKm: Number((distanceMeters / 1000).toFixed(2)),
        durationSeconds: adjustedDurationSeconds,
        durationMin: Math.max(1, Math.round(adjustedDurationSeconds / 60)),
        via: summary,
        steps,
        isRoadRoute: true,
    };
}

function buildFallbackRoute(from, to, modeConfig, destinationName) {
    const distMeters = Math.max(10, haversineMeters(from[0], from[1], to[0], to[1]));
    const estSeconds = Math.max(60, Math.round((distMeters / 1000 / modeConfig.fallbackSpeedKmh) * 3600));

    return {
        coords: [from, to],
        distanceMeters: distMeters,
        distanceKm: Number((distMeters / 1000).toFixed(2)),
        durationSeconds: estSeconds,
        durationMin: Math.max(1, Math.round(estSeconds / 60)),
        via: "Jalur Garis Lurus (Mode Cadangan)",
        steps: [
            {
                index: 0,
                instruction: `Arahkan perjalanan menuju ${destinationName}`,
                iconType: "straight",
                maneuverType: "depart",
                modifier: "straight",
                streetName: "",
                distanceMeters: distMeters,
                durationSeconds: estSeconds,
                startMeters: 0,
                endMeters: distMeters,
                location: from,
            },
            {
                index: 1,
                instruction: `Tiba di ${destinationName}`,
                iconType: "arrive",
                maneuverType: "arrive",
                modifier: "straight",
                streetName: "",
                distanceMeters: 0,
                durationSeconds: 0,
                startMeters: distMeters,
                endMeters: distMeters,
                location: to,
            },
        ],
        isRoadRoute: false,
    };
}

/**
 * Ambil rute navigasi lengkap (rute utama + alternatif + langkah belokan Bahasa Indonesia) dari OSRM.
 */
export async function fetchNavigationRoutes({
    fromCoords,
    toCoords,
    mode = "car",
    destinationName = "Puskesmas tujuan",
    signal = null,
    skipCache = false,
}) {
    const modeConfig = TRAVEL_MODES[mode] || TRAVEL_MODES.car;
    const from = [Number(fromCoords[0]), Number(fromCoords[1])];
    const to = [Number(toCoords[0]), Number(toCoords[1])];

    if (![...from, ...to].every(Number.isFinite)) {
        return [];
    }

    const cacheKey = buildCacheKey(from, to, `${modeConfig.id}:${destinationName}`);
    if (!skipCache && navRouteCache.has(cacheKey)) {
        return navRouteCache.get(cacheKey);
    }

    const timeoutController = new AbortController();
    const timeoutId = setTimeout(() => timeoutController.abort(), 6000);
    const abortHandler = () => timeoutController.abort();

    if (signal) {
        if (signal.aborted) {
            clearTimeout(timeoutId);
            return null;
        }
        signal.addEventListener("abort", abortHandler, { once: true });
    }

    try {
        const url = `https://router.project-osrm.org/route/v1/${modeConfig.osrmProfile}/${from[1]},${from[0]};${to[1]},${to[0]}?overview=full&geometries=geojson&steps=true&alternatives=true`;
        const response = await fetch(url, {
            signal: timeoutController.signal,
            headers: { Accept: "application/json" },
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        const rawRoutes = Array.isArray(data?.routes) ? data.routes.slice(0, 2) : [];
        const parsed = rawRoutes
            .map((r) => parseOsrmRoute(r, from, to, modeConfig, destinationName))
            .filter(Boolean);

        if (parsed.length === 0) {
            throw new Error("Rute jalan tidak ditemukan");
        }

        navRouteCache.set(cacheKey, parsed);
        return parsed;
    } catch (error) {
        if (error?.name === "AbortError" && signal?.aborted) {
            return null;
        }

        return [buildFallbackRoute(from, to, modeConfig, destinationName)];
    } finally {
        clearTimeout(timeoutId);
        if (signal) {
            signal.removeEventListener("abort", abortHandler);
        }
    }
}

function renderPolylineIntoGroup(targetGroup, latLngs, { color, weight, dashed, pane }) {
    targetGroup.clearLayers();

    const lineOptions = {
        color,
        weight: dashed ? Math.max(2, weight - 1) : weight,
        opacity: dashed ? 0.85 : 0.95,
        lineJoin: "round",
        lineCap: "round",
        interactive: false,
    };

    if (dashed) {
        lineOptions.dashArray = "6, 8";
    } else {
        const casingOptions = {
            color: "#FFFFFF",
            weight: weight + 3,
            opacity: 0.9,
            lineJoin: "round",
            lineCap: "round",
            interactive: false,
        };
        if (pane) {
            casingOptions.pane = pane;
        }
        L.polyline(latLngs, casingOptions).addTo(targetGroup);
    }

    if (pane) {
        lineOptions.pane = pane;
    }

    L.polyline(latLngs, lineOptions).addTo(targetGroup);
}

/**
 * Gambar rute navigasi (alternatif dapat diklik pada pratinjau, jalur terlewati abu-abu, jalur aktif biru).
 */
export function renderNavigationRoutes({
    targetGroup,
    routes = [],
    selectedIndex = 0,
    passedCoords = null,
    remainingCoords = null,
    onSelectAlternative = null,
    pane = undefined,
}) {
    if (!targetGroup) return;
    targetGroup.clearLayers();

    const activeRoute = routes[selectedIndex] || routes[0];
    if (!activeRoute) return;

    const addLine = (coords, opts) => {
        if (!Array.isArray(coords) || coords.length < 2) return null;
        const options = { lineJoin: "round", lineCap: "round", ...opts };
        if (pane) options.pane = pane;
        return L.polyline(coords, options).addTo(targetGroup);
    };

    // Gambar rute alternatif di belakang rute utama saat mode pratinjau
    if (!passedCoords && routes.length > 1) {
        routes.forEach((route, idx) => {
            if (idx === selectedIndex) return;
            addLine(route.coords, {
                color: "#FFFFFF",
                weight: 9,
                opacity: 0.85,
                interactive: false,
            });
            const altLine = addLine(route.coords, {
                color: "#94A3B8",
                weight: 5,
                opacity: 0.9,
                interactive: Boolean(onSelectAlternative),
            });
            if (altLine && onSelectAlternative) {
                altLine.on("click", () => onSelectAlternative(idx));
            }
        });
    }

    // Gambar bagian rute yang sudah dilewati dengan warna abu-abu lembut
    if (Array.isArray(passedCoords) && passedCoords.length >= 2) {
        addLine(passedCoords, {
            color: "#94A3B8",
            weight: 6,
            opacity: 0.78,
            interactive: false,
        });
    }

    const activeCoords =
        Array.isArray(remainingCoords) && remainingCoords.length >= 2
            ? remainingCoords
            : activeRoute.coords;

    const isDashed = activeRoute.isRoadRoute === false;
    if (!isDashed) {
        addLine(activeCoords, {
            color: "#FFFFFF",
            weight: 10,
            opacity: 0.95,
            interactive: false,
        });
    }

    addLine(activeCoords, {
        color: "#067DCF",
        weight: isDashed ? 4 : 6,
        opacity: 0.98,
        dashArray: isDashed ? "8, 8" : undefined,
        interactive: false,
    });
}

/**
 * Ambil rute jalan sebenarnya melalui layanan OSRM (OpenStreetMap) dengan fallback garis putus-putus.
 * Dipertahankan kompatibel penuh untuk preview cepat pada peta publik & analitik internal.
 */
export async function drawStreetRoute({
    targetGroup,
    fromCoords,
    toCoords,
    color = "#067DCF",
    weight = 4,
    pane = undefined,
    signal = null,
}) {
    if (!targetGroup || !fromCoords || !toCoords) {
        return null;
    }

    const from = [Number(fromCoords[0]), Number(fromCoords[1])];
    const to = [Number(toCoords[0]), Number(toCoords[1])];
    if (![...from, ...to].every(Number.isFinite)) {
        return null;
    }

    const key = buildCacheKey(from, to);
    const cached = routeCache.get(key);
    if (cached?.coords?.length >= 2) {
        renderPolylineIntoGroup(targetGroup, cached.coords, {
            color,
            weight,
            dashed: false,
            pane,
        });

        return { ...cached, isRoadRoute: true };
    }

    // Tampilkan garis sementara selama rute jalan dimuat agar respons terasa instan.
    renderPolylineIntoGroup(targetGroup, [from, to], {
        color,
        weight,
        dashed: true,
        pane,
    });

    const timeoutController = new AbortController();
    const timeoutId = setTimeout(() => timeoutController.abort(), 4500);
    const abortHandler = () => timeoutController.abort();

    if (signal) {
        if (signal.aborted) {
            clearTimeout(timeoutId);
            return null;
        }
        signal.addEventListener("abort", abortHandler, { once: true });
    }

    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${from[1]},${from[0]};${to[1]},${to[0]}?overview=full&geometries=geojson`;
        const response = await fetch(url, {
            signal: timeoutController.signal,
            headers: { Accept: "application/json" },
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        const route = Array.isArray(data?.routes) ? data.routes[0] : null;
        const rawCoords = route?.geometry?.coordinates;

        if (!Array.isArray(rawCoords) || rawCoords.length < 2) {
            throw new Error("Rute jalan tidak ditemukan");
        }

        const latLngs = rawCoords.map(([lng, lat]) => [Number(lat), Number(lng)]);
        latLngs.unshift(from);
        latLngs.push(to);

        const result = {
            coords: latLngs,
            distanceKm: Number(((route.distance || 0) / 1000).toFixed(2)),
            durationMin: Math.max(1, Math.round((route.duration || 0) / 60)),
        };

        routeCache.set(key, result);

        if (!signal?.aborted) {
            renderPolylineIntoGroup(targetGroup, latLngs, {
                color,
                weight,
                dashed: false,
                pane,
            });
        }

        return { ...result, isRoadRoute: true };
    } catch (error) {
        if (error?.name === "AbortError" && signal?.aborted) {
            return null;
        }

        return { coords: [from, to], isRoadRoute: false };
    } finally {
        clearTimeout(timeoutId);
        if (signal) {
            signal.removeEventListener("abort", abortHandler);
        }
    }
}
