/**
 * Komponen peta berbasis Leaflet + OpenStreetMap (tanpa API key).
 *
 * Leaflet dimuat dinamis hanya di halaman yang membutuhkan peta. Penanda memakai
 * circleMarker/divIcon sehingga tidak bergantung pada file gambar ikon bawaan Leaflet.
 */
let leafletPromise;

export function loadLeaflet() {
    leafletPromise ??= Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]).then(([module]) => module.default);

    return leafletPromise;
}

/**
 * Membuat peta dasar dengan tile OpenStreetMap.
 */
export function createMap(L, element, center, zoom = 17) {
    const map = L.map(element, { zoomControl: true, attributionControl: true }).setView(center, zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    return map;
}

/**
 * Penanda lokasi perusahaan (divIcon berbentuk pin).
 */
export function companyMarker(L, latLng, title) {
    return L.marker(latLng, {
        title,
        icon: L.divIcon({
            className: '',
            html: '<div class="company-pin"><svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M3 21V7l9-4 9 4v14h-6v-6H9v6H3Z"/></svg></div>',
            iconSize: [36, 36],
            iconAnchor: [18, 18],
        }),
    });
}

/**
 * Peta sebaran penempatan PKL (Admin/Guru): satu penanda per perusahaan.
 *
 * @param {Array<{name: string, address: string, city: string, sector: string, lat: number, lng: number, radius: number, students_count: number, students: string[]}>} markers
 */
export function placementMap(markers) {
    return {
        async init() {
            const L = await loadLeaflet();
            const fallback = [-6.82, 107.14];
            const map = createMap(L, this.$refs.map, markers[0] ? [markers[0].lat, markers[0].lng] : fallback, 11);
            const bounds = [];

            markers.forEach((item) => {
                const latLng = [item.lat, item.lng];
                bounds.push(latLng);

                const escape = (text) => String(text).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
                const students = item.students.map((name) => `<li>${escape(name)}</li>`).join('');

                L.circle(latLng, { radius: item.radius, color: '#0d9488', weight: 1, fillOpacity: 0.1 }).addTo(map);
                companyMarker(L, latLng, item.name)
                    .addTo(map)
                    .bindPopup(
                        `<strong>${escape(item.name)}</strong><br><span style="color:#64748b">${escape(item.sector)} · ${escape(item.city)}</span>` +
                            `<p style="margin:6px 0 2px"><strong>${item.students_count}</strong> siswa aktif:</p><ul style="margin:0;padding-left:16px">${students}</ul>`,
                    );
            });

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [40, 40] });
            }
        },
    };
}

/**
 * Pemilih koordinat perusahaan (form Admin): klik peta untuk memindahkan titik pusat geofence.
 *
 * @param {{lat: number, lng: number, radius: number}} initial
 */
export function locationPicker(initial) {
    return {
        lat: Number(initial.lat),
        lng: Number(initial.lng),
        radius: Number(initial.radius),
        map: null,
        marker: null,
        circle: null,
        async init() {
            const L = await loadLeaflet();
            this.map = createMap(L, this.$refs.map, [this.lat, this.lng], 16);
            this.marker = companyMarker(L, [this.lat, this.lng], 'Lokasi perusahaan').addTo(this.map);
            this.circle = L.circle([this.lat, this.lng], { radius: this.radius, color: '#0d9488', fillOpacity: 0.15 }).addTo(this.map);

            this.map.on('click', (event) => {
                this.lat = Number(event.latlng.lat.toFixed(7));
                this.lng = Number(event.latlng.lng.toFixed(7));
            });

            this.$watch('lat', () => this.redraw());
            this.$watch('lng', () => this.redraw());
            this.$watch('radius', () => this.circle.setRadius(Number(this.radius) || 0));
        },
        redraw() {
            const latLng = [Number(this.lat), Number(this.lng)];
            if (Number.isNaN(latLng[0]) || Number.isNaN(latLng[1])) {
                return;
            }
            this.marker.setLatLng(latLng);
            this.circle.setLatLng(latLng);
            this.map.panTo(latLng);
        },
    };
}
