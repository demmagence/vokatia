import { postForm } from './http';
import { compressImage, formatBytes } from './image';
import { companyMarker, createMap, loadLeaflet } from './maps';

/**
 * Konversi meter ke derajat lintang (≈ 111.320 m per derajat).
 */
const METERS_PER_DEGREE = 111_320;

/**
 * Panel presensi siswa: mengambil lokasi GPS, menampilkan posisi terhadap geofence,
 * dan mengirim check-in/check-out. Status akhir SELALU ditentukan server (Haversine).
 *
 * @param {{company: {lat: number, lng: number, radius: number, name: string}, urls: {preview: string, checkIn: string, checkOut: string}, demo: boolean}} config
 */
export function attendancePanel(config) {
    return {
        position: null,
        geo: null,
        loading: false,
        locating: false,
        error: '',
        success: '',
        requiresReason: false,
        notes: '',
        photo: null,
        photoPreview: null,
        photoInfo: '',
        map: null,
        userMarker: null,
        L: null,

        async init() {
            this.L = await loadLeaflet();
            const center = [config.company.lat, config.company.lng];

            this.map = createMap(this.L, this.$refs.map, center, 17);
            this.L.circle(center, { radius: config.company.radius, color: '#0d9488', weight: 2, fillOpacity: 0.12 }).addTo(this.map);
            companyMarker(this.L, center, config.company.name).addTo(this.map);
        },

        /**
         * Mengambil posisi asli dari Geolocation API perangkat.
         */
        locate() {
            if (!('geolocation' in navigator)) {
                this.error = 'Perangkat Anda tidak mendukung GPS.';
                return;
            }

            this.locating = true;
            this.error = '';

            navigator.geolocation.getCurrentPosition(
                (pos) => this.setPosition(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
                (err) => {
                    this.locating = false;
                    this.error =
                        err.code === err.PERMISSION_DENIED
                            ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser untuk melakukan presensi.'
                            : 'Gagal mendapatkan lokasi. Pastikan GPS aktif lalu coba lagi.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
            );
        },

        /**
         * Mode Simulasi GPS (hanya tersedia saat APP_DEMO=true) untuk live demo di laptop.
         *
         * @param {boolean} inside true = di dalam radius, false = ±350 m di luar radius
         */
        simulate(inside) {
            if (!config.demo) {
                return;
            }

            const offsetMeters = inside ? Math.random() * (config.company.radius * 0.5) : config.company.radius + 350;
            const angle = Math.random() * Math.PI * 2;
            const dLat = (offsetMeters * Math.cos(angle)) / METERS_PER_DEGREE;
            const dLng = (offsetMeters * Math.sin(angle)) / (METERS_PER_DEGREE * Math.cos((config.company.lat * Math.PI) / 180));

            this.setPosition(config.company.lat + dLat, config.company.lng + dLng, 5);
        },

        /**
         * Menampilkan posisi di peta lalu meminta server menghitung jarak.
         */
        async setPosition(lat, lng, accuracy) {
            this.locating = false;
            this.position = { lat: Number(lat.toFixed(7)), lng: Number(lng.toFixed(7)), accuracy: Math.round(accuracy ?? 0) };

            const latLng = [this.position.lat, this.position.lng];
            this.userMarker ??= this.L.circleMarker(latLng, { radius: 9, color: '#fff', weight: 3, fillColor: '#2563eb', fillOpacity: 1 }).addTo(this.map);
            this.userMarker.setLatLng(latLng);
            this.map.fitBounds([latLng, [config.company.lat, config.company.lng]], { padding: [48, 48], maxZoom: 18 });

            const { ok, data } = await postForm(config.urls.preview, this.locationData());

            if (ok) {
                this.geo = data;
                this.requiresReason = !data.within_radius;
            } else {
                this.error = data.message;
            }
        },

        async onPhotoSelected(event) {
            const original = event.target.files[0];
            if (!original) {
                return;
            }

            this.photo = await compressImage(original);
            this.photoPreview = URL.createObjectURL(this.photo);
            this.photoInfo = `${formatBytes(original.size)} → ${formatBytes(this.photo.size)}`;
        },

        async checkIn() {
            const data = this.locationData();

            if (this.requiresReason) {
                data.append('notes', this.notes);
                if (this.photo) {
                    data.append('photo', this.photo);
                }
            }

            await this.submit(config.urls.checkIn, data);
        },

        async checkOut() {
            await this.submit(config.urls.checkOut, this.locationData());
        },

        async submit(url, data) {
            this.loading = true;
            this.error = '';

            const { ok, data: result } = await postForm(url, data);
            this.loading = false;

            if (ok) {
                this.success = result.message;
                setTimeout(() => window.location.reload(), 1400);
                return;
            }

            this.error = result.message;
            if (result.requires_offsite_reason) {
                this.requiresReason = true;
            }
        },

        locationData() {
            const data = new FormData();
            data.append('latitude', this.position.lat);
            data.append('longitude', this.position.lng);

            return data;
        },
    };
}
