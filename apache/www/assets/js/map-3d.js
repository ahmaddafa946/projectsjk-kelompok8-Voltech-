(function () {
  "use strict";

  const stageEl = document.getElementById("ckMap3dCanvas");
  if (!stageEl) {
    return;
  }

  const YOGYA_CENTER = [110.3765, -7.7875];
  const DEFAULT_ZOOM = 13.4;
  const DEFAULT_PITCH_3D = 56;
  const DEFAULT_BEARING_3D = -18;

  const configuredVectorStyle = stageEl.getAttribute("data-style-3d") || "https://tiles.openfreemap.org/styles/dark";
  const apiEndpoint = stageEl.getAttribute("data-api-url") || "api/public-stations.php";
  const urlParams = new URLSearchParams(window.location.search);
  const initialSelectParam = urlParams.get("select");
  const initialSelectId = initialSelectParam && /^\d+$/.test(initialSelectParam) ? Number(initialSelectParam) : null;

  const RASTER_FALLBACK_STYLE = {
    version: 8,
    name: "ChargeKita 2D Fallback OSM",
    sources: {
      osm_raster: {
        type: "raster",
        tiles: ["https://tile.openstreetmap.org/{z}/{x}/{y}.png"],
        tileSize: 256,
        attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\" target=\"_blank\" rel=\"noopener\">OpenStreetMap</a> contributors"
      }
    },
    layers: [
      {
        id: "ck-osm-raster-layer",
        type: "raster",
        source: "osm_raster",
        minzoom: 0,
        maxzoom: 19,
        paint: {
          "raster-saturation": -0.35,
          "raster-brightness-max": 0.82,
          "raster-contrast": 0.12
        }
      }
    ]
  };

  const searchInput = document.getElementById("stationSearch");
  const clearSearchBtn = document.getElementById("clearSearchBtn");
  const typeFilterRow = document.getElementById("typeFilterRow");
  const statusFilterRow = document.getElementById("statusFilterRow");
  const resetFiltersBtn = document.getElementById("resetFiltersBtn");
  const countEl = document.getElementById("stationCount");
  const listEl = document.getElementById("stationList");
  const emptyEl = document.getElementById("emptyState");
  const dbBadgeEl = document.getElementById("mapDbBadge");
  const modeTagEl = document.getElementById("mapModeTag");
  const telemetryEl = document.getElementById("cameraTelemetry");
  const toastEl = document.getElementById("mapToast");

  const btnToggle3d = document.getElementById("btnToggle3d");
  const btnRotateLeft = document.getElementById("btnRotateLeft");
  const btnRotateRight = document.getElementById("btnRotateRight");
  const btnResetView = document.getElementById("btnResetView");
  const btnToggleFallback = document.getElementById("btnToggleFallback");

  let allStations = [];
  let activeType = "ALL";
  let activeStatus = "";
  let selectedId = null;
  let is3dPitchActive = true;
  let usingFallback2d = false;
  let map = null;
  let activePopup = null;
  let toastTimer = null;

  const markersById = new Map();
  const cardsById = new Map();

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.hidden = false;
    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      toastEl.hidden = true;
    }, 3400);
  }

  function escapeHtml(value) {
    return String(value || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function createFacilitySvg(jenis) {
    if (jenis === "BATTERY_SWAP") {
      return '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="17" height="10" rx="2"/><path d="M22 11v2"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/></svg>';
  }

  function sanitizeStatusKey(rawKey) {
    return ["tersedia", "digunakan", "perawatan", "offline"].indexOf(rawKey) !== -1 ? rawKey : "tersedia";
  }

  function buildPopupHtml(station) {
    const statusKey = sanitizeStatusKey(station.status_key);
    const coordStr = station.has_valid_coords
      ? Number(station.latitude).toFixed(5) + ", " + Number(station.longitude).toFixed(5)
      : "Belum tersedia";
    const updatedRow = station.waktu_update
      ? '<div class="m3d-popup__row"><span>Pembaruan</span><strong>' + escapeHtml(station.waktu_update) + "</strong></div>"
      : "";

    return (
      '<div class="m3d-popup">' +
        '<div class="m3d-popup__head">' +
          '<span class="m3d-popup__type">' + escapeHtml(station.jenis_label) + "</span>" +
          '<span class="m3d-status-pill m3d-status-pill--' + statusKey + '">' +
            '<span class="m3d-dot m3d-dot--' + statusKey + '"></span>' +
            escapeHtml(station.status_label) +
          "</span>" +
        "</div>" +
        '<h3 class="m3d-popup__title">' + escapeHtml(station.nama_stasiun) + "</h3>" +
        '<p class="m3d-popup__addr">' + escapeHtml([station.alamat, station.kota].filter(Boolean).join(", ")) + "</p>" +
        '<div class="m3d-popup__grid">' +
          '<div class="m3d-popup__row"><span>Operasional</span><strong>' + escapeHtml(station.status_operasional) + "</strong></div>" +
          '<div class="m3d-popup__row"><span>Ketersediaan</span><strong>' + escapeHtml(station.status_ketersediaan) + "</strong></div>" +
          '<div class="m3d-popup__row"><span>Koordinat</span><strong>' + escapeHtml(coordStr) + "</strong></div>" +
          updatedRow +
        "</div>" +
      "</div>"
    );
  }

  function updateCameraHud() {
    if (!map || !telemetryEl) return;
    const pitch = Math.round(map.getPitch());
    const bearing = ((Math.round(map.getBearing()) % 360) + 360) % 360;
    const zoom = map.getZoom().toFixed(1);
    telemetryEl.textContent = "Pitch " + pitch + "° · Rotasi " + bearing + "° · Z" + zoom;
    if (btnToggle3d) {
      btnToggle3d.classList.toggle("is-active", pitch >= 25);
      btnToggle3d.textContent = pitch >= 25 ? "3D Tilt Aktif" : "Aktifkan 3D Tilt";
    }
  }

  function enhanceVector3dBuildings() {
    if (!map || usingFallback2d) return;
    const style = map.getStyle();
    if (!style || !style.sources || !Array.isArray(style.layers)) return;

    style.layers.forEach(function (layer) {
      if (layer.type === "symbol" && /poi/i.test(layer.id)) {
        try {
          map.setLayoutProperty(layer.id, "visibility", "none");
        } catch (e) {}
      }
    });

    if (map.getLayer("ck-3d-buildings")) {
      return;
    }

    let vectorSourceName = null;
    Object.keys(style.sources).forEach(function (srcKey) {
      if (!vectorSourceName && style.sources[srcKey] && style.sources[srcKey].type === "vector") {
        vectorSourceName = srcKey;
      }
    });

    if (!vectorSourceName) {
      return;
    }

    let firstSymbolLayerId;
    for (let i = 0; i < style.layers.length; i += 1) {
      if (style.layers[i].type === "symbol" && style.layers[i].layout && style.layers[i].layout["text-field"]) {
        firstSymbolLayerId = style.layers[i].id;
        break;
      }
    }

    try {
      map.addLayer(
        {
          id: "ck-3d-buildings",
          source: vectorSourceName,
          "source-layer": "building",
          type: "fill-extrusion",
          minzoom: 12.5,
          paint: {
            "fill-extrusion-color": [
              "interpolate",
              ["linear"],
              ["coalesce", ["get", "render_height"], ["get", "height"], 10],
              0, "#1a221f",
              20, "#24302b",
              55, "#33453e"
            ],
            "fill-extrusion-height": [
              "interpolate",
              ["linear"],
              ["zoom"],
              12.5, 0,
              13.2, ["coalesce", ["get", "render_height"], ["get", "height"], 11]
            ],
            "fill-extrusion-base": ["coalesce", ["get", "render_min_height"], ["get", "min_height"], 0],
            "fill-extrusion-opacity": 0.86
          }
        },
        firstSymbolLayerId
      );
    } catch (err) {}
  }

  function switchToFallback2d(reasonMessage) {
    if (usingFallback2d) return;
    usingFallback2d = true;
    is3dPitchActive = false;

    if (modeTagEl) {
      modeTagEl.textContent = "2D Raster Fallback";
      modeTagEl.classList.add("is-2d");
    }
    if (btnToggleFallback) {
      btnToggleFallback.textContent = "Mode 3D Vector";
    }

    if (map) {
      map.setStyle(RASTER_FALLBACK_STYLE);
      map.easeTo({ pitch: 0, bearing: 0, duration: 500 });
    }

    if (reasonMessage) {
      showToast(reasonMessage);
    }
  }

  function switchToVector3d() {
    if (!map) return;
    usingFallback2d = false;
    is3dPitchActive = true;

    if (modeTagEl) {
      modeTagEl.textContent = "3D Vector Buildings";
      modeTagEl.classList.remove("is-2d");
    }
    if (btnToggleFallback) {
      btnToggleFallback.textContent = "Fallback 2D";
    }

    map.setStyle(configuredVectorStyle);
    map.easeTo({ pitch: DEFAULT_PITCH_3D, bearing: DEFAULT_BEARING_3D, duration: 700 });
  }

  function syncSelectedPinClasses() {
    markersById.forEach(function (entry, id) {
      entry.pinEl.classList.toggle("is-selected", id === selectedId);
    });
    cardsById.forEach(function (cardEl, id) {
      cardEl.classList.toggle("is-selected", id === selectedId);
    });
  }

  function openStationPopup(station) {
    if (!map || !station.has_valid_coords) return;
    if (activePopup) {
      activePopup.remove();
    }
    activePopup = new maplibregl.Popup({ offset: 22, closeOnClick: false, maxWidth: "300px" })
      .setLngLat([station.longitude, station.latitude])
      .setHTML(buildPopupHtml(station))
      .addTo(map);
  }

  function selectStation(stationId, shouldFly) {
    const station = allStations.find(function (s) { return s.id === stationId; });
    if (!station) return;

    selectedId = stationId;
    syncSelectedPinClasses();

    const cardEl = cardsById.get(stationId);
    if (cardEl && !shouldFly) {
      cardEl.scrollIntoView({ block: "nearest", behavior: "smooth" });
    }

    if (!station.has_valid_coords) {
      if (activePopup) activePopup.remove();
      showToast("Lokasi ini belum memiliki koordinat GPS sehingga marker tidak dibuat.");
      return;
    }

    if (map && shouldFly) {
      map.flyTo({
        center: [station.longitude, station.latitude],
        zoom: Math.max(map.getZoom(), 15.8),
        pitch: usingFallback2d ? 0 : (is3dPitchActive ? 60 : 0),
        bearing: usingFallback2d ? 0 : map.getBearing(),
        duration: 1250,
        essential: true
      });
    }

    openStationPopup(station);
  }

  function buildStationCard(station) {
    const statusKey = sanitizeStatusKey(station.status_key);
    const isSwap = station.jenis_stasiun === "BATTERY_SWAP";
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "m3d-card";
    btn.setAttribute("data-station-id", String(station.id));

    const coordHtml = station.has_valid_coords
      ? '<span class="m3d-coord-tag">' + Number(station.latitude).toFixed(4) + ", " + Number(station.longitude).toFixed(4) + "</span>"
      : '<span class="m3d-coord-tag m3d-coord-tag--missing">Koordinat belum tersedia</span>';

    btn.innerHTML =
      '<div class="m3d-card__top">' +
        '<div class="m3d-card__identity">' +
          '<span class="m3d-card__glyph' + (isSwap ? " m3d-card__glyph--swap" : "") + '">' + createFacilitySvg(station.jenis_stasiun) + "</span>" +
          "<div>" +
            '<div class="m3d-card__name">' + escapeHtml(station.nama_stasiun) + "</div>" +
            '<div class="m3d-card__city">' + escapeHtml(station.kota || "D.I. Yogyakarta") + "</div>" +
          "</div>" +
        "</div>" +
        '<span class="m3d-card__type">' + escapeHtml(station.jenis_label) + "</span>" +
      "</div>" +
      '<p class="m3d-card__addr">' + escapeHtml(station.alamat || "Alamat belum tercatat") + "</p>" +
      '<div class="m3d-card__foot">' +
        '<span class="m3d-status-pill m3d-status-pill--' + statusKey + '">' +
          '<span class="m3d-dot m3d-dot--' + statusKey + '"></span>' +
          escapeHtml(station.status_label) +
        "</span>" +
        coordHtml +
      "</div>";

    btn.addEventListener("click", function () {
      selectStation(station.id, true);
    });

    return btn;
  }

  function clearMarkers() {
    markersById.forEach(function (entry) {
      entry.marker.remove();
    });
    markersById.clear();
  }

  function renderMarkersForVisible(visibleStations) {
    clearMarkers();
    if (!map) return;

    visibleStations.forEach(function (station) {
      if (!station.has_valid_coords || typeof station.latitude !== "number" || typeof station.longitude !== "number") {
        return;
      }

      const statusKey = sanitizeStatusKey(station.status_key);
      const pinEl = document.createElement("button");
      pinEl.type = "button";
      pinEl.className = "m3d-pin m3d-pin--" + statusKey + (station.id === selectedId ? " is-selected" : "");
      pinEl.setAttribute("aria-label", station.nama_stasiun + " (" + station.status_label + ")");
      pinEl.innerHTML =
        '<span class="m3d-pin__icon">' + createFacilitySvg(station.jenis_stasiun) + "</span>" +
        '<span class="m3d-pin__code">' + escapeHtml(station.status_short || "OK") + "</span>";

      pinEl.addEventListener("click", function (ev) {
        ev.stopPropagation();
        selectStation(station.id, true);
      });

      const marker = new maplibregl.Marker({ element: pinEl, anchor: "bottom" })
        .setLngLat([station.longitude, station.latitude])
        .addTo(map);

      markersById.set(station.id, { marker: marker, pinEl: pinEl });
    });
  }

  function applyFilters(fitCamera) {
    const q = searchInput ? searchInput.value.trim().toLowerCase() : "";
    if (clearSearchBtn) clearSearchBtn.hidden = q.length === 0;

    const hasFilter = q !== "" || activeType !== "ALL" || activeStatus !== "";
    if (resetFiltersBtn) resetFiltersBtn.hidden = !hasFilter;

    const visibleStations = [];

    allStations.forEach(function (st) {
      const matchType = activeType === "ALL" || st.jenis_stasiun === activeType;
      const matchStatus = activeStatus === "" || sanitizeStatusKey(st.status_key) === activeStatus;
      const haystack = (st.nama_stasiun + " " + st.alamat + " " + st.kota + " " + st.jenis_label).toLowerCase();
      const matchQuery = q === "" || haystack.indexOf(q) !== -1;
      const isVisible = matchType && matchStatus && matchQuery;

      const cardEl = cardsById.get(st.id);
      if (cardEl) {
        cardEl.hidden = !isVisible;
      }
      if (isVisible) {
        visibleStations.push(st);
      }
    });

    if (countEl) {
      const mappedCount = visibleStations.filter(function (s) { return s.has_valid_coords; }).length;
      countEl.textContent = visibleStations.length + " lokasi (" + mappedCount + " titik GPS)";
    }

    if (emptyEl) {
      if (allStations.length === 0) {
        emptyEl.hidden = false;
        emptyEl.textContent = "Belum ada data stasiun terdaftar pada basis data MariaDB.";
      } else if (visibleStations.length === 0) {
        emptyEl.hidden = false;
        emptyEl.textContent = "Tidak ada stasiun SPKLU atau Battery Swap yang sesuai dengan pencarian dan filter.";
      } else {
        emptyEl.hidden = true;
      }
    }

    renderMarkersForVisible(visibleStations);

    if (fitCamera && map) {
      const coords = visibleStations
        .filter(function (s) { return s.has_valid_coords; })
        .map(function (s) { return [s.longitude, s.latitude]; });

      if (coords.length > 1) {
        const bounds = coords.reduce(function (b, c) {
          return b.extend(c);
        }, new maplibregl.LngLatBounds(coords[0], coords[0]));
        map.fitBounds(bounds, {
          padding: { top: 80, bottom: 70, left: 60, right: 60 },
          maxZoom: 14.5,
          pitch: usingFallback2d ? 0 : DEFAULT_PITCH_3D,
          bearing: usingFallback2d ? 0 : DEFAULT_BEARING_3D,
          duration: 900
        });
      }
    }
  }

  function hydrateDirectory(stations) {
    allStations = stations;
    listEl.innerHTML = "";
    cardsById.clear();

    stations.forEach(function (st) {
      const cardEl = buildStationCard(st);
      cardsById.set(st.id, cardEl);
      listEl.appendChild(cardEl);
    });

    applyFilters(initialSelectId === null);

    if (initialSelectId !== null && cardsById.has(initialSelectId)) {
      selectStation(initialSelectId, true);
    }
  }

  function fetchStations() {
    if (countEl) countEl.textContent = "Memuat lokasi...";
    fetch(apiEndpoint, {
      method: "GET",
      headers: { Accept: "application/json" },
      cache: "no-store"
    })
      .then(function (res) {
        return res.json().then(function (payload) {
          if (!res.ok || !payload || payload.ok !== true) {
            throw new Error((payload && payload.message) || "Gagal memuat data stasiun.");
          }
          return Array.isArray(payload.stations) ? payload.stations : [];
        });
      })
      .then(function (stations) {
        if (dbBadgeEl) {
          dbBadgeEl.className = "m3d-db-badge is-ok";
          dbBadgeEl.textContent = "MariaDB Aktif";
        }
        hydrateDirectory(stations);
      })
      .catch(function (err) {
        allStations = [];
        listEl.innerHTML = "";
        clearMarkers();
        if (dbBadgeEl) {
          dbBadgeEl.className = "m3d-db-badge is-err";
          dbBadgeEl.textContent = "DB Offline";
        }
        if (countEl) countEl.textContent = "0 lokasi";
        if (emptyEl) {
          emptyEl.hidden = false;
          emptyEl.textContent = (err && err.message) ? err.message : "Koneksi ke basis data MariaDB sedang tidak tersedia.";
        }
      });
  }

  function initMapEngine() {
    if (typeof maplibregl === "undefined") {
      if (modeTagEl) {
        modeTagEl.textContent = "Map Engine Offline";
        modeTagEl.classList.add("is-2d");
      }
      fetchStations();
      return;
    }

    try {
      map = new maplibregl.Map({
        container: stageEl,
        style: configuredVectorStyle,
        center: YOGYA_CENTER,
        zoom: DEFAULT_ZOOM,
        pitch: DEFAULT_PITCH_3D,
        bearing: DEFAULT_BEARING_3D,
        maxPitch: 72,
        antialias: true,
        attributionControl: true
      });

      map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), "top-right");
      map.addControl(
        new maplibregl.GeolocateControl({
          positionOptions: { enableHighAccuracy: true },
          trackUserLocation: false
        }),
        "top-right"
      );

      map.on("style.load", function () {
        enhanceVector3dBuildings();
        applyFilters(false);
        updateCameraHud();
      });

      map.on("move", updateCameraHud);

      map.on("error", function (ev) {
        if (!usingFallback2d && ev && ev.error && !ev.sourceId) {
          switchToFallback2d("Layanan vector tile 3D tidak terjangkau, beralih ke peta fallback 2D.");
        }
      });
    } catch (webglErr) {
      stageEl.innerHTML =
        '<div style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;text-align:center;color:#cbd5cf;font-size:13.5px;">' +
        "Peramban ini tidak mengaktifkan WebGL untuk merender kanvas 3D MapLibre GL, namun direktori lokasi MariaDB di panel kiri tetap berfungsi penuh." +
        "</div>";
    }

    fetchStations();
  }

  if (searchInput) {
    searchInput.addEventListener("input", function () {
      applyFilters(false);
    });
  }

  if (clearSearchBtn && searchInput) {
    clearSearchBtn.addEventListener("click", function () {
      searchInput.value = "";
      searchInput.focus();
      applyFilters(false);
    });
  }

  if (typeFilterRow) {
    typeFilterRow.querySelectorAll(".m3d-chip").forEach(function (btn) {
      btn.addEventListener("click", function () {
        activeType = btn.getAttribute("data-type") || "ALL";
        typeFilterRow.querySelectorAll(".m3d-chip").forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
        });
        applyFilters(false);
      });
    });
  }

  if (statusFilterRow) {
    statusFilterRow.querySelectorAll(".m3d-chip").forEach(function (btn) {
      btn.addEventListener("click", function () {
        activeStatus = btn.getAttribute("data-status") || "";
        statusFilterRow.querySelectorAll(".m3d-chip").forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
        });
        applyFilters(false);
      });
    });
  }

  if (resetFiltersBtn) {
    resetFiltersBtn.addEventListener("click", function () {
      if (searchInput) searchInput.value = "";
      activeType = "ALL";
      activeStatus = "";
      if (typeFilterRow) {
        typeFilterRow.querySelectorAll(".m3d-chip").forEach(function (b) {
          b.classList.toggle("is-active", b.getAttribute("data-type") === "ALL");
        });
      }
      if (statusFilterRow) {
        statusFilterRow.querySelectorAll(".m3d-chip").forEach(function (b) {
          b.classList.toggle("is-active", b.getAttribute("data-status") === "");
        });
      }
      applyFilters(true);
    });
  }

  if (btnToggle3d) {
    btnToggle3d.addEventListener("click", function () {
      if (!map) return;
      if (usingFallback2d) {
        switchToVector3d();
        return;
      }
      const next3d = map.getPitch() < 25;
      is3dPitchActive = next3d;
      map.easeTo({
        pitch: next3d ? DEFAULT_PITCH_3D : 0,
        bearing: next3d ? DEFAULT_BEARING_3D : 0,
        duration: 650
      });
    });
  }

  if (btnRotateLeft) {
    btnRotateLeft.addEventListener("click", function () {
      if (!map) return;
      map.easeTo({ bearing: map.getBearing() - 45, duration: 420 });
    });
  }

  if (btnRotateRight) {
    btnRotateRight.addEventListener("click", function () {
      if (!map) return;
      map.easeTo({ bearing: map.getBearing() + 45, duration: 420 });
    });
  }

  if (btnResetView) {
    btnResetView.addEventListener("click", function () {
      if (!map) return;
      map.flyTo({
        center: YOGYA_CENTER,
        zoom: DEFAULT_ZOOM,
        pitch: usingFallback2d ? 0 : DEFAULT_PITCH_3D,
        bearing: usingFallback2d ? 0 : DEFAULT_BEARING_3D,
        duration: 950
      });
    });
  }

  if (btnToggleFallback) {
    btnToggleFallback.addEventListener("click", function () {
      if (usingFallback2d) {
        switchToVector3d();
      } else {
        switchToFallback2d("Mode peta 2D Raster diaktifkan.");
      }
    });
  }

  initMapEngine();
})();
