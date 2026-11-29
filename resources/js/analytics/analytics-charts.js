function readThemeToken(name, fallback) {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    return value || fallback;
}

/**
 * Render grafik ekuitas puskesmas (grouped bar saat 1 kecamatan, area-line saat multi-kecamatan)
 * serta gauge persentase cakupan wilayah pada /analitik.
 */
export async function initAnalyticsCharts() {
    const dataEl = document.getElementById('analytics-charts-data');
    if (!dataEl) {
        return;
    }

    let payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    const { default: Chart } = await import('chart.js/auto');

    const accent = readThemeToken('--accent', '#0A6663');
    const accentTint = readThemeToken('--accent-tint', '#E8F4F2');
    const warm = readThemeToken('--warm', '#B54708');
    const warmTint = readThemeToken('--warm-tint', '#FEF3E6');
    const textMuted = readThemeToken('--text-muted', '#4E5D6C');
    const border = readThemeToken('--border', '#E1E7EC');

    const equityCanvas = document.getElementById('equityAreaChart');
    if (equityCanvas) {
        const districts = Array.isArray(payload.districts) ? payload.districts : [];
        const isSingleDistrict = districts.length <= 1;
        const labels = districts.map((d) => (isSingleDistrict
            ? d.nama_kecamatan
            : String(d.nama_kecamatan || '').replace('Bogor ', '')));
        const existingCounts = districts.map((d) => Number(d.puskesmas_count ?? 0));
        const targetCounts = districts.map((d) => Number(d.target_count ?? 0));

        new Chart(equityCanvas, {
            type: isSingleDistrict ? 'bar' : 'line',
            data: {
                labels,
                datasets: isSingleDistrict
                    ? [
                        {
                            label: 'Puskesmas Eksisting',
                            data: existingCounts,
                            backgroundColor: accent,
                            borderRadius: 8,
                            maxBarThickness: 48,
                        },
                        {
                            label: 'Target Ideal (1:30.000)',
                            data: targetCounts,
                            backgroundColor: warm,
                            borderRadius: 8,
                            maxBarThickness: 48,
                        },
                    ]
                    : [
                        {
                            label: 'Puskesmas Eksisting',
                            data: existingCounts,
                            borderColor: accent,
                            backgroundColor: accentTint,
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 4,
                            pointBackgroundColor: accent,
                        },
                        {
                            label: 'Target Ideal (1:30.000)',
                            data: targetCounts,
                            borderColor: warm,
                            backgroundColor: warmTint,
                            borderWidth: 2,
                            borderDash: [5, 5],
                            fill: false,
                            tension: 0.3,
                            pointRadius: 3.5,
                            pointBackgroundColor: warm,
                        },
                    ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            color: textMuted,
                            font: { size: 11, weight: '600' },
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0, color: textMuted },
                        grid: { color: border },
                    },
                    x: {
                        ticks: { color: textMuted, font: { size: 11 } },
                        grid: { display: false },
                    },
                },
            },
        });
    }

    const gaugeCanvas = document.getElementById('coverageGaugeChart');
    if (gaugeCanvas) {
        const coveredPct = Math.max(0, Math.min(100, Number(payload.coveragePct ?? 0)));
        const blankspotPct = Math.max(0, Number((100 - coveredPct).toFixed(1)));

        new Chart(gaugeCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Terlayani', 'Belum Terjangkau'],
                datasets: [
                    {
                        data: [coveredPct, blankspotPct],
                        backgroundColor: [accent, accentTint],
                        borderWidth: 0,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                rotation: -90,
                circumference: 180,
                cutout: '76%',
                plugins: {
                    legend: { display: false },
                },
            },
        });
    }
}
