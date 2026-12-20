import { hybridMapOptions, whenGoogleMapsReady } from './google-maps';

const locale = document.documentElement.lang?.startsWith('en') ? 'en' : 'es';
const t = {
    viewWeapon: locale === 'en' ? 'View weapon' : 'Ver arma',
    weapons: locale === 'en' ? 'weapons' : 'armas',
    weapon: locale === 'en' ? 'weapon' : 'arma',
    unassigned: locale === 'en' ? 'No post or worker' : 'Sin puesto o trabajador',
    noResults: locale === 'en' ? 'No matches found.' : 'No se encontraron coincidencias.',
    writeSerial: locale === 'en' ? 'Type at least 2 characters.' : 'Escribe al menos 2 caracteres.',
    missingKey: locale === 'en'
        ? 'Google Maps is not configured. Add GOOGLE_MAPS_API_KEY in the environment file.'
        : 'Google Maps no está configurado. Agrega GOOGLE_MAPS_API_KEY en el archivo de entorno.',
    unavailable: locale === 'en'
        ? 'Google Maps could not be loaded.'
        : 'No se pudo cargar Google Maps.',
};

const normalizeText = (value) => {
    if (!value) {
        return '';
    }

    return value
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
};

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

const showMapMessage = (mapElement, message) => {
    mapElement.innerHTML = `<div class="flex h-full items-center justify-center px-6 text-center text-sm text-gray-600">${message}</div>`;
};

