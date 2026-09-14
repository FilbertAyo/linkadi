import 'leaflet/dist/leaflet.css';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION =
    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

let leafletPromise = null;

const loadLeaflet = () => {
    if (!leafletPromise) {
        leafletPromise = import('leaflet').then(({ default: L }) => {
            // Ensure the default marker image URLs resolve when bundled via Vite.
            delete L.Icon.Default.prototype._getIconUrl;
            L.Icon.Default.mergeOptions({
                iconRetinaUrl:
                    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
                iconUrl:
                    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
                shadowUrl:
                    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
            });
            return L;
        });
    }

    return leafletPromise;
};

const registerCompanyLocationPicker = () => {
    if (!window.Alpine || window.Alpine.__companyLocationPickerRegistered) {
        return;
    }
    window.Alpine.__companyLocationPickerRegistered = true;

    window.Alpine.data('companyLocationPicker', (config = {}) => ({
        lat: Number.isFinite(Number(config.initialLat))
            ? Number(config.initialLat)
            : null,
        lng: Number.isFinite(Number(config.initialLng))
            ? Number(config.initialLng)
            : null,
        initialAddress: config.initialAddress || '',
        map: null,
        marker: null,
        L: null,
        refs: null,

        get hasLocation() {
            return this.lat !== null && this.lng !== null;
        },

        async init(refs) {
            this.refs = refs;
            this.L = await loadLeaflet();

            const initialCenter = this.hasLocation
                ? [this.lat, this.lng]
                : [-6.369, 34.888]; // Tanzania center
            const initialZoom = this.hasLocation ? 15 : 6;

            this.map = this.L.map(refs.map, {
                scrollWheelZoom: false,
            }).setView(initialCenter, initialZoom);

            this.L.tileLayer(TILE_URL, {
                maxZoom: 19,
                attribution: TILE_ATTRIBUTION,
            }).addTo(this.map);

            if (this.hasLocation) {
                this.setMarker(this.lat, this.lng, { pan: false });
            }

            this.map.on('click', (event) => {
                this.setMarker(event.latlng.lat, event.latlng.lng, {
                    pan: false,
                });
            });

            // Give the container time to size itself before Leaflet measures.
            setTimeout(() => this.map && this.map.invalidateSize(), 200);

            if (refs.search && !refs.search.value && this.initialAddress) {
                refs.search.value = this.initialAddress;
            }
        },

        setMarker(lat, lng, { pan = true } = {}) {
            this.lat = Number(lat);
            this.lng = Number(lng);

            if (this.marker) {
                this.marker.setLatLng([this.lat, this.lng]);
            } else {
                this.marker = this.L.marker([this.lat, this.lng], {
                    draggable: true,
                }).addTo(this.map);

                this.marker.on('dragend', (event) => {
                    const position = event.target.getLatLng();
                    this.lat = position.lat;
                    this.lng = position.lng;
                    this.syncToLivewire();
                });
            }

            if (pan) {
                this.map.setView([this.lat, this.lng], Math.max(this.map.getZoom(), 15));
            }

            this.syncToLivewire();
        },

        clearLocation() {
            this.lat = null;
            this.lng = null;

            if (this.marker) {
                this.map.removeLayer(this.marker);
                this.marker = null;
            }

            this.syncToLivewire();
        },

        syncToLivewire() {
            if (!this.$wire) {
                return;
            }

            this.$wire.set('company_latitude', this.lat, false);
            this.$wire.set('company_longitude', this.lng, false);
        },

        async search() {
            const query = (this.refs?.search?.value || '').trim();
            if (!query) {
                return;
            }

            try {
                const response = await fetch(
                    'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' +
                        encodeURIComponent(query),
                    { headers: { Accept: 'application/json' } },
                );

                if (!response.ok) {
                    return;
                }

                const results = await response.json();
                const place = Array.isArray(results) ? results[0] : null;

                if (!place) {
                    return;
                }

                const lat = Number(place.lat);
                const lng = Number(place.lon);

                if (Number.isFinite(lat) && Number.isFinite(lng)) {
                    this.setMarker(lat, lng);
                }
            } catch (error) {
                // Silent failure - user can still click on map to pick.
            }
        },
    }));
};

document.addEventListener('alpine:init', registerCompanyLocationPicker);
// Handle the case where Alpine already initialized before this module ran.
if (window.Alpine) {
    registerCompanyLocationPicker();
}
