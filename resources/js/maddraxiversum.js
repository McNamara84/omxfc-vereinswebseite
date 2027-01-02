import L from 'leaflet';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import 'leaflet/dist/leaflet.css';
import '../css/mapdrax.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import http from './http/client';
import { mountCountryOffers, purchaseViewport } from './maddraxiversum-countries';
import { mountMapLabels } from './maddraxiversum-labels';
import { mountMapJourneys } from './maddraxiversum-journeys';
import { mountMapPlaces } from './maddraxiversum-places';
import { mountMapSearch } from './maddraxiversum-search';
import { mountAtlas } from './maddraxiversum-millan';
import { feedbackPosition, mountMapFeedback } from './maddraxiversum-feedback';
import { fogBounds } from './maddraxiversum-coordinates';
import ittalya from '../maps/maddraxiversum/ittalya/coverage.json';
import suizza from '../maps/maddraxiversum/suizza/coverage.json';
import doyzland from '../maps/maddraxiversum/doyzland/coverage.json';
import beljeq from '../maps/maddraxiversum/beljeq/coverage.json';
import fraace from '../maps/maddraxiversum/fraace/coverage.json';
import britana from '../maps/maddraxiversum/britana/coverage.json';
import sveedi from '../maps/maddraxiversum/sveedi/coverage.json';
import thulIzela from '../maps/maddraxiversum/thul-izela/coverage.json';
import newYork from '../maps/maddraxiversum/new-york/coverage.json';
import newJersey from '../maps/maddraxiversum/new-jersey/coverage.json';
import sylvaania from '../maps/maddraxiversum/sylvaania/coverage.json';
import districtOfColumbia from '../maps/maddraxiversum/district-of-columbia/coverage.json';
import maryland from '../maps/maddraxiversum/maryland/coverage.json';
import floydaa from '../maps/maddraxiversum/floydaa/coverage.json';
import virginia from '../maps/maddraxiversum/virginia/coverage.json';
import tennessee from '../maps/maddraxiversum/tennessee/coverage.json';
import northCarolina from '../maps/maddraxiversum/north-carolina/coverage.json';
import southCarolina from '../maps/maddraxiversum/south-carolina/coverage.json';
import georgia from '../maps/maddraxiversum/georgia/coverage.json';
import texx from '../maps/maddraxiversum/texx/coverage.json';
import arkansas from '../maps/maddraxiversum/arkansas/coverage.json';
import newMexico from '../maps/maddraxiversum/new-mexico/coverage.json';
import oklahoma from '../maps/maddraxiversum/oklahoma/coverage.json';
import arizona from '../maps/maddraxiversum/arizona/coverage.json';
import nevada from '../maps/maddraxiversum/nevada/coverage.json';
import calfoonien from '../maps/maddraxiversum/calfoonien/coverage.json';
import oregon from '../maps/maddraxiversum/oregon/coverage.json';
import washington from '../maps/maddraxiversum/washington/coverage.json';
import britischKolumbien from '../maps/maddraxiversum/britisch-kolumbien/coverage.json';
import yukon from '../maps/maddraxiversum/yukon/coverage.json';
import alaska from '../maps/maddraxiversum/alaska/coverage.json';
import tschukotka from '../maps/maddraxiversum/tschukotka/coverage.json';
import nordwestTerritorien from '../maps/maddraxiversum/nordwest-territorien/coverage.json';
import alanta from '../maps/maddraxiversum/alanta/coverage.json';
import nordmeer from '../maps/maddraxiversum/nordmeer/coverage.json';
import pazifa from '../maps/maddraxiversum/pazifa/coverage.json';
import midaa from '../maps/maddraxiversum/midaa/coverage.json';
import randmeere from '../maps/maddraxiversum/randmeere/coverage.json';
import kratersee from '../maps/maddraxiversum/kratersee/coverage.json';
import magadan from '../maps/maddraxiversum/magadan/coverage.json';
import tjumen from '../maps/maddraxiversum/tjumen/coverage.json';
import komi from '../maps/maddraxiversum/komi/coverage.json';
import perm from '../maps/maddraxiversum/perm/coverage.json';
import poolen from '../maps/maddraxiversum/poolen/coverage.json';
import swerdlowsk from '../maps/maddraxiversum/swerdlowsk/coverage.json';

