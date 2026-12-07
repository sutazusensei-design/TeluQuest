import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import L from './leaflet-global';
import { HeatLayer } from 'leaflet.heat';
import Sortable from 'sortablejs';
import { lineChart, barChart, doughnutChart } from './charts';


// Penampil 3D (three.js, ~1 MB) hanya dimuat di halaman yang membutuhkannya
if (document.querySelector('[data-model-viewer]')) {
    import('@google/model-viewer');
}

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
const CAMPUS = [-6.9733, 107.6308];

function baseMap(el, center = CAMPUS, zoom = 16) {
    const map = L.map(el, { zoomControl: true, attributionControl: true, scrollWheelZoom: true }).setView(center, zoom);
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);
    // Peta di dalam tab/kartu yang baru muncul perlu dihitung ulang ukurannya
    setTimeout(() => map.invalidateSize(), 150);
    return map;
}

function pinIcon(color = '#5cb81e', label = '') {
    return L.divIcon({
        className: '',
        iconSize: [34, 42],
        iconAnchor: [17, 40],
        html: `<div style="position:relative;width:34px;height:42px">
            <svg viewBox="0 0 34 42" width="34" height="42"><path d="M17 41s14-13.2 14-24A14 14 0 0 0 3 17c0 10.8 14 24 14 24Z" fill="${color}" stroke="#121411" stroke-width="1.5"/></svg>
            <span style="position:absolute;inset:0 0 10px 0;display:grid;place-items:center;font:600 11px 'Outfit Variable',sans-serif;color:#121411">${label}</span>
        </div>`,
    });
}

