<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle
    : 'ChargeKita — Ruang Kerja Operasional';
$pageDescription = isset($pageDescription) && is_string($pageDescription) && $pageDescription !== ''
    ? $pageDescription
    : 'Platform operasional dan pemantauan jaringan SPKLU serta Battery Swap ChargeKita.';
$activeNav = isset($activeNav) && is_string($activeNav) ? $activeNav : '';
$bodyClass = isset($bodyClass) && is_string($bodyClass) ? trim($bodyClass) : '';
$extraCss = isset($extraCss) && is_array($extraCss) ? $extraCss : [];
$csrfMetaToken = isset($csrfMetaToken) && is_string($csrfMetaToken) ? $csrfMetaToken : '';
$isPublicMapMode = !empty($isPublicMapMode);

$navUser = isset($authUser) && is_array($authUser) ? $authUser : null;
$userRole = $navUser !== null ? (string) ($navUser['role'] ?? '') : '';
$userName = $navUser !== null ? (string) ($navUser['nama'] ?? $navUser['email'] ?? 'Pengguna') : '';
$roleBadgeLabel = $userRole !== '' ? role_display_label($userRole) : '';
$brandHref = $navUser !== null ? role_home_url($userRole) : 'index.php';

if ($csrfMetaToken === '' && $navUser !== null) {
    $csrfMetaToken = csrf_token();
}

function chargekita_build_workspace_menu(string $role): array
{
    return match ($role) {
        'OPERATOR_PUSAT' => [
            ['key' => 'dashboard', 'label' => 'Dashboard',         'href' => 'dashboard-operator.php'],
            ['key' => 'stasiun',  'label' => 'Manajemen stasiun', 'href' => 'manajemen-stasiun.php'],
            ['key' => 'tiket',    'label' => 'Tiket gangguan',    'href' => 'tiket-gangguan.php'],
            ['key' => 'laporan',  'label' => 'Riwayat & laporan', 'href' => 'riwayat-laporan.php'],
            ['key' => 'peta',     'label' => 'Peta jaringan',     'href' => 'map.php?from=operator'],
        ],
        'MITRA' => [
            ['key' => 'dashboard', 'label' => 'Dashboard',         'href' => 'dashboard-mitra.php'],
            ['key' => 'laporan',  'label' => 'Riwayat & laporan', 'href' => 'riwayat-laporan.php?role=mitra'],
            ['key' => 'peta',     'label' => 'Peta jaringan',     'href' => 'map.php?from=mitra'],
        ],
        'PETUGAS_LOKASI' => [
            ['key' => 'dashboard', 'label' => 'Dashboard',     'href' => 'dashboard-petugas.php'],
            ['key' => 'peta',     'label' => 'Peta jaringan', 'href' => 'map.php?from=petugas'],
        ],
        'TEKNISI' => [
            ['key' => 'stasiun', 'label' => 'Manajemen stasiun', 'href' => 'manajemen-teknisi.php'],
            ['key' => 'tiket',   'label' => 'Tiket gangguan',    'href' => 'tiket-gangguan.php'],
            ['key' => 'peta',    'label' => 'Peta jaringan',     'href' => 'map.php?from=teknisi'],
        ],
        default => [],
    };
}

