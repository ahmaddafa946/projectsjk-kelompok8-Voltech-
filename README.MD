# ChargeKita — Voltech Operational Platform

**Proyek Akhir Mata Kuliah Sistem Jaringan Komputer (SJK) — Kelompok 8**

ChargeKita adalah platform web terintegrasi untuk informasi publik, pemetaan interaktif 3D, serta manajemen operasional jaringan **SPKLU (Stasiun Pengisian Kendaraan Listrik Umum)** dan **Battery Swap** di wilayah D.I. Yogyakarta. Seluruh layanan web, basis data, dan pemantauan infrastruktur dijalankan secara terpadu melalui **Docker Compose** dengan dukungan skrip *One-Click Launcher* untuk Windows 10/11.

---

## Anggota Kelompok 8 (Voltech)

| NIM | Nama | Peran & Tanggung Jawab |
|---|---|---|
| 25523179 | **Ahmad Dafa Ardevanda** | System Analyst & QA, `dbserver` (MariaDB), normalisasi skema, dan konfigurasi repositori |
| 25523191 | **Hafla Aqly** | Project Manager, koordinasi integrasi fitur, dan manajemen rilis |
| 25523197 | **Aufaa Luthfia Surya** | UI/UX Designer & Technical Writer, `nagios_container` (Nagios Core), dan dokumentasi |
| 25523240 | **Muhammad Naufal Arliansyah** | Full Stack Developer & DBA, integrasi API, NRPE, dan pengujian konektivitas Web–Database |

---

## Fitur Utama Sistem

1. **Landing Page & Statistik Publik Dinamis (`index.php`):** Ringkasan ekosistem SPKLU & Battery Swap yang membaca jumlah fasilitas secara langsung dari MariaDB melalui PDO.
2. **Peta Interaktif 3D (`map.php` — MapLibre GL JS):**
   - Ekstrusi bangunan kota 3D, rotasi kamera 360°, *tilt/pitch*, *zoom*, dan animasi *fly-to*.
   - Marker khusus SPKLU & Battery Swap dengan indikator status operasional, filter kategori/status, pencarian lokasi, dan *automatic/manual fallback* ke peta 2D apabila sumber *vector tiles* tidak terjangkau.
3. **Autentikasi PHP Session & Role-Based Access Control (RBAC):**
   - Penyimpanan password menggunakan `password_hash()` (bcrypt), verifikasi `password_verify()`, proteksi CSRF, regenerasi Session ID pasca-login, serta pembatasan akses server-side untuk empat peran: **Operator Pusat**, **Petugas Lokasi**, **Teknisi Lapangan**, dan **Mitra Lokasi**.
4. **Ruang Kerja Operasional & Laporan:**
   - Dashboard Operator Pusat, Petugas Lokasi, Teknisi, dan Mitra Lokasi (dengan isolasi kepemilikan data mitra).
   - Manajemen Stasiun SPKLU, Manajemen Battery Swap, Tiket Gangguan, serta Modul Riwayat Aktivitas & Laporan Gangguan lengkap dengan ekspor CSV.
5. **Monitoring Infrastruktur Otomatis (Nagios Core + NRPE):**
   - Memantau ketersediaan `webserver` & `dbserver`, respons HTTP Landing Page ChargeKita, respons API lokasi publik, kesehatan koneksi Web-ke-Database (`/cek-db.php`), layanan MariaDB, serta beban & proses container melalui NRPE tanpa menyimpan password database di file konfigurasi.

---

## Arsitektur Docker & Pembagian Port

Seluruh layanan terhubung dalam satu jaringan internal Docker bernama **`voltech-network`** dan menggunakan *named volume* **`chargekita_mariadb_data`** agar data tetap persisten.

```text
                       PENGGUNA / BROWSER (HOST WINDOWS)
                        |                             |
        http://localhost:8082             http://localhost:8083/nagios/
                        |                             |
                        v                             v
        +-------------------------------+   +-------------------------------+
        |           webserver           |   |       nagios_container        |
        |  Apache + PHP 8.2 + PDO + NRPE|<--|     Nagios Core 4.5.7         |
        +-------------------------------+   +-------------------------------+
                        |                             |
              PDO MySQL (port 3306)         check_mysql (3306) & NRPE (5666)
                        |                             |
                        v                             v
        +---------------------------------------------------------------+
        |                           dbserver                            |
        |                   MariaDB 12.3 + NRPE Daemon                  |
        |           Database Utama: chargekita (Persistent)             |
        +---------------------------------------------------------------+
                                        |
                                        v
                     [ Named Volume: chargekita_mariadb_data ]
```

