<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/riwayat_auth.php';
require_once __DIR__ . '/includes/riwayat_repository.php';
require_once __DIR__ . '/includes/riwayat_export.php';
require_once __DIR__ . '/includes/riwayat_table.php';

$user         = ck_current_user();
$allViews     = ck_report_views();
$allowedViews = ck_allowed_views_for_role($user['role']);
$filters      = ck_parse_filters($_GET);

$requestedView = isset($_GET['view']) && is_string($_GET['view']) ? trim($_GET['view']) : '';
$accessDenied  = false;

if ($requestedView === '') {
    $activeView = $user['default_view'];
} elseif (!isset($allViews[$requestedView])) {
    $activeView = $user['default_view'];
} elseif (!ck_can_access_view($user['role'], $requestedView)) {
    $accessDenied = true;
    $activeView   = $requestedView;
    http_response_code(403);
} else {
    $activeView = $requestedView;
}

// Tangani Ekspor CSV atau Cetak PDF sebelum output HTML
$exportMode = isset($_GET['export']) && is_string($_GET['export']) ? strtolower(trim($_GET['export'])) : '';
if (!$accessDenied && $exportMode === 'csv') {
    ck_stream_csv_export($activeView, $user, $filters);
}
if (!$accessDenied && $exportMode === 'pdf') {
    ck_render_print_pdf_view($activeView, $user, $filters);
}

$viewMeta = $allViews[$activeView] ?? $allViews[$user['default_view']];
$conn     = chargekita_get_db_connection();
$pdo      = $conn['pdo'];

$stations     = ck_fetch_station_options($pdo, $user);
$technicians  = ($activeView === 'audit_teknisi') ? ck_fetch_technician_options($pdo) : [];
$actTypes     = in_array($activeView, ['log_operasional', 'log_mitra', 'audit_operator'], true) ? ck_fetch_activity_types($pdo) : [];
$ticketStatus = in_array($activeView, ['audit_teknisi', 'riwayat_teknisi'], true) ? ck_fetch_ticket_statuses($pdo) : [];

$report = $accessDenied
    ? [
        'db_connected'     => $conn['connected'],
        'source_available' => false,
        'source_tables'    => [],
        'empty_title'      => 'Akses ditolak (403)',
        'empty_message'    => 'Peran aktif Anda tidak memiliki kewenangan untuk membuka tampilan ini.',
        'rows'             => [],
        'total'            => 0,
        'page'             => 1,
        'per_page'         => 10,
        'total_pages'      => 1,
    ]
    : ck_fetch_report_data($activeView, $user, $filters, false);

