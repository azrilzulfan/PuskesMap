import L from "leaflet";

const routeCache = new Map();

function buildCacheKey(fromCoords, toCoords) {
    return `${Number(fromCoords[0]).toFixed(5)},${Number(fromCoords[1]).toFixed(5)}->${Number(toCoords[0]).toFixed(5)},${Number(toCoords[1]).toFixed(5)}`;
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
 * Ambil rute jalan sebenarnya melalui layanan OSRM (OpenStreetMap) dengan fallback garis putus-putus.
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