### Tabel Pembagian Port

| Layanan | Nama Container | Port Host | Port Internal | Akses Eksternal |
|---|---|---|---|---|
| Aplikasi Web ChargeKita | `webserver` | **`8082`** | `80`, `5666` (NRPE) | `http://localhost:8082` |
| Monitoring Nagios Core | `nagios_container` | **`8083`** | `80` | `http://localhost:8083/nagios/` |
| MariaDB Database Server | `dbserver` | *(Tidak diekspos)* | `3306`, `5666` (NRPE) | Hanya internal `voltech-network` |

---

## Struktur Repository

```text
projectsjk-kelompok8-Voltech-/
├── apache/
│   ├── Dockerfile                 # Image Apache + PHP 8.2 (PDO MySQL, mod_rewrite, NRPE)
│   ├── 000-default.conf           # VirtualHost ChargeKita di DocumentRoot /var/www/html
│   ├── entrypoint-voltech.sh      # Menjalankan daemon NRPE & Apache
│   ├── nrpe.cfg                   # Konfigurasi NRPE webserver
│   └── www/                       # Source code utama aplikasi ChargeKita
│       ├── api/                   # Endpoint JSON (public-stations, stasiun_spklu, battery_swap, stations)
│       ├── assets/                # Stylesheet CSS3, JavaScript Vanilla (termasuk MapLibre 3D), & SVG
│       ├── auth/                  # Handler POST login & logout session
│       ├── includes/              # Koneksi PDO (db.php), Auth/RBAC (auth.php), Header/Navbar reusable
│       ├── cek-db.php             # Endpoint healthcheck koneksi Web -> MariaDB untuk Docker & Nagios
│       ├── index.php              # Landing page utama ChargeKita
│       ├── login.php              # Halaman autentikasi ChargeKita
│       ├── map.php                # Halaman Peta Interaktif 3D (konteks publik & operator)
│       ├── riwayat-laporan.php    # Modul Riwayat Aktivitas & Laporan Gangguan
│       └── ...                    # Halaman dashboard & manajemen stasiun per role
├── mariadb/
│   ├── Dockerfile                 # Image MariaDB 12.3 + NRPE + bootstrapper otomatis
│   ├── entrypoint-voltech.sh      # Inisialisasi schema, migrasi, seed awal, & user monitoring
│   ├── nrpe.cfg                   # Konfigurasi NRPE dbserver
│   ├── chargekita.sql             # Snapshot referensi skema lengkap
│   ├── schema/01_schema.sql       # Definisi tabel utama & relasi Foreign Key
│   ├── seed/02_seed.sql           # Data awal idempoten (stasiun DIY, akun demo bcrypt, tiket)
│   ├── migrations/                # File migrasi SQL terlacak (schema_migrations)
│   └── backup/                    # Lokasi penyimpanan hasil dump backup.bat (diabaikan Git)
├── nagios/
│   ├── Dockerfile                 # Image Nagios Core 4.5.7 + plugin check_mysql
│   ├── entrypoint-voltech.sh      # Injeksi credential runtime ke resource.cfg secara aman
│   └── objects/                   # Definisi host & service monitoring (webserver.cfg, dbserver.cfg)
├── docs/database/                 # Dokumentasi ERD database ChargeKita
├── tests/auth_rbac_test.php       # Suite pengujian otomatis HTTP, Auth, Session, RBAC, API, & Peta 3D
├── docker-compose.yml             # Orkestrasi utama seluruh layanan dalam satu perintah
├── .env.example                   # Template variabel konfigurasi environment
├── setup.bat                      # One-click setup awal & generator credential .env aman
├── start.bat                      # One-click build, jalankan seluruh container, & buka browser
├── stop.bat                       # Menghentikan container tanpa menghapus data database
├── restart.bat                    # Me-restart seluruh container layanan
├── logs.bat                       # Menampilkan log seluruh layanan atau per container
├── backup.bat                     # Membuat backup dump SQL MariaDB bertanggal ke mariadb/backup/
└── restore.bat                    # Memulihkan database dari pilihan file backup dengan konfirmasi
```

---

## Persyaratan Instalasi

Anggota tim **TIDAK perlu** menginstal XAMPP, Laragon, Apache, PHP, maupun MariaDB secara terpisah di laptop. Cukup siapkan:

1. **Windows 10 / Windows 11 (64-bit)**.
2. **Git for Windows** (`https://git-scm.com/`).
3. **Docker Desktop for Windows** (`https://www.docker.com/products/docker-desktop/`) dengan backend **WSL 2** aktif.

