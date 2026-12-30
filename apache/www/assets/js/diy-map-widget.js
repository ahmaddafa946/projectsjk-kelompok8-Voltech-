/**
 * ChargeKita — Reusable MapLibre D.I. Yogyakarta Regional Map Widget
 * Menampilkan peta geografis 5 kabupaten/kota D.I. Yogyakarta (Kota Yogyakarta,
 * Kabupaten Sleman, Kabupaten Bantul, Kabupaten Kulon Progo, Kabupaten Gunungkidul)
 * beserta marker SPKLU & Battery Swap dari koordinat aktual MariaDB.
 */
(function () {
  "use strict";

  // Pusat & batas geografis D.I. Yogyakarta (mencakup seluruh 5 kabupaten/kota)
  var DIY_OVERVIEW_CENTER = [110.38, -7.86];
  var DIY_OVERVIEW_ZOOM = 9.45;
  var DIY_BOUNDS = [
    [110.00, -8.21],
    [110.84, -7.54]
  ];

  var DIY_REGIONS = [
    { key: "ALL", label: "Semua DIY", center: [110.38, -7.86], zoom: 9.45 },
    { key: "Kota Yogyakarta", label: "Kota Yogyakarta", center: [110.3695, -7.7956], zoom: 12.6 },
    { key: "Kabupaten Sleman", label: "Kab. Sleman", center: [110.3750, -7.7160], zoom: 11.4 },
    { key: "Kabupaten Bantul", label: "Kab. Bantul", center: [110.3350, -7.8890], zoom: 11.4 },
    { key: "Kabupaten Kulon Progo", label: "Kab. Kulon Progo", center: [110.1641, -7.8267], zoom: 11.0 },
    { key: "Kabupaten Gunungkidul", label: "Kab. Gunungkidul", center: [110.6026, -7.9666], zoom: 10.6 }
  ];

  // Outline wilayah geografis D.I. Yogyakarta + titik label administratif 5 kabupaten/kota
  var DIY_PROVINCE_GEOJSON = {
    type: "FeatureCollection",
    features: [
      {
        type: "Feature",
        properties: { name: "D.I. Yogyakarta" },
        geometry: {
          type: "Polygon",
          coordinates: [[
            [110.02, -7.88],
            [110.08, -7.76],
            [110.18, -7.66],
            [110.31, -7.59],
            [110.44, -7.55],
            [110.52, -7.66],
            [110.51, -7.79],
            [110.63, -7.80],
            [110.77, -7.88],
            [110.82, -8.04],
            [110.76, -8.19],
            [110.56, -8.15],
            [110.36, -8.03],
            [110.22, -7.98],
            [110.08, -7.92],
            [110.02, -7.88]
          ]]
        }
      }
    ]
  };

  var DIY_LABELS_GEOJSON = {
    type: "FeatureCollection",
    features: [
      { type: "Feature", properties: { name: "Kota Yogyakarta" }, geometry: { type: "Point", coordinates: [110.3695, -7.7956] } },
      { type: "Feature", properties: { name: "Kab. Sleman" }, geometry: { type: "Point", coordinates: [110.3556, -7.7156] } },
      { type: "Feature", properties: { name: "Kab. Bantul" }, geometry: { type: "Point", coordinates: [110.3289, -7.8881] } },
      { type: "Feature", properties: { name: "Kab. Kulon Progo" }, geometry: { type: "Point", coordinates: [110.1641, -7.8267] } },
      { type: "Feature", properties: { name: "Kab. Gunungkidul" }, geometry: { type: "Point", coordinates: [110.6026, -7.9666] } }
    ]
  };

  function getTheme() {
    if (window.ChargeKitaTheme && typeof window.ChargeKitaTheme.getTheme === "function") {
      return window.ChargeKitaTheme.getTheme();
    }
    return document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light";
  }

  function escapeHtml(str) {
    return String(str == null ? "" : str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function buildRasterFallbackStyle(theme) {
    var isDark = theme === "dark";
    return {
      version: 8,
      sources: {
        osm: {
          type: "raster",
          tiles: ["https://tile.openstreetmap.org/{z}/{x}/{y}.png"],
          tileSize: 256,
          attribution: "&copy; OpenStreetMap contributors"
        }
      },
      layers: [
        {
          id: "diy-osm-raster",
          type: "raster",
          source: "osm",
          paint: isDark
            ? { "raster-saturation": -0.35, "raster-brightness-max": 0.78, "raster-contrast": 0.14 }
            : { "raster-saturation": -0.05, "raster-brightness-max": 1.0 }
        }
      ]
    };
  }

  function iconSvg(jenis) {
    if (jenis === "BATTERY_SWAP") {
      return '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="17" height="10" rx="2"/><path d="M22 11v2"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/></svg>';
  }

  function addDiyOverlayLayers(map, theme) {
    var isDark = theme === "dark";
    if (!map.getSource("ck-diy-boundary")) {
      map.addSource("ck-diy-boundary", { type: "geojson", data: DIY_PROVINCE_GEOJSON });
    }
    if (!map.getLayer("ck-diy-fill")) {
      map.addLayer({
        id: "ck-diy-fill",
        type: "fill",
        source: "ck-diy-boundary",
        paint: {
          "fill-color": "#A3E635",
          "fill-opacity": isDark ? 0.07 : 0.09
        }
      });
    }
    if (!map.getLayer("ck-diy-outline")) {
      map.addLayer({
        id: "ck-diy-outline",
        type: "line",
        source: "ck-diy-boundary",
        paint: {
          "line-color": isDark ? "#A3E635" : "#4D7C0F",
          "line-width": 2,
          "line-dasharray": [3, 2],
          "line-opacity": isDark ? 0.72 : 0.62
        }
      });
    }
    if (!map.getSource("ck-diy-labels")) {
      map.addSource("ck-diy-labels", { type: "geojson", data: DIY_LABELS_GEOJSON });
    }
    if (!map.getLayer("ck-diy-region-labels")) {
      map.addLayer({
        id: "ck-diy-region-labels",
        type: "symbol",
        source: "ck-diy-labels",
        layout: {
          "text-field": ["get", "name"],
          "text-size": 11.5,
          "text-transform": "uppercase",
          "text-letter-spacing": 0.05,
          "text-allow-overlap": false
        },
        paint: {
          "text-color": isDark ? "#D9F99D" : "#365314",
          "text-halo-color": isDark ? "#0F1311" : "#FFFFFF",
          "text-halo-width": 1.6
        }
      });
    }
  }

  function initWidget(container) {
    if (typeof window.maplibregl === "undefined") return;

    var canvasEl = container.querySelector("[data-diy-canvas]");
    if (!canvasEl) return;

    var styleLight = container.getAttribute("data-style-light") || "https://tiles.openfreemap.org/styles/bright";
    var styleDark = container.getAttribute("data-style-dark") || "https://tiles.openfreemap.org/styles/dark";
    var apiUrl = container.getAttribute("data-api-url") || "api/public-stations.php";
    var filterMitraId = container.getAttribute("data-mitra-id") ? Number(container.getAttribute("data-mitra-id")) : 0;
    var mapContext = container.getAttribute("data-map-from") || "operator";

    var hudTextEl = container.querySelector("[data-diy-hud-text]");
    var noticeEl = container.querySelector("[data-diy-notice]");
    var regionStrip = container.querySelector("[data-diy-region-strip]");
    var resetBtn = container.querySelector("[data-diy-reset]");

    var stations = [];
    var markers = [];
    var activePopup = null;
    var usingFallback = false;

    function currentStyleUrl() {
      var th = getTheme();
      if (usingFallback) return buildRasterFallbackStyle(th);
      return th === "dark" ? styleDark : styleLight;
    }

    var map = new window.maplibregl.Map({
      container: canvasEl,
      style: currentStyleUrl(),
      center: DIY_OVERVIEW_CENTER,
      zoom: DIY_OVERVIEW_ZOOM,
      pitch: 0,
      bearing: 0,
      attributionControl: true
    });

    map.addControl(new window.maplibregl.NavigationControl({ showCompass: false }), "top-right");

    map.on("style.load", function () {
      try {
        addDiyOverlayLayers(map, getTheme());
      } catch (e) {}
    });

    map.on("error", function () {
      if (!usingFallback) {
        usingFallback = true;
        map.setStyle(buildRasterFallbackStyle(getTheme()));
      }
    });

    function clearMarkers() {
      markers.forEach(function (m) { m.remove(); });
      markers = [];
      if (activePopup) {
        activePopup.remove();
        activePopup = null;
      }
    }

    function buildPopup(st) {
      var statusKey = ["tersedia", "digunakan", "perawatan", "offline"].indexOf(st.status_key) !== -1 ? st.status_key : "tersedia";
      var badgeCls = {
        tersedia: "ws-badge--ready",
        digunakan: "ws-badge--charging",
        perawatan: "ws-badge--maintenance",
        offline: "ws-badge--offline"
      }[statusKey] || "ws-badge--ready";

      var mapHref = "map.php?from=" + encodeURIComponent(mapContext) + "&select=" + encodeURIComponent(st.id);

      return (
        '<div class="diy-popup">' +
        '  <div class="diy-popup__top">' +
        '    <span class="diy-popup__type">' + escapeHtml(st.jenis_label) + "</span>" +
        '    <span class="ws-badge ' + badgeCls + '"><span class="ws-badge__dot"></span>' + escapeHtml(st.status_label) + "</span>" +
        "  </div>" +
        '  <h3 class="diy-popup__title">' + escapeHtml(st.nama_stasiun) + "</h3>" +
        '  <p class="diy-popup__addr">' + escapeHtml(st.alamat) + (st.kota ? ", " + escapeHtml(st.kota) : "") + "</p>" +
        '  <div class="diy-popup__meta">' +
        '    <div class="diy-popup__row"><span>Operasional</span><strong>' + escapeHtml(st.status_operasional) + "</strong></div>" +
        '    <div class="diy-popup__row"><span>Ketersediaan</span><strong>' + escapeHtml(st.status_ketersediaan) + "</strong></div>" +
        '    <div class="diy-popup__row"><span>Koordinat</span><strong>' + Number(st.latitude).toFixed(5) + ", " + Number(st.longitude).toFixed(5) + "</strong></div>" +
        "  </div>" +
        '  <a class="diy-popup__cta" href="' + mapHref + '">Buka di Peta 3D &rarr;</a>' +
        "</div>"
      );
    }

    function renderRegionChips() {
      if (!regionStrip) return;
      regionStrip.innerHTML = DIY_REGIONS.map(function (reg, idx) {
        var cnt = reg.key === "ALL"
          ? stations.length
          : stations.filter(function (s) { return (s.kota || "").toLowerCase() === reg.key.toLowerCase(); }).length;
        return (
          '<button type="button" class="diy-region-chip' + (idx === 0 ? " is-active" : "") + '" data-region-key="' + escapeHtml(reg.key) + '">' +
          "<span>" + escapeHtml(reg.label) + "</span>" +
          '<span class="diy-region-chip__count">' + cnt + "</span>" +
          "</button>"
        );
      }).join("");

      regionStrip.querySelectorAll(".diy-region-chip").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var key = btn.getAttribute("data-region-key");
          regionStrip.querySelectorAll(".diy-region-chip").forEach(function (b) {
            b.classList.toggle("is-active", b === btn);
          });
          var target = DIY_REGIONS.find(function (r) { return r.key === key; });
          if (!target) return;
          if (key === "ALL") {
            map.fitBounds(DIY_BOUNDS, { padding: 26, duration: 650, maxZoom: 10.6 });
          } else {
            map.flyTo({ center: target.center, zoom: target.zoom, duration: 650 });
          }
        });
      });
    }

    function renderMarkers() {
      clearMarkers();
      var validList = stations.filter(function (s) { return s.has_valid_coords; });
      var unmappedCount = stations.length - validList.length;

      validList.forEach(function (st) {
        var statusKey = ["tersedia", "digunakan", "perawatan", "offline"].indexOf(st.status_key) !== -1 ? st.status_key : "tersedia";
        var isSwap = st.jenis_stasiun === "BATTERY_SWAP";
        var pin = document.createElement("button");
        pin.type = "button";
        pin.className = "diy-pin diy-pin--" + statusKey + (isSwap ? " diy-pin--swap" : " diy-pin--spklu");
        pin.setAttribute("aria-label", st.nama_stasiun + " (" + st.jenis_label + " - " + st.status_label + ")");
        pin.innerHTML =
          '<span class="diy-pin__icon">' + iconSvg(st.jenis_stasiun) + "</span>" +
          "<span>" + escapeHtml(st.status_short || "OK") + "</span>";

        pin.addEventListener("click", function (ev) {
          ev.stopPropagation();
          if (activePopup) activePopup.remove();
          activePopup = new window.maplibregl.Popup({ offset: 18, maxWidth: "290px" })
            .setLngLat([st.longitude, st.latitude])
            .setHTML(buildPopup(st))
            .addTo(map);
          map.easeTo({ center: [st.longitude, st.latitude], zoom: Math.max(map.getZoom(), 12.2), duration: 450 });
        });

        var marker = new window.maplibregl.Marker({ element: pin, anchor: "center" })
          .setLngLat([st.longitude, st.latitude])
          .addTo(map);
        markers.push(marker);
      });

      if (hudTextEl) {
        var spkluN = validList.filter(function (s) { return s.jenis_stasiun === "SPKLU"; }).length;
        var swapN = validList.filter(function (s) { return s.jenis_stasiun === "BATTERY_SWAP"; }).length;
        hudTextEl.textContent = "D.I. Yogyakarta · " + validList.length + " titik GPS (" + spkluN + " SPKLU, " + swapN + " Swap)";
      }

      if (noticeEl) {
        if (validList.length === 0 && stations.length > 0) {
          noticeEl.textContent = "Menampilkan wilayah D.I. Yogyakarta secara umum: seluruh lokasi terdaftar belum memiliki koordinat GPS.";
          noticeEl.hidden = false;
        } else if (unmappedCount > 0) {
          noticeEl.textContent = unmappedCount + " lokasi belum memiliki koordinat GPS sehingga tidak ditampilkan sebagai marker peta.";
          noticeEl.hidden = false;
        } else {
          noticeEl.hidden = true;
        }
      }

      // Fit to D.I. Yogyakarta overview showing all 5 regencies/city clearly
      map.fitBounds(DIY_BOUNDS, { padding: 24, duration: 0, maxZoom: 10.2 });
    }

    if (resetBtn) {
      resetBtn.addEventListener("click", function () {
        if (regionStrip) {
          regionStrip.querySelectorAll(".diy-region-chip").forEach(function (b, i) {
            b.classList.toggle("is-active", i === 0);
          });
        }
        map.fitBounds(DIY_BOUNDS, { padding: 24, duration: 650, maxZoom: 10.2 });
      });
    }

    // Live Theme Synchronization (Light <-> Dark Mode)
    window.addEventListener("ck:themechange", function () {
      var cam = {
        center: map.getCenter(),
        zoom: map.getZoom(),
        pitch: map.getPitch(),
        bearing: map.getBearing()
      };
      map.once("style.load", function () {
        map.jumpTo(cam);
      });
      map.setStyle(currentStyleUrl(), { diff: false });
    });

    fetch(apiUrl, { credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        var rows = Array.isArray(json.stations) ? json.stations : [];
        if (filterMitraId > 0) {
          rows = rows.filter(function (s) { return Number(s.mitra_id) === filterMitraId; });
        }
        stations = rows;
        renderRegionChips();
        renderMarkers();
      })
      .catch(function () {
        if (hudTextEl) hudTextEl.textContent = "D.I. Yogyakarta · Gagal memuat data lokasi";
      });
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-ck-diy-map]").forEach(initWidget);
  });
})();
