<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$requestedMitraId = null;
if (isset($_GET['mitra_id']) && $_GET['mitra_id'] !== '') {
    $rawMitraId = (string) $_GET['mitra_id'];
    if (!ctype_digit($rawMitraId) || (int) $rawMitraId <= 0) {
        http_response_code(400);
        exit('Parameter mitra_id tidak valid.');
    }
    $requestedMitraId = (int) $rawMitraId;
}

$authUser = require_mitra_ownership($requestedMitraId);
$ownMitraId = (int) $authUser['mitra_id'];

$mitraProfile = [
    'mitra_id'      => $ownMitraId,
    'nama_mitra'    => (string) ($authUser['nama'] ?? 'Mitra Lokasi'),
    'jenis_mitra'   => 'Mitra Lokasi ChargeKita',
    'kontak_mitra'  => '',
    'email_mitra'   => (string) ($authUser['email'] ?? ''),
    'alamat_kantor' => 'D.I. Yogyakarta',
];
$mitraStations = [];
$activeTickets = 0;
$dbConnected = false;

$conn = chargekita_get_db_connection();
if ($conn['connected'] && $conn['pdo'] instanceof PDO) {
    $dbConnected = true;
    $pdo = $conn['pdo'];
    try {
        $stmtMitra = $pdo->prepare('SELECT mitra_id, nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor FROM mitra_lokasi WHERE mitra_id = :id LIMIT 1');
        $stmtMitra->execute([':id' => $ownMitraId]);
        $rowMitra = $stmtMitra->fetch();
        if (is_array($rowMitra)) {
            $mitraProfile['nama_mitra'] = (string) $rowMitra['nama_mitra'];
            $mitraProfile['jenis_mitra'] = (string) ($rowMitra['jenis_mitra'] ?: 'Mitra Lokasi ChargeKita');
            $mitraProfile['kontak_mitra'] = (string) ($rowMitra['kontak_mitra'] ?? '');
            $mitraProfile['email_mitra'] = (string) ($rowMitra['email_mitra'] ?? '');
            $mitraProfile['alamat_kantor'] = (string) ($rowMitra['alamat_kantor'] ?: 'D.I. Yogyakarta');
        }

        $stmtStasiun = $pdo->prepare(
            'SELECT stasiun_id, nama_stasiun, jenis_stasiun, kota, status_operasional, status_ketersediaan
             FROM stasiun
             WHERE mitra_id = :id
             ORDER BY stasiun_id ASC'
        );
        $stmtStasiun->execute([':id' => $ownMitraId]);
        $mitraStations = $stmtStasiun->fetchAll();

        $stmtGangguan = $pdo->prepare(
            "SELECT COUNT(*) FROM gangguan g
             INNER JOIN stasiun s ON s.stasiun_id = g.stasiun_id
             WHERE s.mitra_id = :id AND UPPER(g.status_penanganan) NOT IN ('SELESAI', 'DIBATALKAN')"
        );
        $stmtGangguan->execute([':id' => $ownMitraId]);
        $activeTickets = (int) $stmtGangguan->fetchColumn();
    } catch (PDOException $e) {
        error_log('[ChargeKita Mitra] Query error: ' . $e->getMessage());
    }
}

$totalMitraStations = count($mitraStations);
$activeMitraStations = 0;
$spkluReadyCount = 0;
$swapReadyCount = 0;

foreach ($mitraStations as $st) {
    $opUpper = strtoupper((string) ($st['status_operasional'] ?? ''));
    $avUpper = strtoupper((string) ($st['status_ketersediaan'] ?? ''));
    if (!in_array($opUpper, ['NONAKTIF', 'OFFLINE'], true)) {
        $activeMitraStations++;
    }
    if ($avUpper === 'TERSEDIA') {
        if (($st['jenis_stasiun'] ?? '') === 'BATTERY_SWAP') {
            $swapReadyCount++;
        } else {
            $spkluReadyCount++;
        }
    }
}

