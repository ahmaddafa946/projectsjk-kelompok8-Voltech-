<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/map_config.php';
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

$diyMapStyles = chargekita_get_map_style_urls();
$pageTitle = 'ChargeKita — Dashboard Petugas Lokasi';
$activeNav = 'dashboard';
$extraCss = [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css',
    'assets/css/diy-map-widget.css?v=1',
];
$extraScripts = [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js',
    'assets/js/diy-map-widget.js?v=1',
    'assets/js/tickets-module.js?v=1',
];

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama" data-ck-tickets-root>
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Dashboard petugas lokasi</strong>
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
          Tinjau kesiapan unit SPKLU serta Battery Swap, perbarui status operasional, dan laporkan gangguan di titik penugasan.
        </p>
      </div>

      <div class="ws-head-actions">
        <a class="ws-btn ws-btn--outline" href="map.php?from=petugas">
          <span>Buka peta jaringan</span>
        </a>
        <button type="button" class="ws-btn ws-btn--primary" data-open-ticket-create>
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
          </svg>
          <span>+ Buat Tiket Gangguan</span>
        </button>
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

<?php
    $diyMapKicker = 'Pemantauan Wilayah · D.I. Yogyakarta';
    $diyMapTitle = 'Peta Sebaran Titik Penugasan';
    $diyMapSubtitle = 'Lokasi aktual unit SPKLU dan Battery Swap di Kota Yogyakarta, Sleman, Bantul, Kulon Progo, dan Gunungkidul.';
    $diyMapFrom = 'petugas';
    $diyMapMitraId = 0;
    $diyMapCompact = true;
    require __DIR__ . '/includes/diy_map_section.php';
?>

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
                    <span class="ws-badge <?= e($badgeClass) ?>" data-petugas-badge="<?= e((string) $st['code']) ?>">
                      <span class="ws-badge__dot" aria-hidden="true"></span><?= e($statusText) ?>
                    </span>
                  </td>
                  <td>
                    <button
                      type="button"
                      class="ck-action-btn"
                      data-petugas-status-btn
                      data-code="<?= e((string) $st['code']) ?>"
                      data-name="<?= e((string) $st['name']) ?>"
                      data-status="<?= e($statusText) ?>"
                    >Ubah status</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="ws-card" aria-labelledby="petugasTicketsTitle">
      <div class="ws-card__head">
        <div>
          <p class="ws-card__kicker">Pelaporan insiden lapangan</p>
          <h2 id="petugasTicketsTitle" class="ws-card__title">Tiket gangguan &amp; tindak lanjut</h2>
          <p class="ws-card__sub">Anda dapat melihat detail tiket dan mengubah laporan yang Anda buat selama status masih MENUNGGU.</p>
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
            <tr><td colspan="6" style="padding:20px;color:var(--text-muted);">Memuat tiket gangguan...</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- MODAL: UBAH STATUS UNIT PETUGAS -->
  <div class="ck-overlay" id="ckPetugasStatusModal" hidden>
    <section class="ck-dialog ck-dialog--modal ck-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="ckPetugasStatusTitle">
      <header class="ck-dialog__head">
        <div>
          <span class="ck-dialog__eyebrow"><span class="ck-dialog__eyebrow-dot"></span>Kontrol Unit Lokasi</span>
          <h2 class="ck-dialog__title" id="ckPetugasStatusTitle">Ubah Status Operasional</h2>
          <p class="ck-dialog__sub" id="ckPetugasStatusSub">—</p>
        </div>
        <button type="button" class="ck-dialog__close" data-ck-close="ckPetugasStatusModal" aria-label="Tutup">&times;</button>
      </header>
      <div class="ck-dialog__body">
        <form id="ckPetugasStatusForm" class="ck-form" novalidate>
          <div class="ck-form-alert" hidden></div>
          <input type="hidden" name="code" value="" />
          <div class="ck-field">
            <label class="ck-field__label" for="petStatusSelect">Status operasional unit</label>
            <select class="ck-select" id="petStatusSelect" name="status" data-autofocus>
              <option value="Tersedia">Tersedia (Siap melayani)</option>
              <option value="Digunakan">Digunakan (Sedang aktif)</option>
              <option value="Perawatan">Perawatan (Inspeksi / servis)</option>
              <option value="Offline">Offline (Tidak beroperasi)</option>
            </select>
          </div>
        </form>
      </div>
      <footer class="ck-dialog__foot">
        <div class="ck-dialog__foot-end">
          <button type="button" class="ws-btn ws-btn--outline ws-btn--sm" data-ck-close="ckPetugasStatusModal">Batal</button>
          <button type="submit" form="ckPetugasStatusForm" class="ws-btn ws-btn--primary ws-btn--sm">Simpan Status</button>
        </div>
      </footer>
    </section>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var F = window.ChargeKitaForms;
      if (!F) return;

      var form = document.getElementById("ckPetugasStatusForm");
      document.querySelectorAll("[data-petugas-status-btn]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          form.reset();
          form.elements.code.value = btn.getAttribute("data-code") || "";
          form.elements.status.value = btn.getAttribute("data-status") || "Tersedia";
          document.getElementById("ckPetugasStatusSub").textContent =
            (btn.getAttribute("data-code") || "") + " · " + (btn.getAttribute("data-name") || "");
          F.open("ckPetugasStatusModal", { trigger: btn });
        });
      });

      form.addEventListener("submit", async function (ev) {
        ev.preventDefault();
        F.clearFormErrors(form);
        var code = form.elements.code.value;
        var nextStatus = form.elements.status.value;
        F.setSubmitting(form, true, "Menyimpan...");
        try {
          await F.apiRequest("api/stations.php", {
            method: "PATCH",
            body: { code: code, status: nextStatus }
          });
          F.markClean(document.getElementById("ckPetugasStatusModal"));
          F.close("ckPetugasStatusModal", true);
          F.toast("Status Unit Diperbarui", code + " kini berstatus " + nextStatus + ".");
          window.location.reload();
        } catch (err) {
          F.applyServerErrors(form, err.errors, err.message);
        } finally {
          F.setSubmitting(form, false);
        }
      });
    });
  </script>

<?php require __DIR__ . '/includes/ticket_dialogs.php'; ?>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
