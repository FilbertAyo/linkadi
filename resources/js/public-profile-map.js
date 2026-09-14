import 'leaflet/dist/leaflet.css';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION =
    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

const renderMap = async (element) => {
    const lat = Number(element.dataset.lat);
    const lng = Number(element.dataset.lng);

    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        return;
    }

    const { default: L } = await import('leaflet');

    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconRetinaUrl:
            'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
        iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
        shadowUrl:
            'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
    });

    const map = L.map(element, {
        scrollWheelZoom: false,
        zoomControl: true,
    }).setView([lat, lng], 15);

    L.tileLayer(TILE_URL, {
        maxZoom: 19,
        attribution: TILE_ATTRIBUTION,
    }).addTo(map);

    L.marker([lat, lng]).addTo(map).bindPopup(element.dataset.label || '');

    setTimeout(() => map.invalidateSize(), 200);
};

const init = () => {
    const elements = document.querySelectorAll('[data-profile-map]');
    if (!elements.length) {
        return;
    }

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    observer.unobserve(entry.target);
                    renderMap(entry.target);
                });
            },
            { rootMargin: '150px 0px' },
        );

        elements.forEach((element) => observer.observe(element));
        return;
    }

    elements.forEach((element) => renderMap(element));
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
    init();
}
