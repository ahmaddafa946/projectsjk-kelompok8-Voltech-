<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/riwayat_repository.php';
require_once __DIR__ . '/includes/riwayat_table.php';
require_once __DIR__ . '/includes/riwayat_export.php';

$filters = ck_parse_filters($_GET);
$activeTab = $filters['tab'];

// Tangani Ekspor CSV atau Cetak Laporan sebelum output HTML
$exportMode = isset($_GET['export']) && is_string($_GET['export']) ? strtolower(trim($_GET['export'])) : '';
if ($exportMode === 'csv') {
    ck_stream_csv_export($filters);
}
if ($exportMode === 'print') {
    ck_render_print_view($filters);
}

$conn = chargekita_get_db_connection();
$filterOpts = ck_fetch_filter_options($conn['pdo']);

$report = $activeTab === 'gangguan'
    ? ck_fetch_gangguan_report($filters, false)
    : ck_fetch_aktivitas_report($filters, false);

// Helper membangun URL dengan mempertahankan filter aktif
$buildUrl = static function (array $overrides = []) use ($filters): string {
    $params = [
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ChargeKita — Riwayat &amp; Laporan</title>
  <meta name="description" content="Pusat pencatatan riwayat aktivitas operasional dan laporan gangguan jaringan SPKLU serta Battery Swap ChargeKita.">
  <meta name="theme-color" content="#F7F8F6">
  <link rel="stylesheet" href="assets/css/riwayat-laporan.css?v=2">
</head>
<body>
  <a class="rl-skip-link" href="#konten-utama">Lewati ke konten utama</a>

  <div class="rl-shell">
    <div class="rl-backdrop" id="sidebarBackdrop" hidden></div>

    <!-- Sidebar Navigasi Operator (Selaras dengan Landing Page & Dashboard Operator) -->
    <aside class="rl-sidebar" id="operatorSidebar" aria-label="Navigasi operator">
      <div class="rl-sidebar__top">
        <div class="rl-sidebar__head">
          <a class="rl-brand" href="dashboard-operator.html" aria-label="ChargeKita Dashboard Operator">
            <span class="rl-brand__mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
              </svg>
            </span>
            <span class="rl-brand__name">Charge<span class="rl-brand__accent">Kita</span></span>
          </a>
          <button type="button" class="rl-icon-btn rl-sidebar__close" id="sidebarCloseBtn" aria-label="Tutup navigasi">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M6 6l12 12M18 6 6 18"/>
            </svg>
          </button>
        </div>

        <p class="rl-nav-label">Ruang kerja</p>

        <nav class="rl-nav">
          <a class="rl-nav-item" href="dashboard-operator.html">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
              <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
            </svg>
            <span>Ikhtisar jaringan</span>
          </a>
          <a class="rl-nav-item" href="manajemen-stasiun.html">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="4" y="3" width="12" height="18" rx="2"/><path d="M16 8h2a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-2"/><path d="M9 10h2"/>
            </svg>
            <span>Manajemen stasiun</span>
          </a>
          <a class="rl-nav-item" href="dashboard-operator.html#gangguan">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
            <span>Tiket gangguan</span>
          </a>
          <a class="rl-nav-item is-active" href="riwayat-laporan.php" aria-current="page">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>
            </svg>
            <span>Riwayat &amp; laporan</span>
          </a>
          <a class="rl-nav-item" href="map.html">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 21s-6-5.4-6-11a6 6 0 1 1 12 0c0 5.6-6 11-6 11Z"/><circle cx="12" cy="10" r="2.2"/>
            </svg>
            <span>Peta publik</span>
          </a>
        </nav>
      </div>

      <div class="rl-sidebar__bottom">
        <div class="rl-region-card">
          <span class="rl-region-card__label">Wilayah operasi</span>
          <strong class="rl-region-card__val">DI Yogyakarta</strong>
        </div>

        <a class="rl-nav-item" href="login.html">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>
          </svg>
          <span>Keluar</span>
        </a>
      </div>
    </aside>

    <!-- Main Workspace -->
    <div class="rl-main">
      <header class="rl-topbar">
        <div class="rl-topbar__left">
          <button
            type="button"
            class="rl-icon-btn rl-mobile-trigger"
            id="sidebarOpenBtn"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="operatorSidebar"
          >
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
          </button>
          <nav class="rl-breadcrumb" aria-label="Breadcrumb">
            <span>Ruang kerja</span>
            <span class="rl-breadcrumb__sep" aria-hidden="true">/</span>
            <strong>Riwayat &amp; laporan</strong>
          </nav>
        </div>

        <div class="rl-topbar__right">
          <span class="rl-db-pill <?= $report['db_connected'] ? ($report['schema_ready'] ? 'is-ok' : 'is-warn') : 'is-off' ?>" role="status">
            <span class="rl-db-pill__dot" aria-hidden="true"></span>
            <span><?= $report['db_connected'] ? ($report['schema_ready'] ? 'MariaDB terhubung' : 'Menunggu tabel data') : 'Database offline' ?></span>
          </span>
          <span class="rl-user-pill">Operator pusat</span>
        </div>
      </header>

      <main class="rl-content" id="konten-utama">
        <!-- Page Title & Actions -->
        <section class="rl-page-head">
          <div>
            <div class="rl-eyebrow">
              <span class="rl-eyebrow__dot" aria-hidden="true"></span>
              <span>Pusat operasi &middot; Fitur 06</span>
            </div>
            <h1 class="rl-title">Riwayat &amp; Laporan</h1>
            <p class="rl-subtitle">
              Pantau jejak aktivitas operasional personel dan tindak lanjut laporan gangguan pada seluruh jaringan SPKLU dan Battery Swap.
            </p>
          </div>

          <div class="rl-head-actions">
            <a class="rl-btn rl-btn--outline" href="<?= e($buildUrl(['export' => 'csv', 'page' => null])) ?>">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>
              </svg>
              <span>Ekspor CSV</span>
            </a>
            <a class="rl-btn rl-btn--lime" href="<?= e($buildUrl(['export' => 'print', 'page' => null])) ?>" target="_blank" rel="noopener">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
              </svg>
              <span>Cetak laporan</span>
            </a>
          </div>
        </section>

        <!-- Ringkasan Statistik (Dihitung langsung dari MariaDB) -->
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
              <p class="rl-kpi__val rl-kpi__val--green"><?= e(format_count((int) $report['stats']['selesai'])) ?></p>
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
              <p class="rl-kpi__val rl-kpi__val--green"><?= e(format_count((int) $report['stats']['hari_ini'])) ?></p>
              <span class="rl-kpi__note">Tercatat pada tanggal hari ini (WIB)</span>
            </article>
            <article class="rl-kpi-cell">
              <span class="rl-kpi__label">Personel aktif tercatat</span>
              <p class="rl-kpi__val"><?= e(format_count((int) $report['stats']['personel_aktif'])) ?></p>
              <span class="rl-kpi__note">Personel unik dengan catatan aktivitas</span>
            </article>
          <?php endif; ?>
        </section>

        <!-- Tab Navigasi: Riwayat Aktivitas | Laporan Gangguan -->
        <nav class="rl-tabs-bar" aria-label="Pilih jenis data laporan">
          <a
            class="rl-tab<?= $activeTab === 'aktivitas' ? ' is-active' : '' ?>"
            href="riwayat-laporan.php?tab=aktivitas"
            <?= $activeTab === 'aktivitas' ? 'aria-current="page"' : '' ?>
          >
            Riwayat Aktivitas
          </a>
          <a
            class="rl-tab<?= $activeTab === 'gangguan' ? ' is-active' : '' ?>"
            href="riwayat-laporan.php?tab=gangguan"
            <?= $activeTab === 'gangguan' ? 'aria-current="page"' : '' ?>
          >
            Laporan Gangguan
          </a>
        </nav>

        <?php if ($filters['date_error'] !== null): ?>
          <div class="rl-alert" role="status"><?= e($filters['date_error']) ?></div>
        <?php endif; ?>

        <!-- Filter & Pencarian -->
        <section class="rl-card rl-filter-card" aria-label="Filter dan pencarian data">
          <form method="get" action="riwayat-laporan.php" class="rl-filter-form">
            <input type="hidden" name="tab" value="<?= e($activeTab) ?>">

            <div class="rl-filter-grid">
              <div class="rl-field rl-field--wide">
                <label class="rl-label" for="filterQ">Pencarian</label>
                <input
                  type="search"
                  id="filterQ"
                  name="q"
                  class="rl-input"
                  value="<?= e($filters['q']) ?>"
                  placeholder="<?= $activeTab === 'gangguan' ? 'Cari judul atau deskripsi gangguan...' : 'Cari nama personel atau detail aktivitas...' ?>"
                  maxlength="100"
                >
              </div>

              <?php if ($activeTab === 'aktivitas'): ?>
                <div class="rl-field">
                  <label class="rl-label" for="filterJenis">Jenis aktivitas</label>
                  <select id="filterJenis" name="jenis_aktivitas" class="rl-input">
                    <option value="">Semua jenis</option>
                    <?php foreach ($filterOpts['jenis_list'] as $item): ?>
                      <option value="<?= e($item) ?>" <?= $filters['jenis_aktivitas'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php else: ?>
                <div class="rl-field">
                  <label class="rl-label" for="filterPrioritas">Prioritas</label>
                  <select id="filterPrioritas" name="prioritas" class="rl-input">
                    <option value="">Semua prioritas</option>
                    <?php foreach ($filterOpts['prioritas_list'] as $item): ?>
                      <option value="<?= e($item) ?>" <?= $filters['prioritas'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="rl-field">
                  <label class="rl-label" for="filterStatus">Status penanganan</label>
                  <select id="filterStatus" name="status_penanganan" class="rl-input">
                    <option value="">Semua status</option>
                    <?php foreach ($filterOpts['status_list'] as $item): ?>
                      <option value="<?= e($item) ?>" <?= $filters['status_penanganan'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endif; ?>

              <div class="rl-field">
                <label class="rl-label" for="filterStasiun">Stasiun</label>
                <select id="filterStasiun" name="stasiun_id" class="rl-input">
                  <option value="0">Semua stasiun</option>
                  <?php foreach ($filterOpts['stations'] as $st): ?>
                    <option value="<?= e((string) $st['stasiun_id']) ?>" <?= $filters['stasiun_id'] === (int) $st['stasiun_id'] ? 'selected' : '' ?>>
                      <?= e((string) $st['nama_stasiun']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="rl-field">
                <label class="rl-label" for="filterFrom">Dari tanggal</label>
                <input type="date" id="filterFrom" name="date_from" class="rl-input" value="<?= e($filters['date_from']) ?>">
              </div>

              <div class="rl-field">
                <label class="rl-label" for="filterTo">Sampai tanggal</label>
                <input type="date" id="filterTo" name="date_to" class="rl-input" value="<?= e($filters['date_to']) ?>">
              </div>

              <div class="rl-field">
                <label class="rl-label" for="filterSort">Urutkan waktu</label>
                <select id="filterSort" name="sort" class="rl-input">
                  <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Terbaru dahulu</option>
                  <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Terlama dahulu</option>
                </select>
              </div>
            </div>

            <div class="rl-filter-actions">
              <button type="submit" class="rl-btn rl-btn--dark rl-btn--sm">Terapkan filter</button>
              <a class="rl-btn rl-btn--ghost rl-btn--sm" href="riwayat-laporan.php?tab=<?= e($activeTab) ?>">Reset filter</a>
            </div>
          </form>
        </section>

        <!-- Visualisasi Distribusi Sederhana (hanya muncul bila ada data aktual) -->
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

        <!-- Konten Tabel Utama -->
        <section class="rl-card rl-table-card" aria-labelledby="tableHeading">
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

          <!-- Pagination -->
          <footer class="rl-table-foot">
            <span class="rl-foot-meta">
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
    </div>
  </div>

  <!-- Modal Detail Riwayat Aktivitas -->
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
        <button type="button" class="rl-btn rl-btn--dark rl-btn--sm" data-close-modal="aktivitasModal">Tutup</button>
      </div>
    </div>
  </div>

  <!-- Modal Detail Laporan Gangguan + Timeline Penanganan -->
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

        <!-- Visual Timeline Penanganan (3 Tahap dari waktu_lapor, waktu_mulai_tangani, waktu_selesai) -->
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
        <button type="button" class="rl-btn rl-btn--dark rl-btn--sm" data-close-modal="gangguanModal">Tutup</button>
      </div>
    </div>
  </div>

  <script src="assets/js/riwayat-laporan.js?v=2" defer></script>
</body>
</html>
