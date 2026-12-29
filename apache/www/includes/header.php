<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'ChargeKita — Ekosistem SPKLU & Battery Swap Terintegrasi';
$pageDescription = $pageDescription ?? 'ChargeKita menghubungkan ekosistem pengisian kendaraan listrik melalui informasi lokasi SPKLU, layanan Battery Swap, dan pengelolaan stasiun yang terintegrasi.';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#F7F8F6">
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
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>
<body>
    <a class="skip-link" href="#konten-utama">Lewati ke konten utama</a>
    <span id="ckThemeLiveStatus" class="sr-only" role="status" aria-live="polite"></span>

    <header class="site-header" id="beranda">
        <div class="container header-inner">
            <a class="brand" href="#beranda" aria-label="ChargeKita Beranda">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
                    </svg>
                </span>
                <span class="brand-name">Charge<span class="brand-accent">Kita</span></span>
            </a>

            <nav class="nav-pill" aria-label="Navigasi utama">
                <ul class="nav-list">
                    <li><a class="nav-link is-active" href="#beranda" data-nav-link="beranda">Beranda</a></li>
                    <li><a class="nav-link" href="#ekosistem" data-nav-link="ekosistem">Solusi</a></li>
                    <li><a class="nav-link" href="#peta-lokasi" data-nav-link="peta-lokasi">Peta Lokasi</a></li>
                    <li><a class="nav-link" href="#battery-swap" data-nav-link="battery-swap">Battery Swap</a></li>
                    <li><a class="nav-link" href="#mitra" data-nav-link="mitra">Mitra</a></li>
                    <li><a class="nav-link" href="#tentang" data-nav-link="tentang">Tentang Kami</a></li>
                </ul>
            </nav>

            <div class="header-actions">
                <button
                    type="button"
                    class="icon-btn ck-landing-theme-btn"
                    data-theme-toggle
                    aria-label="Mode terang aktif. Klik untuk beralih ke mode gelap"
                    aria-pressed="false"
                    title="Beralih tema tampilan"
                >
                    <svg class="ck-theme-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2"/><path d="M12 20v2"/>
                        <path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/>
                        <path d="M2 12h2"/><path d="M20 12h2"/>
                        <path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
                    </svg>
                    <svg class="ck-theme-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                </button>

                <button
                    type="button"
                    class="icon-btn"
                    id="searchToggle"
                    aria-label="Buka pencarian cepat bagian halaman"
                    aria-expanded="false"
                    aria-controls="quickSearchPanel"
                >
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m20 20-3.5-3.5"/>
                    </svg>
                </button>

                <a class="btn btn-secondary btn-header-cta" href="login.php">
                    <span>Masuk</span>
                </a>

                <a class="btn btn-primary btn-header-cta" href="map.php?from=public">
                    <span>Peta Lokasi</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m13 6 6 6-6 6"/>
                    </svg>
                </a>

                <button
                    type="button"
                    class="mobile-menu-btn"
                    id="mobileMenuToggle"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    aria-controls="mobileNavDrawer"
                >
                    <svg class="icon-open" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16"/>
                        <path d="M4 12h16"/>
                        <path d="M4 17h16"/>
                    </svg>
                    <svg class="icon-close" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12"/>
                        <path d="M18 6 6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="quick-search-bar" id="quickSearchPanel" hidden>
            <div class="container quick-search-inner">
                <label class="sr-only" for="quickSearchInput">Cari topik pada halaman ChargeKita</label>
                <div class="quick-search-field">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m20 20-3.5-3.5"/>
                    </svg>
                    <input
                        type="search"
                        id="quickSearchInput"
                        placeholder="Cari bagian: SPKLU, Battery Swap, Monitoring, Mitra, Data..."
                        autocomplete="off"
                    >
                </div>
                <div class="quick-search-results" id="quickSearchResults" role="region" aria-live="polite"></div>
            </div>
        </div>

        <nav class="mobile-drawer" id="mobileNavDrawer" aria-label="Navigasi seluler" hidden>
            <div class="container mobile-drawer-inner">
                <ul class="mobile-nav-list">
                    <li><a class="mobile-nav-link is-active" href="#beranda" data-mobile-link>Beranda</a></li>
                    <li><a class="mobile-nav-link" href="#ekosistem" data-mobile-link>Solusi</a></li>
                    <li><a class="mobile-nav-link" href="#peta-lokasi" data-mobile-link>Peta Lokasi</a></li>
                    <li><a class="mobile-nav-link" href="#battery-swap" data-mobile-link>Battery Swap</a></li>
                    <li><a class="mobile-nav-link" href="#mitra" data-mobile-link>Mitra</a></li>
                    <li><a class="mobile-nav-link" href="#tentang" data-mobile-link>Tentang Kami</a></li>
                </ul>
                <button
                    type="button"
                    class="btn btn-secondary mobile-drawer-cta"
                    data-theme-toggle
                    aria-label="Mode terang aktif. Klik untuk beralih ke mode gelap"
                    aria-pressed="false"
                >
                    <span>Tema: <strong data-theme-label>Light Mode</strong></span>
                </button>
                <a class="btn btn-secondary mobile-drawer-cta" href="login.php" data-mobile-link>
                    <span>Masuk</span>
                </a>
                <a class="btn btn-primary mobile-drawer-cta" href="map.php?from=public">
                    <span>Peta Lokasi</span>
                </a>
            </div>
        </nav>
    </header>