---

## Panduan Cepat untuk Anggota yang Baru Clone Repository

1. **Clone repository dan pindah ke direktori proyek:**
   ```bat
   git clone https://github.com/ahmaddafa946/projectsjk-kelompok8-Voltech-.git
   cd projectsjk-kelompok8-Voltech-
   ```
2. **Jalankan setup awal (cukup satu kali):**
   Klik dua kali **`setup.bat`** di Windows Explorer (atau jalankan `.\setup.bat` di terminal).
   - Skrip otomatis membuat file `.env` dari `.env.example` beserta password acak kriptografis yang aman untuk MariaDB dan Nagios tanpa menimpa `.env` apabila sudah ada.
3. **Jalankan seluruh aplikasi (satu klik):**
   Klik dua kali **`start.bat`** (atau jalankan `.\start.bat`).
   - Skrip otomatis memeriksa/menyalakan Docker Desktop, menjalankan `docker compose up -d --build`, menunggu healthcheck database & webserver siap, lalu membuka **`http://localhost:8082`** di browser.

---

## Penggunaan Harian (Skrip One-Click Windows)

| Skrip | Fungsi | Catatan Keamanan Data |
|---|---|---|
| **`setup.bat`** | Menyiapkan `.env` lokal dari `.env.example` bila belum ada. | Tidak pernah menimpa `.env` yang sudah ada. |
| **`start.bat`** | Membangun image & menjalankan `dbserver`, `webserver`, dan `nagios_container`. | Mempertahankan data volume database yang sudah tersimpan. |
| **`stop.bat`** | Menjalankan `docker compose stop` untuk mematikan container sementara. | **Aman:** tidak menghapus volume `chargekita_mariadb_data`. |
| **`restart.bat`** | Me-restart seluruh container layanan ChargeKita. | Data database tetap utuh. |
| **`logs.bat`** | Menampilkan menu interaktif untuk memantau log semua layanan atau per container. | Mendukung argumen langsung, misal `logs.bat webserver`. |
| **`backup.bat`** | Mengekspor dump SQL database `chargekita` ke `mariadb\backup\chargekita_backup_YYYYMMDD_HHMMSS.sql`. | Tidak mencetak password database ke terminal. |
| **`restore.bat`** | Menampilkan daftar file backup di `mariadb\backup\` untuk dipulihkan ke `dbserver`. | Meminta konfirmasi `YA` sebelum menimpa data. |

---

## Akses Layanan & Akun Pengujian

### 1. Aplikasi Web ChargeKita
- **Landing Page Utama:** `http://localhost:8082`
- **Peta Interaktif 3D Publik:** `http://localhost:8082/map.php?from=public`
- **Halaman Login Ruang Kerja:** `http://localhost:8082/login.php`
  *(Tersedia 4 kartu akun demo pengujian di halaman login untuk peran Operator Pusat, Petugas Lokasi, Teknisi Lapangan, dan Mitra Lokasi).*

### 2. Dashboard Monitoring Nagios Core
- **URL Dashboard:** `http://localhost:8083/nagios/`
- **Username & Password:** Buka file `.env` lokal Anda dan lihat nilai variabel:
  - `NAGIOSADMIN_USER` (default: `nagiosadmin`)
  - `NAGIOSADMIN_PASS` (dibuat otomatis secara unik oleh `setup.bat`)
- Buka menu **Current Status -> Services** di panel kiri Nagios untuk melihat status pemeriksaan `webserver` dan `dbserver`.

---

## Daftar Environment Variables (`.env`)

