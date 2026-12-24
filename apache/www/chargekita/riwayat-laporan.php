<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/riwayat_repository.php';
require_once __DIR__ . '/includes/riwayat_table.php';
require_once __DIR__ . '/includes/riwayat_export.php';

$roleParam = isset($_GET['role']) && is_string($_GET['role']) ? strtolower(trim($_GET['role'])) : 'operator';
$isMitraView = ($roleParam === 'mitra');

if ($isMitraView) {
    $authUser = require_mitra_ownership();
} else {
    $authUser = require_role(['OPERATOR_PUSAT']);
}

$filters = ck_parse_filters($_GET);
if ($isMitraView) {
    $filters['mitra_id'] = (int) $authUser['mitra_id'];
}
$activeTab = $filters['tab'];

$exportMode = isset($_GET['export']) && is_string($_GET['export']) ? strtolower(trim($_GET['export'])) : '';
if ($exportMode === 'csv') {
    ck_stream_csv_export($filters);
}
if ($exportMode === 'print') {
    ck_render_print_view($filters);
}

$conn = chargekita_get_db_connection();
$filterOpts = ck_fetch_filter_options($conn['pdo'], (int) $filters['mitra_id']);

$report = $activeTab === 'gangguan'
    ? ck_fetch_gangguan_report($filters, false)
    : ck_fetch_aktivitas_report($filters, false);

