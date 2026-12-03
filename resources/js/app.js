let leafletPromise = null;

/**
 * Muat Leaflet dan stylesheet-nya sekali secara dinamis lalu beri tahu skrip inline yang menunggu window.L.
 *
 * @returns {Promise<any>}
 */
async function loadLeaflet() {
    if (!leafletPromise) {
        leafletPromise = Promise.all([
            import('leaflet'),
            import('leaflet/dist/leaflet.css'),
        ]).then(([leafletModule]) => {
            const L = leafletModule.default ?? leafletModule;
            window.L = L;
            window.dispatchEvent(new CustomEvent('puskesmap:leaflet-ready', { detail: { L } }));
            return L;
        });
    }

    return leafletPromise;
}

async function bootRevealIfNeeded() {
    if (!document.querySelector('[data-reveal], [data-reveal-stagger], #beranda')) {
        return;
    }

    await import('./reveal.js');
}

function scheduleLandingLeafletLoad() {
    const landingMapEl = document.getElementById('landing-leaflet-map');
    if (!landingMapEl) {
        return;
    }

    let triggered = false;
    const trigger = () => {
        if (triggered) {
            return;
        }
        triggered = true;
        void loadLeaflet();
    };

    if (
        window.location.hash === '#peta'
        || landingMapEl.getBoundingClientRect().top <= window.innerHeight + 600
    ) {
        trigger();
        return;
    }

    document.querySelectorAll('a[href="#peta"]').forEach((link) => {
        link.addEventListener('pointerenter', trigger, { once: true, passive: true });
        link.addEventListener('click', trigger, { once: true, passive: true });
    });

    window.addEventListener('puskesmap:spotlight', trigger, { once: true });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                trigger();
            }
        }, { rootMargin: '600px 0px' });
        observer.observe(landingMapEl);
        return;
    }

    trigger();
}

async function bootLandingIfNeeded() {
    const hasLandingMap = Boolean(document.getElementById('landing-leaflet-map'));
    const isLandingPage = Boolean(
        hasLandingMap
        || document.getElementById('main-navbar')
        || document.getElementById('landing-puskesmas-data')
    );
    if (!isLandingPage) {
        return;
    }

    const { initLandingPage } = await import('./landing/landing-page.js');
    initLandingPage();

    if (hasLandingMap) {
        scheduleLandingLeafletLoad();
    }
}

function bootTabPrefetchIfNeeded() {
    const links = document.querySelectorAll('a[data-prefetch-tab]');
    if (!links.length || navigator.connection?.saveData) {
        return;
    }

    const prefetched = new Set();
    const maxPrefetches = 8;

    const prefetchHref = (anchor) => {
        if (anchor.hasAttribute('aria-current') || prefetched.size >= maxPrefetches) {
            return;
        }

        const rawHref = anchor.getAttribute('href');
        if (!rawHref || rawHref.startsWith('#')) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(anchor.href, window.location.href);
        } catch {
            return;
        }

        if (
            targetUrl.origin !== window.location.origin
            || targetUrl.href === window.location.href
            || prefetched.has(targetUrl.href)
        ) {
            return;
        }

        prefetched.add(targetUrl.href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = targetUrl.href;
        document.head.appendChild(link);
    };

    links.forEach((anchor) => {
        const trigger = () => prefetchHref(anchor);
        anchor.addEventListener('pointerenter', trigger, { once: true, passive: true });
        anchor.addEventListener('pointerdown', trigger, { once: true, passive: true });
        anchor.addEventListener('focus', trigger, { once: true });
    });
}

async function bootAlpineIfNeeded() {
    if (
        document.body?.dataset?.alpine === 'bundled'
        && !window.Alpine
        && document.querySelector('[x-data]')
    ) {
        const { default: Alpine } = await import('alpinejs');
        window.Alpine = Alpine;
        Alpine.start();
    }
}

async function bootSdssMapIfNeeded() {
    if (!document.getElementById('leaflet-map')) {
        return;
    }

    const [, { initPuskesMapSDSS }] = await Promise.all([
        loadLeaflet(),
        import('./map/sdss-map.js'),
    ]);

    initPuskesMapSDSS();
}

async function bootAnalyticsChartsIfNeeded() {
    if (!document.getElementById('analytics-charts-data')) {
        return;
    }

    const { initAnalyticsCharts } = await import('./analytics/analytics-charts.js');
    initAnalyticsCharts();
}

async function bootAnalyticsMapIfNeeded() {
    if (!document.getElementById('internal-leaflet-map')) {
        return;
    }

    const [, { initAnalyticsMap }] = await Promise.all([
        loadLeaflet(),
        import('./analytics/analytics-map.js'),
    ]);

    initAnalyticsMap();
}

async function bootAdminCoordPickerIfNeeded() {
    if (!document.getElementById('admin-coord-map')) {
        return;
    }

    const [, { initAdminCoordPicker }] = await Promise.all([
        loadLeaflet(),
        import('./admin/coord-picker.js'),
    ]);

    initAdminCoordPicker();
}

async function bootAdminFormsIfNeeded() {
    if (!document.getElementById('live-nakes-summary') && !document.getElementById('live-density-preview')) {
        return;
    }

    const { initAdminForms } = await import('./admin/admin-forms.js');
    initAdminForms();
}

async function bootVisitTrendChartIfNeeded() {
    const canvas = document.getElementById('visitTrendChart');
    const dataEl = document.getElementById('visit-trend-data');
    if (!canvas || !dataEl) {
        return;
    }

    try {
        const { default: Chart } = await import('chart.js/auto');
        const series = JSON.parse(dataEl.textContent || '{}');
        const capacity = Number(series.capacity ?? 850);
        const styles = getComputedStyle(document.documentElement);
        const accentColor = styles.getPropertyValue('--accent').trim() || '#0A6663';
        const accentTint = styles.getPropertyValue('--accent-tint').trim() || '#EAF4F3';
        const warningColor = styles.getPropertyValue('--warning').trim() || '#B54708';

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: series.labels || [],
                datasets: [
                    {
                        label: 'Kunjungan Pasien Bulanan',
                        data: series.values || [],
                        borderColor: accentColor,
                        backgroundColor: accentTint,
                        borderWidth: 2.5,
                        tension: 0.3,
                        fill: true,
                        pointRadius: 3.5,
                        pointBackgroundColor: accentColor,
                    },
                    {
                        label: `Kapasitas Acuan (${capacity}/bln)`,
                        data: (series.labels || []).map(() => capacity),
                        borderColor: warningColor,
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        fill: false,
                        pointRadius: 0,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    } catch (e) {
        console.warn('Gagal memuat grafik kunjungan 12 bulan:', e);
    }
}

function bootstrapPuskesMap() {
    bootTabPrefetchIfNeeded();

    Promise.all([
        bootRevealIfNeeded(),
        bootLandingIfNeeded(),
        bootAlpineIfNeeded(),
        bootSdssMapIfNeeded(),
        bootAnalyticsChartsIfNeeded(),
        bootAnalyticsMapIfNeeded(),
        bootAdminCoordPickerIfNeeded(),
        bootAdminFormsIfNeeded(),
        bootVisitTrendChartIfNeeded(),
    ]).catch((error) => {
        console.error('Gagal menginisialisasi modul PuskesMap:', error);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrapPuskesMap);
} else {
    bootstrapPuskesMap();
}