| Variabel | Default / Contoh | Fungsi |
|---|---|---|
| `WEB_PORT` | `8082` | Port HTTP host untuk mengakses aplikasi ChargeKita |
| `NAGIOS_PORT` | `8083` | Port HTTP host untuk mengakses dashboard Nagios Core |
| `MARIADB_ROOT_PASSWORD` | *(acak oleh `setup.bat`)* | Password akun `root` pada container `dbserver` |
| `MARIADB_DATABASE` | `chargekita` | Nama database utama yang diinisialisasi otomatis |
| `MARIADB_USER` | `appuser` | User database khusus aplikasi ChargeKita |
| `MARIADB_PASSWORD` | *(acak oleh `setup.bat`)* | Password user database aplikasi pada MariaDB |
| `DB_HOST` | `dbserver` | Hostname container database pada `voltech-network` |
| `DB_PORT` | `3306` | Port internal MariaDB |
| `DB_NAME` | `chargekita` | Nama database yang diakses oleh aplikasi PHP & seluruh API |
| `DB_USER` | `appuser` | Username koneksi PDO aplikasi PHP |
| `DB_PASSWORD` | *(sama dengan `MARIADB_PASSWORD`)* | Password koneksi PDO aplikasi PHP |
| `NAGIOSADMIN_USER` | `nagiosadmin` | Username Basic Auth untuk membuka UI web Nagios |
| `NAGIOSADMIN_PASS` | *(acak oleh `setup.bat`)* | Password Basic Auth untuk membuka UI web Nagios |
| `NAGIOS_MYSQL_USER` | `nagios` | User MariaDB khusus healthcheck Nagios (`USAGE, PROCESS`) |
| `NAGIOS_MYSQL_PASSWORD` | *(acak oleh `setup.bat`)* | Password healthcheck `check_mysql` (disimpan di `resource.cfg` `0600`) |
| `MAP_STYLE_3D_URL` | `https://tiles.openfreemap.org/styles/dark` | URL style JSON vector tiles untuk Peta 3D MapLibre GL JS |
| `MAP_API_KEY` | *(kosong / opsional)* | API key opsional apabila mengganti penyedia tile komersial |

> **Penting:** Jangan pernah melakukan `git add -f .env` atau mengunggah file backup produksi di `mariadb/backup/*.sql` ke GitHub.

---

## Alur Kerja Kolaborasi Tim (Git Workflow)

1. Selalu perbarui branch `main` lokal sebelum mulai bekerja:
   ```bat
   git checkout main
   git pull origin main
   ```
2. Buat branch fitur/perbaikan baru (jangan bekerja langsung di `main`):
   ```bat
   git checkout -b feat/nama-fitur
   ```
3. Jalankan `start.bat` dan lakukan pengujian otomatis untuk memastikan tidak ada fitur atau RBAC yang rusak:
   ```bat
   docker cp mariadb/schema/01_schema.sql webserver:/tmp/01_schema.sql
   docker cp mariadb/seed/02_seed.sql webserver:/tmp/02_seed.sql
   docker cp tests/auth_rbac_test.php webserver:/tmp/auth_rbac_test.php
   docker exec webserver php /tmp/auth_rbac_test.php
   ```
4. Commit perubahan secara bertahap dengan pesan yang jelas, push branch fitur ke GitHub, dan ajukan **Pull Request** untuk ditinjau anggota kelompok.

---

## Troubleshooting Masalah Umum

1. **Pesan `open //./pipe/dockerDesktopLinuxEngine: The system cannot find the file specified`**
   - Penyebab: Docker Desktop belum terbuka atau WSL 2 belum aktif.
   - Solusi: Jalankan `wsl --status` di PowerShell (jalankan `wsl --install` bila belum terpasang), buka Docker Desktop hingga indikator Engine berwarna hijau, lalu jalankan ulang `start.bat`.
2. **Konflik Port `8082` atau `8083` (`Bind for 0.0.0.0:8082 failed: port is already allocated`)**
   - Penyebab: Ada aplikasi atau container lain yang sedang memakai port tersebut.
   - Solusi: Ubah nilai `WEB_PORT=8088` atau `NAGIOS_PORT=8089` di dalam file `.env` lokal Anda, lalu jalankan kembali `start.bat`.
3. **Koneksi Database Gagal Setelah Mengubah Password di `.env`**
   - Penyebab: Pastikan nilai `DB_PASSWORD` dan `MARIADB_PASSWORD` di dalam `.env` selalu identik.
   - Solusi: Samakan kedua variabel tersebut di `.env`, lalu jalankan `start.bat` agar `dbserver` menyinkronkan ulang hak akses user aplikasi.
4. **Peta 3D Tidak Menampilkan Ekstrusi Bangunan / Koneksi Internet Terbatas**
   - Penyebab: Browser menonaktifkan akselerasi hardware WebGL atau jaringan memblokir *vector tile server*.
   - Solusi: Klik tombol **`Fallback 2D`** pada bilah kontrol kamera di bagian atas peta (atau sistem akan beralih otomatis ke mode 2D Raster), serta aktifkan *Use graphics acceleration when available* di pengaturan browser.
5. **Lupa Password Login Dashboard Nagios (`http://localhost:8083/nagios/`)**
   - Solusi: Buka file `.env` di root folder proyek menggunakan Notepad/VS Code, lalu salin nilai `NAGIOSADMIN_USER` dan `NAGIOSADMIN_PASS`.