$buildUrl = static function (array $overrides = []) use ($filters, $isMitraView): string {
    $params = [
        'role'              => $isMitraView ? 'mitra' : null,
        'tab'               => $filters['tab'],
        'q'                 => $filters['q'] !== '' ? $filters['q'] : null,
        'jenis_aktivitas'   => $filters['jenis_aktivitas'] !== '' ? $filters['jenis_aktivitas'] : null,
        'prioritas'         => $filters['prioritas'] !== '' ? $filters['prioritas'] : null,
        'status_penanganan' => $filters['status_penanganan'] !== '' ? $filters['status_penanganan'] : null,
        'stasiun_id'        => $filters['stasiun_id'] > 0 ? $filters['stasiun_id'] : null,
        'date_from'         => $filters['date_from'] !== '' ? $filters['date_from'] : null,
        'date_to'           => $filters['date_to'] !== '' ? $filters['date_to'] : null,
        'sort'              => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
        'page'              => $filters['page'] > 1 ? $filters['page'] : null,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $clean = array_filter($params, static fn($v): bool => $v !== null && $v !== '');
    return 'riwayat-laporan.php' . (count($clean) > 0 ? '?' . http_build_query($clean) : '');
};

$pageTitle = 'ChargeKita — Riwayat & Laporan';
$pageDescription = 'Pusat pencatatan riwayat aktivitas operasional dan laporan gangguan jaringan SPKLU serta Battery Swap ChargeKita.';
$activeNav = 'laporan';
$extraScripts = ['assets/js/riwayat-laporan.js?v=3'];

require __DIR__ . '/includes/workspace_header.php';
?>
  <main class="ws-main" id="konten-utama">
    <div class="ws-context-bar">
      <nav class="ws-breadcrumb" aria-label="Breadcrumb">
        <span>Ruang kerja</span>
        <span class="ws-breadcrumb__sep" aria-hidden="true">/</span>
        <strong>Riwayat &amp; laporan</strong>
      </nav>

      <span class="rl-db-pill <?= $report['db_connected'] ? ($report['schema_ready'] ? 'is-ok' : 'is-warn') : 'is-off' ?>" role="status">
        <span class="rl-db-pill__dot" aria-hidden="true"></span>
        <span><?= $report['db_connected'] ? ($report['schema_ready'] ? 'MariaDB terhubung' : 'Menunggu tabel data') : 'Database offline' ?></span>
      </span>
    </div>

    <section class="ws-page-head">
      <div>
        <div class="ws-eyebrow">
          <span class="ws-eyebrow__dot" aria-hidden="true"></span>
          <span><?= $isMitraView ? 'Portal mitra &middot; Laporan lokasi' : 'Pusat operasi &middot; Fitur 06' ?></span>
        </div>
        <h1 class="ws-title">Riwayat &amp; Laporan</h1>
        <p class="ws-subtitle">
          <?= $isMitraView
              ? 'Telusuri aktivitas operasional dan laporan gangguan pada stasiun properti mitra Anda.'
              : 'Pantau jejak aktivitas operasional personel dan tindak lanjut laporan gangguan pada seluruh jaringan SPKLU dan Battery Swap.' ?>
        </p>
      </div>

      <div class="ws-head-actions rl-no-print">
        <a class="ws-btn ws-btn--outline" href="<?= e($buildUrl(['export' => 'csv', 'page' => null])) ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14" />
          </svg>
          <span>Ekspor CSV</span>
        </a>
        <a class="ws-btn ws-btn--primary" href="<?= e($buildUrl(['export' => 'print', 'page' => null])) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 9V2h12v7" /><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><rect x="6" y="14" width="12" height="8" />
          </svg>
          <span>Cetak laporan</span>
        </a>
      </div>
    </section>

    <section class="rl-kpi-strip <?= $activeTab === 'gangguan' ? 'rl-kpi-strip--4' : 'rl-kpi-strip--3' ?>" aria-label="Ringkasan statistik">
      <?php if ($activeTab === 'gangguan'): ?>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Total laporan</span>
          <p class="rl-kpi__val"><?= e(format_count((int) $report['stats']['total'])) ?></p>
          <span class="rl-kpi__note">Seluruh tiket gangguan tercatat</span>
        </article>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Menunggu penanganan</span>
          <p class="rl-kpi__val"><?= e(format_count((int) $report['stats']['menunggu'])) ?></p>
          <span class="rl-kpi__note">Belum mulai ditangani teknisi</span>
        </article>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Sedang ditangani</span>
          <p class="rl-kpi__val rl-kpi__val--amber"><?= e(format_count((int) $report['stats']['ditangani'])) ?></p>
          <span class="rl-kpi__note">Dalam proses perbaikan</span>
        </article>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Laporan selesai</span>
          <p class="rl-kpi__val rl-kpi__val--lime"><?= e(format_count((int) $report['stats']['selesai'])) ?></p>
          <span class="rl-kpi__note">Penanganan telah ditutup</span>
        </article>
      <?php else: ?>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Total aktivitas</span>
          <p class="rl-kpi__val"><?= e(format_count((int) $report['stats']['total'])) ?></p>
          <span class="rl-kpi__note">Catatan pada tabel riwayat_aktivitas</span>
        </article>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Aktivitas hari ini</span>
          <p class="rl-kpi__val rl-kpi__val--lime"><?= e(format_count((int) $report['stats']['hari_ini'])) ?></p>
          <span class="rl-kpi__note">Tercatat pada tanggal hari ini (WIB)</span>
        </article>
        <article class="rl-kpi-cell">
          <span class="rl-kpi__label">Personel aktif tercatat</span>
          <p class="rl-kpi__val"><?= e(format_count((int) $report['stats']['personel_aktif'])) ?></p>
          <span class="rl-kpi__note">Personel unik dengan catatan aktivitas</span>
        </article>
      <?php endif; ?>
    </section>

    <nav class="ws-tabs rl-no-print" aria-label="Pilih jenis data laporan">
      <a
        class="ws-tab<?= $activeTab === 'aktivitas' ? ' is-active' : '' ?>"
        href="<?= e($buildUrl(['tab' => 'aktivitas', 'page' => null])) ?>"
        <?= $activeTab === 'aktivitas' ? 'aria-current="page"' : '' ?>
      >
        Riwayat Aktivitas
      </a>
      <a
        class="ws-tab<?= $activeTab === 'gangguan' ? ' is-active' : '' ?>"
        href="<?= e($buildUrl(['tab' => 'gangguan', 'page' => null])) ?>"
        <?= $activeTab === 'gangguan' ? 'aria-current="page"' : '' ?>
      >
        Laporan Gangguan
      </a>
    </nav>

    <?php if ($filters['date_error'] !== null): ?>
      <div class="rl-alert rl-alert--warn" role="status"><?= e($filters['date_error']) ?></div>
    <?php endif; ?>

    <section class="rl-card rl-filter-card rl-no-print" aria-label="Filter dan pencarian data">
      <form method="get" action="riwayat-laporan.php" class="rl-filter-form">
        <?php if ($isMitraView): ?>
          <input type="hidden" name="role" value="mitra" />
        <?php endif; ?>
        <input type="hidden" name="tab" value="<?= e($activeTab) ?>" />

        <div class="rl-filter-grid">
          <div class="rl-field rl-field--wide">
            <label for="filterQ">Pencarian</label>
            <input
              type="search"
              id="filterQ"
              name="q"
              value="<?= e($filters['q']) ?>"
              placeholder="<?= $activeTab === 'gangguan' ? 'Cari judul atau deskripsi gangguan...' : 'Cari nama personel atau detail aktivitas...' ?>"
              maxlength="100"
            />
          </div>

          <?php if ($activeTab === 'aktivitas'): ?>
            <div class="rl-field">
              <label for="filterJenis">Jenis aktivitas</label>
              <select id="filterJenis" name="jenis_aktivitas">
                <option value="">Semua jenis</option>
                <?php foreach ($filterOpts['jenis_list'] as $item): ?>
                  <option value="<?= e($item) ?>" <?= $filters['jenis_aktivitas'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php else: ?>
            <div class="rl-field">
              <label for="filterPrioritas">Prioritas</label>
              <select id="filterPrioritas" name="prioritas">
                <option value="">Semua prioritas</option>
                <?php foreach ($filterOpts['prioritas_list'] as $item): ?>
                  <option value="<?= e($item) ?>" <?= $filters['prioritas'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="rl-field">
              <label for="filterStatus">Status penanganan</label>
              <select id="filterStatus" name="status_penanganan">
                <option value="">Semua status</option>
                <?php foreach ($filterOpts['status_list'] as $item): ?>
                  <option value="<?= e($item) ?>" <?= $filters['status_penanganan'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="rl-field">
            <label for="filterStasiun">Stasiun</label>
            <select id="filterStasiun" name="stasiun_id">
              <option value="0">Semua stasiun</option>
              <?php foreach ($filterOpts['stations'] as $st): ?>
                <option value="<?= e((string) $st['stasiun_id']) ?>" <?= $filters['stasiun_id'] === (int) $st['stasiun_id'] ? 'selected' : '' ?>>
                  <?= e((string) $st['nama_stasiun']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="rl-field">
            <label for="filterFrom">Dari tanggal</label>
            <input type="date" id="filterFrom" name="date_from" value="<?= e($filters['date_from']) ?>" />
          </div>

          <div class="rl-field">
            <label for="filterTo">Sampai tanggal</label>
            <input type="date" id="filterTo" name="date_to" value="<?= e($filters['date_to']) ?>" />
          </div>

          <div class="rl-field">
            <label for="filterSort">Urutkan waktu</label>
            <select id="filterSort" name="sort">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Terbaru dahulu</option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Terlama dahulu</option>
            </select>
          </div>

          <div class="rl-filter-actions">
            <button type="submit" class="ws-btn ws-btn--dark ws-btn--sm">Terapkan filter</button>
            <a class="ws-btn ws-btn--outline ws-btn--sm" href="riwayat-laporan.php?<?= $isMitraView ? 'role=mitra&amp;' : '' ?>tab=<?= e($activeTab) ?>">Reset filter</a>
          </div>
        </div>
      </form>
    </section>

    <?php if ($activeTab === 'aktivitas' && count($report['charts']['by_jenis']) > 0): ?>
      <section class="rl-viz-grid" aria-label="Distribusi riwayat aktivitas">
        <?php ck_render_bar_card('Aktivitas berdasarkan jenis', $report['charts']['by_jenis']); ?>
        <?php ck_render_bar_card('Aktivitas berdasarkan personel', $report['charts']['by_personel']); ?>
      </section>
    <?php elseif ($activeTab === 'gangguan' && count($report['charts']['by_status']) > 0): ?>
      <section class="rl-viz-grid rl-viz-grid--3" aria-label="Distribusi laporan gangguan">
        <?php ck_render_bar_card('Distribusi berdasarkan prioritas', $report['charts']['by_prioritas']); ?>
        <?php ck_render_bar_card('Distribusi berdasarkan status', $report['charts']['by_status']); ?>
        <?php ck_render_bar_card('Tren laporan per tanggal', $report['charts']['by_tanggal']); ?>
      </section>
    <?php endif; ?>

    <section class="rl-card" aria-labelledby="tableHeading">
      <div class="rl-table-head">
        <div>
          <h2 id="tableHeading" class="rl-table-title">
            <?= $activeTab === 'gangguan' ? 'Daftar Laporan Gangguan' : 'Daftar Riwayat Aktivitas' ?>
          </h2>
          <p class="rl-table-sub">
            <?= $activeTab === 'gangguan'
                ? 'Tekan tombol Detail untuk melihat rincian laporan dan timeline penanganan.'
                : 'Tekan salah satu baris untuk melihat detail lengkap aktivitas operasional.' ?>
          </p>
        </div>
        <span class="rl-count-pill"><?= e(format_count((int) $report['total'])) ?> data</span>
      </div>

      <?php
      if ($activeTab === 'gangguan') {
          ck_render_gangguan_table($report);
      } else {
          ck_render_aktivitas_table($report);
      }
      ?>

      <footer class="rl-table-foot">
        <span>
          Halaman <?= e((string) $report['page']) ?> dari <?= e((string) $report['total_pages']) ?>
        </span>

        <nav class="rl-pagination" aria-label="Navigasi halaman">
          <?php if ($report['page'] > 1): ?>
            <a class="rl-page-btn" href="<?= e($buildUrl(['page' => $report['page'] - 1])) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
          <?php endif; ?>

          <?php
          $startP = max(1, $report['page'] - 2);
          $endP   = min($report['total_pages'], $report['page'] + 2);
          for ($p = $startP; $p <= $endP; $p++):
          ?>
            <a
              class="rl-page-btn<?= $p === $report['page'] ? ' is-active' : '' ?>"
              href="<?= e($buildUrl(['page' => $p])) ?>"
              <?= $p === $report['page'] ? 'aria-current="page"' : '' ?>
            >
              <?= e((string) $p) ?>
            </a>
          <?php endfor; ?>

          <?php if ($report['page'] < $report['total_pages']): ?>
            <a class="rl-page-btn" href="<?= e($buildUrl(['page' => $report['page'] + 1])) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
          <?php endif; ?>
        </nav>
      </footer>
    </section>
  </main>

  <div class="rl-modal-backdrop" id="aktivitasModal" role="dialog" aria-modal="true" aria-labelledby="aktivitasModalTitle" hidden>
    <div class="rl-modal">
      <div class="rl-modal__head">
        <div>
          <span class="rl-modal__eyebrow">Detail aktivitas</span>
          <h2 id="aktivitasModalTitle" class="rl-modal__title">Aktivitas <span id="actId"></span></h2>
        </div>
        <button type="button" class="rl-icon-btn" data-close-modal="aktivitasModal" aria-label="Tutup detail aktivitas">&times;</button>
      </div>
      <div class="rl-modal__body">
        <dl class="rl-detail-grid">
          <div><dt>ID Aktivitas</dt><dd id="actIdVal" class="rl-cell-mono"></dd></div>
          <div><dt>Waktu Aktivitas</dt><dd id="actWaktu" class="rl-cell-mono"></dd></div>
          <div><dt>Nama Personel</dt><dd id="actPersonel"></dd></div>
          <div><dt>Peran Personel</dt><dd id="actPeran"></dd></div>
          <div><dt>Jenis Aktivitas</dt><dd id="actJenis"></dd></div>
          <div><dt>Stasiun</dt><dd id="actStasiun"></dd></div>
        </dl>
        <div class="rl-detail-block">
          <h3>Detail Aktivitas</h3>
          <p id="actDetail"></p>
        </div>
      </div>
      <div class="rl-modal__foot">
        <button type="button" class="ws-btn ws-btn--dark ws-btn--sm" data-close-modal="aktivitasModal">Tutup</button>
      </div>
    </div>
  </div>

  <div class="rl-modal-backdrop" id="gangguanModal" role="dialog" aria-modal="true" aria-labelledby="gangguanModalTitle" hidden>
    <div class="rl-modal rl-modal--lg">
      <div class="rl-modal__head">
        <div>
          <span class="rl-modal__eyebrow">Detail laporan gangguan</span>
          <h2 id="gangguanModalTitle" class="rl-modal__title"><span id="gJudul"></span></h2>
        </div>
        <button type="button" class="rl-icon-btn" data-close-modal="gangguanModal" aria-label="Tutup detail laporan">&times;</button>
      </div>
      <div class="rl-modal__body">
        <dl class="rl-detail-grid">
          <div><dt>ID Laporan</dt><dd id="gId" class="rl-cell-mono"></dd></div>
          <div><dt>Stasiun</dt><dd id="gStasiun"></dd></div>
          <div><dt>Jenis Stasiun</dt><dd id="gJenisStasiun"></dd></div>
          <div><dt>Pelapor</dt><dd id="gPelapor"></dd></div>
          <div><dt>Teknisi</dt><dd id="gTeknisi"></dd></div>
          <div><dt>Prioritas</dt><dd id="gPrioritas"></dd></div>
          <div><dt>Status Penanganan</dt><dd id="gStatus"></dd></div>
        </dl>

        <div class="rl-detail-block">
          <h3>Deskripsi Lengkap</h3>
          <p id="gDeskripsi"></p>
        </div>

        <div class="rl-timeline-box">
          <h3>Timeline Penanganan</h3>
          <ol class="rl-timeline">
            <li class="rl-timeline__step is-done" id="tlStep1">
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong>1. Laporan dibuat</strong>
                <span id="tlWaktuLapor" class="rl-cell-mono"></span>
              </div>
            </li>
            <li class="rl-timeline__step" id="tlStep2">
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong>2. Penanganan dimulai</strong>
                <span id="tlWaktuMulai" class="rl-cell-mono"></span>
              </div>
            </li>
            <li class="rl-timeline__step" id="tlStep3">
              <span class="rl-timeline__dot" aria-hidden="true"></span>
              <div class="rl-timeline__content">
                <strong>3. Penanganan selesai</strong>
                <span id="tlWaktuSelesai" class="rl-cell-mono"></span>
              </div>
            </li>
          </ol>
        </div>
      </div>
      <div class="rl-modal__foot">
        <button type="button" class="ws-btn ws-btn--dark ws-btn--sm" data-close-modal="gangguanModal">Tutup</button>
      </div>
    </div>
  </div>
<?php require __DIR__ . '/includes/workspace_footer.php'; ?>
