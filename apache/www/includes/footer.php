    <footer class="site-footer" id="tentang">
        <div class="container">
            <div class="footer-top">
                <div class="footer-brand-col">
                    <a class="brand" href="#beranda" aria-label="ChargeKita Beranda">
                        <span class="brand-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M13 2 4 14h7l-1 8 10-12h-7l0-8Z"/>
                            </svg>
                        </span>
                        <span class="brand-name">Charge<span class="brand-accent">Kita</span></span>
                    </a>
                    <p class="footer-desc">
                        Sistem informasi dan pemantauan infrastruktur SPKLU serta Battery Swap berbasis web. Dibangun sebagai fondasi ekosistem mobilitas listrik yang transparan, terstruktur, dan mudah diakses.
                    </p>
                </div>

                <div class="footer-links-grid">
                    <div class="footer-col">
                        <h3 class="footer-heading">Navigasi</h3>
                        <ul class="footer-list">
                            <li><a href="#beranda">Beranda</a></li>
                            <li><a href="#peta-lokasi">Peta Lokasi</a></li>
                            <li><a href="map.php?from=public">Lihat Peta Lengkap</a></li>
                            <li><a href="#ekosistem">Ekosistem ChargeKita</a></li>
                        </ul>
                    </div>
                    <div class="footer-col">
                        <h3 class="footer-heading">Ekosistem</h3>
                        <ul class="footer-list">
                            <li><a href="#monitoring">Monitoring Stasiun</a></li>
                            <li><a href="#mitra">Mitra Terintegrasi</a></li>
                            <li><a href="#gangguan">Manajemen Gangguan</a></li>
                            <li><a href="#data-ekosistem">Ringkasan Data</a></li>
                        </ul>
                    </div>
                    <div class="footer-col">
                        <h3 class="footer-heading">Infrastruktur</h3>
                        <ul class="footer-list">
                            <li><span class="footer-meta">Apache + PHP Native 8.2</span></li>
                            <li><span class="footer-meta">MariaDB + PDO</span></li>
                            <li><span class="footer-meta">Docker Compose Stack</span></li>
                            <li><span class="footer-meta">Nagios Core Monitoring</span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="footer-copy">&copy; <?= date('Y') ?> ChargeKita — Proyek Kelompok Sistem Jaringan Komputer.</p>
                <a class="footer-top-link" href="#beranda">
                    <span>Kembali ke atas</span>
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 19V5"/>
                        <path d="m6 11 6-6 6 6"/>
                    </svg>
                </a>
            </div>
        </div>
    </footer>

    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
    <script src="assets/js/theme.js?v=1" defer></script>
    <script src="assets/js/map.js?v=6" defer></script>
    <script src="assets/js/main.js?v=2" defer></script>
</body>
</html>