document.addEventListener('alpine:init', () => {
    // Dialog konfirmasi global: <button type="button" @click="$store.confirm.ask({...}, $el.closest('form'))">
    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Ya, lanjutkan',
        tone: 'danger',
        form: null,
        ask(opts, form) {
            Object.assign(this, { confirmLabel: 'Ya, lanjutkan', tone: 'danger' }, opts, { open: true, form });
        },
        accept() {
            this.open = false;
            this.form?.submit();
        },
    });

    // Pemilih lokasi monster: klik / seret pin, lingkaran = radius deteksi
    Alpine.data('mapPicker', (cfg) => ({
        lat: cfg.lat ?? CAMPUS[0],
        lng: cfg.lng ?? CAMPUS[1],
        radius: cfg.radius ?? 15,
        map: null,
        marker: null,
        circle: null,
        init() {
            this.map = baseMap(this.$refs.map, [this.lat, this.lng], 17);
            (cfg.others || []).forEach((o) => {
                L.circleMarker([o.lat, o.lng], { radius: 6, color: '#121411', weight: 1, fillColor: o.color || '#868b80', fillOpacity: 0.85 })
                    .bindTooltip(o.name, { direction: 'top' })
                    .addTo(this.map);
            });
            this.circle = L.circle([this.lat, this.lng], { radius: this.radius, color: '#3d8d12', weight: 1.5, fillColor: '#b8f03c', fillOpacity: 0.25 }).addTo(this.map);
            this.marker = L.marker([this.lat, this.lng], { draggable: true, icon: pinIcon(cfg.color ?? '#5cb81e') }).addTo(this.map);
            this.marker.on('drag', (e) => this.setPoint(e.latlng, false));
            this.map.on('click', (e) => this.setPoint(e.latlng, true));
            this.$watch('radius', (r) => this.circle.setRadius(Number(r) || 1));
            // `color` milik form induk (warna kartu): pin ikut berubah warna
            if (cfg.watchColor) this.$watch('color', (c) => this.marker.setIcon(pinIcon(c)));
        },
        setPoint(latlng, moveMarker) {
            this.lat = Number(latlng.lat.toFixed(7));
            this.lng = Number(latlng.lng.toFixed(7));
            if (moveMarker) this.marker.setLatLng(latlng);
            this.circle.setLatLng(latlng);
        },
        syncFromInputs() {
            const ll = L.latLng(Number(this.lat), Number(this.lng));
            this.marker.setLatLng(ll);
            this.circle.setLatLng(ll);
            this.map.panTo(ll);
        },
    }));

    // Peta sebaran monster (read-only)
    Alpine.data('monsterMap', (points) => ({
        init() {
            const map = baseMap(this.$refs.map);
            const bounds = [];
            points.forEach((p) => {
                L.circle([p.lat, p.lng], { radius: p.radius, color: p.color, weight: 1, fillOpacity: 0.12 }).addTo(map);
                L.marker([p.lat, p.lng], { icon: pinIcon(p.color, p.dex) }).bindTooltip(`<b>${p.name}</b><br>${p.location}`, { direction: 'top', offset: [0, -36] }).addTo(map);
                bounds.push([p.lat, p.lng]);
            });
            if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 17 });
        },
    }));

    // Heatmap tangkapan
    Alpine.data('heatmap', (cfg) => ({
        monster: '',
        days: '30',
        includeMock: false,
        total: 0,
        loading: false,
        map: null,
        layer: null,
        pins: null,
        init() {
            this.map = baseMap(this.$refs.map);
            this.pins = L.layerGroup().addTo(this.map);
            cfg.monsters.forEach((m) => {
                L.marker([m.lat, m.lng], { icon: pinIcon(m.color, m.dex) }).bindTooltip(`<b>${m.name}</b> · ${m.count} tangkapan`, { direction: 'top', offset: [0, -36] }).addTo(this.pins);
            });
            if (cfg.monsters.length) this.map.fitBounds(cfg.monsters.map((m) => [m.lat, m.lng]), { padding: [60, 60], maxZoom: 17 });
            this.load();
        },
        async load() {
            this.loading = true;
            const params = new URLSearchParams({ monster: this.monster, days: this.days, mock: this.includeMock ? 1 : 0 });
            const res = await fetch(`${cfg.url}?${params}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            this.total = data.total;
            if (this.layer) this.map.removeLayer(this.layer);
            this.layer = new HeatLayer(data.points, {
                radius: 26,
                blur: 22,
                maxZoom: 18,
                minOpacity: 0.35,
                gradient: { 0.2: '#0f5d6c', 0.45: '#3e9c2c', 0.7: '#b8f03c', 1.0: '#f4ff7a' },
            }).addTo(this.map);
            this.loading = false;
        },
    }));

    // Urutkan dengan seret (nomor Dex, dekorasi)
    Alpine.data('sortableList', (url) => ({
        saving: false,
        saved: false,
        init() {
            Sortable.create(this.$refs.list, {
                handle: '[data-handle]',
                animation: 160,
                ghostClass: 'opacity-40',
                onEnd: () => this.save(),
            });
        },
        async save() {
            this.saving = true;
            const ids = [...this.$refs.list.querySelectorAll('[data-id]')].map((el) => Number(el.dataset.id));
            await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                body: JSON.stringify({ ids }),
            });
            this.$refs.list.querySelectorAll('[data-dex]').forEach((el, i) => (el.textContent = '#' + String(i + 1).padStart(3, '0')));
            this.saving = false;
            this.saved = true;
            setTimeout(() => (this.saved = false), 1800);
        },
    }));

    // Pratinjau gambar sebelum diunggah
    Alpine.data('imagePicker', (initial = null) => ({
        preview: initial,
        name: '',
        dragging: false,
        pick(e) {
            const file = e.target.files[0];
            if (!file) return;
            this.show(file);
        },
        // Seret & lepas: masukkan file ke <input type=file> agar ikut terkirim bersama form
        drop(e) {
            this.dragging = false;
            const file = e.dataTransfer?.files?.[0];
            const input = this.$el.querySelector('input[type=file]');
            if (!file || !input) return;
            const allowed = (input.accept || 'image/*').split(',').map((t) => t.trim());
            const ok = allowed.some((t) => t === file.type || (t.endsWith('/*') && file.type.startsWith(t.slice(0, -1))));
            if (!ok) {
                alert('Format tidak didukung. Gunakan PNG, JPG, atau WebP.');
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            this.show(file);
        },
        show(file) {
            if (this.preview && this.preview.startsWith('blob:')) URL.revokeObjectURL(this.preview);
            this.name = file.name;
            this.preview = URL.createObjectURL(file);
        },
    }));

    // Unggah model 3D (FBX/ZIP): seret & lepas + peringatan bila dibuka dari HP/tablet
    Alpine.data('modelUpload', () => ({
        file: '',
        dragging: false,
        confirmed: false,
        mobile: (() => {
            const ua = navigator.userAgent || '';
            if (navigator.userAgentData?.mobile) return true;
            if (/Android|iPhone|iPad|iPod|Mobile|Tablet/i.test(ua)) return true;
            // iPadOS Safari mengaku "Macintosh"
            if (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1) return true;
            return matchMedia('(pointer: coarse)').matches && !matchMedia('(any-pointer: fine)').matches;
        })(),
        guard(e) {
            if (!this.mobile || this.confirmed) return;
            const ok = confirm([
                'Unggah model 3D sebaiknya dilakukan dari laptop/PC.',
                'File FBX/ZIP besar dan harus berisi folder tekstur lengkap; dari HP unggahan sering gagal atau model tampil tanpa warna.',
                'Tetap lanjut dari perangkat ini?',
            ].join('\n\n'));
            if (!ok) {
                e.preventDefault();
                return;
            }
            this.confirmed = true;
        },
        drop(e) {
            this.dragging = false;
            const f = e.dataTransfer?.files?.[0];
            if (!f) return;
            if (!/\.(fbx|zip)$/i.test(f.name)) {
                alert('Model harus berformat .fbx atau .zip.');
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(f);
            this.$refs.input.files = dt.files;
            this.file = f.name;
        },
    }));

    // Status konversi model: cek berkala sampai selesai
    Alpine.data('modelStatus', (cfg) => ({
        status: cfg.status,
        error: cfg.error,
        glb: cfg.glb,
        portrait: cfg.portrait,
        meta: cfg.meta,
        timer: null,
        init() {
            if (['queued', 'processing'].includes(this.status)) this.poll();
        },
        poll() {
            this.timer = setInterval(async () => {
                const res = await fetch(cfg.url, { headers: { Accept: 'application/json' } });
                const d = await res.json();
                Object.assign(this, d);
                if (!['queued', 'processing'].includes(d.status)) clearInterval(this.timer);
            }, 2500);
        },
    }));

    Alpine.data('chart', (type, config) => ({
        init() {
            const make = { line: lineChart, bar: barChart, doughnut: doughnutChart }[type];
            make(this.$refs.canvas, config);
        },
    }));
});

window.Alpine = Alpine;
Alpine.plugin(collapse);
Alpine.start();
