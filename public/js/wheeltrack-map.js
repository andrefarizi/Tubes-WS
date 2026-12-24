/**
 * Komponen peta WheelTrack.
 *
 * Google Maps adalah peta utama. Bila Google gagal dimuat atau menolak API key
 * (gm_authFailure), semua marker & rute otomatis digambar ulang di Leaflet
 * supaya halaman tetap bisa dipakai.
 */
(function () {
  const config = window.WT_CONFIG;
  const LEAFLET = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet';

  /* ---------- Pemuatan library ---------- */

  let googleFailed = null; // pesan kegagalan, null = belum gagal
  const maps = new Set();

  function failGoogle(reason) {
    if (googleFailed) return;
    googleFailed = reason;
    console.warn(`[WheelTrack] Google Maps tidak bisa dipakai: ${reason}. Memakai peta cadangan OpenStreetMap.`);
    maps.forEach(map => map.start());
  }

  // Dipanggil Google saat API key ditolak, biasanya setelah peta sempat dibuat.
  window.gm_authFailure = () => failGoogle('API key ditolak Google');

  let googlePromise;
  function loadGoogle() {
    return googlePromise ??= new Promise((resolve, reject) => {
      if (!config.googleKey) return reject(new Error('GOOGLE_MAPS_API_KEY kosong'));
      const timer = setTimeout(() => reject(new Error('waktu muat habis')), 12000);
      window.__wtGoogleReady = () => { clearTimeout(timer); resolve(); };
      const script = document.createElement('script');
      script.async = true;
      script.src = 'https://maps.googleapis.com/maps/api/js?' + new URLSearchParams({
        key: config.googleKey, callback: '__wtGoogleReady', loading: 'async', language: 'id', region: 'ID',
      });
      script.onerror = () => { clearTimeout(timer); reject(new Error('skrip Google gagal dimuat')); };
      document.head.appendChild(script);
    });
  }

  let leafletPromise;
  function loadLeaflet() {
    return leafletPromise ??= new Promise((resolve, reject) => {
      const css = document.createElement('link');
      css.rel = 'stylesheet';
      css.href = LEAFLET + '.css';
      document.head.appendChild(css);
      const script = document.createElement('script');
      script.src = LEAFLET + '.js';
      script.onload = resolve;
      script.onerror = () => reject(new Error('Leaflet gagal dimuat'));
      document.head.appendChild(script);
    });
  }

  /* ---------- Driver Google Maps ---------- */

  class GoogleDriver {
    constructor(el, onMarkerClick) {
      this.onMarkerClick = onMarkerClick;
      this.map = new google.maps.Map(el, {
        center: { lat: 3.5952, lng: 98.6722 }, zoom: 12, streetViewControl: true, mapTypeControl: true,
        styles: [{ featureType: 'poi', elementType: 'labels', stylers: [{ visibility: 'off' }] }],
      });
      this.info = new google.maps.InfoWindow();
      this.markers = new Map();
    }
    addMarker(m) {
      const marker = new google.maps.Marker({
        map: this.map, position: { lat: m.lat, lng: m.lng }, title: m.title,
        icon: {
          path: google.maps.SymbolPath.CIRCLE, scale: m.size / 2, fillColor: m.color, fillOpacity: 1,
          strokeColor: '#ffffff', strokeWeight: 3,
        },
      });
      marker.addListener('click', () => this.onMarkerClick(m));
      this.markers.set(m, marker);
    }
    removeMarker(m) {
      this.markers.get(m)?.setMap(null);
      this.markers.delete(m);
    }
    openPopup(m, html) {
      this.info.setContent(html);
      this.info.open({ map: this.map, anchor: this.markers.get(m) });
    }
    closePopup() { this.info.close(); }
    setView(p, zoom) { this.map.setCenter({ lat: p.lat, lng: p.lng }); this.map.setZoom(zoom); }
    fit(points) {
      const bounds = new google.maps.LatLngBounds();
      points.forEach(p => bounds.extend({ lat: p.lat, lng: p.lng }));
      this.map.fitBounds(bounds, 40);
    }
    drawRoute(path) {
      this.clearRoute();
      this.route = new google.maps.Polyline({
        map: this.map, path: path.map(([lat, lng]) => ({ lat, lng })),
        strokeColor: '#DC2626', strokeWeight: 6, strokeOpacity: 0.8,
      });
    }
    clearRoute() { this.route?.setMap(null); this.route = null; }
    destroy() { google.maps.event.clearInstanceListeners(this.map); }
  }

  /* ---------- Driver Leaflet (cadangan) ---------- */

  class LeafletDriver {
    constructor(el, onMarkerClick) {
      this.onMarkerClick = onMarkerClick;
      this.map = L.map(el).setView([3.5952, 98.6722], 12);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', maxZoom: 19,
      }).addTo(this.map);
      this.markers = new Map();
      this.resize = new ResizeObserver(() => this.map.invalidateSize());
      this.resize.observe(el);
    }
    addMarker(m) {
      const marker = L.marker([m.lat, m.lng], {
        title: m.title,
        icon: L.divIcon({
          className: '', iconSize: [m.size, m.size], iconAnchor: [m.size / 2, m.size / 2],
          html: `<div style="box-sizing:border-box;background:${m.color};width:${m.size}px;height:${m.size}px;border-radius:50%;border:3px solid white;box-shadow:0 2px 6px rgba(0,0,0,.35)"></div>`,
        }),
      }).addTo(this.map);
      marker.on('click', () => this.onMarkerClick(m));
      this.markers.set(m, marker);
    }
    removeMarker(m) {
      this.markers.get(m)?.remove();
      this.markers.delete(m);
    }
    openPopup(m, html) {
      this.map.openPopup(html, [m.lat, m.lng], { offset: [0, -m.size / 2 + 4], maxWidth: 300 });
    }
    closePopup() { this.map.closePopup(); }
    setView(p, zoom) { this.map.setView([p.lat, p.lng], zoom, { animate: false }); }
    fit(points) {
      this.map.fitBounds(points.map(p => [p.lat, p.lng]), { padding: [40, 40], maxZoom: 16, animate: false });
    }
    drawRoute(path) {
      this.clearRoute();
      this.route = L.polyline(path, { color: '#DC2626', weight: 6, opacity: 0.8 }).addTo(this.map);
    }
    clearRoute() { this.route?.remove(); this.route = null; }
    destroy() { this.resize.disconnect(); this.map.remove(); }
  }

  /* ---------- Antarmuka untuk halaman ---------- */

  class WheelTrackMap {
    constructor(container) {
      this.container = container;
      this.markers = new Set();
      this.path = null;
      this.view = null;    // fungsi yang mengulang posisi peta terakhir
      this.opened = null;  // marker yang popup-nya terbuka
      maps.add(this);
      this.start();
    }

    // Membuat peta; dipanggil ulang saat harus pindah dari Google ke Leaflet.
    async start() {
      const useGoogle = !googleFailed;
      try {
        await (useGoogle ? loadGoogle() : loadLeaflet());
      } catch (error) {
        if (useGoogle) return failGoogle(error.message);
        this.container.innerHTML = '<p style="padding:2rem;text-align:center;color:#6B7280">Peta tidak bisa dimuat. Periksa koneksi internet lalu muat ulang halaman.</p>';
        return;
      }
      // Key bisa ditolak ketika kita masih menunggu; start() versi Leaflet sudah berjalan.
      if (useGoogle === Boolean(googleFailed)) return;

      this.driver?.destroy();
      const el = document.createElement('div');
      el.style.cssText = 'width:100%;height:100%;border-radius:inherit;z-index:0';
      this.container.replaceChildren(el);

      const Driver = useGoogle ? GoogleDriver : LeafletDriver;
      this.driver = new Driver(el, m => this.openPopup(m));
      this.container.dataset.provider = useGoogle ? 'google' : 'osm';

      this.markers.forEach(m => this.driver.addMarker(m));
      if (this.path) this.driver.drawRoute(this.path);
      this.view?.();
      if (this.opened) this.openPopup(this.opened);
    }

    /** popup: string HTML atau fungsi yang mengembalikannya */
    addMarker({ lat, lng, title = '', color = '#DC2626', size = 26, popup = '' }) {
      const marker = { lat, lng, title, color, size, popup };
      this.markers.add(marker);
      this.driver?.addMarker(marker);
      return marker;
    }

    removeMarker(marker) {
      if (!marker || !this.markers.delete(marker)) return;
      if (this.opened === marker) this.closePopup();
      this.driver?.removeMarker(marker);
    }

    openPopup(marker) {
      const html = typeof marker.popup === 'function' ? marker.popup() : marker.popup;
      this.opened = marker;
      if (html) this.driver?.openPopup(marker, html);
    }

    closePopup() {
      this.opened = null;
      this.driver?.closePopup();
    }

    setView(point, zoom = 16) {
      this.view = () => this.driver?.setView(point, zoom);
      this.view();
    }

    fit(points) {
      if (points.length === 0) return;
      if (points.length === 1) return this.setView(points[0], 15);
      this.view = () => this.driver?.fit(points);
      this.view();
    }

    drawRoute(path) {
      this.path = path;
      this.driver?.drawRoute(path);
      this.fit(path.map(([lat, lng]) => ({ lat, lng })));
    }

    clearRoute() {
      this.path = null;
      this.driver?.clearRoute();
    }
  }

  /* ---------- Fungsi bersama ---------- */

  async function getJson(url, params = {}) {
    const query = new URLSearchParams(params).toString();
    const response = await fetch(query ? `${url}?${query}` : url, { headers: { Accept: 'application/json' } });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.error || data.message || `HTTP ${response.status}`);
    return data;
  }

  const escapeHtml = text => String(text ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);

  // Rating di ontologi memakai koma desimal ("4,7").
  const parseRating = text => parseFloat(String(text ?? '').replace(',', '.')) || 0;

  function distanceKm(a, b) {
    const rad = d => d * Math.PI / 180;
    const h = Math.sin(rad(b.lat - a.lat) / 2) ** 2 +
      Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(rad(b.lng - a.lng) / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(h));
  }

  function formatDuration(seconds) {
    const minutes = Math.max(1, Math.round(seconds / 60));
    const hours = Math.floor(minutes / 60);
    if (!hours) return `${minutes} menit`;
    return minutes % 60 ? `${hours} jam ${minutes % 60} menit` : `${hours} jam`;
  }

  /** Status buka/tutup menurut waktu WIB. detail: kalimat keterangan. */
  function openStatus(jam) {
    const text = jam || '';
    if (/24\s*jam/i.test(text)) return { status: 'open', text: 'Buka 24 Jam', detail: 'Buka setiap saat' };

    const match = text.match(/(\d{1,2})[.:](\d{2})\s*-\s*(\d{1,2})[.:](\d{2})/);
    if (!match) return { status: 'unknown', text: 'Jam tidak diketahui', detail: 'Informasi jam operasional tidak tersedia' };

    const [, openH, openM, closeH, closeM] = match.map(Number);
    const wib = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
    const now = wib.getHours() * 60 + wib.getMinutes();
    const open = openH * 60 + openM;
    const close = closeH * 60 + closeM;

    if (now < open) return { status: 'closed', text: 'Tutup', detail: `Buka dalam ${formatDuration((open - now) * 60)}` };
    if (now >= close) return { status: 'closed', text: 'Tutup', detail: `Buka besok jam ${match[1].padStart(2, '0')}.${match[2]}` };

    const detail = `Tutup dalam ${formatDuration((close - now) * 60)}`;
    return close - now <= 60
      ? { status: 'closing-soon', text: 'Segera Tutup', detail }
      : { status: 'open', text: 'Buka', detail };
  }

  const askPosition = options => new Promise((resolve, reject) => {
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => resolve({ lat: coords.latitude, lng: coords.longitude }), reject, options);
  });

  /** Lokasi pengguna; pesan error siap ditampilkan. */
  async function getUserLocation() {
    if (!window.isSecureContext) {
      throw new Error('Browser hanya mengizinkan akses lokasi lewat HTTPS. Aktifkan SSL di Laragon (Menu > Apache > SSL > Enabled).');
    }
    if (!navigator.geolocation) throw new Error('Browser Anda tidak mendukung akses lokasi.');

    try {
      return await askPosition({ enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }).catch(error => {
        if (error.code === 1) throw error;
        // Laptop tanpa GPS sering gagal di mode akurat; lokasi perkiraan sudah cukup.
        return askPosition({ enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 });
      });
    } catch (error) {
      throw new Error({
        1: 'Akses lokasi ditolak. Izinkan akses lokasi untuk situs ini di browser Anda.',
        2: 'Lokasi tidak tersedia. Pastikan layanan lokasi Windows/GPS aktif.',
        3: 'Waktu mencari lokasi habis.',
      }[error.code] || 'Gagal mendapatkan lokasi Anda.');
    }
  }

  const getRoute = (from, to) => getJson(config.routeUrl, {
    from_lat: from.lat, from_lng: from.lng, to_lat: to.lat, to_lng: to.lng,
  });

  const geocode = params => getJson(config.geocodeUrl, params);

  const googleMapsLink = ({ lat, lng }) => `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;

  window.WheelTrack = {
    createMap: el => new WheelTrackMap(el),
    getJson, escapeHtml, parseRating, distanceKm, formatDuration, openStatus, getUserLocation, getRoute, geocode, googleMapsLink,
    USU: { lat: 3.5672804, lng: 98.6538982 },
  };
})();
