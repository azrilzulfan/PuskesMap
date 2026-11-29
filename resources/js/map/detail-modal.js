import { isFacilityOpenNow } from "../shared/operasional.js";
import { escapeHtml, formatKm, getDistanceKm } from "./utils.js";

// Pengendali kartu ringkas melayang (#map-floating-card) dan dialog detail (#modal-faskes-detail).
export function createDetailModalController({
    puskesmasById,
    getReferenceCoords,
    onFloatingCardClosed,
}) {
    const floatCardEl = document.getElementById("map-floating-card");
    const badgeEl = document.getElementById("float-card-badge");
    const nameEl = document.getElementById("float-card-name");
    const subEl = document.getElementById("float-card-sub");
    const metaEl = document.getElementById("float-card-meta");
    const detailBtn = document.getElementById("float-card-detail-btn");
    const profileLink = document.getElementById("float-card-profile-link");
    const routeBtn = document.getElementById("float-card-route-btn");
    const closeFloatCardBtn = document.getElementById("btn-close-float-card");

    const modalEl = document.getElementById("modal-faskes-detail");
    const modalCloseBtn = document.getElementById("btn-close-modal");

    let activeFloatingItemId = null;
    let previousFocusEl = null;

    const showFloatingCard = (item, badgeText = "Terpilih") => {
        if (!floatCardEl || !item) return;

        activeFloatingItemId = item.id;
        floatCardEl.classList.remove("hidden");

        const refCoords = getReferenceCoords();
        const distKm = getDistanceKm(refCoords[0], refCoords[1], item.lat, item.lng);
        const isOpenNow = isFacilityOpenNow(item);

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

        if (routeBtn) {
            routeBtn.href = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(item.lat)},${encodeURIComponent(item.lng)}`;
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

        previousFocusEl =
            document.activeElement instanceof HTMLElement ? document.activeElement : null;

        const codeEl = document.getElementById("modal-code");
        const modalNameEl = document.getElementById("modal-name");
        const addressEl = document.getElementById("modal-address");
        const phoneEl = document.getElementById("modal-phone");
        const hoursEl = document.getElementById("modal-hours");
        const posyanduEl = document.getElementById("modal-posyandu");
        const schoolEl = document.getElementById("modal-school");
        const officialLink = document.getElementById("modal-official-link");
        const fullProfileLink = document.getElementById("modal-full-profile-link");
        const routeLink = document.getElementById("modal-route-link");
        const tagsContainer = document.getElementById("modal-tags");
        const nakesBadge = document.getElementById("modal-nakes-badge");
        const nakesGrid = document.getElementById("modal-nakes-grid");

        if (codeEl) codeEl.textContent = item.code || "-";
        if (modalNameEl) modalNameEl.textContent = item.name || "-";
        if (addressEl) addressEl.textContent = item.address || "-";
        if (phoneEl) phoneEl.textContent = item.phone || "-";
        if (hoursEl) hoursEl.textContent = item.hours || "-";
        if (posyanduEl) posyanduEl.textContent = String(item.posyandu_count ?? 0);
        if (schoolEl) schoolEl.textContent = String(item.school_count ?? 0);

        if (officialLink) {
            officialLink.href = item.official_url || "https://dinkes.kotabogor.go.id";
        }
        if (fullProfileLink) {
            fullProfileLink.href =
                item.detail_url || `/puskesmas/${encodeURIComponent(item.code || "")}`;
        }
        if (routeLink) {
            routeLink.href = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(item.lat)},${encodeURIComponent(item.lng)}`;
        }

        const refCoords = getReferenceCoords();
        const distKm = getDistanceKm(refCoords[0], refCoords[1], item.lat, item.lng);
        const isOpenNow = isFacilityOpenNow(item);

        if (tagsContainer) {
            const statusClass = isOpenNow
                ? "text-[var(--success)]"
                : "text-[var(--text-muted)]";
            const statusLabel = isOpenNow ? "Sedang Buka" : "Tutup";

            tagsContainer.innerHTML = `
                <span class="rounded-full bg-[var(--surface)] px-3 py-1 text-xs font-medium text-[var(--text)] tabular-nums">${formatKm(distKm)}</span>
                <span class="rounded-full bg-[var(--surface)] px-3 py-1 text-xs font-medium ${statusClass}">${statusLabel}</span>
                ${item.igd ? '<span class="rounded-full bg-[var(--error-tint)] px-3 py-1 text-xs font-medium text-[var(--error)]">IGD 24 Jam</span>' : ""}
            `;
        }

        if (nakesBadge) {
            nakesBadge.textContent = `${item.nakes_score ?? 0}% Lengkap`;
        }

        if (nakesGrid && item.nakes_details) {
            nakesGrid.innerHTML = Object.entries(item.nakes_details)
                .map(
                    ([profesi, jumlah]) => `
                        <div class="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-2.5">
                            <span class="block text-xs text-[var(--text-muted)]">${escapeHtml(profesi)}</span>
                            <strong class="mt-0.5 block text-sm font-semibold text-[var(--text)] tabular-nums">${escapeHtml(jumlah)} staf</strong>
                        </div>
                    `,
                )
                .join("");
        }

        modalEl.classList.remove("hidden");
        requestAnimationFrame(() => modalCloseBtn?.focus());
    };

    const closeDetailModal = () => {
        if (!modalEl || modalEl.classList.contains("hidden")) {
            return;
        }
        modalEl.classList.add("hidden");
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

    modalCloseBtn?.addEventListener("click", closeDetailModal);
    modalEl?.addEventListener("click", (event) => {
        if (event.target === modalEl) {
            closeDetailModal();
        }
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closeDetailModal();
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
