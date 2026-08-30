import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { startInviteReveal } from './invite-reveal';

let started = false;

const startInviteMap = () => {
    if (started) {
        return;
    }

    started = true;

    const el = document.getElementById('invite-venue-map');

    if (!el) {
        return;
    }

    const query = (el.dataset.query || '').trim();

    if (!query) {
        return;
    }

    const map = L.map(el, {
        scrollWheelZoom: false,
    });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    map.setView([-6.369, 34.888], 6);

    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(query), {
        headers: { Accept: 'application/json' },
    })
        .then((response) => (response.ok ? response.json() : []))
        .then((results) => {
            const place = Array.isArray(results) ? results[0] : null;
            const lat = place ? Number(place.lat) : null;
            const lon = place ? Number(place.lon) : null;

            if (Number.isFinite(lat) && Number.isFinite(lon)) {
                const page = document.querySelector('.invite-page');
                const accent = page
                    ? getComputedStyle(page).getPropertyValue('--invite-accent').trim()
                    : '';
                const markerColor = accent || '#8e1616';

                map.setView([lat, lon], 15);
                L.circleMarker([lat, lon], {
                    radius: 11,
                    color: markerColor,
                    weight: 2,
                    fillColor: markerColor,
                    fillOpacity: 0.85,
                }).addTo(map);
            }

            map.invalidateSize();
        })
        .catch(() => {
            map.invalidateSize();
        });
};

const startInviteEnhancements = () => {
    startInviteMap();
    startInviteReveal();
};

if (
    document.documentElement.classList.contains('invite-ready')
    || (!document.querySelector('[data-invite-boot]') && !document.querySelector('[data-invite-envelope]'))
) {
    startInviteEnhancements();
} else {
    window.addEventListener('invite-ready', startInviteEnhancements, { once: true });
    window.setTimeout(startInviteEnhancements, 5000);
}