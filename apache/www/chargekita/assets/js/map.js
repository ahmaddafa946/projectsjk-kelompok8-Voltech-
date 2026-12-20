'use strict';

(function initChargeKitaMaps() {
  const YOGYA_CENTER = [-7.7956, 110.3695];
  const YOGYA_ZOOM = 13;
  const API_URL = 'api/public-stations.php';

  function fetchStationsData() {
    return fetch(API_URL, {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
      cache: 'no-store'
    }).then(function (res) {
      return res.json().then(function (payload) {
        if (!res.ok || !payload || payload.ok !== true) {
          throw new Error((payload && payload.message) ? payload.message : 'Gagal memuat data stasiun.');
        }
        return Array.isArray(payload.stations) ? payload.stations : [];
      });
    });
  }

  function createTileLayer() {
    return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    });
  }

  function createSvgIcon(kind) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', '15');
    svg.setAttribute('height', '15');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2.2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');

    if (kind === 'BATTERY_SWAP') {
      const rect = document.createElementNS(ns, 'rect');
      rect.setAttribute('x', '2');
      rect.setAttribute('y', '7');
      rect.setAttribute('width', '17');
      rect.setAttribute('height', '10');
      rect.setAttribute('rx', '2');
      const tip = document.createElementNS(ns, 'path');
      tip.setAttribute('d', 'M22 11v2');
      svg.appendChild(rect);
      svg.appendChild(tip);
    } else {
      const bolt = document.createElementNS(ns, 'path');
      bolt.setAttribute('d', 'M13 2 4 14h7l-1 8 10-12h-7l0-8Z');
      svg.appendChild(bolt);
    }
    return svg;
  }

  function buildMarkerIcon(station, isSelected) {
    const isSwap = station.jenis_stasiun === 'BATTERY_SWAP';
    const pinClass = isSwap ? 'ck-pin ck-pin--swap' : 'ck-pin ck-pin--spklu';
    const selClass = isSelected ? ' is-selected' : '';
    const glyphSvg = isSwap
      ? '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="17" height="10" rx="2"/><path d="M22 11v2"/></svg>'
      : '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/></svg>';

    const safeShort = ['OK', 'USE', 'OFF', 'MTN'].includes(station.status_short) ? station.status_short : 'OK';
    const safeKey = ['tersedia', 'digunakan', 'offline', 'perawatan'].includes(station.status_key) ? station.status_key : 'tersedia';

    const html =
      '<div class="' + pinClass + selClass + '">' +
        '<span class="ck-pin__glyph">' + glyphSvg + '</span>' +
        '<span class="ck-pin__tag ck-pin__tag--' + safeKey + '">' + safeShort + '</span>' +
      '</div>';

    return L.divIcon({
      className: 'ck-marker-wrap',
      html: html,
      iconSize: [68, 36],
      iconAnchor: [34, 34],
      popupAnchor: [0, -32]
    });
  }

  function buildPopupNode(station, isPreview) {
    const wrap = document.createElement('div');
    wrap.className = 'ck-popup';

    const head = document.createElement('div');
    head.className = 'ck-popup__head';

    const typeEl = document.createElement('span');
    typeEl.className = 'ck-popup__type';
    typeEl.textContent = station.jenis_label;

    const statusBadge = document.createElement('span');
    statusBadge.className = 'st-badge st-badge--' + station.status_key;
    statusBadge.textContent = station.status_label;

    head.appendChild(typeEl);
    head.appendChild(statusBadge);

    const title = document.createElement('h3');
    title.className = 'ck-popup__title';
    title.textContent = station.nama_stasiun;

    const addr = document.createElement('p');
    addr.className = 'ck-popup__addr';
    const fullAddr = [station.alamat, station.kota].filter(Boolean).join(', ');
    addr.textContent = fullAddr || 'Alamat belum tercatat';

    const rows = document.createElement('div');
    rows.className = 'ck-popup__rows';

    const addRow = function (label, value) {
      const r = document.createElement('div');
      r.className = 'ck-popup__row';
      const l = document.createElement('span');
      l.textContent = label;
      const v = document.createElement('strong');
      v.textContent = value;
      r.appendChild(l);
      r.appendChild(v);
      rows.appendChild(r);
    };

    addRow('Status operasional', station.status_operasional);
    addRow('Status ketersediaan', station.status_ketersediaan);
    if (!isPreview && station.waktu_update) {
      addRow('Diperbarui', station.waktu_update);
    }

    wrap.appendChild(head);
    wrap.appendChild(title);
    wrap.appendChild(addr);
    wrap.appendChild(rows);

    if (isPreview) {
      const link = document.createElement('a');
      link.className = 'ck-popup__more';
      link.href = 'map.html?from=public&select=' + encodeURIComponent(String(station.id));
      link.textContent = 'Lihat di Peta Lengkap \u2192';
      wrap.appendChild(link);
    }

    return wrap;
  }

  function initPreviewMode(previewEl) {
    if (typeof L === 'undefined') return;

    const map = L.map(previewEl, {
      center: YOGYA_CENTER,
      zoom: 12,
      zoomControl: false,
      scrollWheelZoom: false,
      minZoom: 9,
      maxZoom: 18
    });

    createTileLayer().addTo(map);
    const layer = L.layerGroup().addTo(map);

    const btnIn = document.getElementById('previewZoomIn');
    const btnOut = document.getElementById('previewZoomOut');
    const btnReset = document.getElementById('previewResetYogya');
    const noticeEl = document.getElementById('previewMapNotice');
    const spkluCntEl = document.getElementById('previewSpkluCount');
    const swapCntEl = document.getElementById('previewSwapCount');

    if (btnIn) btnIn.addEventListener('click', function () { map.zoomIn(); });
    if (btnOut) btnOut.addEventListener('click', function () { map.zoomOut(); });
    if (btnReset) btnReset.addEventListener('click', function () { map.flyTo(YOGYA_CENTER, 12, { duration: 0.55 }); });

    fetchStationsData()
      .then(function (stations) {
        let spkluCount = 0;
        let swapCount = 0;
        const bounds = [];

        stations.forEach(function (st) {
          if (st.jenis_stasiun === 'BATTERY_SWAP') {
            swapCount += 1;
          } else {
            spkluCount += 1;
          }

          if (st.has_valid_coords) {
            const marker = L.marker([st.latitude, st.longitude], {
              icon: buildMarkerIcon(st, false),
              title: st.nama_stasiun
            });
            marker.bindPopup(buildPopupNode(st, true), { maxWidth: 270 });
            layer.addLayer(marker);
            bounds.push([st.latitude, st.longitude]);
          }
        });

        if (spkluCntEl) spkluCntEl.textContent = String(spkluCount);
        if (swapCntEl) swapCntEl.textContent = String(swapCount);

        if (bounds.length > 1) {
          map.fitBounds(bounds, { padding: [44, 44], maxZoom: 14 });
          if (noticeEl) noticeEl.hidden = true;
        } else if (bounds.length === 1) {
          map.setView(bounds[0], 14);
          if (noticeEl) noticeEl.hidden = true;
        } else if (noticeEl) {
          noticeEl.textContent = stations.length === 0
            ? 'Data lokasi stasiun belum tersedia di database.'
            : 'Stasiun terdaftar belum memiliki koordinat peta.';
          noticeEl.hidden = false;
        }
      })
      .catch(function () {
        if (noticeEl) {
          noticeEl.textContent = 'Data lokasi stasiun belum dapat dimuat saat ini.';
          noticeEl.hidden = false;
        }
      });

    window.addEventListener('resize', function () {
      map.invalidateSize();
    });
  }

  function initFullMapMode(fullMapEl) {
    if (typeof L === 'undefined') return;

    const CONTEXT_ALLOWLIST = Object.freeze({
      public: {
        mode: 'public',
        label: 'Peta Lokasi',
        eyebrow: 'Peta Lokasi \u00B7 Akses Publik',
        title: 'Temukan Stasiun Terdekat',
        desc: 'Jelajahi titik lokasi SPKLU dan Battery Swap ChargeKita di wilayah D.I. Yogyakarta.',
        regionSub: 'Jaringan SPKLU & Battery Swap',
        docTitle: 'ChargeKita \u2014 Peta Lokasi SPKLU & Battery Swap Yogyakarta'
      },
      operator: {
        mode: 'operator',
        label: 'Peta Jaringan',
        eyebrow: 'Ruang Kerja \u00B7 Peta Jaringan',
        title: 'Peta Jaringan Stasiun',
        desc: 'Pantau sebaran lokasi serta status operasional SPKLU dan Battery Swap di D.I. Yogyakarta.',
        regionSub: 'Peta Jaringan \u00B7 Operator Pusat',
        docTitle: 'ChargeKita \u2014 Peta Jaringan (Operator Pusat)'
      },
      reports: {
        mode: 'reports',
        label: 'Peta Jaringan',
        eyebrow: 'Ruang Kerja \u00B7 Peta Jaringan',
        title: 'Peta Jaringan Stasiun',
        desc: 'Pantau sebaran lokasi serta status operasional SPKLU dan Battery Swap di D.I. Yogyakarta.',
        regionSub: 'Peta Jaringan \u00B7 Operator Pusat',
        docTitle: 'ChargeKita \u2014 Peta Jaringan (Riwayat & Laporan)'
      }
    });

    const urlParams = new URLSearchParams(window.location.search);
    const rawFrom = (urlParams.get('from') || '').trim().toLowerCase();
    const ctx = Object.prototype.hasOwnProperty.call(CONTEXT_ALLOWLIST, rawFrom)
      ? CONTEXT_ALLOWLIST[rawFrom]
      : CONTEXT_ALLOWLIST.public;

    const preselectParam = urlParams.get('select');
    const initialSelectId = preselectParam && /^\d+$/.test(preselectParam) ? parseInt(preselectParam, 10) : null;

    const barPublic = document.getElementById('contextBarPublic');
    const barOperator = document.getElementById('contextBarOperator');
    const opContextLabel = document.getElementById('operatorContextLabel');
    const opActivePill = document.getElementById('operatorActiveMapPill');
    const dirEyebrow = document.getElementById('directoryEyebrow');
    const dirTitle = document.getElementById('directoryTitle');
    const dirDesc = document.getElementById('directoryDesc');
    const regionSubLabel = document.getElementById('regionSubLabel');

    document.body.dataset.context = ctx.mode;
    document.title = ctx.docTitle;
    if (dirEyebrow) dirEyebrow.textContent = ctx.eyebrow;
    if (dirTitle) dirTitle.textContent = ctx.title;
    if (dirDesc) dirDesc.textContent = ctx.desc;
    if (regionSubLabel) regionSubLabel.textContent = ctx.regionSub;

    if (ctx.mode === 'operator' || ctx.mode === 'reports') {
      if (barPublic) barPublic.hidden = true;
      if (barOperator) barOperator.hidden = false;
      if (opContextLabel) opContextLabel.textContent = ctx.label;
      if (opActivePill) opActivePill.setAttribute('href', 'map.html?from=' + ctx.mode);
    } else {
      if (barPublic) barPublic.hidden = false;
      if (barOperator) barOperator.hidden = true;
    }

    const searchInput = document.getElementById('stationSearch');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const typeButtons = Array.from(document.querySelectorAll('.type-pill'));
    const statusButtons = Array.from(document.querySelectorAll('.status-pill'));
    const resetFiltersBtn = document.getElementById('resetFiltersBtn');
    const countEl = document.getElementById('stationCount');
    const dbBadgeEl = document.getElementById('dbStatusBadge');
    const listEl = document.getElementById('stationList');
    const statePanel = document.getElementById('statePanel');
    const toastEl = document.getElementById('mapToast');

    const directoryPanel = document.getElementById('directoryPanel');
    const sheetToggle = document.getElementById('mobileSheetToggle');
    const sheetToggleLabel = document.getElementById('sheetToggleLabel');

    const btnZoomIn = document.getElementById('btnZoomIn');
    const btnZoomOut = document.getElementById('btnZoomOut');
    const btnResetYogya = document.getElementById('btnResetYogya');
    const btnLocateUser = document.getElementById('btnLocateUser');

    let allStations = [];
    let activeType = 'ALL';
    let activeStatus = '';
    let selectedId = null;
    let userLocationMarker = null;
    let toastTimer = null;

    const markerCache = new Map();
    const cardCache = new Map();

    const map = L.map(fullMapEl, {
      center: YOGYA_CENTER,
      zoom: YOGYA_ZOOM,
      zoomControl: false,
      minZoom: 9,
      maxZoom: 19
    });

    createTileLayer().addTo(map);
    const markerLayer = L.layerGroup().addTo(map);

    function showToast(message) {
      if (!toastEl) return;
      toastEl.textContent = message;
      toastEl.hidden = false;
      if (toastTimer) window.clearTimeout(toastTimer);
      toastTimer = window.setTimeout(function () {
        toastEl.hidden = true;
      }, 3600);
    }

    function setSheetExpanded(expanded) {
      if (!directoryPanel || !sheetToggle) return;
      directoryPanel.classList.toggle('is-expanded', expanded);
      sheetToggle.setAttribute('aria-expanded', String(expanded));
      if (sheetToggleLabel) {
        sheetToggleLabel.textContent = expanded ? 'Tutup Daftar Stasiun' : 'Daftar & Filter Stasiun';
      }
    }

    if (sheetToggle) {
      sheetToggle.addEventListener('click', function () {
        const isExp = directoryPanel.classList.contains('is-expanded');
        setSheetExpanded(!isExp);
      });
    }

    function buildStationCard(station) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'station-card';
      btn.setAttribute('role', 'listitem');
      btn.dataset.stationId = String(station.id);

      const head = document.createElement('div');
      head.className = 'station-card__head';

      const titleWrap = document.createElement('div');
      titleWrap.className = 'station-card__title-wrap';

      const iconBox = document.createElement('span');
      iconBox.className = 'station-card__icon ' +
        (station.jenis_stasiun === 'BATTERY_SWAP' ? 'station-card__icon--swap' : 'station-card__icon--spklu');
      iconBox.setAttribute('aria-hidden', 'true');
      iconBox.appendChild(createSvgIcon(station.jenis_stasiun));

      const textCol = document.createElement('div');
      const nameEl = document.createElement('div');
      nameEl.className = 'station-card__name';
      nameEl.textContent = station.nama_stasiun;

      const addrEl = document.createElement('div');
      addrEl.className = 'station-card__address';
      addrEl.textContent = [station.alamat, station.kota].filter(Boolean).join(', ') || 'Lokasi belum dilengkapi';

      textCol.appendChild(nameEl);
      textCol.appendChild(addrEl);

      titleWrap.appendChild(iconBox);
      titleWrap.appendChild(textCol);

      const typeTag = document.createElement('span');
      typeTag.className = 'type-tag';
      typeTag.textContent = station.jenis_label;

      head.appendChild(titleWrap);
      head.appendChild(typeTag);

      const badges = document.createElement('div');
      badges.className = 'station-card__badges';

      const availBadge = document.createElement('span');
      availBadge.className = 'st-badge st-badge--' + station.status_key;
      const ind = document.createElement('span');
      ind.className = 'status-ind status-ind--' + station.status_key;
      ind.setAttribute('aria-hidden', 'true');
      const availTxt = document.createElement('span');
      availTxt.textContent = 'Ketersediaan: ' + station.status_ketersediaan;
      availBadge.appendChild(ind);
      availBadge.appendChild(availTxt);

      const opBadge = document.createElement('span');
      opBadge.className = 'st-badge st-badge--neutral';
      opBadge.textContent = 'Operasional: ' + station.status_operasional;

      badges.appendChild(availBadge);
      badges.appendChild(opBadge);

      if (!station.has_valid_coords) {
        const noCoord = document.createElement('span');
        noCoord.className = 'st-badge st-badge--neutral';
        noCoord.textContent = 'Koordinat belum tersedia';
        badges.appendChild(noCoord);
      }

      btn.appendChild(head);
      btn.appendChild(badges);

      btn.addEventListener('click', function () {
        selectStation(station.id, true);
      });

      return btn;
    }

    function renderStateBox(titleText, descText, actionLabel, actionCallback) {
      statePanel.innerHTML = '';

      const ns = 'http://www.w3.org/2000/svg';
      const svg = document.createElementNS(ns, 'svg');
      svg.setAttribute('viewBox', '0 0 72 56');
      svg.setAttribute('width', '68');
      svg.setAttribute('height', '52');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('aria-hidden', 'true');

      const bg = document.createElementNS(ns, 'rect');
      bg.setAttribute('x', '6');
      bg.setAttribute('y', '6');
      bg.setAttribute('width', '60');
      bg.setAttribute('height', '44');
      bg.setAttribute('rx', '12');
      bg.setAttribute('fill', '#EFF2EC');
      bg.setAttribute('stroke', '#E3E7E0');
      bg.setAttribute('stroke-width', '1.5');

      const pin = document.createElementNS(ns, 'path');
      pin.setAttribute('d', 'M36 40s-8-7.2-8-14a8 8 0 1 1 16 0c0 6.8-8 14-8 14Z');
      pin.setAttribute('fill', '#ECFCCB');
      pin.setAttribute('stroke', '#4D7C0F');
      pin.setAttribute('stroke-width', '1.8');

      const dot = document.createElementNS(ns, 'circle');
      dot.setAttribute('cx', '36');
      dot.setAttribute('cy', '26');
      dot.setAttribute('r', '2.8');
      dot.setAttribute('fill', '#111312');

      svg.appendChild(bg);
      svg.appendChild(pin);
      svg.appendChild(dot);

      const h = document.createElement('h2');
      h.className = 'state-box__title';
      h.textContent = titleText;

      const p = document.createElement('p');
      p.className = 'state-box__desc';
      p.textContent = descText;

      statePanel.appendChild(svg);
      statePanel.appendChild(h);
      statePanel.appendChild(p);

      if (actionLabel && typeof actionCallback === 'function') {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'state-box__btn';
        btn.textContent = actionLabel;
        btn.addEventListener('click', actionCallback);
        statePanel.appendChild(btn);
      }

      statePanel.hidden = false;
    }

    function updateMarkerVisualSelection(prevId, nextId) {
      [prevId, nextId].forEach(function (id) {
        if (id === null) return;
        const st = allStations.find(function (s) { return s.id === id; });
        const marker = markerCache.get(id);
        if (st && marker) {
          marker.setIcon(buildMarkerIcon(st, id === nextId));
          marker.setZIndexOffset(id === nextId ? 900 : 0);
        }
      });
    }

    function selectStation(stationId, fromCard) {
      const prevId = selectedId;
      selectedId = stationId;

      cardCache.forEach(function (cardEl, id) {
        cardEl.classList.toggle('is-selected', id === selectedId);
      });

      updateMarkerVisualSelection(prevId, selectedId);

      const station = allStations.find(function (s) { return s.id === selectedId; });
      if (!station) return;

      if (fromCard) {
        if (window.innerWidth <= 768) {
          setSheetExpanded(false);
        }
        if (station.has_valid_coords) {
          const marker = markerCache.get(station.id);
          map.flyTo([station.latitude, station.longitude], Math.max(map.getZoom(), 15), {
            duration: 0.65
          });
          if (marker) {
            marker.openPopup();
          }
        } else {
          showToast('Stasiun ini belum memiliki titik koordinat di peta.');
        }
      } else {
        const cardEl = cardCache.get(station.id);
        if (cardEl && !cardEl.hidden) {
          cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      }
    }

    function applyFilters() {
      const q = searchInput.value.trim().toLowerCase();
      clearSearchBtn.hidden = q.length === 0;

      const hasActiveFilter = q !== '' || activeType !== 'ALL' || activeStatus !== '';
      resetFiltersBtn.hidden = !hasActiveFilter;

      if (allStations.length === 0) {
        return;
      }

      let visibleCount = 0;

      allStations.forEach(function (st) {
        const matchType = activeType === 'ALL' || st.jenis_stasiun === activeType;
        const matchStatus = activeStatus === '' || st.status_key === activeStatus;
        const haystack = (st.nama_stasiun + ' ' + st.alamat + ' ' + st.kota + ' ' + st.jenis_label).toLowerCase();
        const matchQuery = q === '' || haystack.indexOf(q) !== -1;
        const visible = matchType && matchStatus && matchQuery;

        const cardEl = cardCache.get(st.id);
        if (cardEl) {
          cardEl.hidden = !visible;
        }

        const marker = markerCache.get(st.id);
        if (marker) {
          if (visible) {
            if (!markerLayer.hasLayer(marker)) {
              markerLayer.addLayer(marker);
            }
          } else if (markerLayer.hasLayer(marker)) {
            marker.closePopup();
            markerLayer.removeLayer(marker);
          }
        }

        if (visible) {
          visibleCount += 1;
        }
      });

      countEl.textContent = visibleCount + ' stasiun ditemukan';

      if (visibleCount === 0) {
        renderStateBox(
          'Stasiun tidak ditemukan',
          'Tidak ada lokasi SPKLU atau Battery Swap yang cocok dengan kata kunci atau filter Anda.',
          'Reset pencarian & filter',
          resetAllFilters
        );
      } else {
        statePanel.hidden = true;
      }
    }

    function resetAllFilters() {
      searchInput.value = '';
      activeType = 'ALL';
      activeStatus = '';
      typeButtons.forEach(function (b) {
        b.classList.toggle('is-active', b.dataset.type === 'ALL');
      });
      statusButtons.forEach(function (b) {
        b.classList.remove('is-active');
      });
      applyFilters();
    }

    function hydrateStations(stations) {
      allStations = stations;
      listEl.innerHTML = '';
      markerLayer.clearLayers();
      markerCache.clear();
      cardCache.clear();
      selectedId = null;

      if (stations.length === 0) {
        countEl.textContent = '0 stasiun terdaftar';
        renderStateBox(
          'Belum ada data stasiun terdaftar',
          'Basis data MariaDB saat ini belum berisi catatan stasiun SPKLU maupun Battery Swap di wilayah D.I. Yogyakarta.',
          null,
          null
        );
        return;
      }

      statePanel.hidden = true;
      const validBounds = [];

      stations.forEach(function (st) {
        const cardEl = buildStationCard(st);
        cardCache.set(st.id, cardEl);
        listEl.appendChild(cardEl);

        if (st.has_valid_coords) {
          const marker = L.marker([st.latitude, st.longitude], {
            icon: buildMarkerIcon(st, false),
            title: st.nama_stasiun
          });
          marker.bindPopup(buildPopupNode(st, false), { maxWidth: 290 });
          marker.on('click', function () {
            selectStation(st.id, false);
          });
          markerCache.set(st.id, marker);
          markerLayer.addLayer(marker);
          validBounds.push([st.latitude, st.longitude]);
        }
      });

      if (validBounds.length > 1) {
        map.fitBounds(validBounds, { padding: [56, 56], maxZoom: 15 });
      } else if (validBounds.length === 1) {
        map.setView(validBounds[0], 14);
      }

      applyFilters();

      if (initialSelectId !== null && cardCache.has(initialSelectId)) {
        selectStation(initialSelectId, true);
      }
    }

    function loadStationsFromDb() {
      countEl.textContent = 'Memuat stasiun...';
      dbBadgeEl.className = 'db-pill';
      dbBadgeEl.textContent = 'Memuat...';

      fetchStationsData()
        .then(function (stations) {
          dbBadgeEl.className = 'db-pill is-ok';
          dbBadgeEl.textContent = 'MariaDB aktif';
          hydrateStations(stations);
        })
        .catch(function (err) {
          allStations = [];
          listEl.innerHTML = '';
          markerLayer.clearLayers();
          countEl.textContent = 'Data tidak tersedia';
          dbBadgeEl.className = 'db-pill is-err';
          dbBadgeEl.textContent = 'Database offline';
          renderStateBox(
            'Basis data tidak dapat diakses',
            err && err.message ? err.message : 'Tidak dapat terhubung ke layanan MariaDB saat ini.',
            'Coba muat ulang',
            loadStationsFromDb
          );
        });
    }

    typeButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeType = btn.dataset.type || 'ALL';
        typeButtons.forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        applyFilters();
      });
    });

    statusButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const val = btn.dataset.status || '';
        activeStatus = activeStatus === val ? '' : val;
        statusButtons.forEach(function (b) {
          b.classList.toggle('is-active', b.dataset.status === activeStatus);
        });
        applyFilters();
      });
    });

    searchInput.addEventListener('input', applyFilters);

    clearSearchBtn.addEventListener('click', function () {
      searchInput.value = '';
      searchInput.focus();
      applyFilters();
    });

    resetFiltersBtn.addEventListener('click', resetAllFilters);

    if (btnZoomIn) btnZoomIn.addEventListener('click', function () { map.zoomIn(); });
    if (btnZoomOut) btnZoomOut.addEventListener('click', function () { map.zoomOut(); });
    if (btnResetYogya) {
      btnResetYogya.addEventListener('click', function () {
        map.flyTo(YOGYA_CENTER, YOGYA_ZOOM, { duration: 0.6 });
      });
    }

    if (btnLocateUser) {
      btnLocateUser.addEventListener('click', function () {
        if (!('geolocation' in navigator)) {
          showToast('Peramban tidak mendukung fitur geolokasi.');
          return;
        }
        showToast('Mencari lokasi Anda...');
        navigator.geolocation.getCurrentPosition(
          function (pos) {
            const coords = [pos.coords.latitude, pos.coords.longitude];
            if (userLocationMarker) {
              userLocationMarker.setLatLng(coords);
            } else {
              userLocationMarker = L.marker(coords, {
                icon: L.divIcon({
                  className: 'ck-marker-wrap',
                  html: '<div class="ck-user-dot" title="Lokasi Anda"></div>',
                  iconSize: [22, 22],
                  iconAnchor: [11, 11]
                })
              }).addTo(map).bindPopup('Lokasi Anda saat ini');
            }
            map.flyTo(coords, 14, { duration: 0.7 });
            showToast('Menampilkan lokasi Anda.');
          },
          function () {
            showToast('Izin lokasi ditolak atau lokasi tidak dapat ditemukan.');
          },
          { enableHighAccuracy: true, timeout: 8000 }
        );
      });
    }

    window.addEventListener('resize', function () {
      map.invalidateSize();
    });

    loadStationsFromDb();
  }

  const previewContainer = document.getElementById('landingMapPreview');
  if (previewContainer) {
    initPreviewMode(previewContainer);
  }

  const fullMapContainer = document.getElementById('yogyakartaMap');
  if (fullMapContainer) {
    initFullMapMode(fullMapContainer);
  }
})();
