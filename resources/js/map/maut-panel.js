import { isFacilityOpenNow } from "../shared/operasional.js";
import { MAUT_CRITERIA, escapeHtml, formatKm } from "./utils.js";

// Pengendali mesin rekomendasi multikriteria MAUT dengan pembatalan request stale (AbortController).
export function createMautController({
    rekomendasiUrl,
    csrfToken,
    canUsePemda,
    getReferenceCoords,
    getRadiusMeters,
    onExpandRadius,
    onSpotlightFacility,
    onOpenDetail,
    onResetCenter,
}) {
    const runBtn = document.getElementById("btn-run-maut");
    const runBtnLabel = document.getElementById("btn-run-maut-label");
    const container = document.getElementById("maut-cards-container");
    const evaluatedBadge = document.getElementById("maut-evaluated-badge");

    let activeController = null;

    const setLoadingState = (isLoading) => {
        if (!runBtn) return;
        runBtn.disabled = isLoading;
        runBtn.setAttribute("aria-busy", String(isLoading));
        if (runBtnLabel) {
            runBtnLabel.textContent = isLoading ? "Menghitung..." : "Cari Terbaik";
        }
    };

    const renderCriteriaUtilities = (utilities = {}) =>
        MAUT_CRITERIA.map(({ key, label }) => {
            const pct = Math.round(Number(utilities[key] ?? 0) * 100);
            return `
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="text-[var(--text-muted)]">${escapeHtml(label)}</span>
                    <span class="font-medium text-[var(--text)] tabular-nums">${pct}%</span>
                </div>
            `;
        }).join("");

    const renderRecommendations = (data, closeMobileDrawer) => {
        const recommendations = Array.isArray(data.recommendations)
            ? data.recommendations
            : [];

        if (evaluatedBadge) {
            const totalEvaluated = Number(data.total_evaluated ?? recommendations.length);
            evaluatedBadge.textContent = totalEvaluated > 0
                ? `Dievaluasi: ${totalEvaluated} faskes`
                : "";
        }

        if (!container) return;

        if (recommendations.length === 0) {
            const radiusMeters = getRadiusMeters();
            const radiusLabel = radiusMeters ? `${radiusMeters / 1000} km` : "wilayah aktif";

            container.innerHTML = `
                <div class="space-y-3 rounded-[20px] border border-[var(--border)] bg-[var(--base)] p-4 text-center shadow-[var(--shadow-soft)]">
                    <p class="text-sm font-medium text-[var(--text)]">
                        Tidak ditemukan Puskesmas dalam radius ${escapeHtml(radiusLabel)} dari titik Anda.
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        ${
                            radiusMeters && radiusMeters < 5000
                                ? '<button type="button" id="btn-expand-radius-5k" class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-[var(--base)] hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2">Perluas ke 5 km</button>'
                                : ""
                        }
                        <button type="button" id="btn-expand-radius-all" class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-4 py-2 text-sm font-semibold text-[var(--text)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2">
                            Semua Radius
                        </button>
                    </div>
                </div>
            `;

            document
                .getElementById("btn-expand-radius-5k")
                ?.addEventListener("click", () => onExpandRadius("5000"));
            document
                .getElementById("btn-expand-radius-all")
                ?.addEventListener("click", () => onExpandRadius("all"));
            return;
        }

        container.innerHTML = recommendations
            .map((rec, idx) => {
                const facility = rec.facility || {};
                const op = facility.operasional || {};
                const nakes = facility.tenaga_medis || {};
                const utilities = rec.utilities || {};

                const percentScore = (Number(rec.score || 0) * 100).toFixed(1);
                const distText = formatKm(rec.distance_km || 0, 2);
                const districtName = facility.kecamatan?.nama_kecamatan || "-";
                const hoursLabel = op.jam_label || "-";
                const nakesPct = Number(nakes.persentase_kelengkapan ?? 0).toFixed(0);
                const isOpenNow = isFacilityOpenNow(facility);
                const statusClass = isOpenNow
                    ? "text-[var(--success)]"
                    : "text-[var(--text-muted)]";
                const statusLabel = isOpenNow ? "Buka" : "Tutup";
                const detailUrl = `/puskesmas/${encodeURIComponent(facility.kode_puskesmas || "")}`;
                const imageUrl = facility.image_url || "";
                const cardBorder =
                    idx === 0
                        ? "border-[var(--accent)] bg-[var(--accent-tint)]"
                        : "border-[var(--border)] bg-[var(--base)]";
                const rankBadgeClass =
                    idx === 0
                        ? "bg-[var(--warm-tint)] text-[var(--warm)]"
                        : "bg-[var(--surface)] text-[var(--accent)]";

                return `
                    <article class="space-y-3 rounded-[20px] border ${cardBorder} p-4 shadow-[var(--shadow-soft)]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full ${rankBadgeClass} px-3 py-0.5 text-xs font-semibold tabular-nums">
                                Peringkat #${idx + 1}
                            </span>
                            <span class="text-sm font-semibold text-[var(--text)] tabular-nums">
                                Skor ${percentScore}%
                            </span>
                        </div>

                        <div class="flex items-start gap-3">
                            ${
                                imageUrl
                                    ? `<img src="${escapeHtml(imageUrl)}" alt="Foto ${escapeHtml(facility.nama_puskesmas || "Puskesmas")}" loading="lazy" class="size-14 shrink-0 rounded-xl border border-[var(--border)] bg-[var(--surface)] object-cover">`
                                    : ""
                            }
                            <div class="min-w-0 flex-1">
                                <h4 class="text-base font-semibold leading-snug text-[var(--text)]">
                                    ${escapeHtml(facility.nama_puskesmas)}
                                </h4>
                                <p class="mt-0.5 text-sm text-[var(--text-muted)] tabular-nums">
                                    Kec. ${escapeHtml(districtName)} · ${distText}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <span class="font-medium ${statusClass}">${statusLabel}</span>
                            <span class="text-[var(--text-muted)]">${escapeHtml(hoursLabel)}</span>
                            ${op.status_igd_24jam ? '<span class="rounded-full bg-[var(--error-tint)] px-2.5 py-0.5 font-medium text-[var(--error)]">IGD 24 Jam</span>' : ""}
                            <span class="text-[var(--text-muted)] tabular-nums">Nakes ${nakesPct}%</span>
                        </div>

                        <div class="space-y-1 rounded-xl border border-[var(--border)] bg-[var(--base)] p-3">
                            <div class="text-xs font-semibold text-[var(--text)]">Rincian Penilaian 5 Kriteria</div>
                            ${renderCriteriaUtilities(utilities)}
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                data-maut-spotlight="${Number(facility.id)}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full bg-[var(--accent)] px-3 py-2 text-xs font-semibold text-[var(--base)] hover:bg-[var(--accent-hover)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Sorot
                            </button>
                            <button
                                type="button"
                                data-maut-detail="${Number(facility.id)}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3 py-2 text-xs font-semibold text-[var(--text)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Ringkas
                            </button>
                            <a
                                href="${detailUrl}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-3 py-2 text-xs font-semibold text-[var(--text)] hover:bg-[var(--surface)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                            >
                                Profil
                            </a>
                        </div>
                    </article>
                `;
            })
            .join("");

        container.querySelectorAll("[data-maut-spotlight]").forEach((btn) => {
            btn.addEventListener("click", () => {
                onSpotlightFacility(Number(btn.dataset.mautSpotlight), {
                    closeMobileDrawer: true,
                });
            });
        });

        container.querySelectorAll("[data-maut-detail]").forEach((btn) => {
            btn.addEventListener("click", () => {
                onOpenDetail(Number(btn.dataset.mautDetail));
            });
        });

        // Sorot dan arahkan kamera peta ke peringkat #1 baik saat klik tombol maupun saat radius/titik berubah.
        const topId = Number(recommendations[0].facility?.id);
        if (topId) {
            onSpotlightFacility(topId, { closeMobileDrawer });
        }
    };

    const runMautEngine = async (closeMobileDrawer = true) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const scenarioRadio = document.querySelector(
            'input[name="maut-scenario"]:checked',
        );
        let scenario = scenarioRadio ? scenarioRadio.value : "darurat";
        if (scenario === "pemda" && !canUsePemda) {
            scenario = "darurat";
        }

        const radiusMeters = getRadiusMeters();
        const refCoords = getReferenceCoords();

        setLoadingState(true);
        if (container) {
            container.innerHTML =
                '<div class="rounded-[20px] border border-[var(--border)] bg-[var(--surface)] p-4 text-sm text-[var(--text-muted)]">Mencari Puskesmas terbaik di sekitar lokasi Anda...</div>';
        }

        try {
            const payload = {
                lat: Number(refCoords[0]),
                lng: Number(refCoords[1]),
                scenario,
            };
            if (radiusMeters !== null && [1000, 3000, 5000].includes(radiusMeters)) {
                payload.radius = radiusMeters;
            }

            const response = await fetch(rekomendasiUrl || "/api/v1/rekomendasi", {
                method: "POST",
                signal: activeController.signal,
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (!response.ok) {
                const errMsg =
                    data.errors?.lat?.[0] ||
                    data.errors?.scenario?.[0] ||
                    data.message ||
                    "Gagal menghitung rekomendasi MAUT.";
                if (evaluatedBadge) evaluatedBadge.textContent = "";
                if (container) {
                    container.innerHTML = `
                        <div role="alert" class="space-y-2 text-sm text-[var(--error)]">
                            <p class="font-medium">${escapeHtml(errMsg)}</p>
                            <button type="button" id="btn-maut-reset-center" class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--accent)] underline cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2">
                                Kembalikan ke Pusat Kota Bogor
                            </button>
                        </div>
                    `;
                    document
                        .getElementById("btn-maut-reset-center")
                        ?.addEventListener("click", () => onResetCenter?.());
                }
                return;
            }

            renderRecommendations(data, closeMobileDrawer);
        } catch (err) {
            if (err && err.name === "AbortError") {
                return;
            }
            if (evaluatedBadge) evaluatedBadge.textContent = "";
            if (container) {
                container.innerHTML =
                    '<p role="alert" class="text-sm font-medium text-[var(--error)]">Gagal terhubung ke layanan pencarian rekomendasi.</p>';
            }
        } finally {
            if (!activeController?.signal.aborted) {
                setLoadingState(false);
            }
        }
    };

    const resetResults = () => {
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
        setLoadingState(false);
        if (evaluatedBadge) evaluatedBadge.textContent = "";
        if (container) container.innerHTML = "";

        const defaultRadio = document.querySelector(
            'input[name="maut-scenario"][value="darurat"]',
        );
        if (defaultRadio) {
            defaultRadio.checked = true;
        }
    };

    const hasRenderedResults = () => Boolean(container?.children.length);

    runBtn?.addEventListener("click", () => runMautEngine(true));

    return {
        runMautEngine,
        resetResults,
        hasRenderedResults,
    };
}