const initMap = async () => {
    const mapElement = document.getElementById('weapons-map');
    const searchInput = document.getElementById('weapons-map-search');
    const searchResults = document.getElementById('weapons-map-search-results');
    const searchShell = document.getElementById('weapons-map-search-shell');
    const clearButton = document.getElementById('weapons-map-search-clear');
    if (!mapElement) {
        return;
    }

    const endpoint = mapElement.dataset.endpoint;
    let maps;

    try {
        maps = await whenGoogleMapsReady();
    } catch (error) {
        showMapMessage(mapElement, error?.message === 'missing-google-maps-key' ? t.missingKey : t.unavailable);
        return;
    }

    const map = new maps.Map(mapElement, hybridMapOptions({ lat: 4.5709, lng: -74.2973 }, 6, {
        mapTypeControl: false,
        zoomControl: false,
        fullscreenControl: false,
    }));
    const typeButtons = Array.from(document.querySelectorAll('#weapons-map-controls [data-map-type]'));
    const zoomInButton = document.getElementById('weapons-map-zoom-in');
    const zoomOutButton = document.getElementById('weapons-map-zoom-out');
    const fullscreenButton = document.getElementById('weapons-map-fullscreen');
    const mapStage = mapElement.closest('.sj-map-stage');

    typeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const type = button.dataset.mapType || 'hybrid';
            map.setMapTypeId(type);
            typeButtons.forEach((item) => item.classList.toggle('is-active', item === button));
        });
    });
    zoomInButton?.addEventListener('click', () => {
        map.setZoom((map.getZoom() || 6) + 1);
    });
    zoomOutButton?.addEventListener('click', () => {
        map.setZoom((map.getZoom() || 6) - 1);
    });
    fullscreenButton?.addEventListener('click', () => {
        if (!mapStage) {
            return;
        }
        if (document.fullscreenElement) {
            document.exitFullscreen?.();
            return;
        }
        mapStage.requestFullscreen?.();
    });
    document.addEventListener('fullscreenchange', () => {
        maps.event.trigger(map, 'resize');
    });
    let searchIndex = [];
    let searchDebounce = null;
    let places = [];
    let pins = [];
    let pendingPlaceKey = null;
    let projector = null;
    let blockMapClose = false;

    const hideSearchResults = () => {
        if (!searchResults) {
            return;
        }
        searchResults.classList.add('hidden');
        searchResults.innerHTML = '';
    };

    const zoomToItem = (item) => {
        if (!item) {
            return;
        }
        pendingPlaceKey = item.placeKey;
        map.panTo({ lat: item.lat, lng: item.lng });
        map.setZoom(17);
    };

    const renderSearchResults = (items) => {
        if (!searchResults) {
            return;
        }
        if (!items.length) {
            searchResults.innerHTML = `<div class="sj-map-search__empty">${t.noResults}</div>`;
            searchResults.classList.remove('hidden');
            return;
        }

        const shown = items.slice(0, 8);
        searchResults.innerHTML = shown
            .map(
                (item, index) => `
                    <button type="button" class="sj-map-search__item" data-weapon-result-index="${index}">
                        <span class="sj-map-search__title">${item.serial || '-'}</span>
                        <span class="sj-map-search__meta">${[item.type, item.client, item.location].filter(Boolean).join(' · ') || '-'}</span>
                    </button>
                `
            )
            .join('');
        searchResults.classList.remove('hidden');

        Array.from(searchResults.querySelectorAll('[data-weapon-result-index]')).forEach((button) => {
            button.addEventListener('click', () => {
                const index = Number.parseInt(button.dataset.weaponResultIndex || '', 10);
                const item = shown[index];
                if (!item) {
                    return;
                }
                searchInput.value = item.serial || '';
                hideSearchResults();
                zoomToItem(item);
            });
        });
    };

    const syncClearButton = () => {
        if (!clearButton || !searchInput) {
            return;
        }
        clearButton.hidden = searchInput.value.trim() === '';
    };

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', (event) => {
            const query = normalizeText(event.target.value || '');
            syncClearButton();
            if (searchDebounce) {
                clearTimeout(searchDebounce);
            }
            searchDebounce = setTimeout(() => {
                if (query.length < 2) {
                    searchResults.innerHTML = `<div class="sj-map-search__empty">${t.writeSerial}</div>`;
                    searchResults.classList.remove('hidden');
                    return;
                }
                const filtered = searchIndex.filter((item) => [item.serial, item.type, item.client, item.location, item.code]
                    .some((value) => normalizeText(value).includes(query)));
                renderSearchResults(filtered);
            }, 180);
        });

        searchInput.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') {
                return;
            }
            const firstButton = searchResults.querySelector('[data-weapon-result-index="0"]');
            if (!firstButton) {
                return;
            }
            event.preventDefault();
            firstButton.click();
        });

        if (clearButton) {
            clearButton.addEventListener('click', () => {
                searchInput.value = '';
                syncClearButton();
                hideSearchResults();
                searchInput.focus();
            });
        }

        document.addEventListener('click', (event) => {
            if (!searchShell || searchShell.contains(event.target)) {
                return;
            }
            hideSearchResults();
        });
    }

    if (!endpoint) {
        return;
    }

    let items = [];
    try {
        const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
        items = await response.json();
    } catch (error) {
        return;
    }

    if (!Array.isArray(items) || items.length === 0) {
        return;
    }

    const placeMap = new Map();
    items.forEach((item) => {
        const lat = Number(item.lat);
        const lng = Number(item.lng);
        const key = `${lat.toFixed(5)},${lng.toFixed(5)}`;
        if (!placeMap.has(key)) {
            placeMap.set(key, {
                key,
                lat,
                lng,
                label: item.location || item.client || '-',
                weapons: [],
            });
        }
        placeMap.get(key).weapons.push(item);
    });
    places = Array.from(placeMap.values());

    places.forEach((place) => {
        place.weapons.forEach((item) => {
            searchIndex.push({
                id: item.id,
                placeKey: place.key,
                serial: item.serial_number ?? '',
                type: item.weapon_type ?? '',
                client: item.client ?? '',
                location: item.location ?? '',
                code: item.internal_code ?? '',
                lat: place.lat,
                lng: place.lng,
            });
        });
    });

    const stage = mapElement.parentElement;
    const card = document.createElement('div');
    card.className = 'sj-weapon-card';
    card.hidden = true;
    stage?.appendChild(card);

    let activeCardPlaces = null;
    let activeCardKey = null;
    let cardPanDone = false;

    const placesKey = (placeList) => placeList
        .map((place) => place.key)
        .sort()
        .join('|');

    const closeCard = () => {
        activeCardPlaces = null;
        activeCardKey = null;
        cardPanDone = false;
        card.hidden = true;
        card.innerHTML = '';
        card.style.left = '';
        card.style.top = '';
        card.style.transform = '';
    };

    const countLabel = (count) => `${count} ${count === 1 ? t.weapon : t.weapons}`;

    const rowPlace = (weapon) => weapon.worker || weapon.post || t.unassigned;

    const weaponDetailUrl = (link) => {
        const url = new URL(link, window.location.origin);
        url.searchParams.set('return', 'map');
        return url.toString();
    };

    const fillCard = (placeList) => {
        const weapons = placeList.flatMap((place) => place.weapons);
        const clientNames = [...new Set(weapons.map((weapon) => weapon.client || ''))];
        card.innerHTML = clientNames.map((clientName) => {
            const group = weapons.filter((weapon) => (weapon.client || '') === clientName);
            const installations = [...new Set(group.map((weapon) => weapon.installation).filter(Boolean))];
            const rows = group.map((weapon) => {
                const place = rowPlace(weapon);
                return `
                    <li class="sj-weapon-card__row">
                        <span>
                            <span class="sj-weapon-card__place-name">${escapeHtml(place)}</span><span class="sj-weapon-card__type"> · </span>
                            <span class="sj-weapon-card__serial">${escapeHtml(weapon.serial_number || '-')}</span>
                            ${weapon.weapon_type ? `<span class="sj-weapon-card__type"> · ${escapeHtml(weapon.weapon_type)}</span>` : ''}
                        </span>
                        <a class="sj-weapon-card__link" href="${escapeHtml(weaponDetailUrl(weapon.link))}">${t.viewWeapon}</a>
                    </li>
                `;
            }).join('');

            return `
                ${clientName ? `<p class="sj-weapon-card__place">${escapeHtml(clientName)}</p>` : ''}
                ${installations.map((name) => `<p class="sj-weapon-card__installation">${escapeHtml(name)}</p>`).join('')}
                <p class="sj-weapon-card__count">${countLabel(group.length)}</p>
                <ul class="sj-weapon-card__list">${rows}</ul>
            `;
        }).join('');
    };

    const cardWouldClip = (point, width, height, stageWidth, stageHeight) => {
        const margin = 12;
        const pinClearance = 42;

        return point.y < height + pinClearance + margin
            || point.x < width / 2 + margin
            || point.x > stageWidth - width / 2 - margin;
    };

    const positionCardAbove = (anchor) => {
        const projection = projector?.getProjection();
        if (!stage || !projection) {
            return;
        }

        const point = projection.fromLatLngToContainerPixel(new maps.LatLng(anchor.lat, anchor.lng));
        if (!point) {
            return;
        }

        card.hidden = false;
        card.style.transform = 'translate(-50%, calc(-100% - 44px))';

        const width = card.offsetWidth || 244;
        const height = card.offsetHeight || 160;
        const stageWidth = stage.clientWidth;
        const stageHeight = stage.clientHeight;

        if (!cardPanDone && cardWouldClip(point, width, height, stageWidth, stageHeight)) {
            cardPanDone = true;
            map.panTo({ lat: anchor.lat, lng: anchor.lng });

            return;
        }

        card.style.left = `${Math.round(point.x)}px`;
        card.style.top = `${Math.round(point.y)}px`;
    };

    const openCard = (placeList, { fromIdle = false } = {}) => {
        activeCardPlaces = placeList;
        activeCardKey = placesKey(placeList);
        if (!fromIdle) {
            cardPanDone = false;
        }
        fillCard(placeList);
        positionCardAbove(placeList[0]);
    };

    const toggleOrOpenCard = (placeList) => {
        const key = placesKey(placeList);
        if (activeCardKey === key && !card.hidden) {
            closeCard();

            return;
        }
        openCard(placeList);
    };

    const clearPins = () => {
        pins.forEach((pin) => pin.setMap(null));
        pins = [];
    };

    const clusterPlaces = (projection) => {
        const points = places.map((place) => ({
            place,
            point: projection.fromLatLngToDivPixel(new maps.LatLng(place.lat, place.lng)),
        })).filter((entry) => entry.point);
        const parent = points.map((_, index) => index);
        const find = (index) => {
            if (parent[index] !== index) {
                parent[index] = find(parent[index]);
            }
            return parent[index];
        };
        const union = (left, right) => {
            parent[find(left)] = find(right);
        };
        points.forEach((entry, index) => {
            points.forEach((other, otherIndex) => {
                if (otherIndex <= index) {
                    return;
                }
                const distance = Math.hypot(entry.point.x - other.point.x, entry.point.y - other.point.y);
                if (distance <= 48) {
                    union(index, otherIndex);
                }
            });
        });
        const groups = new Map();
        points.forEach((entry, index) => {
            const root = find(index);
            if (!groups.has(root)) {
                groups.set(root, []);
            }
            groups.get(root).push(entry.place);
        });
        return Array.from(groups.values());
    };

    const expandCluster = (members) => {
        const zoom = map.getZoom() ?? 6;
        if (zoom >= 19) {
            toggleOrOpenCard(members);
            return;
        }
        closeCard();
        const bounds = new maps.LatLngBounds();
        members.forEach((place) => bounds.extend({ lat: place.lat, lng: place.lng }));
        map.fitBounds(bounds, 80);
        maps.event.addListenerOnce(map, 'idle', () => {
            if ((map.getZoom() ?? zoom) <= zoom) {
                map.setZoom(Math.min(zoom + 2, 19));
            }
        });
    };

    const renderPins = () => {
        const projection = projector?.getProjection();
        if (!projection) {
            return;
        }
        const reopenPlaces = activeCardPlaces;
        if (!card.hidden) {
            card.hidden = true;
        }
        clearPins();
        const groups = clusterPlaces(projection);
        let opened = null;

        groups.forEach((members) => {
            const count = members.reduce((sum, place) => sum + place.weapons.length, 0);
            const lat = members.reduce((sum, place) => sum + place.lat, 0) / members.length;
            const lng = members.reduce((sum, place) => sum + place.lng, 0) / members.length;
            const pin = new maps.OverlayView();
            pin.onAdd = function onAdd() {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'sj-weapon-pin';
                button.style.zIndex = String(count);
                const countLabel = count > 99 ? '99+' : String(count);
                const countClass = countLabel.length > 1 ? 'sj-weapon-pin__count sj-weapon-pin__count--wide' : 'sj-weapon-pin__count';
                button.innerHTML = `<span class="${countClass}">${countLabel}</span>`;
                button.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    blockMapClose = true;
                    if (members.length === 1) {
                        toggleOrOpenCard(members);
                        return;
                    }
                    expandCluster(members);
                });
                this.button = button;
                this.getPanes().overlayMouseTarget.appendChild(button);
            };
            pin.draw = function draw() {
                const point = this.getProjection().fromLatLngToDivPixel(new maps.LatLng(lat, lng));
                if (!point || !this.button) {
                    return;
                }
                this.button.style.left = `${point.x}px`;
                this.button.style.top = `${point.y}px`;
            };
            pin.onRemove = function onRemove() {
                this.button?.remove();
                this.button = null;
            };
            pin.setMap(map);
            pins.push(pin);
            if (pendingPlaceKey && members.length === 1 && members[0].key === pendingPlaceKey) {
                opened = members;
            }
        });

        if (opened) {
            pendingPlaceKey = null;
            openCard(opened);
        } else if (reopenPlaces) {
            openCard(reopenPlaces, { fromIdle: true });
        }
    };

    projector = new maps.OverlayView();
    projector.onAdd = () => {};
    projector.draw = () => {};
    projector.onRemove = () => {};
    projector.setMap(map);

    map.addListener('idle', renderPins);
    map.addListener('click', () => {
        if (blockMapClose) {
            blockMapClose = false;
            return;
        }
        closeCard();
    });
    card.addEventListener('click', (event) => event.stopPropagation());
    stage?.addEventListener('click', (event) => {
        if (blockMapClose) {
            blockMapClose = false;
            return;
        }
        if (card.contains(event.target) || event.target.closest('.sj-weapon-pin')) {
            return;
        }
        closeCard();
    });
    const bounds = new maps.LatLngBounds();
    places.forEach((place) => bounds.extend({ lat: place.lat, lng: place.lng }));
    if (!bounds.isEmpty()) {
        map.fitBounds(bounds, 48);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMap);
} else {
    initMap();
}