$pageTitle = 'ChargeKita — Dashboard Mitra';
$activeNav = 'ikhtisar';
$extraScripts = ['assets/js/tickets-module.js?v=1'];

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama" data-ck-tickets-root>
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Dashboard mitra (#<?= e((string) $ownMitraId) ?>)</strong>
      </nav>

      <span class="rl-db-pill <?= $dbConnected ? 'is-ok' : 'is-off' ?>" id="dbStatusPill" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span id="dbStatusText"><?= $dbConnected ? 'MariaDB terhubung' : 'Database offline' ?></span>
      </span>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span>Portal mitra &middot; Monitoring lokasi</span>
        </div>
        <h1 class="ws-title">Ikhtisar Lokasi Mitra</h1>
        <p class="ws-subtitle">
          Pantau kinerja stasiun pengisian, kelola profil properti mitra, dan laporkan kendala teknis secara langsung.
        </p>
      </div>

      <div class="ws-head-actions">
        <button
          type="button"
          class="ws-btn ws-btn--outline"
          id="btnEditMitraProfile"
          data-mitra-profile="<?= e((string) json_encode($mitraProfile, JSON_UNESCAPED_UNICODE)) ?>"
        >
          <span>Edit Profil Mitra</span>
        </button>
        <button type="button" class="ws-btn ws-btn--primary" data-open-ticket-create>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>+ Buat Tiket Gangguan</span>
        </button>
      </div>
    </section>

    <section class="rl-kpi-strip rl-kpi-strip--4" aria-label="Indikator operasi mitra">
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Stasiun aktif</span>
        <p class="rl-kpi__val"><?= e((string) $activeMitraStations) ?></p>
        <span class="rl-kpi__note">dari <?= e((string) $totalMitraStations) ?> stasiun mitra</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">SPKLU tersedia</span>
        <p class="rl-kpi__val rl-kpi__val--lime"><?= e((string) $spkluReadyCount) ?></p>
        <span class="rl-kpi__note">titik SPKLU siap pakai</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Battery Swap tersedia</span>
        <p class="rl-kpi__val"><?= e((string) $swapReadyCount) ?></p>
        <span class="rl-kpi__note">titik swap siap layanan</span>
      </article>
      <article class="rl-kpi-cell">
        <span class="rl-kpi__label">Tiket gangguan aktif</span>
        <p class="rl-kpi__val"><?= e((string) $activeTickets) ?></p>
        <span class="rl-kpi__note"><?= $activeTickets === 0 ? 'tidak ada gangguan aktif' : 'sedang dalam penanganan' ?></span>
      </article>
    </section>

    <section class="ij-hero" aria-label="Telemetri lokasi mitra">
      <div class="ij-hero__copy">
        <div>
          <p class="ij-hero__kicker" id="mitraHeroKicker"><?= e($mitraProfile['jenis_mitra']) ?> &nbsp;/&nbsp; <?= e($mitraProfile['alamat_kantor']) ?></p>
          <h2 class="ij-hero__title" id="mitraHeroTitle"><?= e($mitraProfile['nama_mitra']) ?></h2>
          <p class="ij-hero__sub">Data terisolasi khusus properti milik akun mitra #<?= e((string) $ownMitraId) ?>.</p>
        </div>
        <div class="ij-hero__meta">
          <span class="ij-badge-dark">
            <span class="ij-badge-dark__dot" aria-hidden="true"></span>
            <span><?= e((string) $totalMitraStations) ?> stasiun terdaftar</span>
          </span>
          <span class="ij-hero__sim">&bull;&nbsp; Isolasi kepemilikan aktif</span>
        </div>
      </div>

      <div class="ij-hero__visual" aria-hidden="true">
        <svg class="ij-hero__svg" viewBox="0 0 540 190" fill="none">
          <path d="M85 95 H260 L330 48 H455" stroke="var(--text-primary)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M260 95 H455" stroke="var(--accent-green-deep)" stroke-width="2.2" stroke-linecap="round" />
          <path d="M260 95 L330 142 H455" stroke="var(--accent-green-deep)" stroke-width="2.2" stroke-dasharray="5 4" stroke-linecap="round" />
        </svg>
        <span class="ij-node" style="left: 17%; top: 50%;"><i class="ij-node__dot"></i>MTR-<?= e((string) $ownMitraId) ?></span>
        <span class="ij-node" style="left: 78%; top: 25%;"><i class="ij-node__dot"></i>SPKLU</span>
        <span class="ij-node" style="left: 78%; top: 50%;"><i class="ij-node__dot"></i>BATTERY SWAP</span>
        <span class="ij-node" style="left: 78%; top: 75%;"><i class="ij-node__dot ij-node__dot--warn"></i>TERPANTAU</span>
      </div>
    </section>

    <section class="ws-card" aria-labelledby="mitraStationsTitle">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Properti terdaftar</p>
          <h2 id="mitraStationsTitle" class="ws-card__title">Daftar stasiun milik <?= e($mitraProfile['nama_mitra']) ?></h2>
        </div>
        <span class="ws-count-pill"><?= e((string) $totalMitraStations) ?> stasiun</span>
      </div>

      <?php if (empty($mitraStations)): ?>
        <div class="ws-empty" role="status">
          <p class="ws-empty__title">Belum ada stasiun terdaftar pada akun mitra ini</p>
          <p class="ws-empty__desc">Stasiun SPKLU maupun Battery Swap yang terhubung ke mitra_id #<?= e((string) $ownMitraId) ?> akan otomatis tampil di tabel ini.</p>
        </div>
      <?php else: ?>
        <div class="ws-table-wrap">
          <table class="ws-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>NAMA STASIUN</th>
                <th>KATEGORI</th>
                <th>KOTA</th>
                <th>STATUS OPERASIONAL</th>
                <th>KETERSEDIAAN</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($mitraStations as $stRow): ?>
                <tr>
                  <td class="ws-code">#<?= e((string) $stRow['stasiun_id']) ?></td>
                  <td><strong><?= e((string) $stRow['nama_stasiun']) ?></strong></td>
                  <td><?= e((string) $stRow['jenis_stasiun']) ?></td>
                  <td><?= e((string) $stRow['kota']) ?></td>
                  <td><span class="ws-badge ws-badge--ready"><span class="ws-badge__dot" aria-hidden="true"></span><?= e((string) $stRow['status_operasional']) ?></span></td>
                  <td><?= e((string) $stRow['status_ketersediaan']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="ws-card__foot">
        <span>Hanya menampilkan fasilitas milik mitra_id #<?= e((string) $ownMitraId) ?>.</span>
      </div>
    </section>

    <section class="ws-card" aria-labelledby="mitraTicketsTitle">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Laporan gangguan properti</p>
          <h2 id="mitraTicketsTitle" class="ws-card__title">Tiket gangguan lokasi mitra</h2>
          <p class="ws-card__sub">Pantau progres perbaikan atau ubah laporan selama berstatus MENUNGGU.</p>
        </div>
        <span class="ws-count-pill" id="ckTicketTotalPill">0 tiket</span>
      </div>

      <div class="ws-table-wrap">
        <table class="ws-table">
          <thead>
            <tr>
              <th>ID &amp; KATEGORI</th>
              <th>GANGGUAN &amp; STASIUN</th>
              <th>PRIORITAS</th>
              <th>TEKNISI &amp; PELAPOR</th>
              <th>STATUS</th>
              <th>TINDAKAN</th>
            </tr>
          </thead>
          <tbody id="ticket-rows">
            <tr><td colspan="6" style="padding:20px;color:var(--text-muted);">Memuat tiket properti mitra...</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="ij-banner" aria-label="Status lokasi">
      <div class="ij-banner__left">
        <span class="ij-banner__icon ij-banner__icon--ok" aria-hidden="true">&#10003;</span>
        <div>
          <p class="ij-banner__kicker ij-banner__kicker--ok">Status lokasi</p>
          <p class="ij-banner__title"><?= $activeTickets === 0 ? 'Tidak ada gangguan aktif pada lokasi mitra.' : e((string) $activeTickets) . ' tiket gangguan sedang ditindaklanjuti.' ?></p>
        </div>
      </div>
    </section>
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      var editBtn = document.getElementById("btnEditMitraProfile");
      if (!F || !editBtn) return;

      editBtn.addEventListener("click", function () {
        var profile = {};
        try {
          profile = JSON.parse(editBtn.getAttribute("data-mitra-profile") || "{}");
        } catch (e) {}

        F.openMitraModal("edit", profile, function (updated) {
          if (!updated) return;
          editBtn.setAttribute("data-mitra-profile", JSON.stringify(updated));
          var titleEl = document.getElementById("mitraHeroTitle");
          var kickerEl = document.getElementById("mitraHeroKicker");
          if (titleEl && updated.nama_mitra) titleEl.textContent = updated.nama_mitra;
          if (kickerEl) {
            kickerEl.textContent = (updated.jenis_mitra || "Mitra Lokasi") + "  /  " + (updated.alamat_kantor || "D.I. Yogyakarta");
          }
        }, editBtn);
      });
    });
  </script>

<?php require __DIR__ . '/includes/ticket_dialogs.php'; ?>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