$menuItems = (!$isPublicMapMode && $userRole !== '') ? chargekita_build_workspace_menu($userRole) : [];
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?php if ($csrfMetaToken !== ''): ?>
  <meta name="csrf-token" content="<?= e($csrfMetaToken) ?>" />
  <?php endif; ?>
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>" />
  <meta name="theme-color" content="#F7F8F6" />
  <script>
    (function () {
      try {
        var saved = window.localStorage.getItem("chargekita_theme");
        var mode = saved === "dark" ? "dark" : "light";
        document.documentElement.setAttribute("data-theme", mode);
      } catch (e) {
        document.documentElement.setAttribute("data-theme", "light");
      }
    })();
  </script>
  <link rel="stylesheet" href="assets/css/workspace.css?v=2" />
  <link rel="stylesheet" href="assets/css/workspace-components.css?v=3" />
  <link rel="stylesheet" href="assets/css/forms.css?v=1" />
  <?php foreach ($extraCss as $cssHref): ?>
  <link rel="stylesheet" href="<?= e((string) $cssHref) ?>" />
  <?php endforeach; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?><?= isset($bodyDataAttrs) && is_string($bodyDataAttrs) && $bodyDataAttrs !== '' ? ' ' . $bodyDataAttrs : '' ?>>
  <a class="ws-skip-link" href="#konten-utama">Lewati ke konten utama</a>
  <span id="ckThemeLiveStatus" class="sr-only" role="status" aria-live="polite"></span>

  <header class="ws-navbar" id="wsNavbar">
    <div class="ws-navbar__inner">
      <div class="ws-navbar__left">
        <a class="ws-brand" href="<?= e($brandHref) ?>" aria-label="Beranda Ruang Kerja ChargeKita">
          <span class="ws-brand__mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z" />
            </svg>
          </span>
          <span class="ws-brand__name">Charge<span class="ws-brand__accent">Kita</span></span>
        </a>

        <?php if ($isPublicMapMode): ?>
        <span class="ws-navbar__sep" aria-hidden="true"></span>
        <span class="ws-navbar__context">Peta Lokasi</span>
        <span class="ws-public-badge">
          <span class="ws-public-badge__dot" aria-hidden="true"></span>
          <span>Akses Publik</span>
        </span>
        <?php endif; ?>
      </div>

      <?php if (!empty($menuItems)): ?>
      <nav class="ws-nav-pill" aria-label="Navigasi utama ruang kerja">
        <ul class="ws-nav-list">
          <?php foreach ($menuItems as $item): ?>
            <?php $isActive = ($item['key'] === $activeNav); ?>
            <li>
              <a
                class="ws-nav-link<?= $isActive ? ' is-active' : '' ?>"
                href="<?= e($item['href']) ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
              >
                <span><?= e($item['label']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <?php endif; ?>

      <div class="ws-navbar__right">
        <button
          type="button"
          class="ws-theme-toggle"
          id="wsThemeToggle"
          data-theme-toggle
          aria-label="Mode terang aktif. Klik untuk beralih ke mode gelap"
          aria-pressed="false"
          title="Beralih tema tampilan"
        >
          <svg class="ws-theme-icon ws-theme-icon--sun" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2" />
            <path d="M12 20v2" />
            <path d="m4.93 4.93 1.41 1.41" />
            <path d="m17.66 17.66 1.41 1.41" />
            <path d="M2 12h2" />
            <path d="M20 12h2" />
            <path d="m6.34 17.66-1.41 1.41" />
            <path d="m19.07 4.93-1.41 1.41" />
          </svg>
          <svg class="ws-theme-icon ws-theme-icon--moon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
          </svg>
        </button>

        <?php if ($isPublicMapMode): ?>
          <a class="ws-btn ws-btn--outline ws-btn--sm" href="index.php">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M19 12H5" />
              <path d="m11 18-6-6 6-6" />
            </svg>
            <span>Beranda</span>
          </a>
          <?php if ($navUser !== null): ?>
            <a class="ws-btn ws-btn--primary ws-btn--sm" href="<?= e(role_home_url($userRole)) ?>">
              <span>Ruang Kerja</span>
            </a>
          <?php else: ?>
            <a class="ws-btn ws-btn--dark ws-btn--sm" href="login.php">
              <span>Masuk Akun</span>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14" />
                <path d="m13 6 6 6-6 6" />
              </svg>
            </a>
          <?php endif; ?>
        <?php elseif ($navUser !== null): ?>
          <div class="ws-user-cluster">
            <div class="ws-user-info">
              <span class="ws-user-name" title="<?= e($userName) ?>"><?= e($userName) ?></span>
              <span class="ws-role-badge"><?= e($roleBadgeLabel) ?></span>
            </div>
            <a class="ws-logout-btn" href="auth/logout.php" title="Keluar dari sesi">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <path d="m16 17 5-5-5-5" />
                <path d="M21 12H9" />
              </svg>
              <span>Keluar</span>
            </a>
          </div>

          <button
            type="button"
            class="ws-burger"
            id="wsMenuToggle"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="wsMobileDrawer"
          >
            <svg class="ws-burger__open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <path d="M4 7h16" />
              <path d="M4 12h16" />
              <path d="M4 17h16" />
            </svg>
            <svg class="ws-burger__close" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <path d="M6 6l12 12" />
              <path d="M18 6 6 18" />
            </svg>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$isPublicMapMode && $navUser !== null): ?>
    <div class="ws-drawer-backdrop" id="wsDrawerBackdrop" hidden></div>
    <nav class="ws-mobile-drawer" id="wsMobileDrawer" aria-label="Navigasi seluler ruang kerja" hidden>
      <div class="ws-mobile-drawer__inner">
        <div class="ws-mobile-user">
          <div>
            <strong class="ws-mobile-user__name"><?= e($userName) ?></strong>
            <span class="ws-mobile-user__region">Wilayah Operasi &middot; DI Yogyakarta</span>
          </div>
          <span class="ws-role-badge"><?= e($roleBadgeLabel) ?></span>
        </div>

        <ul class="ws-mobile-list">
          <?php foreach ($menuItems as $item): ?>
            <?php $isActive = ($item['key'] === $activeNav); ?>
            <li>
              <a
                class="ws-mobile-link<?= $isActive ? ' is-active' : '' ?>"
                href="<?= e($item['href']) ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
              >
                <span><?= e($item['label']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>

        <button
          type="button"
          class="ws-mobile-theme-btn"
          data-theme-toggle
          aria-label="Mode terang aktif. Klik untuk beralih ke mode gelap"
          aria-pressed="false"
        >
          <span class="ws-mobile-theme-btn__left">
            <svg class="ws-theme-icon ws-theme-icon--sun" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="4" />
              <path d="M12 2v2" /><path d="M12 20v2" />
              <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
              <path d="M2 12h2" /><path d="M20 12h2" />
              <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
            </svg>
            <svg class="ws-theme-icon ws-theme-icon--moon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
            <span>Tema Tampilan</span>
          </span>
          <span class="ws-mobile-theme-btn__state" data-theme-label>Light Mode</span>
        </button>

        <a class="ws-mobile-logout" href="auth/logout.php">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="m16 17 5-5-5-5" />
            <path d="M21 12H9" />
          </svg>
          <span>Keluar dari sesi</span>
        </a>
      </div>
    </nav>
    <?php endif; ?>
  </header>
