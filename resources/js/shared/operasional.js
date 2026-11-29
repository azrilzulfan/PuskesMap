/**
 * Helper terpusat aturan jadwal operasional WIB (Asia/Jakarta).
 * Diselaraskan presisi detik dengan App\Models\Operasional::isOpenAt().
 */

const WIB_OFFSET_MS = 7 * 3600 * 1000;
const FRIDAY_HOURS_SEC = [7 * 3600 + 30 * 60, 14 * 3600 + 30 * 60];
const SATURDAY_HOURS_SEC = [7 * 3600 + 30 * 60, 12 * 3600];

/**
 * Konversi string waktu ("HH:MM[:SS]") atau jam desimal ke detik sejak 00:00:00.
 *
 * @param {unknown} rawTime
 * @param {unknown} decimalHour
 * @returns {number | null}
 */
function parseTimeToSeconds(rawTime, decimalHour) {
    if (typeof rawTime === 'string') {
        const match = rawTime.trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
        if (match) {
            const hours = Number(match[1]);
            const minutes = Number(match[2]);
            const seconds = Number(match[3] ?? 0);
            if (hours >= 0 && hours <= 23 && minutes >= 0 && minutes <= 59 && seconds >= 0 && seconds <= 59) {
                return hours * 3600 + minutes * 60 + seconds;
            }
        }
    }

    if (decimalHour !== null && decimalHour !== undefined && decimalHour !== '') {
        const numeric = Number(decimalHour);
        if (Number.isFinite(numeric)) {
            return Math.round(numeric * 60) * 60;
        }
    }

    return null;
}

/**
 * Evaluasi status buka fasilitas saat ini berdasarkan waktu WIB.
 *
 * @param {Record<string, any> | null | undefined} item
 * @param {Date | number} [now]
 * @returns {boolean}
 */
export function isFacilityOpenNow(item, now = new Date()) {
    if (!item || typeof item !== 'object') {
        return false;
    }

    const isIgd = Boolean(
        item.igd
        ?? item.status_igd_24jam
        ?? item.operasional?.status_igd_24jam,
    );
    if (isIgd) {
        return true;
    }

    const baseDate = now instanceof Date ? now : new Date(now);
    const wibNow = new Date(baseDate.getTime() + WIB_OFFSET_MS);
    const dayWib = wibNow.getUTCDay();

    // Hari Minggu tutup untuk seluruh Puskesmas non-IGD
    if (dayWib === 0) {
        return false;
    }

    let openSec;
    let closeSec;

    if (dayWib === 5) {
        [openSec, closeSec] = FRIDAY_HOURS_SEC;
    } else if (dayWib === 6) {
        [openSec, closeSec] = SATURDAY_HOURS_SEC;
    } else {
        openSec = parseTimeToSeconds(
            item.jam_buka ?? item.operasional?.jam_buka,
            item.open_hour,
        );
        closeSec = parseTimeToSeconds(
            item.jam_tutup ?? item.operasional?.jam_tutup,
            item.close_hour,
        );
    }

    if (openSec === null || closeSec === null) {
        return false;
    }

    const currentSec =
        wibNow.getUTCHours() * 3600
        + wibNow.getUTCMinutes() * 60
        + wibNow.getUTCSeconds();

    if (closeSec <= openSec) {
        return currentSec >= openSec || currentSec <= closeSec;
    }

    return currentSec >= openSec && currentSec <= closeSec;
}