// Helper membangun URL dengan mempertahankan filter aktif
$buildUrl = static function (array $overrides = []) use ($activeView, $filters): string {
    $params = [
        'view'             => $activeView,
        'date_from'        => $filters['date_from'],
        'date_to'          => $filters['date_to'],
        'stasiun_id'       => $filters['stasiun_id'] > 0 ? $filters['stasiun_id'] : null,
        'teknisi_id'       => $filters['teknisi_id'] > 0 ? $filters['teknisi_id'] : null,
        'jenis_aktivitas'  => $filters['jenis_aktivitas'] !== '' ? $filters['jenis_aktivitas'] : null,
        'status_pekerjaan' => $filters['status_pekerjaan'] !== '' ? $filters['status_pekerjaan'] : null,
        'q'                => $filters['q'] !== '' ? $filters['q'] : null,
        'sort_dir'         => $filters['sort_dir'] !== 'DESC' ? $filters['sort_dir'] : null,
        'page'             => $filters['page'] > 1 ? $filters['page'] : null,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $clean = array_filter($params, static fn($v): bool => $v !== null && $v !== '');
    return 'riwayat-laporan.php' . (count($clean) > 0 ? '?' . http_build_query($clean) : '');
};

$selectedStationName = 'Semua stasiun';
foreach ($stations as $st) {
    if ((int) $st['stasiun_id'] === $filters['stasiun_id']) {
        $selectedStationName = (string) $st['nama_stasiun'];
        break;
    }
}

$sidebarItems = ck_sidebar_items_for_role($user['role']);
$csrfToken    = ck_csrf_token();
$periodLabel  = ck_format_date_id($filters['date_from']) . ' — ' . ck_format_date_id($filters['date_to']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ChargeKita — <?= e($viewMeta['title']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Onest:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  >
  <link rel="stylesheet" href="workspace.css">
  <link rel="stylesheet" href="assets/css/riwayat-laporan.css">
</head>
<body>
  <a class="rl-skip-link" href="#konten-laporan">Lewati ke konten laporan</a>

  <div class="app-layout rl-layout">
    <!-- Mobile Sidebar Backdrop -->
    <div class="rl-sidebar-backdrop" id="sidebarBackdrop" hidden></div>

    <!-- Left Navigation Sidebar (sesuai Figma ChargeKita) -->
    <aside class="sidebar rl-sidebar" id="workspaceSidebar" aria-label="Navigasi utama">
      <div>
        <div class="rl-sidebar-head">
          <a class="sidebar__brand" href="<?= e($user['role'] === CK_ROLE_MITRA ? 'dashboard-mitra.html' : 'dashboard-operator.html') ?>">
            <span class="sidebar__mark" aria-hidden="true">
              <img src="assets/workspace/bolt-logo.svg" alt="" width="22" height="24">
            </span>
            <span class="sidebar__title">ChargeKita</span>
          </a>
          <button type="button" class="rl-sidebar-close" id="sidebarCloseBtn" aria-label="Tutup navigasi">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M6 6l12 12M18 6 6 18"/>
            </svg>
          </button>
        </div>

        <p class="sidebar__section-label">RUANG KERJA</p>

        <nav class="sidebar__nav">
          <?php foreach ($sidebarItems as $item): ?>
            <a
              class="nav-item<?= $item['active'] ? ' is-active' : '' ?>"
              href="<?= e($item['href']) ?>"
              <?= $item['active'] ? 'aria-current="page"' : '' ?>
            >
              <img class="nav-item__icon" src="<?= e($item['icon']) ?>" alt="" width="19" height="19">
              <span><?= e($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="sidebar__bottom">
        <div class="region-box">
          <div class="region-box__header">
            <img src="assets/workspace/nav-pin.svg" alt="" width="17" height="17">
            <span class="region-box__label">WILAYAH OPERASI</span>
          </div>
          <p class="region-box__value">DI Yogyakarta</p>
        </div>

        <a class="nav-item" href="index.html">
          <img class="nav-item__icon" src="assets/workspace/nav-logout.svg" alt="" width="19" height="19">
          <span>Keluar</span>
        </a>
      </div>
    </aside>

    <!-- Main Workspace Area -->
    <div class="main-area">
      <header class="topbar rl-topbar">
        <div class="rl-topbar-left">
          <button
            type="button"
            class="rl-mobile-trigger"
            id="sidebarOpenBtn"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="workspaceSidebar"
          >
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
          </button>

          <div class="breadcrumb" aria-label="Breadcrumb">
            <span class="breadcrumb__root">Ruang kerja</span>
            <span class="breadcrumb__sep" aria-hidden="true">/</span>
            <span class="breadcrumb__current">Riwayat &amp; laporan</span>
          </div>
        </div>

        <div class="rl-topbar-right">
          <div class="user-pill" title="Peran sesi aktif (RBAC server-side)">
            <img src="assets/workspace/nav-user.svg" alt="" width="19" height="19">
            <span><?= e($user['role_label']) ?></span>
          </div>

          <!-- Pengalih Peran Sesi Pengujian RBAC (POST + CSRF) -->
          <form method="post" action="riwayat-laporan.php" class="rl-role-form" aria-label="Ubah sesi peran untuk pengujian RBAC">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <label class="rl-sr-only" for="roleSwitchSelect">Peran sesi</label>
            <select id="roleSwitchSelect" name="ck_switch_role" class="rl-role-select" onchange="this.form.submit()">
              <option value="<?= e(CK_ROLE_OPERATOR) ?>" <?= $user['role'] === CK_ROLE_OPERATOR ? 'selected' : '' ?>>Operator Pusat</option>
              <option value="<?= e(CK_ROLE_MITRA) ?>" <?= $user['role'] === CK_ROLE_MITRA ? 'selected' : '' ?>>Mitra Lokasi</option>
              <option value="<?= e(CK_ROLE_TEKNISI) ?>" <?= $user['role'] === CK_ROLE_TEKNISI ? 'selected' : '' ?>>Teknisi Lapangan</option>
            </select>
          </form>
        </div>
      </header>

      <main class="content-wrap rl-content" id="konten-laporan">
        <!-- Page Header (Figma 2:61) -->
        <section class="rl-page-head">
          <div>
            <p class="page-header__eyebrow"><?= e($viewMeta['eyebrow']) ?></p>
            <h1 class="page-header__title"><?= e($viewMeta['title']) ?></h1>
            <p class="rl-page-desc"><?= e($viewMeta['description']) ?></p>
          </div>

          <?php if (!$accessDenied): ?>
            <div class="rl-export-actions">
              <a
                class="rl-btn rl-btn--outline"
                href="<?= e($buildUrl(['export' => 'csv', 'page' => null])) ?>"
              >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 3v12"/>
                  <path d="m7 10 5 5 5-5"/>
                  <path d="M5 21h14"/>
                </svg>
                <span>Ekspor CSV</span>
              </a>

              <a
                class="rl-btn rl-btn--primary"
                href="<?= e($buildUrl(['export' => 'pdf', 'page' => null])) ?>"
                target="_blank"
                rel="noopener"
              >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 3v12"/>
                  <path d="m7 10 5 5 5-5"/>
                  <path d="M5 21h14"/>
                </svg>
                <span>Ekspor PDF</span>
              </a>
            </div>
          <?php endif; ?>
        </section>

        <?php if ($accessDenied): ?>
          <!-- Server-Side RBAC Access Denied -->
          <section class="rl-card rl-denied-card" role="alert">
            <h2 class="rl-denied__title">Akses ditolak (HTTP 403)</h2>
            <p class="rl-denied__desc">
              Akun dengan peran <strong><?= e($user['role_label']) ?></strong> tidak memiliki izin untuk membuka tampilan <code><?= e($activeView) ?></code>.
            </p>
            <a class="rl-btn rl-btn--primary" href="riwayat-laporan.php?view=<?= e($user['default_view']) ?>">
              Kembali ke tampilan berwenang
            </a>
          </section>
        <?php else: ?>

          <?php if ($filters['date_error'] !== null): ?>
            <div class="rl-alert rl-alert--warn" role="status">
              <?= e($filters['date_error']) ?>
            </div>
          <?php endif; ?>

          <!-- Filter Card (Figma 2:61 + Overlays 2:6333 & 2:6334) -->
          <section class="rl-card rl-filter-card" aria-label="Filter laporan">
            <form method="get" action="riwayat-laporan.php" id="reportFilterForm" class="rl-filter-form">
              <input type="hidden" name="view" value="<?= e($activeView) ?>">
              <input type="hidden" name="date_from" id="hiddenDateFrom" value="<?= e($filters['date_from']) ?>">
              <input type="hidden" name="date_to" id="hiddenDateTo" value="<?= e($filters['date_to']) ?>">
              <input type="hidden" name="stasiun_id" id="hiddenStasiunId" value="<?= e((string) $filters['stasiun_id']) ?>">

              <div class="rl-filter-grid">
                <!-- Periode Laporan (Trigger Overlay 2:6333) -->
                <div class="rl-field">
                  <span class="rl-field__label">PERIODE LAPORAN</span>
                  <button
                    type="button"
                    class="rl-picker-trigger"
                    id="openPeriodModal"
                    aria-haspopup="dialog"
                    aria-controls="periodModal"
                  >
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <rect x="3" y="4" width="18" height="18" rx="2"/>
                      <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                    <span id="periodLabelText"><?= e($periodLabel) ?></span>
                  </button>
                </div>

                <!-- Lokasi Stasiun (Trigger Overlay 2:6334) -->
                <div class="rl-field">
                  <span class="rl-field__label"><?= $activeView === 'riwayat_teknisi' ? 'LOKASI PENUGASAN' : 'LOKASI STASIUN' ?></span>
                  <button
                    type="button"
                    class="rl-picker-trigger"
                    id="openStationModal"
                    aria-haspopup="dialog"
                    aria-controls="stationModal"
                  >
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M12 21s-6-5.4-6-11a6 6 0 1 1 12 0c0 5.6-6 11-6 11Z"/>
                      <circle cx="12" cy="10" r="2.2"/>
                    </svg>
                    <span id="stationLabelText"><?= e($selectedStationName) ?></span>
                  </button>
                </div>

                <!-- Filter Kontekstual: Teknisi (khusus Audit Teknisi) -->
                <?php if ($activeView === 'audit_teknisi'): ?>
                  <div class="rl-field">
                    <label class="rl-field__label" for="filterTeknisi">TEKNISI</label>
                    <select id="filterTeknisi" name="teknisi_id" class="rl-input">
                      <option value="0">Semua teknisi</option>
                      <?php foreach ($technicians as $tech): ?>
                        <option value="<?= e((string) $tech['personel_id']) ?>" <?= $filters['teknisi_id'] === (int) $tech['personel_id'] ? 'selected' : '' ?>>
                          <?= e((string) $tech['nama_personel']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                <?php endif; ?>

                <!-- Filter Kontekstual: Jenis Aktivitas -->
                <?php if (in_array($activeView, ['log_operasional', 'log_mitra', 'audit_operator'], true)): ?>
                  <div class="rl-field">
                    <label class="rl-field__label" for="filterJenis">JENIS AKTIVITAS</label>
                    <select id="filterJenis" name="jenis_aktivitas" class="rl-input">
                      <option value="">Semua aktivitas</option>
                      <?php foreach ($actTypes as $type): ?>
                        <option value="<?= e($type) ?>" <?= $filters['jenis_aktivitas'] === $type ? 'selected' : '' ?>>
                          <?= e($type) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                <?php endif; ?>

                <!-- Filter Kontekstual: Status Pekerjaan -->
                <?php if (in_array($activeView, ['audit_teknisi', 'riwayat_teknisi'], true)): ?>
                  <div class="rl-field">
                    <label class="rl-field__label" for="filterStatus">STATUS PEKERJAAN</label>
                    <select id="filterStatus" name="status_pekerjaan" class="rl-input">
                      <option value="">Semua status</option>
                      <?php foreach ($ticketStatus as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status_pekerjaan'] === $st ? 'selected' : '' ?>>
                          <?= e($st) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                <?php endif; ?>

                <!-- Pencarian -->
                <div class="rl-field rl-field--search">
                  <label class="rl-field__label" for="filterSearch">PENCARIAN</label>
                  <input
                    type="search"
                    id="filterSearch"
                    name="q"
                    class="rl-input"
                    value="<?= e($filters['q']) ?>"
                    placeholder="Cari stasiun, ID tiket, aktivitas..."
                    maxlength="100"
                  >
                </div>
              </div>

              <div class="rl-filter-actions">
                <button type="submit" class="rl-btn rl-btn--primary rl-btn--sm">Terapkan filter</button>
                <a class="rl-btn rl-btn--ghost rl-btn--sm" href="riwayat-laporan.php?view=<?= e($activeView) ?>">Reset filter</a>
              </div>
            </form>
          </section>

          <!-- Archive / Main Table Card (Figma 2:61 - 2:70) -->
          <section class="rl-card rl-archive-card" aria-labelledby="archiveHeading">
            <div class="rl-archive-head">
              <div>
                <h2 id="archiveHeading" class="rl-archive-title"><?= e($viewMeta['card_title']) ?></h2>
                <p class="rl-archive-sub">
                  Sumber basis data: <?= e(implode(', ', $report['source_tables'])) ?>
                  &nbsp;&middot;&nbsp;
                  <?= $report['db_connected'] ? ($report['source_available'] ? 'Terhubung MariaDB' : 'Skema tabel belum tersedia') : 'Database tidak terjangkau' ?>
                </p>
              </div>
              <span class="rl-readonly-tag" title="Catatan audit bersifat baca-saja (append-only)">Baca-saja (Append-only)</span>
            </div>

            <!-- Internal Tab Navigation (difilter RBAC server-side) -->
            <nav class="rl-tabs" aria-label="Kategori riwayat dan laporan">
              <?php foreach ($allowedViews as $tabKey => $tabMeta): ?>
                <a
                  class="rl-tab<?= $tabKey === $activeView ? ' is-active' : '' ?>"
                  href="<?= e($buildUrl(['view' => $tabKey, 'page' => 1, 'teknisi_id' => null, 'jenis_aktivitas' => null, 'status_pekerjaan' => null])) ?>"
                  <?= $tabKey === $activeView ? 'aria-current="page"' : '' ?>
                >
                  <?= e($tabMeta['label']) ?>
                </a>
              <?php endforeach; ?>
            </nav>

            <!-- View-Specific Data Table or Empty State -->
            <?php ck_render_report_table($activeView, $report); ?>

            <!-- Footer Summary + Pagination -->
            <footer class="rl-archive-foot">
              <p class="rl-count-text">
                <?= e((string) $report['total']) ?> catatan ditemukan dalam periode terpilih
              </p>

              <nav class="rl-pagination" aria-label="Navigasi halaman">
                <?php if ($report['page'] > 1): ?>
                  <a class="rl-page-btn" href="<?= e($buildUrl(['page' => $report['page'] - 1])) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $report['page'] - 2);
                $endPage   = min($report['total_pages'], $report['page'] + 2);
                for ($p = $startPage; $p <= $endPage; $p++):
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

        <?php endif; ?>
      </main>
    </div>
  </div>

  <!-- Overlay 2:6333 — Pilih Periode -->
  <div class="rl-modal-backdrop" id="periodModal" role="dialog" aria-modal="true" aria-labelledby="periodModalTitle" hidden>
    <div class="rl-modal">
      <div class="rl-modal__head">
        <h2 id="periodModalTitle" class="rl-modal__title">Pilih periode laporan</h2>
        <button type="button" class="rl-modal__close" data-close-modal="periodModal" aria-label="Tutup dialog periode">&times;</button>
      </div>
      <div class="rl-modal__body">
        <div class="rl-preset-row">
          <button type="button" class="rl-preset-btn" data-preset-days="7">7 hari terakhir</button>
          <button type="button" class="rl-preset-btn" data-preset-days="30">30 hari terakhir</button>
          <button type="button" class="rl-preset-btn" data-preset-days="90">90 hari terakhir</button>
        </div>
        <div class="rl-date-inputs">
          <div class="rl-field">
            <label class="rl-field__label" for="modalDateFrom">TANGGAL AWAL</label>
            <input type="date" id="modalDateFrom" class="rl-input" value="<?= e($filters['date_from']) ?>">
          </div>
          <div class="rl-field">
            <label class="rl-field__label" for="modalDateTo">TANGGAL AKHIR</label>
            <input type="date" id="modalDateTo" class="rl-input" value="<?= e($filters['date_to']) ?>">
          </div>
        </div>
        <p class="rl-modal__error" id="periodModalError" role="alert" hidden></p>
      </div>
      <div class="rl-modal__foot">
        <button type="button" class="rl-btn rl-btn--ghost rl-btn--sm" data-close-modal="periodModal">Batal</button>
        <button type="button" class="rl-btn rl-btn--primary rl-btn--sm" id="applyPeriodBtn">Terapkan periode</button>
      </div>
    </div>
  </div>

  <!-- Overlay 2:6334 — Filter Stasiun -->
  <div class="rl-modal-backdrop" id="stationModal" role="dialog" aria-modal="true" aria-labelledby="stationModalTitle" hidden>
    <div class="rl-modal">
      <div class="rl-modal__head">
        <h2 id="stationModalTitle" class="rl-modal__title">Filter lokasi stasiun</h2>
        <button type="button" class="rl-modal__close" data-close-modal="stationModal" aria-label="Tutup dialog stasiun">&times;</button>
      </div>
      <div class="rl-modal__body">
        <div class="rl-station-list" role="radiogroup" aria-label="Daftar stasiun">
          <button
            type="button"
            class="rl-station-opt<?= $filters['stasiun_id'] === 0 ? ' is-selected' : '' ?>"
            data-station-id="0"
            data-station-name="Semua stasiun"
          >
            <span>Semua stasiun</span>
            <span class="rl-station-opt__meta">Seluruh lokasi berwenang</span>
          </button>

          <?php if (count($stations) === 0): ?>
            <p class="rl-station-empty">Belum ada daftar stasiun tersimpan pada database aktif.</p>
          <?php else: ?>
            <?php foreach ($stations as $st): ?>
              <button
                type="button"
                class="rl-station-opt<?= $filters['stasiun_id'] === (int) $st['stasiun_id'] ? ' is-selected' : '' ?>"
                data-station-id="<?= e((string) $st['stasiun_id']) ?>"
                data-station-name="<?= e((string) $st['nama_stasiun']) ?>"
              >
                <span><?= e((string) $st['nama_stasiun']) ?></span>
                <span class="rl-station-opt__meta"><?= e((string) ($st['kota'] ?? '')) ?></span>
              </button>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="rl-modal__foot">
        <button type="button" class="rl-btn rl-btn--ghost rl-btn--sm" data-close-modal="stationModal">Tutup</button>
      </div>
    </div>
  </div>

  <script src="assets/js/riwayat-laporan.js" defer></script>
</body>
</html>
