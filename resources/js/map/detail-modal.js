import { isFacilityOpenNow } from "../shared/operasional.js";
import { escapeHtml, formatKm, getDistanceKm } from "./utils.js";

// Pengendali kartu ringkas melayang (#map-floating-card) dan dialog detail (#modal-faskes-detail).
export function createDetailModalController({
    puskesmasById,
    getReferenceCoords,
    onFloatingCardClosed,
    onStartRoutePreview,
}) {
    const floatCardEl = document.getElementById("map-floating-card");
    const floatImageEl = document.getElementById("float-card-image");
    const badgeEl = document.getElementById("float-card-badge");
    const nameEl = document.getElementById("float-card-name");
    const subEl = document.getElementById("float-card-sub");
    const metaEl = document.getElementById("float-card-meta");
    const detailBtn = document.getElementById("float-card-detail-btn");
    const profileLink = document.getElementById("float-card-profile-link");
    const routeBtn = document.getElementById("float-card-route-btn");
    const closeFloatCardBtn = document.getElementById("btn-close-float-card");

    const modalEl = document.getElementById("modal-faskes-detail");
    const mainContentEl = document.getElementById("main-content");
    const modalImageWrapEl = document.getElementById("modal-image-wrap");
    const modalImageEl = document.getElementById("modal-image");
    const modalCloseBtn = document.getElementById("btn-close-modal");
    const modalRouteBtn = document.getElementById("modal-route-btn");

    let activeFloatingItemId = null;
    let activeModalItemId = null;
    let previousFocusEl = null;

    const getFocusableElements = () => {
        if (!modalEl) return [];
        const selector =
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
        return Array.from(modalEl.querySelectorAll(selector)).filter(
            (el) => !el.classList.contains("hidden") && el.offsetParent !== null,
        );
    };

    const resolveImageUrl = (item) => {
        if (!item) return "";
        if (item.image_url) return item.image_url;
        if (item.image) return item.image.startsWith("/") ? item.image : `/${item.image}`;
        return "";
    };

    const showFloatingCard = (item, badgeText = "Terpilih") => {
        if (!floatCardEl || !item) return;

        activeFloatingItemId = item.id;
        floatCardEl.classList.remove("hidden");

        const refCoords = getReferenceCoords();
        const distKm = getDistanceKm(refCoords[0], refCoords[1], item.lat, item.lng);
        const isOpenNow = isFacilityOpenNow(item);
        const imageUrl = resolveImageUrl(item);

        if (floatImageEl) {
            if (imageUrl) {
                floatImageEl.src = imageUrl;
                floatImageEl.alt = `Foto ${item.name || "Puskesmas"}`;
                floatImageEl.classList.remove("hidden");
            } else {
                floatImageEl.removeAttribute("src");
                floatImageEl.classList.add("hidden");
            }
        }

        if (badgeEl) badgeEl.textContent = badgeText;
        if (nameEl) nameEl.textContent = item.name || "-";
        if (subEl) subEl.textContent = `${formatKm(distKm)} · ${item.address || "-"}`;

        if (metaEl) {
            const statusClass = isOpenNow
                ? "text-[var(--success)]"
                : "text-[var(--text-muted)]";
            const statusText = isOpenNow ? "Buka" : "Tutup";
            const crowdLabel = item.crowd_status || item.crowd || "-";

            metaEl.innerHTML = `
                <span class="font-medium ${statusClass}">${statusText}</span>
                <span class="text-[var(--text-muted)]">${escapeHtml(item.hours || "-")}</span>
                ${item.igd ? '<span class="rounded-full bg-[var(--error-tint)] px-2 py-0.5 text-xs font-medium text-[var(--error)]">IGD 24 Jam</span>' : ""}
                <span class="text-[var(--text-muted)] tabular-nums">Nakes ${escapeHtml(item.nakes_score ?? 0)}%</span>
                <span class="text-[var(--text-muted)]">Antrean ${escapeHtml(crowdLabel)}</span>
            `;
        }

        if (profileLink) {
            profileLink.href =
                item.detail_url || `/puskesmas/${encodeURIComponent(item.code || "")}`;
        }
    };

    const hideFloatingCard = (notifyParent = true) => {
        activeFloatingItemId = null;
        floatCardEl?.classList.add("hidden");
        if (notifyParent) {
            onFloatingCardClosed?.();
        }
    };

    const isFloatingCardVisible = () =>
        Boolean(floatCardEl && !floatCardEl.classList.contains("hidden"));

    const openDetailModal = (id) => {
        const item = puskesmasById.get(String(id));
        if (!item || !modalEl) return;

        activeModalItemId = item.id;
        previousFocusEl =
            document.activeElement instanceof HTMLElement ? document.activeElement : null;

        const codeEl = document.getElementById("modal-code");
        const districtEl = document.getElementById("modal-district");
        const modalNameEl = document.getElementById("modal-name");
        const addressEl = document.getElementById("modal-address");
        const phoneEl = document.getElementById("modal-phone");
        const hoursEl = document.getElementById("modal-hours");
        const crowdEl = document.getElementById("modal-crowd");
        const distanceEl = document.getElementById("modal-distance");
        const igdNoteEl = document.getElementById("modal-igd-note");
        const officialLink = document.getElementById("modal-official-link");
        const fullProfileLink = document.getElementById("modal-full-profile-link");
        const tagsContainer = document.getElementById("modal-tags");
        const nakesBadge = document.getElementById("modal-nakes-badge");
        const nakesGrid = document.getElementById("modal-nakes-grid");

        if (codeEl) codeEl.textContent = item.code || "";
        if (districtEl) districtEl.textContent = `Kec. ${item.district || "Kota Bogor"}`;
        if (modalNameEl) modalNameEl.textContent = item.name || "-";

        const modalImageUrl = resolveImageUrl(item);
        if (modalImageWrapEl && modalImageEl) {
            if (modalImageUrl) {
                modalImageEl.src = modalImageUrl;
                modalImageEl.alt = `Foto ${item.name || "Puskesmas"}`;
                modalImageWrapEl.classList.remove("hidden");
            } else {
                modalImageEl.removeAttribute("src");
                modalImageWrapEl.classList.add("hidden");
            }
        }
        if (addressEl) addressEl.textContent = item.address || "-";
        if (phoneEl) {
            const phoneText = item.phone || "-";
            phoneEl.textContent = phoneText;
            const digitsOnly = String(phoneText).replace(/[^0-9+]/g, "");
            if (digitsOnly.length >= 6) {
                phoneEl.setAttribute("href", `tel:${digitsOnly}`);
            } else {
                phoneEl.removeAttribute("href");
            }
        }
        if (hoursEl) hoursEl.textContent = item.hours || "-";

        const refCoords = getReferenceCoords();
        const distKm = getDistanceKm(refCoords[0], refCoords[1], item.lat, item.lng);
        const isOpenNow = isFacilityOpenNow(item);

        if (distanceEl) {
            distanceEl.textContent = formatKm(distKm);
        }

        if (crowdEl) {
            const crowdLabel = item.crowd || item.crowd_status || "Sedang";
            const crowdHint =
                crowdLabel === "Sepi"
                    ? "Sepi (Antrean lengang)"
                    : crowdLabel === "Ramai" || crowdLabel === "Padat"
                      ? "Ramai (Cukup padat)"
                      : "Sedang (Normal)";
            crowdEl.textContent = crowdHint;
        }

        if (igdNoteEl) {
            igdNoteEl.textContent = item.igd
                ? "Tersedia layanan Gawat Darurat (IGD) siaga 24 jam setiap hari."
                : "Melayani pemeriksaan poli rawat jalan sesuai jam operasional puskesmas.";
        }

        if (officialLink) {
            officialLink.href = item.official_url || "https://dinkes.kotabogor.go.id";
        }
        if (fullProfileLink) {
            fullProfileLink.href =
                item.detail_url || `/puskesmas/${encodeURIComponent(item.code || "")}`;
        }

        if (tagsContainer) {
            const statusBg = isOpenNow
                ? "bg-[var(--success-tint)] text-[var(--success)]"
                : "bg-[#f4f7f6] text-[var(--text-muted)]";
            const statusLabel = isOpenNow ? "Sedang Buka" : "Sedang Tutup";

            tagsContainer.innerHTML = `
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold ${statusBg}">${statusLabel}</span>
                ${
                    item.igd
                        ? '<span class="rounded-full bg-[var(--error-tint)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--error)]">IGD 24 Jam</span>'
                        : '<span class="rounded-full bg-[#f4f7f6] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--text-muted)]">Poli Reguler</span>'
                }
            `;
        }

        const friendlyServiceLabels = {
            Dokter: "Dokter Umum",
            "Dokter Gigi": "Dokter Gigi",
            Perawat: "Perawat",
            Bidan: "Bidan / KIA",
            Farmasi: "Apotek / Obat",
            "Tenaga Gizi": "Konsultasi Gizi",
            ATLM: "Laboratorium",
            "Tenaga Kesmas": "Promosi Kesehatan",
            "Tenaga Kesling": "Kesehatan Lingkungan",
        };

        if (item.nakes_details) {
            const entries = Object.entries(item.nakes_details);
            const availableEntries = entries.filter(([, jumlah]) => Number(jumlah) > 0);
            const unavailableEntries = entries.filter(([, jumlah]) => Number(jumlah) <= 0);

            if (nakesBadge) {
                nakesBadge.textContent =
                    unavailableEntries.length === 0
                        ? "Semua Layanan Tersedia"
                        : `${availableEntries.length} dari ${entries.length} Layanan Tersedia`;
            }

            if (nakesGrid) {
                const availableChips = availableEntries.map(([profesi]) => {
                    const label = friendlyServiceLabels[profesi] || profesi;
                    return `<span class="inline-flex items-center gap-1.5 rounded-full bg-surface-mint px-3 py-1.5 text-xs font-bold text-primary-dark">
                        <span class="size-1.5 rounded-full bg-[var(--success)]" aria-hidden="true"></span>
                        <span>${escapeHtml(label)}</span>
                    </span>`;
                });

                const unavailableChips = unavailableEntries.map(([profesi]) => {
                    const label = friendlyServiceLabels[profesi] || profesi;
                    return `<span class="inline-flex items-center gap-1.5 rounded-full bg-[#f4f7f6] px-3 py-1.5 text-xs font-medium text-[var(--text-muted)] line-through decoration-[var(--text-muted)]/50">
                        <span>${escapeHtml(label)}</span>
                    </span>`;
                });

                nakesGrid.innerHTML = [...availableChips, ...unavailableChips].join("");
            }
        }

        modalEl.classList.remove("hidden");
        if (mainContentEl) {
            mainContentEl.setAttribute("inert", "");
            mainContentEl.setAttribute("aria-hidden", "true");
        }
        requestAnimationFrame(() => modalCloseBtn?.focus());
    };

    const closeDetailModal = () => {
        if (!modalEl || modalEl.classList.contains("hidden")) {
            return;
        }
        modalEl.classList.add("hidden");
        if (mainContentEl) {
            mainContentEl.removeAttribute("inert");
            mainContentEl.removeAttribute("aria-hidden");
        }
        const returnTarget = previousFocusEl;
        previousFocusEl = null;
        if (returnTarget && typeof returnTarget.focus === "function" && returnTarget.isConnected) {
            returnTarget.focus();
        }
    };

    closeFloatCardBtn?.addEventListener("click", () => hideFloatingCard(true));
    detailBtn?.addEventListener("click", () => {
        if (activeFloatingItemId !== null) {
            openDetailModal(activeFloatingItemId);
        }
    });
    routeBtn?.addEventListener("click", () => {
        if (activeFloatingItemId === null) return;
        const item = puskesmasById.get(String(activeFloatingItemId));
        if (item) {
            onStartRoutePreview?.(item);
        }
    });
    modalRouteBtn?.addEventListener("click", () => {
        if (activeModalItemId === null) return;
        const item = puskesmasById.get(String(activeModalItemId));
        closeDetailModal();
        if (item) {
            onStartRoutePreview?.(item);
        }
    });

    modalCloseBtn?.addEventListener("click", closeDetailModal);
    modalEl?.addEventListener("click", (event) => {
        if (event.target === modalEl) {
            closeDetailModal();
        }
    });
    document.addEventListener("keydown", (event) => {
        if (!modalEl || modalEl.classList.contains("hidden")) return;

        if (event.key === "Escape") {
            event.preventDefault();
            closeDetailModal();
            return;
        }

        if (event.key === "Tab") {
            const focusables = getFocusableElements();
            if (focusables.length === 0) return;

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && (document.activeElement === first || !modalEl.contains(document.activeElement))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    return {
        showFloatingCard,
        hideFloatingCard,
        isFloatingCardVisible,
        openDetailModal,
        closeDetailModal,
    };
}
