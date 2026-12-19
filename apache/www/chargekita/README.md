# ChargeKita — Web Landing Page

Halaman utama (homepage) sistem informasi dan monitoring **SPKLU** serta **Battery Swap** berbasis web native.

## Teknologi
- **HTML5 Native** (semantik & aksesibel)
- **CSS3 Native** (mobile-first, tanpa framework CSS)
- **JavaScript Vanilla** (tanpa framework / bundler)
- **PHP Native 8.2 + PDO** (koneksi ke MariaDB menggunakan environment variable)
- **Apache + MariaDB + Nagios Core** via Docker Compose

## Struktur Direktori
- `index.php` — Halaman utama ChargeKita
- `includes/db.php` — Koneksi PDO ke MariaDB (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`)
- `includes/functions.php` — Helper sanitasi output (`e()`) dan query `SELECT COUNT(*)` untuk statistik publik
- `includes/header.php` — Navigasi utama, pencarian cepat, dan drawer mobile
- `includes/footer.php` — Footer semantik dan pemuatan skrip
- `assets/css/style.css` — Design system dan tata letak responsif
- `assets/js/main.js` — Interaksi navigasi mobile, pencarian cepat, dan reveal ringan
- `assets/img/hero-ev-station.svg` — Ilustrasi vektor stasiun pengisian kendaraan listrik

## Akses Lokal
- Homepage ChargeKita: `http://localhost:8082/chargekita/`
- Cek Koneksi DB (Nagios): `http://localhost:8082/cek-db.php`
- Nagios Core: `http://localhost:8000/`
