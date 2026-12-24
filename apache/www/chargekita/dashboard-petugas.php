<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/api/db.php';

$authUser = require_role(['PETUGAS_LOKASI']);

$stations = [];
$readyCount = 0;
$attentionCount = 0;
$dbConnected = false;

try {
    $pdo = getDbConnection();
    $dbConnected = true;
    $stations = $pdo->query('SELECT * FROM ck_stations ORDER BY code ASC')->fetchAll();
    foreach ($stations as $st) {
        if (($st['status'] ?? '') === 'Tersedia') {
            $readyCount++;
        } elseif (($st['status'] ?? '') === 'Perawatan' || ($st['status'] ?? '') === 'Offline') {
            $attentionCount++;
        }
    }
} catch (Throwable $e) {
    error_log('[ChargeKita Petugas] Failed loading stations: ' . $e->getMessage());
}

$pageTitle = 'ChargeKita — Ruang Kerja Petugas Lokasi';
$activeNav = 'ikhtisar';

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Pemantauan unit lokasi</strong>
      </nav>

      <span class="rl-db-pill <?= $dbConnected ? 'is-ok' : 'is-off' ?>" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span><?= $dbConnected ? 'MariaDB terhubung' : 'Database offline' ?></span>
      </span>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Operasi harian &middot; Petugas Lokasi</span>
        </div>
        <h1 class="ws-title">Pemantauan Unit Lokasi</h1>
        <p class="ws-subtitle">
          Tinjau kesiapan unit SPKLU serta Battery Swap dan perbarui status operasional di titik penugasan.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--primary" href="map.php?from=petugas">
          <span>Buka peta jaringan</span>
        </a>
      </div>
    </section>

    <section class="ws-kpi-grid ws-kpi-grid--3" aria-label="Ringkasan status unit lokasi">
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Unit terpantau</span>
        <p class="ws-kpi-card__val"><?= e(sprintf('%02d', count($stations))) ?></p>
        <span class="ws-kpi-card__note">Titik layanan wilayah tugas</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Unit siap melayani</span>
        <p class="ws-kpi-card__val ws-kpi-card__val--lime"><?= e(sprintf('%02d', $readyCount)) ?></p>
        <span class="ws-kpi-card__note">Status operasional tersedia</span>
      </article>
      <article class="ws-kpi-card">
        <span class="ws-kpi-card__label">Perlu perhatian</span>
        <p class="ws-kpi-card__val"><?= e(sprintf('%02d', $attentionCount)) ?></p>
        <span class="ws-kpi-card__note">Offline atau dalam perawatan</span>
      </article>
    </section>

    <section class="ws-card" aria-labelledby="petugasTableTitle">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Daftar unit penugasan</p>
          <h2 id="petugasTableTitle" class="ws-card__title">Status operasional titik layanan</h2>
        </div>
        <span class="ws-count-pill"><?= e((string) count($stations)) ?> unit</span>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>KODE</th>
              <th>NAMA STASIUN</th>
              <th>KATEGORI</th>
              <th>KAPASITAS</th>
              <th>STATUS</th>
              <th>TINDAKAN LOKASI</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($stations)): ?>
              <tr>
                <td colspan="6">Belum ada unit layanan yang terdaftar.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($stations as $st): ?>
                <?php
                $statusText = (string) ($st['status'] ?? 'Tersedia');
                $badgeClass = match ($statusText) {
                    'Tersedia'  => 'ws-badge--ready',
                    'Digunakan' => 'ws-badge--charging',
                    'Perawatan' => 'ws-badge--maintenance',
                    default     => 'ws-badge--offline',
                };
                ?>
                <tr>
                  <td class="ws-code"><?= e((string) $st['code']) ?></td>
                  <td><strong><?= e((string) $st['name']) ?></strong></td>
                  <td><?= e((string) $st['category']) ?></td>
                  <td><?= e((string) $st['capacity']) ?></td>
                  <td>
                    <span class="ws-badge <?= e($badgeClass) ?>">
                      <span class="ws-badge__dot" aria-hidden="true"></span><?= e($statusText) ?>
                    </span>
                  </td>
                  <td>
                    <a class="ws-btn ws-btn--outline ws-btn--sm" href="status-menu.php?code=<?= e(rawurlencode((string) $st['code'])) ?>">Ubah status</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
