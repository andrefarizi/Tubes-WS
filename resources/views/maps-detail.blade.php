<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rute ke Showroom - WheelTrack</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
    
    body {
      font-family: 'Poppins', sans-serif;
    }

    #map {
      height: 500px;
      width: 100%;
      border-radius: 1rem;
    }

    .status-badge {
      padding: 6px 14px;
      border-radius: 9999px;
      font-size: 0.875rem;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .pulse {
      animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }

    @keyframes pulse {
      0%, 100% {
        opacity: 1;
      }
      50% {
        opacity: .5;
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
            <h1 class="font-bold text-lg">Navigasi Showroom</h1>
            <p class="text-xs text-red-100">Petunjuk arah ke tujuan</p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <a href="{{ url('/maps') }}" class="flex items-center gap-2 px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg transition-all">
            <i class="fas fa-map"></i>
            <span class="font-semibold hidden sm:inline">Peta</span>
          </a>
          <a href="{{ url('/') }}" class="flex items-center gap-2 px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg transition-all">
            <i class="fas fa-home"></i>
            <span class="font-semibold hidden sm:inline">Beranda</span>
          </a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Loading State -->
    <div id="loading" class="text-center py-20">
      <i class="fas fa-spinner fa-spin text-6xl text-red-600 mb-4"></i>
      <p class="text-gray-600 text-xl">Memuat informasi showroom...</p>
    </div>

    <!-- Error State -->
    <div id="error" style="display: none;" class="max-w-2xl mx-auto text-center py-12">
      <h2 class="text-2xl font-bold text-red-600 mb-4">Showroom Tidak Dapat Dimuat</h2>
      <p id="errorText" class="text-gray-600 mb-6">Data showroom tidak dapat dimuat</p>
      <a href="{{ url('/maps') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-red-600 text-white rounded-xl hover:bg-red-700 transition-all font-semibold">
        <i class="fas fa-arrow-left"></i>
        <span>Kembali ke Peta</span>
      </a>
    </div>

    <!-- Content -->
    <div id="content" style="display: none;">
      
      <!-- Showroom Info Card -->
      <div class="bg-white rounded-3xl shadow-2xl overflow-hidden mb-6">
        <div class="bg-gradient-to-r from-red-600 to-red-700 px-8 py-6">
          <h1 id="showroomName" class="text-3xl font-extrabold text-white mb-2">-</h1>
          <div class="flex flex-wrap items-center gap-4 text-white">
            <span id="showroomMerek" class="flex items-center gap-2">
              <i class="fas fa-tag"></i>
              <span>-</span>
            </span>
            <span id="showroomLokasi" class="flex items-center gap-2">
              <i class="fas fa-map-marker-alt"></i>
              <span>-</span>
            </span>
            <span id="showroomRating" class="flex items-center gap-2">
              <i class="fas fa-star text-yellow-300"></i>
              <span>-</span>
            </span>
            <span id="showroomStatus" class="status-badge" style="background: white; color: #DC2626;">
              <i class="fas fa-clock"></i>
              <span>Memuat...</span>
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-8">
          
          <!-- Informasi Detail -->
          <div class="space-y-4">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
              <i class="fas fa-info-circle text-red-600 mr-2"></i>
              Informasi Detail
            </h2>

            <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl">
              <i class="fas fa-location-dot text-red-600 text-xl mt-1"></i>
              <div>
                <p class="text-sm text-gray-600 font-semibold mb-1">Alamat</p>
                <p id="showroomAlamat" class="text-gray-900 font-medium">-</p>
              </div>
            </div>

            <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl">
              <i class="fas fa-clock text-red-600 text-xl mt-1"></i>
              <div class="flex-1">
                <p class="text-sm text-gray-600 font-semibold mb-1">Jam Operasional</p>
                <p id="showroomJam" class="text-gray-900 font-medium mb-2">-</p>
                <div id="openCloseTime" class="text-xs text-gray-500"></div>
              </div>
            </div>

            <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl">
              <i class="fas fa-phone text-red-600 text-xl mt-1"></i>
              <div>
                <p class="text-sm text-gray-600 font-semibold mb-1">Kontak</p>
                <a id="showroomTelepon" href="tel:" class="text-red-600 hover:text-red-700 font-semibold">-</a>
              </div>
            </div>

            <a id="detailLink" href="#" class="block w-full px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-bold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all text-center">
              <i class="fas fa-info-circle mr-2"></i>
              Lihat Detail Lengkap
            </a>
          </div>

          <!-- Quick Actions -->
          <div class="space-y-4">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
              <i class="fas fa-directions text-red-600 mr-2"></i>
              Pilih Titik Awal
            </h2>

            <button id="routeFromCurrent" class="w-full px-6 py-4 bg-gradient-to-r from-green-600 to-green-700 text-white font-bold rounded-xl hover:from-green-700 hover:to-green-800 transition-all shadow-lg flex items-center justify-center gap-3">
              <i class="fas fa-location-crosshairs text-2xl"></i>
              <div class="text-left">
                <div>Lokasi Saya Sekarang</div>
                <div class="text-xs font-normal text-green-100">Gunakan GPS</div>
              </div>
            </button>

            <button id="routeFromUSU" class="w-full px-6 py-4 bg-gradient-to-r from-red-600 to-red-700 text-white font-bold rounded-xl hover:from-red-700 hover:to-red-800 transition-all shadow-lg flex items-center justify-center gap-3">
              <i class="fas fa-university text-2xl"></i>
              <div class="text-left">
                <div>Universitas Sumatera Utara</div>
                <div class="text-xs font-normal text-red-100">Kampus USU Medan</div>
              </div>
            </button>

            <div class="relative">
              <input type="text" id="customOrigin" placeholder="Atau ketik alamat awal..."
                class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all">
              <button id="routeFromCustom" class="absolute right-2 top-1/2 -translate-y-1/2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all">
                <i class="fas fa-search"></i>
              </button>
            </div>

            <button id="openGoogleMaps" class="w-full px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all flex items-center justify-center gap-2">
              <i class="fas fa-map-marked-alt text-xl"></i>
              <span>Buka di Google Maps</span>
            </button>
          </div>

        </div>
      </div>

      <!-- Map & Route Info -->
      <div class="bg-white rounded-3xl shadow-2xl overflow-hidden p-8">
        
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-extrabold text-gray-900">
            <i class="fas fa-map-marked-alt text-red-600 mr-2"></i>
            Peta & Rute
          </h2>
          <button id="resetRoute" style="display: none;" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold rounded-lg transition-all">
            <i class="fas fa-redo mr-2"></i>
            Reset Rute
          </button>
        </div>

        <!-- Map Container -->
        <div id="map" class="shadow-2xl mb-6"></div>

        <!-- Route Info Cards -->
        <div id="routeInfo" style="display: none;">
          <h3 class="text-lg font-bold text-gray-900 mb-4">
            <i class="fas fa-route text-red-600 mr-2"></i>
            Informasi Rute
          </h3>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-5 rounded-xl border-2 border-blue-200 shadow-md">
              <p class="text-gray-600 text-sm font-semibold mb-1 flex items-center gap-2">
                <i class="fas fa-route text-blue-600"></i>
                Jarak Tempuh
              </p>
              <p id="distance" class="text-blue-700 font-extrabold text-3xl">-</p>
            </div>

            <div class="bg-gradient-to-br from-green-50 to-green-100 p-5 rounded-xl border-2 border-green-200 shadow-md">
              <p class="text-gray-600 text-sm font-semibold mb-1 flex items-center gap-2">
                <i class="fas fa-clock text-green-600"></i>
                Estimasi Waktu
              </p>
              <p id="duration" class="text-green-700 font-extrabold text-3xl">-</p>
            </div>

            <div class="bg-gradient-to-br from-orange-50 to-orange-100 p-5 rounded-xl border-2 border-orange-200 shadow-md">
              <p class="text-gray-600 text-sm font-semibold mb-1 flex items-center gap-2">
                <i class="fas fa-map-pin text-orange-600"></i>
                Dari
              </p>
              <p id="startPoint" class="text-orange-700 font-bold text-lg leading-tight">-</p>
            </div>

            <div class="bg-gradient-to-br from-purple-50 to-purple-100 p-5 rounded-xl border-2 border-purple-200 shadow-md">
              <p class="text-gray-600 text-sm font-semibold mb-1 flex items-center gap-2">
                <i class="fas fa-flag-checkered text-purple-600"></i>
                Ke
              </p>
              <p id="endPoint" class="text-purple-700 font-bold text-lg leading-tight">-</p>
            </div>

          </div>

          <!-- Step by Step Directions -->
          <div id="directionsPanel" class="mt-6 bg-gray-50 rounded-xl p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">
              <i class="fas fa-list-ol text-red-600 mr-2"></i>
              Petunjuk Arah
            </h3>
            <div id="directionsList" class="space-y-3">
              <!-- Directions akan di-generate di sini -->
            </div>
          </div>
        </div>

      </div>

    </div>

  </div>

  @include('partials.map-scripts')
  <script>
    const showroomName = @json($showroomName ?? '');

    let map;
    let originMarker = null;
    let showroomMarker = null;
    let showroomLocation = null;
    let locationReady = null; // promise pencarian titik showroom

    const el = id => document.getElementById(id);

    const STATUS_STYLE = {
      'open': { bg: '#DEF7EC', color: '#03543F' },
      'closing-soon': { bg: '#FEF3C7', color: '#92400E' },
      'closed': { bg: '#FDE8E8', color: '#991B1B' },
      'unknown': { bg: '#F3F4F6', color: '#6B7280' },
    };

    document.addEventListener('DOMContentLoaded', async () => {
      try {
        if (!showroomName) throw new Error('Nama showroom tidak ada di alamat halaman');
        const data = await WheelTrack.getJson(@json(url('/showroom/detail')), { nama: showroomName });
        displayShowroomDetail(data);
      } catch (error) {
        console.error('Error:', error);
        el('errorText').textContent = error.message;
        el('loading').style.display = 'none';
        el('error').style.display = 'block';
      }
    });

    async function displayShowroomDetail(data) {
      const nama = data.nama?.value || '-';
      const lokasi = data.lokasi?.value || '-';
      const alamat = (data.alamat?.value || '-').trim();
      const telepon = data.noTelepon?.value || '';
      const jam = data.jamOperasional?.value || '-';

      el('showroomName').textContent = nama;
      el('showroomMerek').querySelector('span').textContent = data.merek?.value || '-';
      el('showroomLokasi').querySelector('span').textContent = lokasi;
      el('showroomRating').querySelector('span').textContent = (data.rating?.value || '-') + ' / 5,0';
      el('showroomAlamat').textContent = alamat;
      el('showroomJam').textContent = jam;
      el('endPoint').textContent = nama;
      el('detailLink').href = @json(url('/showroom/detail-page')) + '?nama=' + encodeURIComponent(nama);

      if (telepon) {
        el('showroomTelepon').href = 'tel:' + telepon.replace(/[^\d+]/g, '');
        el('showroomTelepon').textContent = telepon;
      } else {
        el('showroomTelepon').removeAttribute('href');
        el('showroomTelepon').textContent = 'Tidak tersedia';
      }

      const status = WheelTrack.openStatus(jam);
      const style = STATUS_STYLE[status.status];
      el('showroomStatus').innerHTML = `<i class="fas fa-clock"></i><span>${status.text}</span>`;
      el('showroomStatus').style.background = style.bg;
      el('showroomStatus').style.color = style.color;
      el('openCloseTime').innerHTML = `<span class="font-semibold" style="color:${style.color}">${status.detail}</span>`;

      // Tampilkan konten dulu agar peta punya ukuran saat dibuat.
      el('loading').style.display = 'none';
      el('content').style.display = 'block';
      map = WheelTrack.createMap(el('map'));

      try {
        locationReady = WheelTrack.geocode({ nama, alamat, lokasi });
        showroomLocation = await locationReady;
      } catch (error) {
        alert('Titik showroom ini tidak ditemukan di peta: ' + error.message);
        return;
      }

      showroomMarker = map.addMarker({
        ...showroomLocation, title: nama, size: 32,
        popup: `<b style="color:#DC2626">${WheelTrack.escapeHtml(nama)}</b>`,
      });
      map.setView(showroomLocation, 16);
      map.openPopup(showroomMarker);
    }

    async function calculateRoute(origin, originName) {
      const spinner = '<i class="fas fa-spinner fa-spin text-2xl"></i>';
      el('routeInfo').style.display = 'block';
      el('distance').innerHTML = spinner;
      el('duration').innerHTML = spinner;
      el('startPoint').textContent = originName;
      el('directionsList').innerHTML = `<div class="text-center py-4 text-red-600">${spinner}</div>`;

      try {
        // Tombol bisa diklik sebelum titik showroom selesai dicari
        const route = await WheelTrack.getRoute(origin, await locationReady);

        map.closePopup();
        map.removeMarker(originMarker);
        originMarker = map.addMarker({ ...origin, title: originName, color: '#059669', popup: WheelTrack.escapeHtml(originName) });
        map.drawRoute(route.path);

        el('distance').textContent = formatDistance(route.distance);
        el('duration').textContent = WheelTrack.formatDuration(route.duration);
        displayDirections(route.steps);
        el('resetRoute').style.display = 'block';
      } catch (error) {
        console.error('Route error:', error);
        resetRoute();
        alert('Gagal menghitung rute: ' + error.message);
      }
    }

    function formatDistance(meters) {
      return meters < 1000 ? `${meters} m` : `${(meters / 1000).toFixed(1).replace('.', ',')} km`;
    }

    function displayDirections(steps) {
      el('directionsList').innerHTML = steps.map((step, index) => `
        <div class="flex gap-3 p-3 bg-white rounded-lg border border-gray-200">
          <div class="flex-shrink-0 w-8 h-8 bg-red-600 text-white rounded-full flex items-center justify-center font-bold text-sm">${index + 1}</div>
          <div class="flex-1">
            <p class="text-gray-900 font-medium whitespace-pre-line">${WheelTrack.escapeHtml(step.text)}</p>
            <p class="text-gray-500 text-sm mt-1"><i class="fas fa-route mr-1"></i>${formatDistance(step.distance)}</p>
          </div>
        </div>`).join('');
    }

    function resetRoute() {
      map.clearRoute();
      map.removeMarker(originMarker);
      originMarker = null;
      el('routeInfo').style.display = 'none';
      el('resetRoute').style.display = 'none';
      if (showroomLocation) map.setView(showroomLocation, 16);
    }

    // Event Listeners
    el('routeFromUSU').addEventListener('click', () => {
      calculateRoute(WheelTrack.USU, 'Universitas Sumatera Utara (Gerbang Utama)');
    });

    el('routeFromCurrent').addEventListener('click', async () => {
      const btn = el('routeFromCurrent');
      const originalHTML = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin text-2xl"></i><div>Mendapatkan lokasi...</div>';
      btn.disabled = true;
      try {
        calculateRoute(await WheelTrack.getUserLocation(), 'Lokasi Anda Sekarang');
      } catch (error) {
        alert(error.message);
      } finally {
        btn.innerHTML = originalHTML;
        btn.disabled = false;
      }
    });

    el('routeFromCustom').addEventListener('click', async () => {
      const address = el('customOrigin').value.trim();
      if (!address) {
        alert('Mohon masukkan alamat terlebih dahulu.');
        return;
      }
      try {
        calculateRoute(await WheelTrack.geocode({ alamat: address }), address);
      } catch (error) {
        alert('Alamat tidak ditemukan di Sumatera Utara. Coba alamat yang lebih spesifik.');
      }
    });

    el('customOrigin').addEventListener('keydown', e => {
      if (e.key === 'Enter') el('routeFromCustom').click();
    });

    el('resetRoute').addEventListener('click', resetRoute);

    el('openGoogleMaps').addEventListener('click', () => {
      if (showroomLocation) window.open(WheelTrack.googleMapsLink(showroomLocation), '_blank', 'noopener');
    });
  </script>

</body>
</html>
