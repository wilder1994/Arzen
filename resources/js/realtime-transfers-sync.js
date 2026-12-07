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
        if (fresh) {
            region.innerHTML = fresh.innerHTML;
        }
    });
}

function initRealtimeTransfersSync() {
    if (!window.Echo || !document.getElementById('transfers-live')) {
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
            console.warn('Transferencias en vivo', error);
        }
    };

    const request = () => {
        if (timer) {
            window.clearTimeout(timer);
        }
        timer = window.setTimeout(attempt, REFRESH_DELAY_MS);
    };

    try {
        const channel = window.Echo.private('transfers.updates');
        channel.listen('.TransferChanged', request);
        channel.listen('TransferChanged', request);
    } catch (error) {
        console.warn('Echo transfers.updates (TransferChanged)', error);
    }
}

initRealtimeTransfersSync();
