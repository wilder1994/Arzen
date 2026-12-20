export function whenGoogleMapsReady() {
    if (window.google?.maps?.Map) {
        return Promise.resolve(window.google.maps);
    }

    if (!window.arzenGoogleMapsConfigured) {
        return Promise.reject(new Error('missing-google-maps-key'));
    }

    return new Promise((resolve, reject) => {
        const timer = window.setTimeout(() => reject(new Error('google-maps-timeout')), 15000);
        window.addEventListener('arzen-google-maps-ready', () => {
            window.clearTimeout(timer);
            if (window.google?.maps?.Map) {
                resolve(window.google.maps);
                return;
            }
            reject(new Error('google-maps-unavailable'));
        }, { once: true });
    });
}

export function hybridMapOptions(center, zoom, overrides = {}) {
    return {
        center,
        zoom,
        mapTypeId: 'hybrid',
        gestureHandling: 'greedy',
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: false,
        zoomControl: false,
        ...overrides,
    };
}

export function addressComponent(components, type) {
    const match = (components || []).find((item) => item.types?.includes(type));

    return match?.long_name || '';
}