const withParentTiles = [alanta, nordmeer, pazifa, midaa, randmeere, kratersee, magadan, tjumen, komi, perm, poolen, swerdlowsk];

function covered(region, x, y, z) {
    const ranges = region[z]?.[y] ?? [];
    for (let i = 0; i < ranges.length; i += 2) {
        if (x >= ranges[i] && x <= ranges[i + 1]) return true;
    }
    return false;
}

function terrain(url, options, worldZoom, seaZoom) {
    // Außerhalb der Detailkarte bleibt die hochskalierte Weltkarte sichtbar.
    const world = L.tileLayer(url, { ...options, maxNativeZoom: worldZoom });
    const details = L.tileLayer(url, {
        minZoom: worldZoom + 1,
        maxZoom: options.maxZoom,
        bounds: options.bounds,
        zIndex: 2,
    });
    // Pro XYZ-Zeile sind nur die belegten Spaltenintervalle verzeichnet.
    const createTile = details.createTile.bind(details);
    details.createTile = (coords, done) => {
        const { x, y, z } = coords;
        // Auf See und in den großflächigen Regionen bleibt der Rückgriff auf Z9 möglich.
        // Die Anfrage selbst behält die Zielstufe für den pixelgenauen Nebel.
        for (let level = z; level >= Math.min(z, seaZoom); level--) {
            const column = x >> (z - level);
            const row = y >> (z - level);
            if (withParentTiles.some(region => covered(region, column, row, level))) {
                return createTile(coords, done);
            }
        }
        for (const region of [ittalya, suizza, doyzland, beljeq, fraace, britana, sveedi, thulIzela, newYork, newJersey, sylvaania, districtOfColumbia, maryland, floydaa, virginia, tennessee, northCarolina, southCarolina, georgia, texx, arkansas, newMexico, oklahoma, arizona, nevada, calfoonien, oregon, washington, britischKolumbien, yukon, alaska, tschukotka, nordwestTerritorien]) {
            if (covered(region, x, y, z)) return createTile(coords, done);
        }
        // Leaflet behandelt seine eigene Leerbild-URL als abgebrochenen Download.
        // Auch eine Lücke muss nach dem Einfügen als fertig gemeldet werden.
        const gap = document.createElement('div');
        queueMicrotask(() => done(null, gap));
        return gap;
    };
    return L.layerGroup([world, details]);
}

export function calculateBearing(from, to) {
    const startLat = from[0] * Math.PI / 180;
    const startLng = from[1] * Math.PI / 180;
    const destLat = to[0] * Math.PI / 180;
    const destLng = to[1] * Math.PI / 180;

    const y = Math.sin(destLng - startLng) * Math.cos(destLat);
    const x = Math.cos(startLat) * Math.sin(destLat) -
              Math.sin(startLat) * Math.cos(destLat) * Math.cos(destLng - startLng);
    
    let bearing = Math.atan2(y, x) * 180 / Math.PI;
    bearing = (bearing + 360) % 360; // Normalisiere auf 0-360 Grad
    
    return bearing;
}

