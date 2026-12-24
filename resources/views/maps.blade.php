<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Peta Showroom - WheelTrack</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
    
    body {
      font-family: 'Poppins', sans-serif;
    }

    #map {
      height: calc(100vh - 180px);
      width: 100%;
      border-radius: 1rem;
    }

    .status-badge {
      padding: 4px 12px;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .status-open {
      background: #DEF7EC;
      color: #03543F;
    }

    .status-closing-soon {
      background: #FEF3C7;
      color: #92400E;
    }

    .status-closed {
      background: #FDE8E8;
      color: #991B1B;
    }

    .status-unknown {
      background: #F3F4F6;
      color: #6B7280;
    }

    .showroom-card {
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .showroom-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(220, 38, 38, 0.2);
    }

    .filter-chip {
      transition: all 0.2s ease;
    }

    .filter-chip.active {
      background: linear-gradient(to right, #DC2626, #991B1B);
      color: white;
    }

    /* Custom scrollbar */
    .custom-scrollbar::-webkit-scrollbar {
      width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #DC2626;
      border-radius: 10px;
    }

    @keyframes slideDown {
      from {
        transform: translate(-50%, -100px);
        opacity: 0;
      }
      to {
        transform: translate(-50%, 0);
        opacity: 1;
      }
    }
  </style>
</head>

<body class="bg-gradient-to-br from-red-50 via-white to-red-50">

  <!-- Navbar -->
  <nav class="bg-gradient-to-r from-red-600 to-red-700 shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center h-16">
        <div class="flex items-center gap-3">
          <img src="/images/logo 1.png" alt="WheelTrack" class="h-12 w-auto object-contain">
          <div class="text-white">
            <h1 class="font-bold text-lg">Peta Showroom</h1>
            <p class="text-xs text-red-100">Temukan showroom terdekat</p>
          </div>
        </div>
        <a href="{{ url('/') }}" class="flex items-center gap-2 px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg transition-all">
          <i class="fas fa-arrow-left"></i>
          <span class="font-semibold">Kembali</span>
        </a>
      </div>
    </div>
  </nav>

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 py-6">
    
    <!-- Filter Section -->
    <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        
        <!-- Search -->
        <div class="md:col-span-2">
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-search text-red-600 mr-1"></i>
            Cari Showroom
          </label>
          <input type="text" id="searchInput" placeholder="Ketik nama showroom atau merek..." 
            class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all">
        </div>

        <!-- Location Filter -->
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-map-marker-alt text-red-600 mr-1"></i>
            Lokasi
          </label>
          <select id="locationFilter" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all">
            <option value="">Semua Lokasi</option>
          </select>
        </div>

        <!-- Status Filter -->
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-clock text-red-600 mr-1"></i>
            Status
          </label>
          <select id="statusFilter" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all">
            <option value="">Semua Status</option>
            <option value="open">Buka Sekarang</option>
            <option value="closing-soon">Segera Tutup</option>
            <option value="closed">Tutup</option>
          </select>
        </div>

      </div>

      <!-- Sort & View Options -->
      <div class="flex flex-wrap items-center justify-between mt-4 pt-4 border-t border-gray-200">
        <div class="flex items-center gap-2">
          <span class="text-sm font-semibold text-gray-700">Urutkan:</span>
          <button id="sortNearest" class="filter-chip px-4 py-2 bg-gray-100 rounded-lg text-sm font-medium hover:bg-gray-200">
            <i class="fas fa-location-arrow mr-1"></i>
            Terdekat
          </button>
          <button id="sortName" class="filter-chip px-4 py-2 bg-gray-100 rounded-lg text-sm font-medium hover:bg-gray-200">
            <i class="fas fa-sort-alpha-down mr-1"></i>
            Nama
          </button>
          <button id="sortRating" class="filter-chip px-4 py-2 bg-gray-100 rounded-lg text-sm font-medium hover:bg-gray-200">
            <i class="fas fa-star mr-1"></i>
            Rating
          </button>
        </div>
        
        <button id="findNearestBtn" class="px-6 py-2 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-xl font-semibold hover:from-green-700 hover:to-green-800 transition-all shadow-lg">
          <i class="fas fa-location-crosshairs mr-2"></i>
          Cari Terdekat dari Saya
        </button>
      </div>
    </div>

    <!-- Map & List Container -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      
      <!-- Map -->
      <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl shadow-lg p-4">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-900">
              <i class="fas fa-map text-red-600 mr-2"></i>
              Peta Interaktif
            </h2>
            <span id="mapCounter" class="px-4 py-2 bg-red-50 text-red-600 rounded-lg font-semibold text-sm">
              0 Showroom
            </span>
          </div>
          <div id="map" class="shadow-inner"></div>
        </div>
      </div>

      <!-- Showroom List -->
      <div class="lg:col-span-1">
        <div class="bg-white rounded-2xl shadow-lg p-4">
          <h2 class="text-xl font-bold text-gray-900 mb-4">
            <i class="fas fa-list text-red-600 mr-2"></i>
            Daftar Showroom
          </h2>
          
          <!-- Loading State -->
          <div id="listLoading" class="text-center py-8">
            <i class="fas fa-spinner fa-spin text-4xl text-red-600 mb-3"></i>
            <p class="text-gray-600">Memuat showroom...</p>
          </div>

          <!-- Empty State -->
          <div id="listEmpty" style="display: none;" class="text-center py-8">
            <i class="fas fa-search text-4xl text-gray-300 mb-3"></i>
            <p id="listEmptyText" class="text-gray-500">Tidak ada showroom ditemukan</p>
          </div>

          <!-- List Container -->
          <div id="showroomList" style="display: none;" class="space-y-3 max-h-[calc(100vh-300px)] overflow-y-auto custom-scrollbar pr-2">
            <!-- Showroom cards akan di-generate di sini -->
          </div>
        </div>
      </div>

    </div>
  </div>

  @include('partials.map-scripts')
  <script>
    const { escapeHtml, parseRating, distanceKm, openStatus } = WheelTrack;

    const DATA_URL = @json(url('/maps/data'));
    const LOC_URL = @json(url('/showroom/locations'));
    const ROUTE_PAGE = @json(url('/maps/showroom'));

    const MARKER_COLORS = { 'open': '#059669', 'closing-soon': '#D97706', 'closed': '#DC2626', 'unknown': '#6B7280' };

    let map;
    let allShowrooms = [];
    let filteredShowrooms = [];
    let userLocation = null;
    let userMarker = null;
    let currentSort = null;
    let showroomsReady;   // promise: data & marker sudah tampil
    let locating = null;  // promise pencarian lokasi yang sedang berjalan

    const el = id => document.getElementById(id);

    document.addEventListener('DOMContentLoaded', () => {
      map = WheelTrack.createMap(el('map'));
      loadLocations();
      showroomsReady = loadShowrooms();
      locateUser().catch(error => console.warn('Lokasi pengguna:', error.message));
    });

    // Satu pencarian saja walau tombol diklik saat halaman masih mencari lokasi
    function locateUser() {
      return locating ??= WheelTrack.getUserLocation()
        .then(location => setUserLocation(location))
        .finally(() => { locating = null; });
    }

    function setUserLocation(location) {
      userLocation = location;
      map.removeMarker(userMarker);
      userMarker = map.addMarker({ ...userLocation, title: 'Lokasi Anda', color: '#2563EB', popup: 'Lokasi Anda' });
      updateDistances();
      updateShowroomList();
    }

    function updateDistances() {
      if (!userLocation) return;
      allShowrooms.forEach(s => { s.distance = s.coordinates ? distanceKm(userLocation, s.coordinates) : null; });
    }

    async function loadShowrooms() {
      el('mapCounter').textContent = 'Memuat...';
      try {
        const data = await WheelTrack.getJson(DATA_URL);
        allShowrooms = data.map(s => ({
          nama: s.nama?.value || '',
          merek: (s.merek?.value || '').trim(),
          lokasi: s.lokasi?.value || '',
          rating: s.rating?.value || '-',
          status: openStatus(s.jamOperasional?.value),
          coordinates: s.coordinates,
          distance: null,
        }));
        updateDistances();
        applyFilters();
      } catch (error) {
        console.error('Gagal memuat showroom:', error);
        el('mapCounter').textContent = 'Gagal memuat';
        el('listEmptyText').textContent = error.message;
        showListState('listEmpty');
      }
    }

    async function loadLocations() {
      try {
        const locations = await WheelTrack.getJson(LOC_URL);
        locations.forEach(loc => el('locationFilter').add(new Option(loc, loc)));
      } catch (error) {
        console.error('Gagal memuat lokasi:', error);
      }
    }

    function showListState(visible) {
      ['listLoading', 'listEmpty', 'showroomList'].forEach(id => {
        el(id).style.display = id === visible ? 'block' : 'none';
      });
    }

    function popupHtml(s) {
      return `
        <div style="padding: 6px; max-width: 280px; font-family: 'Poppins', sans-serif;">
          <h3 style="font-weight: 700; color: #DC2626; margin-bottom: 8px; font-size: 16px;">${escapeHtml(s.nama)}</h3>
          <p style="color: #6B7280; margin: 0 0 6px; font-size: 13px;">
            <i class="fas fa-tag" style="color: #DC2626; margin-right: 6px;"></i>${escapeHtml(s.merek)}
          </p>
          <p style="color: #6B7280; margin: 0 0 6px; font-size: 13px;">
            <i class="fas fa-star" style="color: #FBBF24; margin-right: 6px;"></i>${escapeHtml(s.rating)} / 5,0
          </p>
          <span class="status-badge status-${s.status.status}">${s.status.text}</span>
          ${s.distance != null ? `<p style="color: #059669; font-weight: 600; margin: 8px 0 0; font-size: 13px;">
            <i class="fas fa-location-arrow" style="margin-right: 6px;"></i>${s.distance.toFixed(2)} km dari Anda
          </p>` : ''}
          <div>
            <a href="${ROUTE_PAGE}?nama=${encodeURIComponent(s.nama)}"
               style="display: inline-block; margin-top: 10px; padding: 8px 16px; background: linear-gradient(to right, #DC2626, #991B1B); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 13px;">
              <i class="fas fa-route" style="margin-right: 6px;"></i>Lihat Rute
            </a>
          </div>
        </div>`;
    }

    function focusShowroom(s, zoom = 16) {
      if (!s.marker) return;
      map.setView(s.coordinates, zoom);
      map.openPopup(s.marker);
    }

    function updateShowroomList() {
      if (allShowrooms.length === 0) return;
      sortFiltered();

      const list = el('showroomList');
      list.replaceChildren(...filteredShowrooms.map(s => {
        const card = document.createElement('div');
        card.className = 'showroom-card bg-white border-2 border-gray-200 rounded-xl p-4 hover:border-red-400';
        card.onclick = () => focusShowroom(s);
        card.innerHTML = `
          <div class="flex items-start gap-3">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-store text-red-600 text-xl"></i>
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <h3 class="font-bold text-gray-900 text-sm mb-1 truncate" title="${escapeHtml(s.nama)}">${escapeHtml(s.nama)}</h3>
              <p class="text-xs text-gray-600 mb-2">${escapeHtml(s.merek)} • ${escapeHtml(s.lokasi)}</p>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-1">
                  <i class="fas fa-star text-yellow-500 text-xs"></i>
                  <span class="text-xs font-semibold text-gray-700">${escapeHtml(s.rating)}</span>
                </div>
                <span class="status-badge status-${s.status.status}">${s.status.text}</span>
              </div>
              ${s.distance != null ? `<p class="text-xs text-green-600 font-semibold mt-2">
                <i class="fas fa-location-arrow mr-1"></i>${s.distance.toFixed(2)} km
              </p>` : ''}
              ${s.coordinates ? '' : '<p class="text-xs text-gray-400 mt-2">Titik peta belum tersedia</p>'}
            </div>
          </div>`;
        return card;
      }));

      if (filteredShowrooms.length === 0) el('listEmptyText').textContent = 'Tidak ada showroom ditemukan';
      showListState(filteredShowrooms.length ? 'showroomList' : 'listEmpty');
    }

    function updateMapMarkers() {
      map.closePopup();
      const visible = new Set(filteredShowrooms);
      allShowrooms.forEach(s => {
        if (visible.has(s) && s.coordinates && !s.marker) {
          s.marker = map.addMarker({
            ...s.coordinates, title: s.nama, color: MARKER_COLORS[s.status.status], popup: () => popupHtml(s),
          });
        } else if (!visible.has(s) && s.marker) {
          map.removeMarker(s.marker);
          s.marker = null;
        }
      });
      map.fit(filteredShowrooms.filter(s => s.coordinates).map(s => s.coordinates));
    }

    function applyFilters() {
      const term = el('searchInput').value.trim().toLowerCase();
      const location = el('locationFilter').value;
      const status = el('statusFilter').value;

      filteredShowrooms = allShowrooms.filter(s =>
        (!term || s.nama.toLowerCase().includes(term) || s.merek.toLowerCase().includes(term)) &&
        (!location || s.lokasi === location) &&
        (!status || s.status.status === status));

      updateShowroomList();
      updateMapMarkers();
      el('mapCounter').textContent = `${filteredShowrooms.length} Showroom`;
    }

    const COMPARE = {
      nearest: (a, b) => (a.distance ?? Infinity) - (b.distance ?? Infinity) || 0,
      name: (a, b) => a.nama.localeCompare(b.nama, 'id'),
      rating: (a, b) => parseRating(b.rating) - parseRating(a.rating),
    };

    function sortFiltered() {
      if (currentSort) filteredShowrooms.sort(COMPARE[currentSort]);
    }

    function setSort(type) {
      currentSort = type;
      const buttons = { nearest: 'sortNearest', name: 'sortName', rating: 'sortRating' };
      Object.entries(buttons).forEach(([key, id]) => el(id).classList.toggle('active', key === type));
      updateShowroomList();
      el('showroomList').scrollTop = 0;
    }

    async function requireUserLocation() {
      if (userLocation) return true;
      try {
        await locateUser();
        return true;
      } catch (error) {
        // GPS tidak bisa dipakai: beri pilihan mengetik alamat
        const address = prompt(`${error.message}\n\nAtau ketik alamat Anda sekarang:`)?.trim();
        if (!address) return false;
        try {
          setUserLocation(await WheelTrack.geocode({ alamat: address }));
          return true;
        } catch {
          alert('Alamat tidak ditemukan di Sumatera Utara. Coba alamat yang lebih spesifik.');
          return false;
        }
      }
    }

    // Tombol menampilkan proses sampai lokasi dan data showroom siap
    async function whenLocated(button, action) {
      const label = button.innerHTML;
      button.disabled = true;
      button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Mencari lokasi...';
      try {
        if (await requireUserLocation()) {
          await showroomsReady;
          action();
        }
      } finally {
        button.disabled = false;
        button.innerHTML = label;
      }
    }

    // Event Listeners
    el('searchInput').addEventListener('input', applyFilters);
    el('locationFilter').addEventListener('change', applyFilters);
    el('statusFilter').addEventListener('change', applyFilters);

    el('sortName').addEventListener('click', () => setSort('name'));
    el('sortRating').addEventListener('click', () => setSort('rating'));
    el('sortNearest').addEventListener('click', e => whenLocated(e.currentTarget, () => setSort('nearest')));

    el('findNearestBtn').addEventListener('click', e => whenLocated(e.currentTarget, showNearest));

    function showNearest() {
      setSort('nearest');

      const nearest = filteredShowrooms.find(s => s.marker);
      if (!nearest) return;
      focusShowroom(nearest, 14);

      const card = el('showroomList').children[0];
      card.classList.add('ring-4', 'ring-green-500');
      setTimeout(() => card.classList.remove('ring-4', 'ring-green-500'), 3000);

      showNotification('Showroom diurutkan', `Terdekat: ${nearest.distance.toFixed(2)} km • Total: ${filteredShowrooms.length} showroom`);
    }

    function showNotification(title, text) {
      const box = document.createElement('div');
      box.innerHTML = `
        <div style="position: fixed; top: 100px; left: 50%; transform: translateX(-50%); z-index: 9999; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 16px 24px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); animation: slideDown 0.3s ease-out;">
          <div style="font-weight: 700; font-size: 16px;">${title}</div>
          <div style="font-size: 13px; opacity: 0.9;">${text}</div>
        </div>`;
      document.body.appendChild(box);
      setTimeout(() => box.remove(), 3500);
    }
  </script>

</body>
</html>
