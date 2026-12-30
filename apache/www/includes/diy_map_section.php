<?php
declare(strict_types=1);

/**
 * ChargeKita — Reusable D.I. Yogyakarta MapLibre Regional Map Section
 * Variabel yang dapat diset sebelum include:
 * - $diyMapKicker (string)
 * - $diyMapTitle (string)
 * - $diyMapSubtitle (string)
 * - $diyMapFrom (string: operator|mitra|petugas|teknisi)
 * - $diyMapMitraId (?int)
 * - $diyMapCompact (bool)
 * - $diyMapStyles (array{light: string, dark: string})
 */
$diyMapKicker = isset($diyMapKicker) && is_string($diyMapKicker) ? $diyMapKicker : 'Regional 01 · Daerah Istimewa Yogyakarta';
$diyMapTitle = isset($diyMapTitle) && is_string($diyMapTitle) ? $diyMapTitle : 'Jaringan Yogyakarta';
$diyMapSubtitle = isset($diyMapSubtitle) && is_string($diyMapSubtitle) ? $diyMapSubtitle : 'Sebaran titik SPKLU dan Battery Swap aktual di Kota Yogyakarta, Sleman, Bantul, Kulon Progo, dan Gunungkidul.';
$diyMapFrom = isset($diyMapFrom) && is_string($diyMapFrom) ? $diyMapFrom : 'operator';
$diyMapMitraId = isset($diyMapMitraId) && is_int($diyMapMitraId) && $diyMapMitraId > 0 ? $diyMapMitraId : 0;
$diyMapCompact = !empty($diyMapCompact);
$diyMapStyles = isset($diyMapStyles) && is_array($diyMapStyles) ? $diyMapStyles : chargekita_get_map_style_urls();
$diyMapFullHref = 'map.php?from=' . rawurlencode($diyMapFrom);
?>
    <section
      class="diy-map-card"
      aria-label="<?= e($diyMapTitle) ?>"
      data-ck-diy-map
      data-style-light="<?= e($diyMapStyles['light']) ?>"
      data-style-dark="<?= e($diyMapStyles['dark']) ?>"
      data-api-url="api/public-stations.php"
      data-map-from="<?= e($diyMapFrom) ?>"
      <?= $diyMapMitraId > 0 ? 'data-mitra-id="' . e((string) $diyMapMitraId) . '"' : '' ?>
    >
      <header class="diy-map-card__head">
        <div>
          <p class="diy-map-card__kicker"><?= e($diyMapKicker) ?></p>
          <h2 class="diy-map-card__title"><?= e($diyMapTitle) ?></h2>
          <p class="diy-map-card__sub"><?= e($diyMapSubtitle) ?></p>
        </div>
        <div class="diy-map-card__actions">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-diy-reset>
            <span>Pusatkan DIY</span>
          </button>
          <a class="ws-btn ws-btn--primary ws-btn--sm" href="<?= e($diyMapFullHref) ?>">
            <span>Peta 3D Lengkap &rarr;</span>
          </a>
        </div>
      </header>

      <div class="diy-region-strip" data-diy-region-strip aria-label="Pilih wilayah kabupaten dan kota D.I. Yogyakarta"></div>

      <div class="diy-map-stage<?= $diyMapCompact ? ' diy-map-stage--compact' : '' ?>">
        <div class="diy-map-canvas" data-diy-canvas aria-label="Peta geografis D.I. Yogyakarta"></div>
        <div class="diy-map-hud" role="status">
          <span class="diy-map-hud__dot" aria-hidden="true"></span>
          <span data-diy-hud-text>Memuat sebaran D.I. Yogyakarta...</span>
        </div>
      </div>

      <div class="diy-map-notice" data-diy-notice role="status" hidden></div>

      <footer class="diy-map-legend" aria-label="Legenda kategori fasilitas dan status operasional">
        <div class="diy-map-legend__group">
          <span class="diy-legend-item">
            <span class="diy-legend-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/></svg>
            </span>
            <span>SPKLU</span>
          </span>
          <span class="diy-legend-item">
            <span class="diy-legend-badge diy-legend-badge--swap" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="17" height="10" rx="2"/><path d="M22 11v2"/></svg>
            </span>
            <span>Battery Swap</span>
          </span>
        </div>

        <div class="diy-map-legend__group">
          <span class="diy-legend-item"><i class="diy-legend-dot diy-legend-dot--tersedia" aria-hidden="true"></i>Tersedia</span>
          <span class="diy-legend-item"><i class="diy-legend-dot diy-legend-dot--digunakan" aria-hidden="true"></i>Digunakan</span>
          <span class="diy-legend-item"><i class="diy-legend-dot diy-legend-dot--perawatan" aria-hidden="true"></i>Perawatan</span>
          <span class="diy-legend-item"><i class="diy-legend-dot diy-legend-dot--offline" aria-hidden="true"></i>Offline</span>
        </div>
      </footer>
    </section>
