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

$rawLightStyle = chargekita_read_env_string('MAP_STYLE_LIGHT_URL', 'https://tiles.openfreemap.org/styles/bright');
$legacyDarkFallback = chargekita_read_env_string('MAP_STYLE_3D_URL', 'https://tiles.openfreemap.org/styles/dark');
$rawDarkStyle = chargekita_read_env_string('MAP_STYLE_DARK_URL', $legacyDarkFallback);
$rawMapApiKey = chargekita_read_env_string('MAP_API_KEY', '');

if ($rawMapApiKey !== '') {
    $encodedKey = rawurlencode($rawMapApiKey);
    $resolvedStyleLightUrl = str_contains($rawLightStyle, '{key}')
        ? str_replace('{key}', $encodedKey, $rawLightStyle)
        : $rawLightStyle;
    $resolvedStyleDarkUrl = str_contains($rawDarkStyle, '{key}')
        ? str_replace('{key}', $encodedKey, $rawDarkStyle)
        : $rawDarkStyle;
} else {
    $resolvedStyleLightUrl = $rawLightStyle;
    $resolvedStyleDarkUrl = $rawDarkStyle;
}

$pageTitle = $isPublicMapMode
    ? 'ChargeKita — Peta Interaktif 3D SPKLU & Battery Swap'
    : 'ChargeKita — Peta Jaringan 3D Operasional';
$activeNav = 'peta';
$bodyClass = 'ws-body--map';
$extraCss = [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css',
    'assets/css/map-3d.css?v=2',
];
$extraScripts = [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js',
    'assets/js/map-3d.js?v=2',
];
$hideWorkspaceFooterBar = true;

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="m3d-shell" id="konten-utama">
    <aside class="m3d-sidebar" aria-label="Direktori lokasi SPKLU dan Battery Swap">
      <div class="m3d-sidebar__head">
        <div class="m3d-kicker-row">
          <span class="m3d-kicker">
            <span class="m3d-kicker__dot" aria-hidden="true"></span>
            <span><?= $isPublicMapMode ? 'Peta Publik 3D' : 'Peta Jaringan 3D' ?></span>
          </span>
          <span class="m3d-db-badge" id="mapDbBadge">Memuat DB</span>
        </div>

        <h1 class="m3d-title"><?= $isPublicMapMode ? 'Temukan Stasiun Terdekat' : 'Sebaran Titik Jaringan' ?></h1>
        <p class="m3d-subtitle">
          Eksplorasi 3D lokasi SPKLU dan Battery Swap terverifikasi di wilayah D.I. Yogyakarta.
        </p>

        <label class="m3d-search" for="stationSearch">
          <svg class="m3d-search__icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          <input
            id="stationSearch"
            class="m3d-search__input"
            type="search"
            placeholder="Cari nama stasiun, jalan, atau wilayah..."
            autocomplete="off"
          />
          <button type="button" class="m3d-search__clear" id="clearSearchBtn" aria-label="Bersihkan pencarian" hidden>&times;</button>
        </label>

        <div class="m3d-filter-group" id="typeFilterRow" role="group" aria-label="Filter jenis fasilitas">
          <button type="button" class="m3d-chip is-active" data-type="ALL">Semua</button>
          <button type="button" class="m3d-chip" data-type="SPKLU">SPKLU</button>
          <button type="button" class="m3d-chip" data-type="BATTERY_SWAP">Battery Swap</button>
        </div>

        <div class="m3d-filter-group" id="statusFilterRow" role="group" aria-label="Filter status operasional">
          <button type="button" class="m3d-chip is-active" data-status="">Semua Status</button>
          <button type="button" class="m3d-chip" data-status="tersedia">
            <span class="m3d-dot m3d-dot--tersedia" aria-hidden="true"></span>Tersedia
          </button>
          <button type="button" class="m3d-chip" data-status="digunakan">
            <span class="m3d-dot m3d-dot--digunakan" aria-hidden="true"></span>Digunakan
          </button>
          <button type="button" class="m3d-chip" data-status="perawatan">
            <span class="m3d-dot m3d-dot--perawatan" aria-hidden="true"></span>Perawatan
          </button>
          <button type="button" class="m3d-chip" data-status="offline">
            <span class="m3d-dot m3d-dot--offline" aria-hidden="true"></span>Offline
          </button>
        </div>
      </div>

      <div class="m3d-meta-bar">
        <span class="m3d-meta-bar__count" id="stationCount">Memuat...</span>
        <button type="button" class="m3d-reset-btn" id="resetFiltersBtn" hidden>Reset filter</button>
      </div>

      <div class="m3d-list-wrap" role="region" aria-label="Daftar lokasi fasilitas">
        <div id="stationList" role="list"></div>
        <div class="m3d-empty" id="emptyState" hidden>Tidak ada lokasi yang sesuai filter.</div>
      </div>
    </aside>

    <section class="m3d-stage" aria-label="Peta interaktif 3D wilayah D.I. Yogyakarta">
      <div
        id="ckMap3dCanvas"
        class="m3d-canvas"
        data-style-light="<?= e($resolvedStyleLightUrl) ?>"
        data-style-dark="<?= e($resolvedStyleDarkUrl) ?>"
        data-style-3d="<?= e($resolvedStyleDarkUrl) ?>"
        data-api-url="api/public-stations.php"
      ></div>

      <div class="m3d-hud-top">
        <div class="m3d-region-pill">
          <span class="m3d-region-pill__title">D.I. Yogyakarta</span>
          <span class="m3d-mode-tag" id="mapModeTag">3D Vector Buildings</span>
          <span class="m3d-telemetry" id="cameraTelemetry">Pitch 56&deg; &middot; Rotasi 342&deg; &middot; Z13.4</span>
        </div>

        <div class="m3d-camera-bar" role="toolbar" aria-label="Kontrol kamera 3D dan mode peta">
          <button type="button" class="m3d-cam-btn is-active" id="btnToggle3d" title="Ubah kemiringan pitch kamera 3D">
            3D Tilt Aktif
          </button>
          <button type="button" class="m3d-cam-btn" id="btnRotateLeft" aria-label="Putar peta 45 derajat ke kiri" title="Putar kiri 45 derajat">
            &#8630; 45&deg;
          </button>
          <button type="button" class="m3d-cam-btn" id="btnRotateRight" aria-label="Putar peta 45 derajat ke kanan" title="Putar kanan 45 derajat">
            &#8631; 45&deg;
          </button>
          <button type="button" class="m3d-cam-btn" id="btnResetView" title="Pusatkan kembali kamera ke Yogyakarta">
            Pusat DIY
          </button>
          <button type="button" class="m3d-cam-btn" id="btnToggleFallback" title="Alihkan antara 3D Vector dan Fallback 2D">
            Fallback 2D
          </button>
        </div>
      </div>

      <div class="m3d-legend" aria-label="Legenda status fasilitas">
        <span class="m3d-legend__label">STATUS UNIT</span>
        <span class="m3d-legend__item"><span class="m3d-dot m3d-dot--tersedia" aria-hidden="true"></span>Tersedia</span>
        <span class="m3d-legend__item"><span class="m3d-dot m3d-dot--digunakan" aria-hidden="true"></span>Digunakan</span>
        <span class="m3d-legend__item"><span class="m3d-dot m3d-dot--perawatan" aria-hidden="true"></span>Perawatan</span>
        <span class="m3d-legend__item"><span class="m3d-dot m3d-dot--offline" aria-hidden="true"></span>Offline</span>
      </div>

      <div class="m3d-toast" id="mapToast" role="status" aria-live="polite" hidden></div>
    </section>
  </main>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
