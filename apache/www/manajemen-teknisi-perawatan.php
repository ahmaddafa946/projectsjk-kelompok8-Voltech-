<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$authUser = require_role(['TEKNISI']);
$pageTitle = 'ChargeKita — Manajemen Stasiun Teknisi (Perawatan)';
$activeNav = 'stasiun';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Manajemen stasiun (Perawatan)</strong>
      </nav>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi &middot; Pemeliharaan Lapangan</span>
        </div>
        <h1 class="ws-title">Manajemen Stasiun</h1>
        <p class="ws-subtitle">
          Status SPK-03 Ringroad Utara telah diperbarui menjadi Perawatan oleh teknisi lapangan.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="manajemen-teknisi.php">
          <span>Kembali ke daftar utama</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="tiket-gangguan.php">
          <span>Tindak lanjuti tiket</span>
        </a>
      </div>
    </section>

    <section class="ws-kpi-grid ws-kpi-grid--3" aria-label="Ringkasan stasiun">
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Stasiun terdaftar</span>
        <p class="ws-kpi-card__val">05</p>
        <span class="ws-kpi-card__note">Seluruh titik layanan</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Dalam perawatan</span>
        <p class="ws-kpi-card__val">02</p>
        <span class="ws-kpi-card__note">SPK-03 &amp; SWP-02</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Siap beroperasi</span>
        <p class="ws-kpi-card__val ws-kpi-card__val--lime">03</p>
        <span class="ws-kpi-card__note">Tersedia dan digunakan</span>
      </article>
    </section>

    <section class="ws-card" aria-label="Direktori stasiun teknisi perawatan">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Status terkini</p>
          <h2 class="ws-card__title">Direktori stasiun &amp; pemeliharaan</h2>
        </div>
        <span class="ws-count-pill">3 SPKLU</span>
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
            <tr>
              <td class="ws-code">SPK-03</td>
              <td><strong>Ringroad Utara</strong></td>
              <td class="rl-cell-mono">-7.7584, 110.3980</td>
              <td>Ringroad Utara</td>
              <td>2 konektor</td>
              <td><span class="ws-badge ws-badge--maintenance"><span class="ws-badge__dot" aria-hidden="true"></span>Perawatan</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="ij-banner" aria-label="Konfirmasi pembaruan">
      <div class="ij-banner__left">
        <span class="ij-banner__icon ij-banner__icon--ok" aria-hidden="true">&#10003;</span>
        <div>
          <p class="ij-banner__kicker ij-banner__kicker--ok">Perubahan tersimpan</p>
          <p class="ij-banner__title">SPK-03 Ringroad Utara kini berstatus Perawatan.</p>
        </div>
      </div>
    </section>
  </main>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
