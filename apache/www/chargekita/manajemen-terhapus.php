<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['OPERATOR_PUSAT']);
$pageTitle = 'ChargeKita — Manajemen Stasiun (Terhapus)';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Manajemen stasiun</strong>
      </nav>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Master Data</span>
        </div>
        <h1 class="ws-title">Stasiun Dihapus dari Direktori</h1>
        <p class="ws-subtitle">
          Ringkasan direktori setelah penghapusan titik stasiun dari daftar aktif.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-stasiun.php">
          <span>Buka direktori live</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="tambah-stasiun.php">
          <span>Tambah stasiun</span>
        </a>
      </div>
    </section>

    <section class="ij-banner" aria-label="Konfirmasi penghapusan">
      <div class="ij-banner__left">
        <span class="ij-banner__icon" aria-hidden="true">&#10003;</span>
        <div>
          <p class="ij-banner__kicker">Perubahan tersimpan</p>
          <p class="ij-banner__title">SPK-03 Ringroad Utara telah dihapus dari direktori aktif.</p>
        </div>
      </div>
      <a class="ws-btn ws-btn--outline ws-btn--sm" href="manajemen-stasiun.php">Kembali ke direktori</a>
    </section>

    <section class="ws-card" aria-label="Daftar stasiun tersisa">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Direktori SPKLU</p>
          <h2 class="ws-card__title">Daftar titik layanan aktif</h2>
        </div>
        <span class="ws-count-pill">2 SPKLU</span>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN</th>
              <th>KOORDINAT</th>
              <th>MITRA LOKASI</th>
              <th>KAPASITAS</th>
              <th>STATUS</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="ws-code">SPK-01</td>
              <td><strong>Mall Malioboro</strong></td>
              <td class="rl-cell-mono">-7.7928, 110.3658</td>
              <td>Mall Malioboro</td>
              <td>3 konektor</td>
              <td><span class="ws-badge ws-badge--ready"><span class="ws-badge__dot" aria-hidden="true"></span>Tersedia</span></td>
            </tr>
            <tr>
              <td class="ws-code">SPK-02</td>
              <td><strong>Kawasan Kaliurang</strong></td>
              <td class="rl-cell-mono">-7.6875, 110.4142</td>
              <td>Kawasan Kaliurang</td>
              <td>2 konektor</td>
              <td><span class="ws-badge ws-badge--charging"><span class="ws-badge__dot" aria-hidden="true"></span>Digunakan</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
