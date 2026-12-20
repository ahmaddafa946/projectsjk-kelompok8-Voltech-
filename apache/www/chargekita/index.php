<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'ChargeKita — Solusi Cerdas untuk Mobilitas Listrik Masa Depan';
$pageDescription = 'ChargeKita menghubungkan ekosistem pengisian kendaraan listrik melalui informasi lokasi SPKLU, layanan Battery Swap, dan pengelolaan stasiun yang terintegrasi.';

$stats = chargekita_get_homepage_stats();

require __DIR__ . '/includes/header.php';
?>

    <main id="konten-utama">
        <section class="hero-section" aria-labelledby="hero-heading">
            <div class="container hero-layout">
                <div class="hero-content">
                    <div class="hero-eyebrow">
                        <span class="eyebrow-dot" aria-hidden="true"></span>
                        <span>Ekosistem SPKLU &amp; Battery Swap</span>
                    </div>

                    <h1 id="hero-heading" class="hero-title">
                        Solusi Cerdas untuk Mobilitas Listrik Masa Depan
                    </h1>

                    <p class="hero-subtitle">
                        ChargeKita menghubungkan ekosistem pengisian kendaraan listrik melalui informasi lokasi SPKLU, layanan Battery Swap, dan pengelolaan stasiun yang terintegrasi.
                    </p>

                    <div class="hero-cta-group">
                        <a class="btn btn-primary btn-lg" href="#peta-lokasi">
                            <span>Temukan Stasiun</span>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m13 6 6 6-6 6"/>
                            </svg>
                        </a>
                        <a class="btn btn-secondary btn-lg" href="#ekosistem">
                            <span>Pelajari Solusi Kami</span>
                        </a>
                    </div>

                    <nav class="category-pills" aria-label="Kategori fitur ChargeKita">
                        <a class="cat-pill is-active" href="#beranda" data-cat-pill="overview">Ringkasan</a>
                        <a class="cat-pill" href="#lokasi-spklu" data-cat-pill="spklu">SPKLU</a>
                        <a class="cat-pill" href="#battery-swap" data-cat-pill="battery-swap">Battery Swap</a>
                        <a class="cat-pill" href="#mitra" data-cat-pill="network">Jaringan Mitra</a>
                        <a class="cat-pill" href="#data-ekosistem" data-cat-pill="analytics">Statistik</a>
                    </nav>
                </div>

                <div class="hero-stage" aria-label="Ilustrasi stasiun pengisian kendaraan listrik ChargeKita">
                    <div class="hero-visual-frame">
                        <img
                            src="assets/img/hero-ev-station.svg"
                            alt="Ilustrasi mobil listrik putih modern sedang mengisi daya pada stasiun SPKLU ChargeKita beraksen hijau di lingkungan bersih"
                            class="hero-illustration"
                            width="680"
                            height="500"
                            fetchpriority="high"
                        >
                    </div>

                    <div class="floating-cards-grid">
                        <div class="floating-card fc-top-left" data-reveal>
                            <span class="fc-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 12h4l3-7 4 14 3-7h4"/>
                                </svg>
                            </span>
                            <div class="fc-body">
                                <span class="fc-title">Monitoring Stasiun</span>
                                <span class="fc-sub">Status operasional terstruktur</span>
                            </div>
                        </div>

                        <div class="floating-card fc-top-right" data-reveal>
                            <span class="fc-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
                                </svg>
                            </span>
                            <div class="fc-body">
                                <span class="fc-title">Pengisian Lebih Terintegrasi</span>
                                <span class="fc-sub">SPKLU &amp; Battery Swap dalam satu sistem</span>
                            </div>
                        </div>

                        <div class="floating-card fc-bottom-left" data-reveal>
                            <span class="fc-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                            <div class="fc-body">
                                <span class="fc-title">Jaringan Mitra</span>
                                <span class="fc-sub">Kolaborasi lokasi strategis</span>
                            </div>
                        </div>

                        <div class="floating-card fc-bottom-right" data-reveal>
                            <span class="fc-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 3a14 14 0 0 1 0 18"/>
                                    <path d="M12 3a14 14 0 0 0 0 18"/>
                                    <path d="M3 12h18"/>
                                </svg>
                            </span>
                            <div class="fc-body">
                                <span class="fc-title">Ekosistem Mobilitas Listrik</span>
                                <span class="fc-sub">Akses informasi transparan</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="stats-section" id="data-ekosistem" aria-labelledby="stats-heading">
            <div class="container">
                <div class="section-header section-header-inline">
                    <div>
                        <h2 id="stats-heading" class="section-title">Ringkasan Infrastruktur Terdata</h2>
                        <p class="section-subtitle">
                            Data publik yang dibaca langsung dari basis data MariaDB ChargeKita tanpa rekayasa angka.
                        </p>
                    </div>
                    <div class="db-status-pill <?= $stats['db_connected'] ? ($stats['schema_ready'] ? 'is-ok' : 'is-warn') : 'is-fallback' ?>" role="status">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span><?= e($stats['status_label']) ?></span>
                    </div>
                </div>

                <div class="stats-strip" data-reveal>
                    <article class="stat-cell">
                        <div class="stat-head">
                            <span class="stat-label">Total Stasiun</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="3" width="12" height="18" rx="2"/>
                                    <path d="M16 8h2a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-2"/>
                                    <path d="M9 10h2"/>
                                </svg>
                            </span>
                        </div>
                        <p class="stat-value"><?= e(format_count($stats['total_stasiun'])) ?></p>
                        <p class="stat-note">
                            <?= $stats['total_stasiun'] > 0 ? 'Seluruh unit SPKLU &amp; Battery Swap terdaftar' : 'Belum ada stasiun tercatat di database' ?>
                        </p>
                    </article>

                    <article class="stat-cell">
                        <div class="stat-head">
                            <span class="stat-label">Stasiun SPKLU</span>
                            <span class="stat-icon stat-icon-accent" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
                                </svg>
                            </span>
                        </div>
                        <p class="stat-value"><?= e(format_count($stats['total_spklu'])) ?></p>
                        <p class="stat-note">
                            <?= $stats['total_spklu'] > 0 ? 'Titik pengisian kendaraan listrik umum' : 'Data SPKLU belum tersedia' ?>
                        </p>
                    </article>

                    <article class="stat-cell">
                        <div class="stat-head">
                            <span class="stat-label">Battery Swap</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="7" width="18" height="10" rx="2"/>
                                    <path d="M22 11v2"/>
                                    <path d="M7 12h6"/>
                                </svg>
                            </span>
                        </div>
                        <p class="stat-value"><?= e(format_count($stats['total_battery_swap'])) ?></p>
                        <p class="stat-note">
                            <?= $stats['total_battery_swap'] > 0 ? 'Stasiun layanan penukaran baterai' : 'Data Battery Swap belum tersedia' ?>
                        </p>
                    </article>

                    <article class="stat-cell">
                        <div class="stat-head">
                            <span class="stat-label">Mitra Lokasi</span>
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 21h18"/>
                                    <path d="M5 21V7l7-4 7 4v14"/>
                                    <path d="M9 10h6"/>
                                    <path d="M9 14h6"/>
                                </svg>
                            </span>
                        </div>
                        <p class="stat-value"><?= e(format_count($stats['total_mitra'])) ?></p>
                        <p class="stat-note">
                            <?= $stats['total_mitra'] > 0 ? 'Mitra pengelola titik lokasi aktif' : 'Data mitra lokasi belum tersedia' ?>
                        </p>
                    </article>
                </div>

                <?php if (!$stats['has_data']): ?>
                    <p class="db-footnote">
                        <?= e($stats['status_detail']) ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>

        <section class="map-preview-section" id="peta-lokasi" aria-labelledby="map-preview-heading">
            <div class="container">
                <div class="section-header section-header-inline">
                    <div>
                        <h2 id="map-preview-heading" class="section-title">Jelajahi Jaringan ChargeKita</h2>
                        <p class="section-subtitle">
                            Temukan persebaran lokasi SPKLU dan Battery Swap di wilayah D.I. Yogyakarta.
                        </p>
                    </div>
                    <a class="btn btn-primary" href="map.html?from=public">
                        <span>Lihat Peta Lengkap</span>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="m13 6 6 6-6 6"/>
                        </svg>
                    </a>
                </div>

                <div class="map-preview-card" data-reveal>
                    <div class="map-preview-stage">
                        <div id="landingMapPreview" class="map-preview-canvas" aria-label="Pratinjau peta lokasi SPKLU dan Battery Swap D.I. Yogyakarta"></div>

                        <div class="map-preview-controls" role="group" aria-label="Kontrol pratinjau peta">
                            <button type="button" class="preview-ctrl-btn" id="previewZoomIn" aria-label="Perbesar peta">+</button>
                            <button type="button" class="preview-ctrl-btn" id="previewZoomOut" aria-label="Perkecil peta">&minus;</button>
                            <button type="button" class="preview-ctrl-btn" id="previewResetYogya" aria-label="Pusatkan ke Yogyakarta" title="Pusatkan ke D.I. Yogyakarta">&#8634;</button>
                        </div>

                        <div class="map-preview-notice" id="previewMapNotice" role="status" hidden></div>
                    </div>

                    <div class="map-preview-bar">
                        <div class="map-preview-legend" aria-label="Ringkasan kategori stasiun">
                            <span class="preview-legend-item">
                                <span class="preview-pin preview-pin--spklu" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
                                    </svg>
                                </span>
                                <span>SPKLU: <strong id="previewSpkluCount"><?= e(format_count($stats['total_spklu'])) ?></strong></span>
                            </span>
                            <span class="preview-legend-item">
                                <span class="preview-pin preview-pin--swap" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="7" width="17" height="10" rx="2"/>
                                        <path d="M22 11v2"/>
                                    </svg>
                                </span>
                                <span>Battery Swap: <strong id="previewSwapCount"><?= e(format_count($stats['total_battery_swap'])) ?></strong></span>
                            </span>
                        </div>

                        <a class="preview-full-link" href="map.html?from=public">
                            <span>Buka pencarian, filter &amp; direktori stasiun</span>
                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m13 6 6 6-6 6"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="ecosystem-section" id="ekosistem" aria-labelledby="ecosystem-heading">
            <div class="container">
                <div class="section-header">
                    <h2 id="ecosystem-heading" class="section-title">Ekosistem ChargeKita</h2>
                    <p class="section-subtitle">
                        Lima pilar utama yang menyatukan informasi lokasi, operasional stasiun, dan koordinasi mitra dalam satu platform web terstruktur.
                    </p>
                </div>

                <div class="bento-grid">
                    <article class="bento-card bento-featured" id="lokasi-spklu" data-reveal>
                        <div class="bento-featured-copy">
                            <div class="feature-icon-box is-lime" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 21s-6-5.4-6-11a6 6 0 1 1 12 0c0 5.6-6 11-6 11Z"/>
                                    <circle cx="12" cy="10" r="2.2"/>
                                </svg>
                            </div>
                            <h3 class="bento-title">Lokasi SPKLU</h3>
                            <p class="bento-desc">
                                Informasi titik Stasiun Pengisian Kendaraan Listrik Umum beserta alamat, kota, koordinat lokasi, dan status ketersediaan unit secara jelas.
                            </p>
                            <ul class="feature-checklist">
                                <li>Klasifikasi stasiun terstruktur per kota</li>
                                <li>Informasi alamat dan titik koordinat lokasi</li>
                                <li>Visibilitas status operasional unit pengisian</li>
                            </ul>
                        </div>
                        <div class="bento-featured-media">
                            <img
                                src="assets/spklu-bg.jpg"
                                alt="Deretan unit pengisian daya kendaraan listrik pada fasilitas SPKLU modern"
                                loading="lazy"
                                width="560"
                                height="360"
                            >
                        </div>
                    </article>

                    <article class="bento-card bento-dark" id="battery-swap" data-reveal>
                        <div class="feature-icon-box is-dark-lime" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="7" width="17" height="10" rx="2"/>
                                <path d="M22 11v2"/>
                                <path d="M9.5 10 7.5 12h4l-2 2"/>
                            </svg>
                        </div>
                        <h3 class="bento-title">Battery Swap</h3>
                        <p class="bento-desc">
                            Informasi layanan penukaran baterai untuk kendaraan listrik roda dua maupun armada operasional agar mobilitas harian tetap efisien tanpa waktu tunggu panjang.
                        </p>
                        <div class="bento-meta-row">
                            <span class="meta-chip">Kategori: BATTERY_SWAP</span>
                            <span class="meta-chip">Terdata di MariaDB</span>
                        </div>
                    </article>

                    <article class="bento-card" id="monitoring" data-reveal>
                        <div class="feature-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="14" rx="2"/>
                                <path d="M8 21h8"/>
                                <path d="M12 18v3"/>
                                <path d="M7 12h3l2-4 2 6 2-2h1"/>
                            </svg>
                        </div>
                        <h3 class="bento-title">Monitoring Stasiun</h3>
                        <p class="bento-desc">
                            Informasi status operasional dan ketersediaan setiap stasiun yang diperbarui secara berkala, didukung pemantauan layanan server melalui Nagios Core.
                        </p>
                    </article>

                    <article class="bento-card" id="mitra" data-reveal>
                        <div class="feature-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 21h18"/>
                                <path d="M5 21V7l7-4 7 4v14"/>
                                <path d="M9 12h6"/>
                                <path d="M9 16h6"/>
                            </svg>
                        </div>
                        <h3 class="bento-title">Mitra Terintegrasi</h3>
                        <p class="bento-desc">
                            Menghubungkan pengelola properti, kawasan komersial, dan operator energi dalam jaringan mitra lokasi yang terdata rapi di dalam sistem.
                        </p>
                    </article>

                    <article class="bento-card" id="gangguan" data-reveal>
                        <div class="feature-icon-box" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-5.6 5.6a2 2 0 1 0 2.8 2.8l5.6-5.6a4 4 0 0 0 5.4-5.4l-2.1 2.1-2.8-2.8 2.1-2.1Z"/>
                            </svg>
                        </div>
                        <h3 class="bento-title">Manajemen Gangguan</h3>
                        <p class="bento-desc">
                            Pencatatan laporan kendala, prioritas penanganan, hingga riwayat penyelesaian gangguan oleh teknisi agar keandalan layanan tetap terjaga.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <section class="cta-section" aria-labelledby="cta-heading">
            <div class="container">
                <div class="cta-banner" data-reveal>
                    <div class="cta-banner-copy">
                        <h2 id="cta-heading" class="cta-banner-title">
                            Fondasi Digital untuk Jaringan Pengisian Kendaraan Listrik
                        </h2>
                        <p class="cta-banner-desc">
                            Dirancang dengan arsitektur web native yang ringan, terhubung langsung ke MariaDB melalui PDO, serta terpantau oleh Nagios Core dalam infrastruktur Docker.
                        </p>
                    </div>
                    <div class="cta-banner-actions">
                        <a class="btn btn-lime btn-lg" href="#data-ekosistem">
                            <span>Lihat Ringkasan Data</span>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m13 6 6 6-6 6"/>
                            </svg>
                        </a>
                        <a class="btn btn-ghost-dark btn-lg" href="#ekosistem">
                            <span>Pelajari Ekosistem</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
