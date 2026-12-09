(function () {
  if (!window.WEBGIS_MAP_API) return;

  const { map, resolvePhotoUrl, focusFacility, setDestinationHighlight, closeMobileDrawer } = window.WEBGIS_MAP_API;

  const OSRM_PROFILES = {
    car: {
      label: 'Mobil',
      serviceUrl: 'https://routing.openstreetmap.de/routed-car/route/v1',
      tableUrl: 'https://routing.openstreetmap.de/routed-car/table/v1/driving',
      profile: 'driving',
      fallbackUrl: 'https://router.project-osrm.org/route/v1',
    },
    bike: {
      label: 'Sepeda',
      serviceUrl: 'https://routing.openstreetmap.de/routed-bike/route/v1',
      tableUrl: 'https://routing.openstreetmap.de/routed-bike/table/v1/driving',
      profile: 'driving',
      fallbackUrl: null,
    },
    foot: {
      label: 'Jalan Kaki',
      serviceUrl: 'https://routing.openstreetmap.de/routed-foot/route/v1',
      tableUrl: 'https://routing.openstreetmap.de/routed-foot/table/v1/driving',
      profile: 'driving',
      fallbackUrl: null,
    },
  };

  const navState = {
    activeTab: 'filter', // 'filter' | 'navigasi' | 'terdekat'
    origin: null, // { lat, lng, label, source: 'gps' | 'manual' | 'map' }
    destinationId: '',
    transport: 'car', // 'car' | 'bike' | 'foot'
    pickingOriginOnMap: false,
    routes: [],
    selectedRouteIndex: 0,
    isTracking: false,
    followGps: true,
    watchId: null,
    lastRerouteCoords: null,
    nearestCategory: 'Semua',
    nearestSort: 'asc', // 'asc' | 'desc'
    nearestResults: [],
    nearestSourceMode: 'road', // 'road' | 'haversine'
  };

  let routingControl = null;
  let originMarker = null;
  let gpsMarker = null;
  let gpsAccuracyCircle = null;

  function formatDistance(meters) {
    if (!Number.isFinite(meters)) return '-';
    if (meters < 1000) return `${Math.round(meters)} m`;
    return `${(meters / 1000).toFixed(2)} km`;
  }

  function formatDuration(seconds) {
    if (!Number.isFinite(seconds)) return '-';
    const mins = Math.max(1, Math.round(seconds / 60));
    if (mins < 60) return `${mins} menit`;
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return m > 0 ? `${h} jam ${m} menit` : `${h} jam`;
  }

  function haversineMeters(lat1, lng1, lat2, lng2) {
    const R = 6371000;
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function translateInstruction(instr) {
    if (!instr) return 'Lanjutkan perjalanan';
    const road = instr.road ? ` ke ${instr.road}` : '';
    const modMap = {
      Left: 'Belok kiri',
      Right: 'Belok kanan',
      SharpLeft: 'Belok tajam ke kiri',
      SharpRight: 'Belok tajam ke kanan',
      SlightLeft: 'Ambil sedikit ke kiri',
      SlightRight: 'Ambil sedikit ke kanan',
      Straight: 'Lurus terus',
      Uturn: 'Putar balik',
    };
    const type = instr.type || '';
    if (type === 'Head') return `Mulai perjalanan${road}`;
    if (type === 'DestinationReached') return 'Anda telah tiba di lokasi tujuan';
    if (type === 'WaypointReached') return 'Melewati titik persinggahan';
    if (type === 'Roundabout') return `Masuk bundaran lalu ambil jalan keluar${road}`;
    if (type === 'Merge') return `Bergabung ke jalur${road}`;
    if (type === 'Fork') return `${modMap[instr.modifier] || 'Ambil cabang jalan'}${road}`;
    if (type === 'Continue') return `Lanjutkan lurus${road}`;
    if (modMap[instr.modifier]) return `${modMap[instr.modifier]}${road}`;
    if (instr.text) return instr.text;
    return `Lanjutkan perjalanan${road}`;
  }

  function createOriginIcon(isLiveGps) {
    if (isLiveGps) {
      return L.divIcon({
        className: 'webgis-marker-pin',
        html: `<div style="width:20px;height:20px;border-radius:50%;background:#2563eb;border:3px solid #ffffff;box-shadow:0 0 0 6px rgba(37,99,235,0.25);"></div>`,
        iconSize: [20, 20],
        iconAnchor: [10, 10],
      });
    }
    return L.divIcon({
      className: 'webgis-marker-pin',
      html: `<svg xmlns="http://www.w3.org/2000/svg" width="34" height="42" viewBox="0 0 32 40" fill="none"><ellipse cx="16" cy="37" rx="6" ry="2.2" fill="rgba(22,42,58,0.22)"/><path d="M16 2C9.373 2 4 7.373 4 14c0 8.5 12 22 12 22s12-13.5 12-22C28 7.373 22.627 2 16 2z" fill="#D97706" stroke="#fff" stroke-width="2.2"/><circle cx="16" cy="14" r="4.5" fill="#fff"/></svg>`,
      iconSize: [34, 42],
      iconAnchor: [17, 40],
      popupAnchor: [0, -34],
    });
  }

  function setStatusMessage(selector, message, type) {
    document.querySelectorAll(selector).forEach((el) => {
      if (!message) {
        el.classList.add('d-none');
        el.textContent = '';
        return;
      }
      el.className = `alert alert-${type || 'info'} py-2 px-3 small mb-2 ${selector.replace('.', '')}`;
      el.textContent = message;
    });
  }

  function switchTab(tabName, openMobile = false) {
    navState.activeTab = tabName;
    document.querySelectorAll('.js-map-tab-btn').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.js-map-tab-pane').forEach((pane) => {
      pane.classList.toggle('d-none', pane.dataset.pane !== tabName);
    });
    if (openMobile && window.innerWidth < 992) {
      const offcanvasEl = document.getElementById('mobileMapOffcanvas');
      if (offcanvasEl && window.bootstrap) {
        window.bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
      }
    }
  }

  function updateOriginMarker() {
    if (originMarker) {
      map.removeLayer(originMarker);
      originMarker = null;
    }
    if (!navState.origin) {
      document.querySelectorAll('.js-origin-summary').forEach((el) => {
        el.textContent = 'Belum ditentukan. Gunakan Lokasi Saya, cari alamat, atau klik pada peta.';
      });
      return;
    }
    const { lat, lng, label, source } = navState.origin;
    originMarker = L.marker([lat, lng], {
      icon: createOriginIcon(source === 'gps'),
      zIndexOffset: 600,
    }).addTo(map);
    originMarker.bindPopup(
      `<strong>Titik Awal Navigasi</strong><br><span class="small">${label}</span><br><span class="small font-mono-tabular">${lat.toFixed(6)}, ${lng.toFixed(6)}</span>`
    );

    document.querySelectorAll('.js-origin-summary').forEach((el) => {
      el.textContent = `${label} (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
    });
  }

  function setOrigin(lat, lng, label, source, options = {}) {
    const numLat = Number(lat);
    const numLng = Number(lng);
    navState.origin = { lat: numLat, lng: numLng, label: label || 'Titik Terpilih', source };
    setPickingOrigin(false);
    updateOriginMarker();
    setStatusMessage('.js-nav-alert', '', 'info');
    if (options.fly) {
      map.flyTo([numLat, numLng], options.zoom || 15, { duration: 0.65 });
    } else {
      map.setView([numLat, numLng], Math.max(map.getZoom(), options.zoom || 14));
    }
    if (options.openPopup && originMarker) {
      setTimeout(() => {
        if (originMarker) originMarker.openPopup();
      }, 350);
    }
    if (navState.activeTab === 'terdekat') {
      computeNearestFacilities();
    } else if (options.autoRoute && navState.destinationId) {
      calculateRoute();
    }
  }

  function setPickingOrigin(active) {
    navState.pickingOriginOnMap = Boolean(active);
    const mapContainer = document.getElementById('webgisMap');
    if (mapContainer) {
      mapContainer.classList.toggle('map-picking-origin', navState.pickingOriginOnMap);
    }
    document.querySelectorAll('.js-btn-pick-map').forEach((btn) => {
      btn.classList.toggle('btn-warning', navState.pickingOriginOnMap);
      btn.classList.toggle('btn-outline-secondary', !navState.pickingOriginOnMap);
      btn.innerHTML = navState.pickingOriginOnMap
        ? '<i class="bi bi-x-circle me-1"></i>Batal Pilih di Peta'
        : '<i class="bi bi-cursor me-1"></i>Pilih di Peta';
    });
    if (navState.pickingOriginOnMap) {
      setStatusMessage('.js-nav-alert', 'Silakan klik langsung titik lokasi awal pada peta.', 'warning');
      closeMobileDrawer();
    }
  }

  function requestCurrentLocation(onSuccess) {
    if (!navigator.geolocation) {
      setStatusMessage(
        '.js-nav-alert',
        'Perangkat atau browser Anda tidak mendukung HTML5 Geolocation. Silakan masukkan lokasi awal secara manual atau klik peta.',
        'warning'
      );
      return;
    }
    setStatusMessage('.js-nav-alert', 'Meminta izin akses lokasi perangkat...', 'info');
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const { latitude, longitude } = pos.coords;
        setOrigin(latitude, longitude, 'Lokasi Terkini (GPS)', 'gps');
        if (typeof onSuccess === 'function') onSuccess(latitude, longitude);
      },
      (err) => {
        let msg = 'Akses lokasi tidak diizinkan atau gagal diperoleh. Silakan tentukan lokasi awal secara manual atau klik pada peta.';
        if (err.code === err.PERMISSION_DENIED) {
          msg = 'Izin akses lokasi ditolak oleh pengguna. Gunakan pencarian alamat manual atau tombol Pilih di Peta.';
        } else if (err.code === err.TIMEOUT) {
          msg = 'Waktu permintaan lokasi habis. Pastikan GPS aktif atau tentukan lokasi awal secara manual.';
        }
        setStatusMessage('.js-nav-alert', msg, 'warning');
        setStatusMessage('.js-nearest-alert', msg, 'warning');
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 5000 }
    );
  }

  function clearRoute() {
    if (routingControl) {
      try {
        map.removeControl(routingControl);
      } catch (e) {
        // ignore
      }
      routingControl = null;
    }
    navState.routes = [];
    navState.selectedRouteIndex = 0;
    stopLiveTracking();
    setDestinationHighlight(null);
    renderRouteSummary();
  }

  function renderRouteSummary() {
    document.querySelectorAll('.js-route-results').forEach((wrap) => {
      wrap.innerHTML = '';
      if (!navState.routes.length) return;

      const activeRoute = navState.routes[navState.selectedRouteIndex] || navState.routes[0];
      const summary = activeRoute.summary || { totalDistance: 0, totalTime: 0 };

      const box = document.createElement('div');
      box.className = 'route-summary-box mb-3';

      const header = document.createElement('div');
      header.className = 'd-flex justify-content-between align-items-center mb-2';
      header.innerHTML = `<span class="small fw-bold text-ink">Ringkasan Rute (${OSRM_PROFILES[navState.transport].label})</span><span class="badge text-bg-light border text-softblue">OSRM Jalan</span>`;
      box.appendChild(header);

      const metrics = document.createElement('div');
      metrics.className = 'row g-2 mb-2';
      metrics.innerHTML = `
        <div class="col-6">
          <div class="bg-white border rounded-2 p-2">
            <div class="text-muted" style="font-size:11px;">Jarak Tempuh</div>
            <div class="fw-bold text-ink tabular-nums">${formatDistance(summary.totalDistance)}</div>
          </div>
        </div>
        <div class="col-6">
          <div class="bg-white border rounded-2 p-2">
            <div class="text-muted" style="font-size:11px;">Estimasi Waktu</div>
            <div class="fw-bold text-softblue tabular-nums">${formatDuration(summary.totalTime)}</div>
          </div>
        </div>`;
      box.appendChild(metrics);

      // Alternative routes if available
      if (navState.routes.length > 1) {
        const altLabel = document.createElement('div');
        altLabel.className = 'small fw-semibold text-muted mt-2 mb-1';
        altLabel.textContent = `Alternatif Rute (${navState.routes.length} tersedia):`;
        box.appendChild(altLabel);

        const altStack = document.createElement('div');
        altStack.className = 'd-flex flex-column gap-1 mb-2';
        navState.routes.forEach((rt, idx) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = `route-alt-btn ${idx === navState.selectedRouteIndex ? 'active' : ''}`;
          btn.innerHTML = `<span>Rute ${idx + 1}${rt.name ? ' · ' + rt.name : ''}</span><span class="tabular-nums">${formatDistance(rt.summary.totalDistance)} · ${formatDuration(rt.summary.totalTime)}</span>`;
          btn.addEventListener('click', () => {
            navState.selectedRouteIndex = idx;
            if (routingControl && typeof routingControl._selectRoute === 'function') {
              routingControl._selectRoute({ route: rt, alternatives: navState.routes.filter((_, i) => i !== idx) });
            }
            renderRouteSummary();
          });
          altStack.appendChild(btn);
        });
        box.appendChild(altStack);
      }

      // Tracking button
      const trackBtn = document.createElement('button');
      trackBtn.type = 'button';
      trackBtn.className = navState.isTracking ? 'btn btn-danger btn-sm w-100 fw-semibold mt-1' : 'btn btn-sage btn-sm w-100 fw-semibold mt-1';
      trackBtn.innerHTML = navState.isTracking
        ? '<i class="bi bi-stop-circle me-1"></i>Hentikan Tracking'
        : '<i class="bi bi-broadcast me-1"></i>Mulai Navigasi (Live GPS)';
      trackBtn.addEventListener('click', () => {
        if (navState.isTracking) {
          stopLiveTracking();
        } else {
          startLiveTracking();
        }
      });
      box.appendChild(trackBtn);

      wrap.appendChild(box);

      // Ordered turn-by-turn steps
      const instructions = activeRoute.instructions || [];
      if (instructions.length > 0) {
        const stepHeader = document.createElement('div');
        stepHeader.className = 'small fw-bold text-ink mb-2';
        stepHeader.textContent = `Petunjuk Arah (${instructions.length} langkah)`;
        wrap.appendChild(stepHeader);

        const listEl = document.createElement('div');
        listEl.className = 'border rounded-3 bg-white overflow-hidden';
        instructions.forEach((ins, i) => {
          const row = document.createElement('div');
          row.className = 'route-step-item';
          const num = document.createElement('span');
          num.className = 'route-step-num';
          num.textContent = String(i + 1);

          const body = document.createElement('div');
          body.className = 'flex-grow-1';
          const txt = document.createElement('div');
          txt.className = 'text-ink';
          txt.textContent = translateInstruction(ins);
          const dist = document.createElement('div');
          dist.className = 'text-muted tabular-nums';
          dist.style.fontSize = '11px';
          dist.textContent = ins.distance > 0 ? formatDistance(ins.distance) : 'Titik tujuan';

          body.appendChild(txt);
          body.appendChild(dist);
          row.appendChild(num);
          row.appendChild(body);
          listEl.appendChild(row);
        });
        wrap.appendChild(listEl);
      }
    });
  }

  function calculateRoute(useFallback = false) {
    const facilities = window.WEBGIS_MAP_API.getFacilities();
    const dest = facilities.find((f) => Number(f.id_fasilitas) === Number(navState.destinationId));
    if (!navState.origin) {
      setStatusMessage('.js-nav-alert', 'Tentukan lokasi awal terlebih dahulu (Gunakan Lokasi Saya, cari alamat, atau pilih di peta).', 'warning');
      return;
    }
    if (!dest) {
      setStatusMessage('.js-nav-alert', 'Pilih fasilitas kesehatan tujuan terlebih dahulu.', 'warning');
      return;
    }

    if (typeof L.Routing === 'undefined') {
      setStatusMessage('.js-nav-alert', 'Library Leaflet Routing Machine gagal dimuat. Periksa koneksi internet Anda.', 'danger');
      return;
    }

    setStatusMessage('.js-nav-alert', 'Menghitung rute jaringan jalan melalui OSRM...', 'info');
    setDestinationHighlight(dest.id_fasilitas);

    if (routingControl) {
      try {
        map.removeControl(routingControl);
      } catch (e) {
        // ignore
      }
      routingControl = null;
    }

    const profCfg = OSRM_PROFILES[navState.transport] || OSRM_PROFILES.car;
    const serviceUrl = useFallback && profCfg.fallbackUrl ? profCfg.fallbackUrl : profCfg.serviceUrl;

    routingControl = L.Routing.control({
      waypoints: [
        L.latLng(navState.origin.lat, navState.origin.lng),
        L.latLng(Number(dest.latitude), Number(dest.longitude)),
      ],
      router: L.Routing.osrmv1({
        serviceUrl,
        profile: profCfg.profile,
        useHints: false,
      }),
      routeWhileDragging: false,
      addWaypoints: false,
      draggableWaypoints: false,
      fitSelectedRoutes: true,
      showAlternatives: true,
      show: false,
      createMarker: () => null, // We manage distinct origin & facility markers cleanly
      lineOptions: {
        styles: [
          { color: '#ffffff', opacity: 0.9, weight: 8 },
          { color: '#2B72A3', opacity: 0.95, weight: 5 },
        ],
      },
      altLineOptions: {
        styles: [
          { color: '#ffffff', opacity: 0.7, weight: 7 },
          { color: '#7ea8be', opacity: 0.75, weight: 4, dashArray: '6 6' },
        ],
      },
    }).addTo(map);

    routingControl.on('routesfound', (e) => {
      navState.routes = e.routes || [];
      navState.selectedRouteIndex = 0;
      setStatusMessage('.js-nav-alert', '', 'info');
      renderRouteSummary();
      updateTrackingBannerMetrics();
    });

    routingControl.on('routingerror', () => {
      if (!useFallback && profCfg.fallbackUrl) {
        calculateRoute(true);
        return;
      }
      setStatusMessage(
        '.js-nav-alert',
        'Gagal menghitung rute dari server OSRM saat ini. Periksa koneksi internet Anda dan coba kembali.',
        'danger'
      );
    });
  }

  function updateTrackingBannerMetrics(accuracyMeters) {
    const banner = document.getElementById('liveTrackingBanner');
    if (!banner) return;
    banner.classList.toggle('d-none', !navState.isTracking);
    if (!navState.isTracking) return;

    const activeRoute = navState.routes[navState.selectedRouteIndex];
    const distEl = document.getElementById('trackingRemainingDist');
    const etaEl = document.getElementById('trackingRemainingEta');
    const accEl = document.getElementById('trackingGpsAccuracy');

    if (activeRoute && activeRoute.summary) {
      if (distEl) distEl.textContent = formatDistance(activeRoute.summary.totalDistance);
      if (etaEl) etaEl.textContent = formatDuration(activeRoute.summary.totalTime);
    }
    if (accEl && Number.isFinite(accuracyMeters)) {
      accEl.textContent = `Akurasi ±${Math.round(accuracyMeters)} m`;
    }
  }

  function startLiveTracking() {
    if (!navigator.geolocation) {
      setStatusMessage('.js-nav-alert', 'Browser Anda tidak mendukung pelacakan GPS real-time.', 'warning');
      return;
    }
    if (!navState.destinationId) {
      setStatusMessage('.js-nav-alert', 'Pilih fasilitas tujuan dan tampilkan rute sebelum memulai navigasi.', 'warning');
      return;
    }

    stopLiveTracking();
    navState.isTracking = true;
    updateTrackingBannerMetrics();
    renderRouteSummary();
    closeMobileDrawer();

    navState.watchId = navigator.geolocation.watchPosition(
      (pos) => {
        const { latitude, longitude, accuracy } = pos.coords;
        navState.origin = {
          lat: latitude,
          lng: longitude,
          label: 'Lokasi Live GPS',
          source: 'gps',
        };
        updateOriginMarker();

        if (!gpsMarker) {
          gpsMarker = L.marker([latitude, longitude], {
            icon: createOriginIcon(true),
            zIndexOffset: 700,
          }).addTo(map);
        } else {
          gpsMarker.setLatLng([latitude, longitude]);
        }

        if (!gpsAccuracyCircle) {
          gpsAccuracyCircle = L.circle([latitude, longitude], {
            radius: Math.min(accuracy || 20, 250),
            color: '#2563eb',
            weight: 1.5,
            fillColor: '#3b82f6',
            fillOpacity: 0.14,
          }).addTo(map);
        } else {
          gpsAccuracyCircle.setLatLng([latitude, longitude]);
          gpsAccuracyCircle.setRadius(Math.min(accuracy || 20, 250));
        }

        if (navState.followGps) {
          map.panTo([latitude, longitude], { animate: true });
        }

        const movedEnough =
          !navState.lastRerouteCoords ||
          haversineMeters(navState.lastRerouteCoords.lat, navState.lastRerouteCoords.lng, latitude, longitude) > 25;

        if (movedEnough) {
          navState.lastRerouteCoords = { lat: latitude, lng: longitude };
          calculateRoute();
        }
        updateTrackingBannerMetrics(accuracy);
      },
      (err) => {
        stopLiveTracking();
        let msg = 'Pelacakan GPS gagal atau sinyal tidak tersedia.';
        if (err.code === err.PERMISSION_DENIED) {
          msg = 'Izin akses lokasi ditolak. Aktifkan izin lokasi browser (HTTPS atau localhost) untuk memulai tracking.';
        }
        setStatusMessage('.js-nav-alert', msg, 'warning');
      },
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 2000 }
    );
  }

  function stopLiveTracking() {
    if (navState.watchId !== null) {
      navigator.geolocation.clearWatch(navState.watchId);
      navState.watchId = null;
    }
    navState.isTracking = false;
    navState.lastRerouteCoords = null;
    if (gpsMarker) {
      map.removeLayer(gpsMarker);
      gpsMarker = null;
    }
    if (gpsAccuracyCircle) {
      map.removeLayer(gpsAccuracyCircle);
      gpsAccuracyCircle = null;
    }
    updateTrackingBannerMetrics();
    renderRouteSummary();
  }

  // Nearest Facilities Finder (OSRM Table API + honest Haversine fallback)
  async function computeNearestFacilities() {
    if (!navState.origin) {
      setStatusMessage('.js-nearest-alert', 'Tentukan titik awal terlebih dahulu (Gunakan Lokasi Saya atau pilih di peta).', 'warning');
      return;
    }
    const facilities = window.WEBGIS_MAP_API.getFacilities();
    if (!facilities.length) return;

    setStatusMessage('.js-nearest-alert', 'Menghitung jarak jaringan jalan ke semua fasilitas...', 'info');
    const profCfg = OSRM_PROFILES[navState.transport] || OSRM_PROFILES.car;
    const coordsStr = [
      `${navState.origin.lng},${navState.origin.lat}`,
      ...facilities.map((f) => `${Number(f.longitude)},${Number(f.latitude)}`),
    ].join(';');

    let results = [];
    let mode = 'road';

    try {
      const resp = await fetch(`${profCfg.tableUrl}/${coordsStr}?sources=0&annotations=distance,duration`);
      if (!resp.ok) throw new Error('OSRM table failed');
      const data = await resp.json();
      const distances = data.distances && data.distances[0] ? data.distances[0] : null;
      const durations = data.durations && data.durations[0] ? data.durations[0] : null;
      if (!distances || !durations) throw new Error('Invalid OSRM matrix');

      results = facilities.map((f, idx) => {
        const dist = distances[idx + 1];
        const dur = durations[idx + 1];
        return {
          facility: f,
          distanceMeters: Number.isFinite(dist) ? dist : haversineMeters(navState.origin.lat, navState.origin.lng, Number(f.latitude), Number(f.longitude)),
          durationSeconds: Number.isFinite(dur) ? dur : null,
        };
      });
    } catch (e) {
      mode = 'haversine';
      results = facilities.map((f) => ({
        facility: f,
        distanceMeters: haversineMeters(navState.origin.lat, navState.origin.lng, Number(f.latitude), Number(f.longitude)),
        durationSeconds: null,
      }));
    }

    navState.nearestResults = results;
    navState.nearestSourceMode = mode;
    setStatusMessage(
      '.js-nearest-alert',
      mode === 'road'
        ? ''
        : 'Server rute jalan sedang sibuk. Menampilkan jarak garis lurus (Haversine) sebagai estimasi.',
      'warning'
    );
    renderNearestList();
  }

  function renderNearestList() {
    const filtered = navState.nearestResults
      .filter((item) => navState.nearestCategory === 'Semua' || item.facility.jenis_fasilitas === navState.nearestCategory)
      .sort((a, b) => (navState.nearestSort === 'asc' ? a.distanceMeters - b.distanceMeters : b.distanceMeters - a.distanceMeters));

    document.querySelectorAll('.js-nearest-list').forEach((container) => {
      container.innerHTML = '';
      if (!navState.origin) {
        container.innerHTML = '<div class="p-3 text-center small text-muted">Pilih lokasi awal untuk melihat jarak fasilitas kesehatan terdekat.</div>';
        return;
      }
      if (!filtered.length) {
        container.innerHTML = '<div class="p-3 text-center small text-muted">Belum ada hasil untuk kategori terpilih.</div>';
        return;
      }

      filtered.forEach((item, idx) => {
        const f = item.facility;
        const card = document.createElement('div');
        card.className = 'soft-card p-3 mb-2';

        const top = document.createElement('div');
        top.className = 'd-flex gap-2 align-items-start';

        const thumb = document.createElement('div');
        thumb.style.width = '56px';
        thumb.style.height = '56px';
        thumb.style.flexShrink = '0';
        thumb.className = 'rounded-2 overflow-hidden border';
        const photoSrc = resolvePhotoUrl(f.foto);
        if (photoSrc) {
          const img = document.createElement('img');
          img.src = photoSrc;
          img.alt = f.nama_fasilitas;
          img.className = 'w-100 h-100';
          img.style.objectFit = 'cover';
          img.onerror = () => {
            thumb.innerHTML = '<div class="facility-photo-placeholder w-100 h-100" style="font-size:10px;"><i class="bi bi-image"></i></div>';
          };
          thumb.appendChild(img);
        } else {
          thumb.innerHTML = '<div class="facility-photo-placeholder w-100 h-100" style="font-size:10px;"><i class="bi bi-image"></i></div>';
        }

        const info = document.createElement('div');
        info.className = 'flex-grow-1 min-w-0';

        const badgeRow = document.createElement('div');
        badgeRow.className = 'd-flex justify-content-between align-items-center gap-1';
        const cat = document.createElement('span');
        cat.className = `small fw-semibold ${f.jenis_fasilitas === 'Klinik' ? 'text-softblue' : 'text-sage'}`;
        cat.textContent = `#${idx + 1} · ${f.jenis_fasilitas}`;

        const distTag = document.createElement('span');
        distTag.className = 'badge text-bg-light border text-ink tabular-nums';
        distTag.textContent = formatDistance(item.distanceMeters);
        badgeRow.appendChild(cat);
        badgeRow.appendChild(distTag);

        const title = document.createElement('div');
        title.className = 'fw-bold text-ink small text-truncate mt-1';
        title.textContent = f.nama_fasilitas;

        const meta = document.createElement('div');
        meta.className = 'text-muted';
        meta.style.fontSize = '11px';
        meta.textContent =
          navState.nearestSourceMode === 'road' && item.durationSeconds
            ? `Estimasi ${formatDuration(item.durationSeconds)} (${OSRM_PROFILES[navState.transport].label})`
            : 'Jarak garis lurus (estimasi)';

        info.appendChild(badgeRow);
        info.appendChild(title);
        info.appendChild(meta);

        top.appendChild(thumb);
        top.appendChild(info);
        card.appendChild(top);

        const btnRow = document.createElement('div');
        btnRow.className = 'd-flex gap-2 mt-2';

        const btnMap = document.createElement('button');
        btnMap.type = 'button';
        btnMap.className = 'btn btn-outline-secondary btn-sm flex-fill py-1';
        btnMap.textContent = 'Lihat di Peta';
        btnMap.addEventListener('click', () => focusFacility(Number(f.id_fasilitas), true));

        const btnRoute = document.createElement('button');
        btnRoute.type = 'button';
        btnRoute.className = 'btn btn-softblue btn-sm flex-fill py-1';
        btnRoute.textContent = 'Buat Rute';
        btnRoute.addEventListener('click', () => {
          selectDestination(Number(f.id_fasilitas), true);
          calculateRoute();
        });

        btnRow.appendChild(btnMap);
        btnRow.appendChild(btnRoute);
        card.appendChild(btnRow);
        container.appendChild(card);
      });
    });
  }

  function selectDestination(facilityId, openNavTab = false) {
    navState.destinationId = facilityId ? String(facilityId) : '';
    document.querySelectorAll('.js-nav-destination').forEach((sel) => {
      sel.value = navState.destinationId;
    });
    setDestinationHighlight(navState.destinationId || null);
    if (openNavTab) {
      switchTab('navigasi', true);
    }
    if (navState.origin && navState.destinationId) {
      calculateRoute();
    }
  }

  // Geocoding place search via PHP proxy (Nominatim + Photon) with debounce & AbortController
  const cfg = window.WEBGIS_MAP_API.cfg || { baseUrl: '/webgis-bawu' };
  let geocodeTimer = null;
  let geocodeController = null;

  function renderSuggestionsToAll(htmlOrNodes) {
    document.querySelectorAll('.js-origin-suggestions').forEach((box) => {
      box.innerHTML = '';
      if (htmlOrNodes === null) {
        box.classList.add('d-none');
        return;
      }
      box.classList.remove('d-none');
      if (typeof htmlOrNodes === 'string') {
        box.innerHTML = htmlOrNodes;
      } else {
        htmlOrNodes(box);
      }
    });
  }

  function formatClientPhotonFeature(feat) {
    const coords = feat && feat.geometry && feat.geometry.coordinates;
    if (!Array.isArray(coords) || coords.length < 2) return null;
    const lng = Number(coords[0]);
    const lat = Number(coords[1]);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;

    const p = (feat && feat.properties) || {};
    const name = String(p.name || p.street || p.locality || p.district || p.city || '').trim();
    if (!name) return null;

    const regionParts = [];
    ['locality', 'district', 'city', 'county', 'state', 'country'].forEach((key) => {
      const val = String(p[key] || '').trim();
      if (
        val &&
        val.toLowerCase() !== name.toLowerCase() &&
        !regionParts.includes(val)
      ) {
        regionParts.push(val);
      }
    });
    const region = regionParts.slice(0, 3).join(', ') || 'Indonesia';
    return {
      name,
      region,
      label: `${name}, ${region}`,
      lat,
      lng,
    };
  }

  async function searchPhotonClient(q, signal) {
    const url = `https://photon.komoot.io/api/?limit=6&lat=-6.628985&lon=110.725809&q=${encodeURIComponent(q)}`;
    const res = await fetch(url, { headers: { Accept: 'application/json' }, signal });
    if (!res.ok) return null;
    const data = await res.json().catch(() => null);
    const features = data && Array.isArray(data.features) ? data.features : null;
    if (!features) return null;
    return features.map(formatClientPhotonFeature).filter(Boolean);
  }

  async function searchManualAddress(query) {
    const q = String(query || '').trim();
    if (geocodeController) {
      geocodeController.abort();
      geocodeController = null;
    }

    if (q.length < 2) {
      renderSuggestionsToAll(null);
      return;
    }

    renderSuggestionsToAll(
      '<div class="p-2 small text-muted d-flex align-items-center gap-2"><span class="spinner-border spinner-border-sm text-softblue" role="status" aria-hidden="true"></span><span>Mencari lokasi...</span></div>'
    );

    geocodeController = new AbortController();
    const signal = geocodeController.signal;

    try {
      let items = null;
      let serverErrMsg = null;

      try {
        const url = `${cfg.baseUrl}/api/geocode.php?q=${encodeURIComponent(q)}`;
        const res = await fetch(url, {
          headers: { Accept: 'application/json' },
          signal,
        });
        const payload = await res.json().catch(() => null);
        if (res.ok && payload && Array.isArray(payload.results)) {
          items = payload.results;
        } else if (payload && payload.error) {
          serverErrMsg = payload.error;
        }
      } catch (proxyErr) {
        if (proxyErr && proxyErr.name === 'AbortError') throw proxyErr;
      }

      // Fallback langsung ke Photon CORS jika proxy PHP gagal (mis. cURL diblokir di shared hosting)
      if (items === null) {
        items = await searchPhotonClient(q, signal);
      }

      if (items === null) {
        const msg =
          serverErrMsg ||
          'Layanan pencarian lokasi sedang tidak tersedia. Coba lagi atau gunakan tombol Pilih di Peta.';
        renderSuggestionsToAll(`<div class="p-2 small text-danger">${msg}</div>`);
        return;
      }

      if (!items.length) {
        renderSuggestionsToAll(
          `<div class="p-2 small text-muted">Lokasi "<strong>${q.replace(/[<>&"']/g, '')}</strong>" tidak ditemukan. Coba kata kunci lebih spesifik (mis. "Desa Bawu", "Batealit", "Alun-Alun Jepara") atau gunakan Pilih di Peta.</div>`
        );
        return;
      }

      renderSuggestionsToAll((box) => {
        items.forEach((place) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'geocode-suggestion-btn text-start';

          const titleEl = document.createElement('div');
          titleEl.className = 'fw-semibold text-ink';
          titleEl.textContent = place.name || place.label || 'Lokasi';

          const regionEl = document.createElement('div');
          regionEl.className = 'text-muted';
          regionEl.style.fontSize = '11px';
          regionEl.textContent = place.region || '';

          b.appendChild(titleEl);
          if (place.region) b.appendChild(regionEl);

          b.addEventListener('click', () => {
            const label = place.label || place.name || 'Lokasi Terpilih';
            document.querySelectorAll('.js-origin-search-input').forEach((inp) => {
              inp.value = place.name || label;
            });
            renderSuggestionsToAll(null);
            setOrigin(Number(place.lat), Number(place.lng), label, 'manual', {
              fly: true,
              zoom: 15,
              openPopup: true,
              autoRoute: true,
            });
            closeMobileDrawer();
          });
          box.appendChild(b);
        });
      });
    } catch (e) {
      if (e && e.name === 'AbortError') return;
      renderSuggestionsToAll(
        '<div class="p-2 small text-danger">Koneksi gagal saat menghubungi layanan Geocoding. Periksa internet Anda atau gunakan tombol Pilih di Peta.</div>'
      );
    }
  }

  // Map click handler for picking origin
  map.on('click', async (e) => {
    if (!navState.pickingOriginOnMap) return;
    const { lat, lng } = e.latlng;
    setOrigin(lat, lng, `Titik Peta (${lat.toFixed(5)}, ${lng.toFixed(5)})`, 'map', {
      fly: false,
      openPopup: true,
      autoRoute: true,
    });
    try {
      let resolvedLabel = null;
      const res = await fetch(
        `${cfg.baseUrl}/api/geocode.php?mode=reverse&lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`
      ).catch(() => null);

      if (res && res.ok) {
        const data = await res.json().catch(() => null);
        if (data && data.label && data.name !== 'Titik Peta') {
          resolvedLabel = data.label;
        }
      }

      if (!resolvedLabel) {
        const phRes = await fetch(
          `https://photon.komoot.io/reverse?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`
        ).catch(() => null);
        if (phRes && phRes.ok) {
          const phData = await phRes.json().catch(() => null);
          const feat = phData && Array.isArray(phData.features) ? phData.features[0] : null;
          const formatted = feat ? formatClientPhotonFeature(feat) : null;
          if (formatted && formatted.label) {
            resolvedLabel = formatted.label;
          }
        }
      }

      if (resolvedLabel && navState.origin && navState.origin.source === 'map') {
        navState.origin.label = resolvedLabel;
        updateOriginMarker();
      }
    } catch (err) {
      // Keep coordinate label
    }
  });

  // Bind UI events
  document.querySelectorAll('.js-map-tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tab = btn.dataset.tab;
      switchTab(tab, false);
      if (tab === 'terdekat' && navState.origin) {
        computeNearestFacilities();
      }
    });
  });

  document.querySelectorAll('.js-mobile-open-tab').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tab = btn.dataset.tab || 'filter';
      switchTab(tab, true);
      if (tab === 'terdekat' && navState.origin) {
        computeNearestFacilities();
      }
    });
  });

  document.querySelectorAll('.js-btn-use-gps').forEach((btn) => {
    btn.addEventListener('click', () => {
      requestCurrentLocation(() => {
        if (navState.activeTab === 'terdekat') {
          computeNearestFacilities();
        } else if (navState.destinationId) {
          calculateRoute();
        }
      });
    });
  });

  document.querySelectorAll('.js-btn-pick-map').forEach((btn) => {
    btn.addEventListener('click', () => {
      setPickingOrigin(!navState.pickingOriginOnMap);
    });
  });

  document.querySelectorAll('.js-btn-change-origin').forEach((btn) => {
    btn.addEventListener('click', () => {
      navState.origin = null;
      updateOriginMarker();
      setPickingOrigin(true);
    });
  });

  document.querySelectorAll('.js-origin-search-input').forEach((input) => {
    input.addEventListener('input', (e) => {
      const val = e.target.value;
      document.querySelectorAll('.js-origin-search-input').forEach((other) => {
        if (other !== e.target) other.value = val;
      });
      if (geocodeTimer) clearTimeout(geocodeTimer);
      if (val.trim().length < 2) {
        renderSuggestionsToAll(null);
        return;
      }
      geocodeTimer = setTimeout(() => {
        searchManualAddress(val);
      }, 450);
    });
  });

  document.querySelectorAll('.js-origin-search-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (geocodeTimer) clearTimeout(geocodeTimer);
      const input = form.querySelector('.js-origin-search-input');
      if (input) searchManualAddress(input.value);
    });
  });

  document.querySelectorAll('.js-nav-destination').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      navState.destinationId = e.target.value;
      document.querySelectorAll('.js-nav-destination').forEach((other) => {
        if (other !== e.target) other.value = navState.destinationId;
      });
      setDestinationHighlight(navState.destinationId || null);
    });
  });

  document.querySelectorAll('.js-transport-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      navState.transport = btn.dataset.profile || 'car';
      document.querySelectorAll('.js-transport-btn').forEach((b) => {
        const active = b.dataset.profile === navState.transport;
        b.classList.toggle('btn-softblue', active);
        b.classList.toggle('btn-light', !active);
      });
      if (navState.origin && navState.destinationId && navState.routes.length > 0) {
        calculateRoute();
      }
      if (navState.activeTab === 'terdekat' && navState.origin) {
        computeNearestFacilities();
      }
    });
  });

  document.querySelectorAll('.js-btn-show-route').forEach((btn) => {
    btn.addEventListener('click', () => {
      calculateRoute();
      closeMobileDrawer();
    });
  });

  document.querySelectorAll('.js-btn-clear-route').forEach((btn) => {
    btn.addEventListener('click', () => clearRoute());
  });

  document.querySelectorAll('.js-nearest-find-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!navState.origin) {
        requestCurrentLocation(() => computeNearestFacilities());
      } else {
        computeNearestFacilities();
      }
    });
  });

  document.querySelectorAll('.js-nearest-cat').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      navState.nearestCategory = e.target.value;
      document.querySelectorAll('.js-nearest-cat').forEach((o) => {
        if (o !== e.target) o.value = navState.nearestCategory;
      });
      renderNearestList();
    });
  });

  document.querySelectorAll('.js-nearest-sort').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      navState.nearestSort = e.target.value;
      document.querySelectorAll('.js-nearest-sort').forEach((o) => {
        if (o !== e.target) o.value = navState.nearestSort;
      });
      renderNearestList();
    });
  });

  // Live Tracking floating banner controls
  const followToggle = document.getElementById('trackingFollowToggle');
  if (followToggle) {
    followToggle.addEventListener('change', () => {
      navState.followGps = followToggle.checked;
    });
  }
  const stopBannerBtn = document.getElementById('trackingStopBtn');
  if (stopBannerBtn) {
    stopBannerBtn.addEventListener('click', () => stopLiveTracking());
  }

  // Populate destination dropdown once facilities are loaded
  window.WEBGIS_MAP_API.onReady((facilities) => {
    document.querySelectorAll('.js-nav-destination').forEach((sel) => {
      sel.innerHTML = '<option value="">-- Pilih fasilitas kesehatan tujuan --</option>';
      facilities.forEach((f) => {
        const opt = document.createElement('option');
        opt.value = String(f.id_fasilitas);
        opt.textContent = `${f.nama_fasilitas} (${f.jenis_fasilitas})`;
        sel.appendChild(opt);
      });
      if (navState.destinationId) {
        sel.value = navState.destinationId;
      }
    });
    renderNearestList();
  });

  window.WEBGIS_NAV_API = {
    selectDestination,
    clearRoute,
    switchTab,
    computeNearestFacilities,
  };
})();
