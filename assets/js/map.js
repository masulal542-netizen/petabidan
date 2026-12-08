(function () {
  const cfg = window.WEBGIS_CONFIG || { baseUrl: '/webgis-bawu', focusId: null, routeToId: null };
  const mapEl = document.getElementById('webgisMap');
  if (!mapEl) return;

  const map = L.map('webgisMap', {
    center: [-6.605, 110.725],
    zoom: 11,
    zoomControl: false,
  });

  L.control.zoom({ position: 'bottomright' }).addTo(map);
  L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(map);

  const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(map);

  const cartoLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
    attribution: '&copy; OpenStreetMap &copy; CARTO',
    maxZoom: 19,
  });

  L.control.layers({ 'OpenStreetMap': osmLayer, 'Peta Terang': cartoLayer }, {}, { position: 'topright' }).addTo(map);

  const markersGroup = L.layerGroup().addTo(map);
  const markerMap = new Map();

  let allFacilities = [];
  let geoJepara = null;
  let geoKecamatan = null;
  let geoDesa = null;
  let jeparaLayer = null;
  let kecamatanLayer = null;
  let desaLayer = null;
  let highlightLayer = null;
  let destinationId = null;
  const readyCallbacks = [];

  const state = {
    q: '',
    jenis: 'Semua',
    idKecamatan: '',
    kecName: '',
    idDesa: '',
    desaName: '',
  };

  function norm(v) {
    return String(v || '')
      .toLowerCase()
      .replace(/^(kecamatan|kec\.|desa|kelurahan|kel\.|kabupaten|kab\.)\s+/i, '')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function resolvePhotoUrl(foto) {
    if (!foto) return null;
    const clean = String(foto).replace(/\\/g, '/').replace(/^\/+/, '').trim();
    if (!clean) return null;
    const base = clean.split('/').pop();
    if (!base) return null;
    if (clean.startsWith('fasilitas/')) {
      return `${cfg.baseUrl}/uploads/fasilitas/${encodeURIComponent(base)}`;
    }
    return `${cfg.baseUrl}/uploads/${encodeURIComponent(base)}`;
  }

  function createIcon(jenis, isDestination) {
    const isKlinik = jenis === 'Klinik';
    const fill = isDestination ? '#D9534F' : isKlinik ? '#2B72A3' : '#3D8471';
    const glyph = isDestination
      ? '<circle cx="16" cy="14" r="4.5" fill="#fff"/>'
      : isKlinik
      ? '<path d="M16 10v10M11 15h10" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
      : '<path d="M16 19.8s-4.6-2.9-4.6-6.2a2.6 2.6 0 0 1 4.6-1.6 2.6 2.6 0 0 1 4.6 1.6c0 3.3-4.6 6.2-4.6 6.2z" fill="#fff"/>';
    const size = isDestination ? [38, 46] : [34, 42];
    return L.divIcon({
      className: 'webgis-marker-pin',
      html: `<svg xmlns="http://www.w3.org/2000/svg" width="${size[0]}" height="${size[1]}" viewBox="0 0 32 40" fill="none"><ellipse cx="16" cy="37" rx="6" ry="2.2" fill="rgba(22,42,58,0.22)"/><path d="M16 2C9.373 2 4 7.373 4 14c0 8.5 12 22 12 22s12-13.5 12-22C28 7.373 22.627 2 16 2z" fill="${fill}" stroke="#fff" stroke-width="2.2"/>${glyph}</svg>`,
      iconSize: size,
      iconAnchor: [size[0] / 2, size[1] - 2],
      popupAnchor: [0, -(size[1] - 6)],
    });
  }

  function closeMobileDrawer() {
    const offcanvasEl = document.getElementById('mobileMapOffcanvas');
    if (offcanvasEl && window.bootstrap) {
      const inst = window.bootstrap.Offcanvas.getInstance(offcanvasEl);
      if (inst) inst.hide();
    }
  }

  function buildPopupNode(f) {
    const wrap = document.createElement('div');
    wrap.className = 'p-0';

    const photoWrap = document.createElement('div');
    photoWrap.className = 'popup-photo-wrap';
    const photoSrc = resolvePhotoUrl(f.foto);
    if (photoSrc) {
      const img = document.createElement('img');
      img.src = photoSrc;
      img.alt = f.nama_fasilitas;
      img.onerror = function () {
        photoWrap.innerHTML = '';
        const ph = document.createElement('div');
        ph.className = 'facility-photo-placeholder w-100 h-100';
        ph.innerHTML = '<i class="bi bi-image fs-5"></i><span>Foto belum tersedia</span>';
        photoWrap.appendChild(ph);
      };
      photoWrap.appendChild(img);
    } else {
      const ph = document.createElement('div');
      ph.className = 'facility-photo-placeholder w-100 h-100';
      ph.innerHTML = '<i class="bi bi-image fs-5"></i><span>Foto belum tersedia</span>';
      photoWrap.appendChild(ph);
    }
    wrap.appendChild(photoWrap);

    const meta = document.createElement('div');
    meta.className = 'small fw-semibold ' + (f.jenis_fasilitas === 'Klinik' ? 'text-softblue' : 'text-sage');
    meta.textContent = `${f.jenis_fasilitas} · Desa ${f.nama_desa}`;
    wrap.appendChild(meta);

    const h = document.createElement('div');
    h.className = 'fw-bold text-ink mt-1';
    h.textContent = f.nama_fasilitas;
    wrap.appendChild(h);

    const addr = document.createElement('div');
    addr.className = 'small text-muted mt-1';
    addr.textContent = f.alamat ? f.alamat : 'Alamat belum diisi oleh administrator';
    wrap.appendChild(addr);

    if (f.informasi_layanan) {
      const svc = document.createElement('div');
      svc.className = 'small text-ink mt-1';
      svc.textContent = `Layanan: ${f.informasi_layanan}`;
      wrap.appendChild(svc);
    }

    const coord = document.createElement('div');
    coord.className = 'small font-mono-tabular text-muted mt-1';
    coord.textContent = `${f.latitude}, ${f.longitude}`;
    wrap.appendChild(coord);

    const actions = document.createElement('div');
    actions.className = 'd-flex gap-2 mt-2';

    const detailLink = document.createElement('a');
    detailLink.href = `${cfg.baseUrl}/pages/detail.php?id=${encodeURIComponent(f.id_fasilitas)}`;
    detailLink.className = 'btn btn-outline-secondary btn-sm flex-fill';
    detailLink.textContent = 'Lihat Detail';
    actions.appendChild(detailLink);

    const routeBtn = document.createElement('button');
    routeBtn.type = 'button';
    routeBtn.className = 'btn btn-softblue btn-sm flex-fill';
    routeBtn.textContent = 'Buat Rute';
    routeBtn.addEventListener('click', () => {
      if (window.WEBGIS_NAV_API && typeof window.WEBGIS_NAV_API.selectDestination === 'function') {
        window.WEBGIS_NAV_API.selectDestination(Number(f.id_fasilitas), true);
      }
      map.closePopup();
    });
    actions.appendChild(routeBtn);

    wrap.appendChild(actions);
    return wrap;
  }

  function getFilteredFacilities() {
    const q = state.q.trim().toLowerCase();
    return allFacilities.filter((f) => {
      if (state.jenis !== 'Semua' && f.jenis_fasilitas !== state.jenis) return false;
      if (state.idKecamatan && String(f.id_kecamatan) !== String(state.idKecamatan)) return false;
      if (state.idDesa && String(f.id_desa) !== String(state.idDesa)) return false;
      if (!q) return true;
      return (
        f.nama_fasilitas.toLowerCase().includes(q) ||
        String(f.alamat || '').toLowerCase().includes(q) ||
        String(f.nama_desa || '').toLowerCase().includes(q)
      );
    });
  }

  function focusFacility(id, openPopup = true) {
    const target = allFacilities.find((x) => Number(x.id_fasilitas) === Number(id));
    if (!target) return;
    map.flyTo([Number(target.latitude), Number(target.longitude)], 16, { duration: 0.6 });
    const m = markerMap.get(Number(target.id_fasilitas));
    if (m && openPopup) {
      setTimeout(() => m.openPopup(), 320);
    }
    closeMobileDrawer();
  }

  function renderMarkersAndLists() {
    const list = getFilteredFacilities();
    markersGroup.clearLayers();
    markerMap.clear();

    list.forEach((f) => {
      const isDest = destinationId !== null && Number(f.id_fasilitas) === Number(destinationId);
      const m = L.marker([Number(f.latitude), Number(f.longitude)], {
        icon: createIcon(f.jenis_fasilitas, isDest),
        zIndexOffset: isDest ? 500 : 0,
      });
      m.bindPopup(buildPopupNode(f), { maxWidth: 290 });
      m.addTo(markersGroup);
      markerMap.set(Number(f.id_fasilitas), m);
    });

    document.querySelectorAll('.js-facility-count').forEach((el) => {
      el.textContent = String(list.length);
    });

    document.querySelectorAll('.js-facility-list').forEach((container) => {
      container.innerHTML = '';
      if (list.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'p-4 text-center small text-muted';
        empty.textContent = 'Tidak ada fasilitas yang sesuai filter.';
        container.appendChild(empty);
        return;
      }
      list.forEach((f) => {
        const item = document.createElement('div');
        item.className = 'facility-list-item';

        const meta = document.createElement('div');
        meta.className = 'small fw-semibold ' + (f.jenis_fasilitas === 'Klinik' ? 'text-softblue' : 'text-sage');
        meta.textContent = `${f.jenis_fasilitas} · Desa ${f.nama_desa}`;

        const title = document.createElement('div');
        title.className = 'fw-semibold text-ink mt-1';
        title.textContent = f.nama_fasilitas;

        const coords = document.createElement('div');
        coords.className = 'small font-mono-tabular text-muted mt-1';
        coords.textContent = `${Number(f.latitude).toFixed(6)}, ${Number(f.longitude).toFixed(6)}`;

        const actionRow = document.createElement('div');
        actionRow.className = 'd-flex gap-2 mt-2';

        const focusBtn = document.createElement('button');
        focusBtn.type = 'button';
        focusBtn.className = 'btn btn-outline-secondary btn-sm py-1 px-2';
        focusBtn.textContent = 'Lihat di Peta';
        focusBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          focusFacility(Number(f.id_fasilitas), true);
        });

        const routeBtn = document.createElement('button');
        routeBtn.type = 'button';
        routeBtn.className = 'btn btn-softblue btn-sm py-1 px-2';
        routeBtn.textContent = 'Buat Rute';
        routeBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          if (window.WEBGIS_NAV_API && typeof window.WEBGIS_NAV_API.selectDestination === 'function') {
            window.WEBGIS_NAV_API.selectDestination(Number(f.id_fasilitas), true);
          }
        });

        actionRow.appendChild(focusBtn);
        actionRow.appendChild(routeBtn);

        item.appendChild(meta);
        item.appendChild(title);
        item.appendChild(coords);
        item.appendChild(actionRow);

        item.addEventListener('click', () => {
          focusFacility(Number(f.id_fasilitas), true);
        });

        container.appendChild(item);
      });
    });
  }

  function fitMainlandJepara() {
    if (geoKecamatan && geoKecamatan.features && geoKecamatan.features.length) {
      const mainland = geoKecamatan.features.filter(
        (f) => norm(f.properties.kecamatan || f.properties.district) !== 'karimunjawa'
      );
      if (mainland.length) {
        map.fitBounds(L.geoJSON({ type: 'FeatureCollection', features: mainland }).getBounds(), { padding: [24, 24] });
        return;
      }
    }
    if (jeparaLayer) {
      map.fitBounds(jeparaLayer.getBounds(), { padding: [24, 24] });
    } else {
      map.setView([-6.605, 110.725], 11);
    }
  }

  function updateBoundaryHighlight() {
    if (highlightLayer) {
      map.removeLayer(highlightLayer);
      highlightLayer = null;
    }
    const noticeEl = document.getElementById('boundaryNotice');
    if (noticeEl) noticeEl.classList.add('d-none');

    if (state.desaName && state.kecName && geoDesa) {
      const match = geoDesa.features.find(
        (f) =>
          norm(f.properties.desa || f.properties.village) === norm(state.desaName) &&
          norm(f.properties.kecamatan || f.properties.district) === norm(state.kecName)
      );
      if (match) {
        highlightLayer = L.geoJSON(match, {
          style: { color: '#2B6E5D', weight: 3, fillColor: '#4E8D7C', fillOpacity: 0.14 },
        }).addTo(map);
        map.fitBounds(highlightLayer.getBounds(), { padding: [40, 40], maxZoom: 15 });
      } else if (noticeEl) {
        noticeEl.textContent = `Batas GeoJSON untuk Desa ${state.desaName} belum tersedia.`;
        noticeEl.classList.remove('d-none');
      }
      return;
    }

    if (state.kecName && geoKecamatan) {
      const match = geoKecamatan.features.find(
        (f) => norm(f.properties.kecamatan || f.properties.district) === norm(state.kecName)
      );
      if (match) {
        highlightLayer = L.geoJSON(match, {
          style: { color: '#2B72A3', weight: 2.8, fillColor: '#3B82A6', fillOpacity: 0.1 },
        }).addTo(map);
        map.fitBounds(highlightLayer.getBounds(), { padding: [32, 32], maxZoom: 14 });
      }
    }
  }

  function syncDesaDropdowns(idKec) {
    document.querySelectorAll('.js-filter-desa').forEach((sel) => {
      sel.innerHTML = '';
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = idKec ? 'Semua Desa di Kecamatan ini' : 'Pilih kecamatan dahulu';
      sel.appendChild(opt);
      sel.disabled = !idKec;
    });
    if (!idKec) return;
    fetch(`${cfg.baseUrl}/api/desa.php?id_kecamatan=${encodeURIComponent(idKec)}`)
      .then((r) => r.json())
      .then((rows) => {
        document.querySelectorAll('.js-filter-desa').forEach((sel) => {
          rows.forEach((d) => {
            const o = document.createElement('option');
            o.value = String(d.id_desa);
            o.dataset.name = d.nama_desa;
            o.textContent = `Desa ${d.nama_desa}`;
            sel.appendChild(o);
          });
        });
      });
  }

  // Bind filter controls (synced between desktop sidebar & mobile bottom sheet)
  document.querySelectorAll('.js-search-input').forEach((inp) => {
    inp.addEventListener('input', (e) => {
      state.q = e.target.value;
      document.querySelectorAll('.js-search-input').forEach((other) => {
        if (other !== e.target) other.value = state.q;
      });
      renderMarkersAndLists();
    });
  });

  document.querySelectorAll('.js-filter-jenis').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.jenis = btn.dataset.jenis || 'Semua';
      document.querySelectorAll('.js-filter-jenis').forEach((b) => {
        const active = (b.dataset.jenis || 'Semua') === state.jenis;
        b.classList.toggle('btn-softblue', active);
        b.classList.toggle('btn-light', !active);
      });
      renderMarkersAndLists();
    });
  });

  document.querySelectorAll('.js-filter-kecamatan').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      const val = e.target.value;
      const opt = e.target.options[e.target.selectedIndex];
      state.idKecamatan = val;
      state.kecName = val ? opt.dataset.name || '' : '';
      state.idDesa = '';
      state.desaName = '';
      document.querySelectorAll('.js-filter-kecamatan').forEach((other) => {
        if (other !== e.target) other.value = val;
      });
      syncDesaDropdowns(val);
      renderMarkersAndLists();
      if (val) {
        updateBoundaryHighlight();
      } else {
        if (highlightLayer) {
          map.removeLayer(highlightLayer);
          highlightLayer = null;
        }
        fitMainlandJepara();
      }
    });
  });

  document.querySelectorAll('.js-filter-desa').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      const val = e.target.value;
      const opt = e.target.options[e.target.selectedIndex];
      state.idDesa = val;
      state.desaName = val ? opt.dataset.name || '' : '';
      document.querySelectorAll('.js-filter-desa').forEach((other) => {
        if (other !== e.target) other.value = val;
      });
      renderMarkersAndLists();
      updateBoundaryHighlight();
    });
  });

  document.querySelectorAll('.js-reset-map').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.q = '';
      state.jenis = 'Semua';
      state.idKecamatan = '';
      state.kecName = '';
      state.idDesa = '';
      state.desaName = '';
      document.querySelectorAll('.js-search-input').forEach((el) => (el.value = ''));
      document.querySelectorAll('.js-filter-kecamatan').forEach((el) => (el.value = ''));
      syncDesaDropdowns('');
      document.querySelectorAll('.js-filter-jenis').forEach((b) => {
        const active = b.dataset.jenis === 'Semua';
        b.classList.toggle('btn-softblue', active);
        b.classList.toggle('btn-light', !active);
      });
      if (highlightLayer) {
        map.removeLayer(highlightLayer);
        highlightLayer = null;
      }
      if (window.WEBGIS_NAV_API && typeof window.WEBGIS_NAV_API.clearRoute === 'function') {
        window.WEBGIS_NAV_API.clearRoute();
      }
      map.closePopup();
      renderMarkersAndLists();
      fitMainlandJepara();
    });
  });

  // Layer boundary toggles
  const toggleJepara = document.getElementById('toggleLayerJepara');
  const toggleKec = document.getElementById('toggleLayerKecamatan');
  const toggleDesa = document.getElementById('toggleLayerDesa');

  if (toggleJepara) {
    toggleJepara.addEventListener('change', () => {
      if (!jeparaLayer) return;
      toggleJepara.checked ? jeparaLayer.addTo(map) : map.removeLayer(jeparaLayer);
    });
  }
  if (toggleKec) {
    toggleKec.addEventListener('change', () => {
      if (!kecamatanLayer) return;
      toggleKec.checked ? kecamatanLayer.addTo(map) : map.removeLayer(kecamatanLayer);
    });
  }
  if (toggleDesa) {
    toggleDesa.addEventListener('change', () => {
      if (!desaLayer) return;
      toggleDesa.checked ? desaLayer.addTo(map) : map.removeLayer(desaLayer);
    });
  }

  // Expose API for navigation.js
  window.WEBGIS_MAP_API = {
    map,
    cfg,
    getFacilities: () => allFacilities.slice(),
    focusFacility,
    resolvePhotoUrl,
    closeMobileDrawer,
    setDestinationHighlight: (id) => {
      destinationId = id !== null && id !== '' ? Number(id) : null;
      renderMarkersAndLists();
    },
    onReady: (cb) => {
      if (allFacilities.length > 0) {
        cb(allFacilities);
      } else {
        readyCallbacks.push(cb);
      }
    },
  };

  // Load API facilities & GeoJSON layers
  Promise.all([
    fetch(`${cfg.baseUrl}/api/fasilitas.php`).then((r) => r.json()),
    fetch(`${cfg.baseUrl}/geojson/jepara.geojson`).then((r) => r.json()).catch(() => ({ type: 'FeatureCollection', features: [] })),
    fetch(`${cfg.baseUrl}/geojson/kecamatan.geojson`).then((r) => r.json()).catch(() => ({ type: 'FeatureCollection', features: [] })),
    fetch(`${cfg.baseUrl}/geojson/desa.geojson`).then((r) => r.json()).catch(() => ({ type: 'FeatureCollection', features: [] })),
  ]).then(([facData, jGeo, kGeo, dGeo]) => {
    allFacilities = Array.isArray(facData) ? facData : [];
    geoJepara = jGeo;
    geoKecamatan = kGeo;
    geoDesa = dGeo;

    if (jGeo.features && jGeo.features.length) {
      jeparaLayer = L.geoJSON(jGeo, {
        style: { color: '#3B82A6', weight: 2.2, fillColor: '#3B82A6', fillOpacity: 0.03 },
      }).addTo(map);
    }
    if (kGeo.features && kGeo.features.length) {
      kecamatanLayer = L.geoJSON(kGeo, {
        style: { color: '#4E8D7C', weight: 1.2, fillColor: '#4E8D7C', fillOpacity: 0.03 },
        onEachFeature: (f, l) => l.bindTooltip(`Kec. ${f.properties.kecamatan || f.properties.district || ''}`, { sticky: true }),
      }).addTo(map);
    }
    if (dGeo.features && dGeo.features.length) {
      desaLayer = L.geoJSON(dGeo, {
        style: { color: '#5B9A8B', weight: 1, dashArray: '4 3', fillColor: '#5B9A8B', fillOpacity: 0.03 },
        onEachFeature: (f, l) => l.bindTooltip(`Desa ${f.properties.desa || f.properties.village || ''}`, { sticky: true }),
      });
    }

    renderMarkersAndLists();

    readyCallbacks.forEach((cb) => {
      try {
        cb(allFacilities);
      } catch (err) {
        console.error(err);
      }
    });

    if (cfg.routeToId && window.WEBGIS_NAV_API && typeof window.WEBGIS_NAV_API.selectDestination === 'function') {
      window.WEBGIS_NAV_API.selectDestination(Number(cfg.routeToId), true);
      const target = allFacilities.find((x) => Number(x.id_fasilitas) === Number(cfg.routeToId));
      if (target) {
        map.setView([Number(target.latitude), Number(target.longitude)], 15);
      }
      return;
    }

    if (cfg.focusId) {
      const target = allFacilities.find((x) => Number(x.id_fasilitas) === Number(cfg.focusId));
      if (target) {
        map.setView([Number(target.latitude), Number(target.longitude)], 16);
        const m = markerMap.get(Number(target.id_fasilitas));
        if (m) setTimeout(() => m.openPopup(), 250);
        return;
      }
    }
    fitMainlandJepara();
  });
})();