export function mountMaddraxiversum(root, { signal: parentSignal } = {}) {
    const modal = document.getElementById('mission-modal');
    const missionTitle = document.getElementById('mission-title');
    const missionDescription = document.getElementById('mission-description');
    const missionDuration = document.getElementById('mission-duration');
    const startMissionButton = document.getElementById('start-mission');
    if (![modal, missionTitle, missionDescription, missionDuration, startMissionButton].every(Boolean)) {
        throw new Error('Der Missionsdialog ist unvollständig.');
    }
    parentSignal?.throwIfAborted();
    const controller = new AbortController();
    const { signal } = controller;
    const abort = () => controller.abort();
    parentSignal?.addEventListener('abort', abort, { once: true });
    const guard = async promise => { const value = await promise; signal.throwIfAborted(); return value; };
    const sleep = seconds => new Promise((resolve, reject) => {
        const cancel = () => { clearTimeout(timer); reject(new DOMException('Abgebrochen', 'AbortError')); };
        const timer = setTimeout(() => { signal.removeEventListener('abort', cancel); resolve(); }, seconds * 1000);
        signal.addEventListener('abort', cancel, { once: true });
    });
    // Definierte Koordinaten
    const coordinates = {
        Waashton: [38.9072, -77.0369],
        Salem: [42.5195, -70.8967]
    };

    // Die Orte schon vor dem Kartenaufbau anfordern, damit sie nicht später erscheinen als nötig.
    const requestPlaces = () => http.get(root.dataset.placesUrl, { signal });
    const firstPlaces = root.dataset.placesUrl && requestPlaces();
    const fogToggle = root.parentElement.querySelector('[data-maddraxiversum-fog]');
    const startBounds = L.latLngBounds([[-60.25, -98.25], [69.25, 30.5]]);
    const maxZoom = Number(root.dataset.maxZoom);
    const worldZoom = Number(root.dataset.worldZoom);
    const seaZoom = Number(root.dataset.seaZoom);
    const feedback = feedbackPosition(root, maxZoom);
    const initial = feedback ?? purchaseViewport();
    const initialZoom = initial && Math.min(initial.zoom, maxZoom);
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    }, { signal });
    let fogActive = initial?.fog ?? true;
    // Beim Prüfen einer Weltposition mit Nebel bleibt der Hintergrund außerhalb der Region schwarz.
    // Die Markierung darf dort trotzdem in der Mitte des Ausschnitts liegen.
    const outsideRegion = fogActive && initial && root.dataset.feedbackPosition
        && !startBounds.contains(initial) && !L.latLngBounds([[53, -180], [fogBounds[1][0], 180]]).contains(initial);
    const map = L.map(root, { minZoom: 0, maxZoom, maxBounds: fogActive && !outsideRegion ? fogBounds : null });
    if (initial) map.setView([initial.lat, initial.lng], initialZoom, { animate: false });
    else map.fitBounds(startBounds, { padding: [10, 16] });
    map.attributionControl.setPosition('bottomleft');

    // Der Drawer ändert die Kartenbreite auch ohne ein resize-Ereignis am Fenster.
    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => {
            if (!signal.aborted && root.clientWidth && root.clientHeight) {
                map.invalidateSize({ animate: false, debounceMoveend: true });
            }
        });
        observer.observe(root);
        signal.addEventListener('abort', () => observer.disconnect(), { once: true });
    }

    // Den Startausschnitt vor der ersten Kachelanfrage festlegen.
    const cityToggle = root.parentElement.querySelector('[data-maddraxiversum-cities]');
    const wikiCityToggle = root.parentElement.querySelector('[data-maddraxiversum-wiki-cities][data-wiki-cities-url]');
    const setJourneyFog = root.dataset.journeysUrl && mountMapJourneys(root, map, cityToggle, signal, initial);
    const labelsToggle = root.parentElement.querySelector('[data-maddraxiversum-labels]');
    const labels = labelsToggle && mountMapLabels(root, map, labelsToggle, signal, fogActive);
    const scale = L.control.scale({ imperial: false, maxWidth: 120 }).addTo(map);
    const tileOptions = {
        attribution: '&copy; <a href="https://de.maddraxikon.com/">Maddraxikon</a> | OMXFC e. V.'
            + ' | <a href="https://openfreemap.org/">OpenFreeMap</a>'
            + ' &copy;&nbsp;<a href="https://openmaptiles.org/">OpenMapTiles</a>'
            + ' &copy;&nbsp;<a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            + '<button type="button" data-map-sources aria-label="Alle Kartenquellen anzeigen" aria-haspopup="dialog"></button>',
        minZoom: 0,
        maxZoom,
    };
    // Außerhalb der freigelegten Regionen reicht der schwarze Hintergrund.
    const fogLayer = terrain(root.dataset.tileUrl, {
        ...tileOptions, bounds: fogBounds,
    }, worldZoom, seaZoom);
    const worldLayer = root.dataset.worldTileUrl && terrain(root.dataset.worldTileUrl, tileOptions, worldZoom, seaZoom);
    const atlas = root.parentElement.querySelector('[data-millan]') && mountAtlas(root, map, scale, signal, initial,
        () => (fogActive ? fogLayer : worldLayer).getLayers()[1]);
    let places;
    let search;
    let placesPending = false;
    if (firstPlaces) loadPlaces(firstPlaces);
    // Das Kaufangebot der Suche braucht keine Orte.
    if (root.dataset.searchOffer) mountMapSearch(root, map, { signal });
    const gliders = L.layerGroup();
    if (fogActive) fogLayer.addTo(map);
    else {
        root.style.backgroundColor = '';
        worldLayer.addTo(map);
        gliders.addTo(map);
    }

    const cityIcon = L.icon({
        iconUrl: '/images/mapdrax/StadtMarker.png',
        iconSize: [24, 31],
        iconAnchor: [12, 31],
        popupAnchor: [0, -31]
    });

    let cityMarkers;
    let cities;
    let loadingCities = false;

    function updateCityVisibility() {
        if (!cityMarkers) return;
        // In der Weltansicht würde schon ein Marker die freigelegten Regionen verdecken.
        if (atlas?.active || !wikiCityToggle.checked || (fogActive && map.getZoom() < 4)) {
            map.removeLayer(cityMarkers);
        } else {
            map.addLayer(cityMarkers);
        }
    }

    if (wikiCityToggle) map.on('zoomend', updateCityVisibility);
    function updateScale() {
        scale.getContainer().hidden = map.getZoom() <= worldZoom;
    }
    updateScale();
    map.on('zoomend', updateScale);
    mountMapFeedback(root, map, signal, feedback);
    const setCountryFog = mountCountryOffers(root, map, signal, fogActive);
    if (wikiCityToggle) {
        wikiCityToggle.checked = false;
        wikiCityToggle.addEventListener('change', () => {
            map.closePopup();
            if (wikiCityToggle.checked && !cities && !loadingCities) loadCities();
            updateCityVisibility();
        }, { signal });
    }

    if (fogToggle && worldLayer) {
        fogToggle.checked = fogActive;
        fogToggle.addEventListener('change', async () => {
            if (atlas) {
                fogToggle.disabled = true;
                const changed = await atlas.changeFog(fogToggle.checked, fogToggle.checked ? fogBounds : null);
                fogToggle.disabled = false;
                if (!changed || signal.aborted) {
                    fogToggle.checked = fogActive;
                    return;
                }
            }
            fogActive = fogToggle.checked;
            labels?.setFog(fogActive);
            setCountryFog?.(fogActive);
            map.closePopup();
            map.removeLayer(fogActive ? worldLayer : fogLayer);
            root.style.backgroundColor = fogActive ? 'black' : '';
            if (fogActive) {
                map.removeLayer(gliders);
                if (!atlas?.active && (!setJourneyFog || !L.latLngBounds(fogBounds).contains(map.getCenter()))) {
                    map.setView(startBounds.getCenter(), map.getZoom(), { animate: false });
                }
                if (!atlas?.active) map.setMaxBounds(fogBounds);
                fogLayer.addTo(map);
            } else {
                if (!atlas?.active) map.setMaxBounds(null);
                worldLayer.addTo(map);
                gliders.addTo(map);
            }
            setJourneyFog?.(fogActive);
            places?.setFog(fogActive);
            search?.setFog(fogActive);
            renderCities();
        }, { signal });
    }

    // Definiere Missionen lokal (später ggf. dynamisch vom Backend holen)
    const missions = {
        "Waashton": [
            {
                name: "Hexenjäger von Salem",
                description: "Im Jahr 2554 ist Waashton von den Nosfera befreit und du bist die neue Eingreiftruppe des Weltrates...",
                travel_duration: 51,
                mission_duration: 12,
                destination: "Salem",
                reward: 5,
            }
        ]
    };

    async function loadPlaces(request) {
        const status = root.parentElement.querySelector('[data-places-status]');
        placesPending = true;
        let catalog;
        try {
            catalog = (await request).data;
            if (!signal.aborted && !Array.isArray(catalog)) throw new Error('Ungültige Ortsdaten.');
        } catch (error) {
            if (signal.aborted) return;
            console.error(error);
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Erneut versuchen';
            retry.addEventListener('click', () => {
                // Der Knopf verschwindet gleich und kann den Fokus nicht behalten.
                root.focus({ preventScroll: true });
                status.replaceChildren();
                loadPlaces(requestPlaces());
            }, { once: true, signal });
            status.replaceChildren('Die Orte konnten nicht geladen werden. ', retry);
            catalog = undefined;
        }
        if (signal.aborted) return;
        placesPending = false;
        if (catalog) {
            places = mountMapPlaces(root, catalog, map, cityToggle, signal, fogActive, atlas);
            if (!root.dataset.searchOffer) {
                search = mountMapSearch(root, map, { places, labels, signal, fog: fogActive, open: initial?.search });
            }
            root.dataset.placesReady = '';
        }
        renderCities();
    }
    signal.addEventListener('abort', () => { delete root.dataset.placesReady; }, { once: true });

    // Die alten Wiki-Marker sind unabhängig von den Ortszeichen und starten ausgeblendet.
    async function loadCities() {
        loadingCities = true;
        try {
            const response = await http.get(wikiCityToggle.dataset.wikiCitiesUrl, { signal });
            if (signal.aborted) return;
            cities = response.data.query.results;
            renderCities();
        } catch (error) {
            if (signal.aborted) return;
            wikiCityToggle.checked = false;
            console.error(error);
        } finally {
            loadingCities = false;
        }
    }

    function renderCities() {
        // Solange die Orte fehlen, ist offen, welche Wiki-Städte sie ersetzen.
        if (!cities || placesPending) return;
        if (cityMarkers) map.removeLayer(cityMarkers);
        cityMarkers = new MarkerClusterGroup({
            maxClusterRadius: fogActive ? 26 : 50,
            // Nahe Städte bleiben auch beim stärksten Zoom per Klick einzeln erreichbar.
            disableClusteringAtZoom: fogActive ? null : 4,
            clusterLabel: (cluster) => `${cluster.getChildCount()} Städte`,
        });
        for (const [cityName, city] of Object.entries(cities)) {
            if (places?.replaces(cityName)) continue;
            if (fogActive && !city.visibleWithFog) continue;
            const point = city.printouts?.Koordinaten?.[0];
            const lat = Number.parseFloat(point?.lat);
            const lon = Number.parseFloat(point?.lon);
            if (Number.isFinite(lat) && Number.isFinite(lon)) {
                const marker = L.marker([lat, lon], {
                    icon: cityIcon,
                    title: cityName
                });

                // Popup-Inhalt erstellen
                let popupContent = `
                    <div class="text-center">
                        <h3 class="font-bold">${cityName}</h3>
                        <a href="${city.fullurl}" target="_blank" class="text-blue-500 hover:underline">
                            im Maddraxikon
                        </a>
                    </div>
                `;

                // Missionen anzeigen, falls vorhanden
                if (!root.dataset.feedbackPosition && missions[cityName]) {
                    popupContent += '<div class="mt-2 font-semibold">Missionen:</div><ul>';
                    missions[cityName].forEach((mission, index) => {
                        popupContent += `
                            <li>
                                <button class="mission-link text-blue-600 hover:underline" data-city="${cityName}" data-index="${index}">
                                    ${mission.name}
                                </button>
                            </li>`;
                    });
                    popupContent += '</ul>';
                }

                marker.bindPopup(popupContent);
                cityMarkers.addLayer(marker);
            }
        }
        updateCityVisibility();
    }

    // Delegate popup clicks once; opening a popup again must not add another listener.
    root.addEventListener('click', event => {
        const link = event.target.closest('.mission-link');
        if (link && !fogActive) openMissionModal(missions[link.dataset.city][Number(link.dataset.index)]);
    }, { signal });

    function openMissionModal(mission) {
        missionTitle.textContent = mission.name;
        missionDescription.textContent = mission.description;
        missionDuration.textContent = `Dauer: ${mission.mission_duration} min`;
        startMissionButton.dataset.mission = JSON.stringify(mission);
        modal.showModal();
    }

    function animateGlider(from, to, durationSeconds) {
        return new Promise((resolve, reject) => {
            // Berechne den initialen Kurs
            const bearing = calculateBearing(from, to);
            console.log('Berechneter Kurs:', bearing);

            // Erstelle das Icon
            const gliderIcon = L.divIcon({
                className: 'glider-icon',
                html: `<img src="/images/mapdrax/GleiterPlayer.png" alt="Gleiter von oben" style="width: 32px; height: 32px; transform: rotate(${bearing}deg);">`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            const marker = L.marker(from, {
                icon: gliderIcon,
                zIndexOffset: 1000
            }).addTo(gliders);

            // Füge CSS für den Marker hinzu
            const style = document.createElement('style');
            style.textContent = `
                .glider-icon {
                    display: block;
                }
                .glider-icon img {
                    width: 32px;
                    height: 32px;
                    transition: transform 0.1s linear;
                }
            `;
            document.head.appendChild(style);

            // Animation
            const fps = 30;
            const steps = durationSeconds * fps;
            let step = 0;

            const latStep = (to[0] - from[0]) / steps;
            const lngStep = (to[1] - from[1]) / steps;

            // Erstelle eine LatLngBounds für beide Punkte
            const bounds = L.latLngBounds([from, to]);
            if (!fogActive && !atlas?.active) map.fitBounds(bounds, { padding: [50, 50] });

            const cancel = () => {
                clearInterval(interval);
                style.remove();
                gliders.removeLayer(marker);
                reject(new DOMException('Abgebrochen', 'AbortError'));
            };
            const interval = setInterval(() => {
                step++;

                if (step > steps) {
                    clearInterval(interval);
                    signal.removeEventListener('abort', cancel);
                    style.remove();
                    gliders.removeLayer(marker);
                    resolve();
                    return;
                }

                const newLat = from[0] + latStep * step;
                const newLng = from[1] + lngStep * step;

                // Aktualisiere nur die Position
                marker.setLatLng([newLat, newLng]);

                // Zentriere die Karte sanft
                if (!fogActive && !atlas?.active) map.panTo([newLat, newLng], {
                    animate: true,
                    duration: 1/fps
                });
            }, 1000/fps);
            signal.addEventListener('abort', cancel, { once: true });
        });
    }

    // Button "Mission starten" Event
    let busy = false;
    startMissionButton.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        startMissionButton.disabled = true;
        const mission = JSON.parse(startMissionButton.dataset.mission);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        try {
            // Starte die Mission auf dem Backend
            const response = await guard(http.post('/mission/starten', {
                name: mission.name,
                origin: "Waashton",
                destination: mission.destination,
                travel_duration: mission.travel_duration,
                mission_duration: mission.mission_duration,
            }, {
                signal
            }));
            console.log('Mission gestartet:', response.data);
            modal.close();

            // 1. Flug zur Missionsdestination
            await animateGlider(coordinates.Waashton, coordinates[mission.destination], mission.travel_duration);

            // 2. Verweilen am Ziel
            await sleep(mission.mission_duration);

            // 3. Rückflug zur Basis (Waashton)
            await animateGlider(coordinates[mission.destination], coordinates.Waashton, mission.travel_duration);

            // 4. Mission als abgeschlossen markieren
            console.log('Sende Status-Check-Request...');
            const statusResponse = await guard(http.post('/mission/status-pruefen', {}, {
                signal
            }));
            console.log('Status-Check-Response:', statusResponse.data);

            if (statusResponse.data.status === 'completed') {
                alert("Mission erfolgreich abgeschlossen und Gleiter zurück an der Basis.");
            } else {
                console.error('Unerwarteter Status:', statusResponse.data);
                alert("Mission konnte nicht als abgeschlossen markiert werden. Bitte versuche es später erneut.");
            }
        } catch (error) {
            if (signal.aborted) return;
            console.error('Fehler bei der Mission:', error);
            if (error.response && error.response.data && error.response.data.error) {
                alert(error.response.data.error);
            } else {
                alert("Ein Fehler ist aufgetreten. Bitte versuche es später erneut.");
            }
        } finally {
            busy = false;
            startMissionButton.disabled = false;
        }
    }, { signal });

    // Funktion zum Laden des Mission-Status
    async function loadMissionStatus() {
        try {
            const response = await guard(http.get('/mission/status', { signal }));
            console.log('Mission-Status geladen:', response.data);

            if (response.data.status !== 'none') {
                const mission = response.data.mission;
                const currentLocation = response.data.current_location;
                const currentPosition = response.data.status;

                // Berechne die verbleibende Zeit
                const now = new Date();
                const startedAt = new Date(mission.started_at);
                const elapsedSeconds = Math.floor((now - startedAt) / 1000);
                const totalDuration = mission.travel_duration + mission.mission_duration + mission.travel_duration;
                const remainingSeconds = totalDuration - elapsedSeconds;

                if (remainingSeconds > 0) {
                    // Positioniere den Gleiter
                    if (currentPosition === 'traveling') {
                        if (elapsedSeconds < mission.travel_duration) {
                            // Auf dem Hinflug
                            await animateGlider(
                                coordinates[mission.origin],
                                coordinates[mission.destination],
                                remainingSeconds
                            );
                        } else {
                            // Auf dem Rückflug
                            await animateGlider(
                                coordinates[mission.destination],
                                coordinates[mission.origin],
                                remainingSeconds
                            );
                        }
                    } else if (currentPosition === 'in_mission') {
                        // Am Zielort
                        const gliderIcon = L.icon({
                            iconUrl: '/images/mapdrax/GleiterPlayer.png',
                            iconSize: [32, 32],
                            iconAnchor: [16, 16],
                        });

                        const marker = L.marker(coordinates[mission.destination], { icon: gliderIcon }).addTo(gliders);

                        // Warte die verbleibende Zeit
                        await sleep(remainingSeconds);
                        gliders.removeLayer(marker);

                        // Rückflug
                        await animateGlider(
                            coordinates[mission.destination],
                            coordinates[mission.origin],
                            mission.travel_duration
                        );
                    }

                    // Mission als abgeschlossen markieren
                    const statusResponse = await guard(http.post('/mission/status-pruefen', {}, {
                        signal
                    }));

                    if (statusResponse.data.status === 'completed') {
                        alert("Mission erfolgreich abgeschlossen und Gleiter zurück an der Basis.");
                    }
                }
            }
        } catch (error) {
            if (signal.aborted) return;
            console.error('Fehler beim Laden des Mission-Status:', error);
        }
    }

    if (!root.dataset.feedbackPosition) loadMissionStatus();
    let disposed = false;
    return () => {
        if (disposed) return;
        disposed = true;
        controller.abort();
        parentSignal?.removeEventListener('abort', abort);
        modal.close();
        map.remove();
        root.style.backgroundColor = 'black';
    };
}
