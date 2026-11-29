// Kumpulan utilitas terpusat untuk modul peta PuskesMap (/peta).

export const MAUT_CRITERIA = [
    { key: "distance", label: "Kedekatan Jarak" },
    { key: "igd", label: "Kesiapan IGD 24 Jam" },
    { key: "hours", label: "Durasi Jam Layanan" },
    { key: "nakes", label: "Kelengkapan Nakes" },
    { key: "crowd", label: "Kepadatan Antrean" },
];

// Hitung jarak geodetik dua koordinat bumi (km) dengan formula Haversine.
export function getDistanceKm(lat1, lng1, lat2, lng2) {
    const earthRadiusKm = 6371;
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLng = ((lng2 - lng1) * Math.PI) / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos((lat1 * Math.PI) / 180) *
            Math.cos((lat2 * Math.PI) / 180) *
            Math.sin(dLng / 2) *
            Math.sin(dLng / 2);

    return earthRadiusKm * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// Format jarak kilometer dengan pemisah desimal koma sesuai standar Indonesia.
export function formatKm(km, decimals = 1) {
    return `${Number(km || 0).toFixed(decimals).replace(".", ",")} km`;
}

// Amankan teks dinamis sebelum dimasukkan ke template HTML DOM.
export function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

// Tutup bottom-sheet otomatis pada viewport mobile (< 768px) agar kanvas peta terlihat jelas.
export function collapseDrawerOnMobile() {
    if (window.innerWidth < 768) {
        window.dispatchEvent(new CustomEvent("close-map-drawer"));
    }
}

// Buka kembali drawer jika dibutuhkan pada viewport mobile (< 768px).
export function expandDrawerOnMobile() {
    if (window.innerWidth < 768) {
        window.dispatchEvent(new CustomEvent("open-map-drawer"));
    }
}
