<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$rawFrom = isset($_GET['from']) && is_string($_GET['from']) ? strtolower(trim($_GET['from'])) : 'public';

if ($rawFrom === 'operator' || $rawFrom === 'reports') {
    $authUser = require_role(['OPERATOR_PUSAT']);
    $isPublicMapMode = false;
} elseif ($rawFrom === 'mitra') {
    $authUser = require_role(['MITRA']);
    $isPublicMapMode = false;
} elseif ($rawFrom === 'petugas') {
    $authUser = require_role(['PETUGAS_LOKASI']);
    $isPublicMapMode = false;
} elseif ($rawFrom === 'teknisi') {
    $authUser = require_role(['TEKNISI']);
    $isPublicMapMode = false;
} else {
    start_secure_session();
    $authUser = chargekita_sync_session_account();
    $isPublicMapMode = true;
}

$pageTitle = $isPublicMapMode
    ? 'ChargeKita — Peta Lokasi SPKLU & Battery Swap'
    : 'ChargeKita — Peta Jaringan Operasional';
$activeNav = 'peta';
$bodyClass = 'ws-body--map';
$extraCss = [
    'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
    'assets/css/map-spklu.css?v=3',
];
$hideWorkspaceFooterBar = true;

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="workspace" id="konten-utama">
    <aside class="directory" aria-label="Direktori stasiun">
      <div class="directory__filters">
        <p class="eyebrow"><?= $isPublicMapMode ? 'Direktori Publik' : 'Peta Jaringan' ?></p>
        <h1 class="directory__title"><?= $isPublicMapMode ? 'Temukan stasiun' : 'Sebaran titik jaringan' ?></h1>
        <p class="directory__subtitle">Jelajahi titik SPKLU &amp; Battery Swap terverifikasi di D.I. Yogyakarta.</p>

        <label class="search-box" for="stationSearch">
          <img class="search-box__icon" src="assets/map/search.svg" alt="" width="18" height="18" />
          <input
            id="stationSearch"
            class="search-box__input"
            type="search"
            placeholder="Cari nama, alamat, atau wilayah"
            autocomplete="off"
          />
        </label>

        <div class="filter-row" id="typeFilterRow" role="group" aria-label="Filter jenis layanan">
          <button type="button" class="pill-status is-active" data-type="">Semua layanan</button>
          <button type="button" class="pill-status" data-type="SPKLU">SPKLU</button>
          <button type="button" class="pill-status" data-type="battery_swap">Battery Swap</button>
        </div>

        <div class="region-filter">
          <select id="wilayahFilter" class="region-filter__select" aria-label="Filter wilayah">
            <option value="">Semua wilayah (D.I. Yogyakarta)</option>
          </select>
        </div>

        <div class="filter-row filter-row--status" id="statusFilterRow" role="group" aria-label="Filter status operasional">
          <button type="button" class="pill-status is-active" data-status="">Semua status</button>
          <button type="button" class="pill-status" data-status="aktif">
            <span class="dot dot--ready" aria-hidden="true"></span>Aktif
          </button>
          <button type="button" class="pill-status" data-status="maintenance">
            <span class="dot dot--maintenance" aria-hidden="true"></span>Maintenance
          </button>
          <button type="button" class="pill-status" data-status="nonaktif">
            <span class="dot dot--offline" aria-hidden="true"></span>Nonaktif
          </button>
        </div>

        <div class="directory__divider" aria-hidden="true"></div>
      </div>

      <div class="directory__results">
        <div class="results-header">
          <span class="results-header__count" id="stationCount">MEMUAT...</span>
          <span class="results-header__sort">SPKLU &amp; Battery Swap</span>
        </div>

        <div class="station-list" id="stationList"></div>
        <p class="empty-state" id="emptyState" hidden>Tidak ada stasiun yang cocok dengan filter.</p>
      </div>
    </aside>

    <section class="map-viewport" aria-label="Peta jaringan D.I. Yogyakarta">
      <div id="diyMap"></div>

      <div class="map-identity">
        <img src="assets/map/map-icon.svg" alt="" width="20" height="20" />
        <span class="map-identity__region">D.I. Yogyakarta</span>
        <span class="map-identity__pill" id="mapDbPill">
          <span class="dot dot--ready-dark" aria-hidden="true"></span>
          <span id="mapDbText">Memuat API</span>
        </span>
      </div>

      <div class="map-legend">
        <span class="map-legend__title">STATUS</span>
        <span class="map-legend__item"><span class="dot dot--lg dot--ready" aria-hidden="true"></span>Aktif</span>
        <span class="map-legend__item"><span class="dot dot--lg dot--charging" aria-hidden="true"></span>Digunakan</span>
        <span class="map-legend__item"><span class="dot dot--lg dot--offline" aria-hidden="true"></span>Offline</span>
        <span class="map-legend__item"><span class="dot dot--lg dot--maintenance" aria-hidden="true"></span>Perawatan</span>
      </div>
    </section>
  </main>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script>
    (function () {
      const searchInput = document.getElementById("stationSearch");
      const wilayahSelect = document.getElementById("wilayahFilter");
      const typeRow = document.getElementById("typeFilterRow");
      const statusRow = document.getElementById("statusFilterRow");
      const stationList = document.getElementById("stationList");
      const countEl = document.getElementById("stationCount");
      const emptyEl = document.getElementById("emptyState");
      const mapDbText = document.getElementById("mapDbText");

      let allStations = [];
      let activeType = "";
      let activeStatus = "";
      let selectedKey = null;

      const map = L.map("diyMap", {
        center: [-7.8014, 110.3647],
        zoom: 12,
        zoomControl: true
      });

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap contributors",
        maxZoom: 19
      }).addTo(map);

      const markersLayer = L.layerGroup().addTo(map);
      const markerByKey = new Map();

      function escapeHtml(str) {
        return String(str || "")
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;");
      }

      function normalizeStatus(status) {
        const s = String(status || "").toLowerCase();
        if (s === "aktif" || s === "tersedia") return { key: "ready", filterKey: "aktif", label: status || "aktif" };
        if (s === "digunakan" || s === "charging") return { key: "charging", filterKey: "aktif", label: status || "digunakan" };
        if (s === "perawatan" || s === "maintenance") return { key: "maintenance", filterKey: "maintenance", label: status || "maintenance" };
        if (s === "offline" || s === "nonaktif") return { key: "offline", filterKey: "nonaktif", label: status || "nonaktif" };
        return { key: "ready", filterKey: "aktif", label: status || "aktif" };
      }

      function createPinIcon(statusKey, tipe, isSelected) {
        const scale = isSelected ? "transform: scale(1.12);" : "";
        const iconSrc = tipe === "battery_swap" ? "assets/map/pin-battery.svg" : "assets/map/pin-bolt.svg";
        return L.divIcon({
          className: "ck-leaflet-pin",
          iconSize: [34, 34],
          iconAnchor: [17, 17],
          popupAnchor: [0, -18],
          html:
            '<div class="map-pin__marker map-pin__marker--' + statusKey + '" style="' + scale + '">' +
            '<img src="' + iconSrc + '" alt="" width="18" height="18" />' +
            "</div>"
        });
      }

      function buildPopupHtml(st) {
        const stInfo = normalizeStatus(st.status_operasional);
        const typeLabel = st.tipe === "battery_swap" ? "Battery Swap" : st.tipe;
        return (
          '<div class="ck-popup">' +
          '<div class="ck-popup__header">' +
          '<span class="ck-popup__type">' + escapeHtml(typeLabel) + "</span>" +
          '<span class="status-badge status-badge--' + stInfo.key + '">' +
          '<span class="dot dot--' + stInfo.key + '"></span>' +
          escapeHtml(stInfo.label) +
          "</span>" +
          "</div>" +
          '<p class="ck-popup__title">' + escapeHtml(st.nama_stasiun) + "</p>" +
          '<p class="ck-popup__region">' + escapeHtml(st.wilayah) + "</p>" +
          '<p class="ck-popup__address">' + escapeHtml(st.alamat) + "</p>" +
          "</div>"
        );
      }

      function selectStation(key, flyToMarker) {
        selectedKey = key;
        document.querySelectorAll(".station-card").forEach(function (card) {
          const isMatch = card.getAttribute("data-key") === key;
          card.classList.toggle("is-selected", isMatch);
          if (isMatch && !flyToMarker) {
            card.scrollIntoView({ block: "nearest", behavior: "smooth" });
          }
        });

        const marker = markerByKey.get(key);
        if (marker) {
          if (flyToMarker) {
            map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 14), { duration: 0.5 });
          }
          marker.openPopup();
        }
      }

      function renderStations(stations) {
        markersLayer.clearLayers();
        markerByKey.clear();

        countEl.textContent = String(stations.length).padStart(2, "0") + " LOKASI";
        emptyEl.hidden = stations.length > 0;
        if (stations.length === 0) {
          emptyEl.textContent = allStations.length === 0
            ? "Belum ada data lokasi stasiun pada database saat ini."
            : "Tidak ada stasiun yang cocok dengan filter.";
        }

        stationList.innerHTML = stations
          .map(function (st) {
            const stInfo = normalizeStatus(st.status_operasional);
            const selectedClass = st.uid === selectedKey ? " is-selected" : "";
            const hasCoords = st.latitude !== null && st.longitude !== null && !Number.isNaN(st.latitude) && !Number.isNaN(st.longitude);
            const coordNote = hasCoords
              ? escapeHtml(st.alamat)
              : '<span style="color:#B45309;font-weight:600;">Koordinat belum tersedia</span> &middot; ' + escapeHtml(st.alamat);

            return (
              '<button type="button" class="station-card' + selectedClass + '" data-key="' + escapeHtml(st.uid) + '">' +
              '<span class="station-card__icon" aria-hidden="true">' +
              '<img src="assets/map/station.svg" alt="" width="18" height="18" />' +
              "</span>" +
              '<span class="station-card__body">' +
              '<span class="station-card__top">' +
              '<span class="station-card__name">' + escapeHtml(st.nama_stasiun) + "</span>" +
              '<img class="station-card__chev" src="assets/map/chev.svg" alt="" width="14" height="14" />' +
              "</span>" +
              '<span class="station-card__meta">' + escapeHtml(st.tipe === "battery_swap" ? "Battery Swap" : st.tipe) + " &bull; " + escapeHtml(st.wilayah) + (st.kode_pos ? " &bull; " + escapeHtml(st.kode_pos) : "") + "</span>" +
              '<span class="station-card__bottom">' +
              '<span class="status-badge status-badge--' + stInfo.key + '">' +
              '<span class="dot dot--' + stInfo.key + '" aria-hidden="true"></span>' + escapeHtml(stInfo.label) +
              "</span>" +
              '<span class="station-card__spec">' + coordNote + "</span>" +
              "</span>" +
              "</span>" +
              "</button>"
            );
          })
          .join("");

        const bounds = [];
        stations.forEach(function (st) {
          if (st.latitude === null || st.longitude === null || typeof st.latitude !== "number" || typeof st.longitude !== "number") {
            return;
          }
          const stInfo = normalizeStatus(st.status_operasional);
          const marker = L.marker([st.latitude, st.longitude], {
            icon: createPinIcon(stInfo.key, st.tipe, st.uid === selectedKey)
          });
          marker.bindPopup(buildPopupHtml(st));
          marker.on("click", function () {
            selectStation(st.uid, false);
          });
          marker.addTo(markersLayer);
          markerByKey.set(st.uid, marker);
          bounds.push([st.latitude, st.longitude]);
        });

        if (bounds.length > 0) {
          map.fitBounds(bounds, { padding: [48, 48], maxZoom: 13 });
        }

        document.querySelectorAll(".station-card").forEach(function (card) {
          card.addEventListener("click", function () {
            selectStation(card.getAttribute("data-key"), true);
          });
        });
      }

      function applyFilters() {
        const q = searchInput.value.trim().toLowerCase();
        const wilayah = wilayahSelect.value;

        const filtered = allStations.filter(function (st) {
          const stInfo = normalizeStatus(st.status_operasional);
          const matchType = !activeType || st.tipe === activeType;
          const matchWilayah = !wilayah || st.wilayah === wilayah || st.kecamatan === wilayah;
          const matchStatus = !activeStatus || stInfo.filterKey === activeStatus || st.status_operasional.toLowerCase() === activeStatus;
          const matchQuery =
            !q ||
            st.nama_stasiun.toLowerCase().indexOf(q) !== -1 ||
            st.alamat.toLowerCase().indexOf(q) !== -1 ||
            st.wilayah.toLowerCase().indexOf(q) !== -1 ||
            (st.kode_pos || "").toLowerCase().indexOf(q) !== -1;
          return matchType && matchWilayah && matchStatus && matchQuery;
        });

        renderStations(filtered);
      }

      async function loadFromApi() {
        try {
          const [spkluRes, swapRes] = await Promise.all([
            fetch("api/stasiun_spklu.php"),
            fetch("api/battery_swap.php").catch(function () { return null; })
          ]);
          if (!spkluRes.ok) throw new Error("fallback");
          const spkluPayload = await spkluRes.json();
          if (!spkluPayload.success) throw new Error("fallback");

          const spkluItems = (Array.isArray(spkluPayload.data) ? spkluPayload.data : []).map(function (item) {
            return {
              uid: "spklu-" + item.id,
              nama_stasiun: item.nama_stasiun,
              tipe: item.tipe || "SPKLU",
              wilayah: item.wilayah,
              kecamatan: "",
              kode_pos: "",
              alamat: item.alamat,
              latitude: item.latitude,
              longitude: item.longitude,
              status_operasional: item.status_operasional
            };
          });

          let swapItems = [];
          if (swapRes && swapRes.ok) {
            const swapPayload = await swapRes.json();
            if (swapPayload && swapPayload.success && Array.isArray(swapPayload.data)) {
              swapItems = swapPayload.data.map(function (item) {
                return {
                  uid: "swap-" + item.id,
                  nama_stasiun: item.nama,
                  tipe: "battery_swap",
                  wilayah: (item.kecamatan ? "Kec. " + item.kecamatan + ", " : "") + (item.kabupaten || "Sleman"),
                  kecamatan: item.kecamatan || "",
                  kode_pos: item.kode_pos || "",
                  alamat: item.alamat,
                  latitude: item.latitude,
                  longitude: item.longitude,
                  status_operasional: item.status || "aktif"
                };
              });
            }
          }

          allStations = spkluItems.concat(swapItems);
          mapDbText.textContent = spkluItems.length + " SPKLU · " + swapItems.length + " Swap";

          const wilayahSet = new Set();
          if (Array.isArray(spkluPayload.wilayah_list)) {
            spkluPayload.wilayah_list.forEach(function (w) { wilayahSet.add(w); });
          }
          swapItems.forEach(function (s) {
            if (s.kecamatan) wilayahSet.add(s.kecamatan);
          });

          Array.from(wilayahSet).sort().forEach(function (w) {
            const opt = document.createElement("option");
            opt.value = w;
            opt.textContent = w;
            wilayahSelect.appendChild(opt);
          });

          renderStations(allStations);
        } catch (err) {
          try {
            const pubRes = await fetch("api/public-stations.php");
            const pubJson = await pubRes.json();
            if (!pubRes.ok || !pubJson || pubJson.ok !== true) {
              throw new Error("offline");
            }
            const pubStations = Array.isArray(pubJson.stations) ? pubJson.stations : [];
            allStations = pubStations.map(function (s) {
              return {
                uid: "st-" + s.id,
                nama_stasiun: s.nama_stasiun,
                tipe: s.jenis_stasiun === "BATTERY_SWAP" ? "battery_swap" : "SPKLU",
                wilayah: s.kota || "D.I. Yogyakarta",
                kecamatan: s.kota || "",
                kode_pos: "",
                alamat: s.alamat || s.kota || "D.I. Yogyakarta",
                latitude: s.has_valid_coords ? Number(s.latitude) : null,
                longitude: s.has_valid_coords ? Number(s.longitude) : null,
                status_operasional: s.status_operasional || "aktif"
              };
            });
            mapDbText.textContent = "MariaDB aktif";
            renderStations(allStations);
          } catch (fallbackErr) {
            mapDbText.textContent = "Database offline";
            countEl.textContent = "00 LOKASI";
            emptyEl.hidden = false;
            emptyEl.textContent = "Gagal memuat data lokasi dari server.";
          }
        }
      }

      searchInput.addEventListener("input", applyFilters);
      wilayahSelect.addEventListener("change", applyFilters);

      typeRow.querySelectorAll(".pill-status").forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeType = btn.getAttribute("data-type") || "";
          typeRow.querySelectorAll(".pill-status").forEach(function (b) {
            b.classList.toggle("is-active", b === btn);
          });
          applyFilters();
        });
      });

      statusRow.querySelectorAll(".pill-status").forEach(function (btn) {
        btn.addEventListener("click", function () {
          activeStatus = btn.getAttribute("data-status") || "";
          statusRow.querySelectorAll(".pill-status").forEach(function (b) {
            b.classList.toggle("is-active", b === btn);
          });
          applyFilters();
        });
      });

      loadFromApi();
    })();
  </script>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
