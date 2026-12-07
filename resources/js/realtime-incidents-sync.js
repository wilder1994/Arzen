const REFRESH_DELAY_MS = 400;
const BUSY_RETRY_MS = 1500;

function isBusy() {
    return document.visibilityState === 'hidden' || document.body.classList.contains('overflow-hidden');
}

async function refreshLiveRegions() {
    const url = new URL(window.location.href);
    url.searchParams.set('_rt', String(Date.now()));

    const response = await fetch(url.toString(), {
        cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
    });
    if (!response.ok) {
        return;
    }

    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    document.querySelectorAll('[data-live-region][id]').forEach((region) => {
        const fresh = doc.getElementById(region.id);
        if (!fresh) {
            return;
        }

        region.innerHTML = fresh.innerHTML;

        if (region.id === 'incidents-charts') {
            import('./reports-incidents-charts.js')
                .then(({ initIncidentCharts }) => {
                    const configNode = document.getElementById('incidents-config');
                    let config = {};
                    try {
                        config = JSON.parse(configNode?.textContent || '{}');
                    } catch (error) {
                        config = {};
                    }
                    initIncidentCharts(config);
                })
                .catch((error) => console.warn('incident charts refresh', error));
        }
    });
}

function initRealtimeIncidentsSync() {
    if (!window.Echo || !document.getElementById('incidents-live')) {
        return;
    }

    let timer = null;

    const attempt = async () => {
        if (isBusy()) {
            timer = window.setTimeout(attempt, BUSY_RETRY_MS);
            return;
        }

        timer = null;
        try {
            await refreshLiveRegions();
        } catch (error) {
            console.warn('Novedades en vivo', error);
        }
    };

    const request = () => {
        if (timer) {
            window.clearTimeout(timer);
        }
        timer = window.setTimeout(attempt, REFRESH_DELAY_MS);
    };

    try {
        const channel = window.Echo.private('incidents.updates');
        channel.listen('.IncidentChanged', request);
        channel.listen('IncidentChanged', request);
    } catch (error) {
        console.warn('Echo incidents.updates (IncidentChanged)', error);
    }
}

initRealtimeIncidentsSync();
