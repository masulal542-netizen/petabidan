(function () {
  const pickerEl = document.getElementById('coordinatePickerMap');
  const latInput = document.getElementById('inputLatitude');
  const lngInput = document.getElementById('inputLongitude');
  if (!pickerEl || !latInput || !lngInput) return;

  const initLat = parseFloat(latInput.value) || -6.628985051248228;
  const initLng = parseFloat(lngInput.value) || 110.72580912784412;

  const map = L.map('coordinatePickerMap', {
    center: [initLat, initLng],
    zoom: 15,
  });

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(map);

  const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

  function syncInputs(lat, lng) {
    latInput.value = Number(lat).toFixed(14);
    lngInput.value = Number(lng).toFixed(14);
  }

  marker.on('dragend', () => {
    const pos = marker.getLatLng();
    syncInputs(pos.lat, pos.lng);
  });

  map.on('click', (e) => {
    marker.setLatLng(e.latlng);
    syncInputs(e.latlng.lat, e.latlng.lng);
  });

  function updateMarkerFromInputs() {
    const lat = parseFloat(latInput.value);
    const lng = parseFloat(lngInput.value);
    if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
      marker.setLatLng([lat, lng]);
      map.panTo([lat, lng]);
    }
  }

  latInput.addEventListener('change', updateMarkerFromInputs);
  lngInput.addEventListener('change', updateMarkerFromInputs);

  // Live preview foto fasilitas sebelum disimpan (maks. 2 MB, JPG/JPEG/PNG/WEBP)
  const fileInput = document.getElementById('inputFotoFasilitas');
  const previewWrap = document.getElementById('photoPreviewWrap');
  const previewImg = document.getElementById('photoPreviewImg');
  const previewErr = document.getElementById('photoPreviewError');
  let activeObjectUrl = null;

  if (fileInput && previewWrap && previewImg) {
    fileInput.addEventListener('change', () => {
      if (activeObjectUrl) {
        URL.revokeObjectURL(activeObjectUrl);
        activeObjectUrl = null;
      }
      if (previewErr) {
        previewErr.textContent = '';
        previewErr.classList.add('d-none');
      }
      const file = fileInput.files && fileInput.files[0];
      if (!file) {
        previewWrap.classList.add('d-none');
        previewImg.removeAttribute('src');
        return;
      }
      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowedTypes.includes(file.type)) {
        if (previewErr) {
          previewErr.textContent = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
          previewErr.classList.remove('d-none');
        }
        fileInput.value = '';
        previewWrap.classList.add('d-none');
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        if (previewErr) {
          previewErr.textContent = 'Ukuran foto melebihi batas maksimal 2 MB.';
          previewErr.classList.remove('d-none');
        }
        fileInput.value = '';
        previewWrap.classList.add('d-none');
        return;
      }
      activeObjectUrl = URL.createObjectURL(file);
      previewImg.src = activeObjectUrl;
      previewWrap.classList.remove('d-none');
    });
  }
})();
