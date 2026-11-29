import { isFacilityOpenNow } from "../shared/operasional.js";
import { formatKm, getDistanceKm } from "./utils.js";

// Pengendali filter multi-kriteria, pencarian ter-debounce, pengurutan, dan highlight daftar kartu Puskesmas.
export function createFilterController({
    puskesmasById,
    getReferenceCoords,
    onMarkerVisibilityChange,
    onFocusFacility,
    onOpenDetail,
    onResetAll,
}) {
    const searchInput = document.getElementById("sidebar-search");
    const clearSearchBtn = document.getElementById("btn-clear-search");
    const districtSelect = document.getElementById("select-district");
    const radiusSelect = document.getElementById("select-radius");
    const sortSelect = document.getElementById("select-sort");
    const filterChips = document.querySelectorAll("[data-filter-chip]");
    const filterActiveBadge = document.getElementById("filter-active-badge");
    const faskesCards = document.querySelectorAll("[data-faskes-card]");
    const listContainer = document.getElementById("puskesmas-list");
    const counterEl = document.getElementById("puskesmas-counter");
    const emptyState = document.getElementById("sidebar-empty");
    const resetFilterBtns = document.querySelectorAll("[data-reset-filters]");

    const activeFilters = new Set();
    let debounceTimer = null;

    const getRadiusMeters = () => {
        const val = radiusSelect?.value || "3000";
        return val !== "all" ? parseInt(val, 10) : null;
    };

    const syncFilterChipUI = () => {
        const isAllActive = activeFilters.size === 0;

        filterChips.forEach((chip) => {
            const val = chip.dataset.filterChip;
            const isActive = val === "all" ? isAllActive : activeFilters.has(val);
            chip.setAttribute("aria-pressed", String(isActive));

            chip.classList.toggle("bg-[var(--accent)]", isActive);
            chip.classList.toggle("border-[var(--accent)]", isActive);
            chip.classList.toggle("text-[var(--base)]", isActive);

            chip.classList.toggle("bg-[var(--base)]", !isActive);
            chip.classList.toggle("border-[var(--border-control)]", !isActive);
            chip.classList.toggle("text-[var(--text)]", !isActive);
        });

        if (filterActiveBadge) {
            filterActiveBadge.textContent = isAllActive
                ? "Semua tampil"
                : `${activeFilters.size} filter aktif`;
        }
    };

    const applyFilters = () => {
        const query = (searchInput?.value || "").trim().toLowerCase();
        const selectedDistrict = districtSelect?.value || "Semua";
        const radiusMeters = getRadiusMeters();
        const refCoords = getReferenceCoords();
        const now = new Date();

        let visibleCount = 0;

        faskesCards.forEach((card) => {
            const id = card.dataset.id;
            const item = puskesmasById.get(String(id));
            const name = (card.dataset.name || "").toLowerCase();
            const district = card.dataset.district || "";
            const address = (card.dataset.address || "").toLowerCase();
            const hasIgd = card.dataset.igd === "1";
            const nakesScore = parseFloat(card.dataset.nakes) || 0;
            const lat = parseFloat(card.dataset.lat);
            const lng = parseFloat(card.dataset.lng);

            // Hitung status buka WIB real-time melalui helper operasional bersama.
            const isOpenNow = item ? isFacilityOpenNow(item, now) : false;
            const statusLabelEl = card.querySelector("[data-card-open-status]");
            if (statusLabelEl) {
                statusLabelEl.textContent = isOpenNow ? "Buka" : "Tutup";
                statusLabelEl.classList.toggle("text-[var(--success)]", isOpenNow);
                statusLabelEl.classList.toggle("text-[var(--text-muted)]", !isOpenNow);
            }

            const matchSearch =
                !query ||
                name.includes(query) ||
                address.includes(query) ||
                district.toLowerCase().includes(query);

            const matchDistrict =
                selectedDistrict === "Semua" ||
                district.toLowerCase() === selectedDistrict.toLowerCase();

            const matchChip =
                activeFilters.size === 0 ||
                ((!activeFilters.has("buka_sekarang") || isOpenNow) &&
                    (!activeFilters.has("igd") || hasIgd) &&
                    (!activeFilters.has("nakes") || nakesScore >= 99));

            let matchRadius = true;
            if (radiusMeters && refCoords) {
                const distKm = getDistanceKm(refCoords[0], refCoords[1], lat, lng);
                matchRadius = distKm * 1000 <= radiusMeters;
            }

            const isVisible =
                matchSearch && matchDistrict && matchChip && matchRadius;
            card.classList.toggle("hidden", !isVisible);
            onMarkerVisibilityChange(id, isVisible);

            if (isVisible) visibleCount += 1;
        });

        if (counterEl) counterEl.textContent = String(visibleCount);
        if (emptyState) emptyState.classList.toggle("hidden", visibleCount > 0);
        if (clearSearchBtn) clearSearchBtn.classList.toggle("hidden", !query);

        return visibleCount;
    };

    const sortCards = () => {
        if (!listContainer) return;
        const sortBy = sortSelect?.value || "distance";
        const refCoords = getReferenceCoords();
        const cardsArr = Array.from(faskesCards);

        cardsArr.sort((a, b) => {
            const distA = getDistanceKm(
                refCoords[0],
                refCoords[1],
                parseFloat(a.dataset.lat),
                parseFloat(a.dataset.lng),
            );
            const distB = getDistanceKm(
                refCoords[0],
                refCoords[1],
                parseFloat(b.dataset.lat),
                parseFloat(b.dataset.lng),
            );

            if (sortBy === "nakes") {
                return (
                    (parseFloat(b.dataset.nakes) || 0) -
                        (parseFloat(a.dataset.nakes) || 0) ||
                    distA - distB
                );
            }
            if (sortBy === "igd") {
                return (
                    (parseInt(b.dataset.igd, 10) || 0) -
                        (parseInt(a.dataset.igd, 10) || 0) ||
                    distA - distB
                );
            }

            return distA - distB;
        });

        cardsArr.forEach((card) => listContainer.appendChild(card));
        if (emptyState) listContainer.appendChild(emptyState);
    };

    const updateDistances = (refCoords) => {
        faskesCards.forEach((card) => {
            const lat = parseFloat(card.dataset.lat);
            const lng = parseFloat(card.dataset.lng);
            const formatted = formatKm(
                getDistanceKm(refCoords[0], refCoords[1], lat, lng),
            );
            card.dataset.distance = formatted;
            const distBadge = card.querySelector("[data-card-distance]");
            if (distBadge) {
                distBadge.textContent = formatted;
            }
        });
    };

    const highlightCard = (selectedId) => {
        const targetId =
            selectedId !== null && selectedId !== undefined
                ? String(selectedId)
                : null;

        faskesCards.forEach((card) => {
            const isSelected = targetId !== null && card.dataset.id === targetId;
            card.classList.toggle("border-[var(--accent)]", isSelected);
            card.classList.toggle("bg-[var(--accent-tint)]", isSelected);
            card.classList.toggle("border-[var(--border)]", !isSelected);
            card.classList.toggle("bg-[var(--base)]", !isSelected);

            if (isSelected) {
                const reduceMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
                card.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "nearest" });
            }
        });
    };

    const resetFilters = () => {
        if (searchInput) searchInput.value = "";
        if (districtSelect) districtSelect.value = "Semua";
        if (sortSelect) sortSelect.value = "distance";
        if (radiusSelect) radiusSelect.value = "3000";
        activeFilters.clear();
        syncFilterChipUI();
        highlightCard(null);
        sortCards();
        applyFilters();
    };

    searchInput?.addEventListener("input", () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyFilters, 300);
    });

    clearSearchBtn?.addEventListener("click", () => {
        if (searchInput) searchInput.value = "";
        applyFilters();
        searchInput?.focus();
    });

    districtSelect?.addEventListener("change", applyFilters);
    sortSelect?.addEventListener("change", sortCards);

    filterChips.forEach((chip) => {
        chip.addEventListener("click", () => {
            const filterVal = chip.dataset.filterChip;
            if (!filterVal || filterVal === "all") {
                activeFilters.clear();
            } else if (activeFilters.has(filterVal)) {
                activeFilters.delete(filterVal);
            } else {
                activeFilters.add(filterVal);
            }
            syncFilterChipUI();
            applyFilters();
        });
    });

    resetFilterBtns.forEach((btn) => {
        btn.addEventListener("click", () => {
            onResetAll?.();
        });
    });

    faskesCards.forEach((card) => {
        const id = card.dataset.id;

        card.addEventListener("click", (event) => {
            if (event.target.closest("a") || event.target.closest("button")) {
                return;
            }
            onFocusFacility(Number(id));
        });

        card.querySelector("[data-focus-btn]")?.addEventListener(
            "click",
            (event) => {
                event.stopPropagation();
                onFocusFacility(Number(id));
            },
        );

        card.querySelector("[data-detail-modal-btn]")?.addEventListener(
            "click",
            (event) => {
                event.stopPropagation();
                onOpenDetail(Number(id));
            },
        );
    });

    syncFilterChipUI();

    return {
        getRadiusMeters,
        applyFilters,
        sortCards,
        updateDistances,
        highlightCard,
        resetFilters,
    };
}
