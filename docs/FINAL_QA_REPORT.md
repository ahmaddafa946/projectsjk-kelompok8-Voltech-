# Final Quality Assurance & Release Validation Report — ChargeKita (Voltech)

- **Repository:** `https://github.com/ahmaddafa946/projectsjk-kelompok8-Voltech-`
- **Branch Uji:** `feat/chargekita-docker-one-click`
- **Tanggal Validasi:** 29 Desember 2026
- **Lingkungan Pengujian:** Windows 11 + Docker Desktop 29.8.0 (WSL2 Engine), Apache + PHP 8.2.12, MariaDB 12.3, Nagios Core 4.5.7 + NRPE

---

## 1. Audit Kegagalan Pengujian Sebelumnya (`Exited with code 1`)

Seluruh perintah yang sempat menghasilkan `Exited with code 1` selama proses integrasi telah diaudit, diklasifikasikan akar masalahnya, diperbaiki, dan diuji ulang secara terpisah:

| Insiden / Perintah Gagal | Sumber Kegagalan | Akar Masalah | Perbaikan & Verifikasi Ulang |
|---|---|---|---|
| `docker ps` pada awal sesi (`open //./pipe/dockerDesktopLinuxEngine`) | Docker Host | Docker Desktop belum menyala saat audit pertama dijalankan. | Docker Desktop dijalankan sebagai proses mandiri; `docker version` & `docker compose ps` lulus (`exit 0`). |
| `nagios -v /opt/nagios/etc/nagios.cfg` (`spool/checkresults` tidak ditemukan) | Docker / Volume Nagios | Mount volume kosong `voltech_nagios_var:/opt/nagios/var` menutupi subdirektori `spool/checkresults`, `archives`, dan `rw`. | Ditambahkan `mkdir -p` dan `chown nagios:nagios` di `nagios/entrypoint-voltech.sh`; re-test: `Total Warnings: 0`, `Total Errors: 0`. |
| `HTTP API Public Stations` di Nagios (`state=2` string `'ok:true'` tidak cocok) | Konfigurasi Nagios | Tanda kutip ganda pada `$ARG2$` (`"ok":true`) dihilangkan oleh parser command Nagios sehingga mencari `ok:true`. | Diperbaiki pada `nagios/objects/webserver.cfg` menjadi `schema_ready`; re-test: `HTTP OK (state=0)`. |
| `backup.bat` & `restore.bat` (`sh: 2: \r: not found` & `Access denied` akibat `\$`) | Skrip Windows Batch | PowerShell 5.1 pipeline menambah `\r\n` pada stdin Linux dan `cmd.exe` mengirim literal `\$` ke `bash -c`. | Diubah menggunakan `docker exec dbserver bash -c "MYSQL_PWD=\"$MARIADB_ROOT_PASSWORD\" ..."` + `docker cp`; re-test non-destruktif lulus penuh (`exit 0`). |
| `curl -u` / `find -name` / `awk` pada beberapa one-liner PowerShell QA | Skrip Pengujian QA | Perbedaan escaping kutip & CRLF saat mengirim argumen dari PowerShell 5.1 ke Linux `sh`. | Seluruh skrip uji dijalankan ulang secara terisolasi memakai file `.sh` LF via `docker cp` dan `.ps1` bersih; semua lulus (`exit 0`). |

---

## 2. Tabel Ringkasan Hasil Pengujian (Terverifikasi)

| Pengujian | Hasil | Bukti Aktual |
|---|---|---|
| **Docker Compose** | **PASS** | `docker compose config --quiet` (`exit 0`), jaringan internal `voltech-network` (bridge) menghubungkan `dbserver`, `webserver`, `nagios_container`; ketiganya `Up (healthy)` dengan `restart: unless-stopped` dan volume `chargekita_mariadb_data`. |
| **Webserver** | **PASS** | `http://localhost:8082/` mengembalikan `HTTP 200` (Landing Page ChargeKita langsung di document root tanpa WordPress), Alias `/chargekita/` `HTTP 200`, `/cek-db.php` `HTTP 200` (`BERHASIL`, `Database aktif: chargekita`), `php -l` lulus `39/39` file (`0` error). |
| **Database** | **PASS** | MariaDB 12.3 aktif pada database tunggal `chargekita` (tidak diekspos ke host), `10` tabel terverifikasi (`stasiun=13`, `akun=4`, `gangguan=4`, `riwayat_aktivitas=6`, `spklu_yogyakarta=8`, `battery_swap_lokasi=5`, `ck_stations=8`), `8` foreign key, `23` indeks, `schema_migrations` tercatat. |
| **Nagios** | **PASS** | `http://localhost:8083/nagios/` & `status.cgi` mengembalikan `HTTP 200` dengan login `.env` (`401` bila password salah); `21/21` host & service `state=0 (OK)`; 5 pemeriksaan NRPE (`webserver` & `dbserver`) berjalan live; deteksi gangguan `webserver` stop (`state=3`), `dbserver` stop (`MariaDB state=3`, `Koneksi Web-Database HTTP 503 CRITICAL state=2`), dan pemulihan kembali ke `state=0 (OK)` terverifikasi di `status.dat`. |
| **Persistence** | **PASS** | Insert record uji `QA_PERSIST_20261229` menghasilkan `aktivitas_id = 9` → `stop.bat` (semua container `exited`, volume `chargekita_mariadb_data` tetap ada) → `start.bat` → query `WHERE aktivitas_id = 9` mengembalikan ID `9` & data identik. |
| **Backup** | **PASS** | `backup.bat --no-pause` menghasilkan dump SQL valid `mariadb/backup/chargekita_backup_20261229_220444.sql` (`25.171 bytes`) tanpa mencetak password ke terminal. |
| **Restore** | **PASS** | Restore non-destruktif pada database uji terpisah `chargekita_restore_qa` menghasilkan kecocokan 100% terhadap `chargekita`: `10/10` tabel, `8/8` foreign key, `23/23` indeks, seluruh jumlah baris, serta seluruh 9 nilai `AUTO_INCREMENT` identik. |
| **Authentication** | **PASS** | `tests/auth_rbac_test.php` lulus **`108 passed, 0 failed`** (validasi form, bcrypt `password_hash`/`password_verify`, CSRF 64-hex, regenerasi Session ID pasca-login, flag cookie `HttpOnly` & `SameSite=Lax`, session timeout, logout & anti-replay). |
| **RBAC** | **PASS** | `tests/auth_rbac_test.php` memverifikasi isolasi server-side untuk `OPERATOR_PUSAT`, `PETUGAS_LOKASI`, `TEKNISI`, dan `MITRA` (HTTP `403` lintas role & lintas `mitra_id`, HTTP `401` API internal tanpa session, HTTP `403` mutasi tanpa CSRF, menu top navbar dirender sesuai role). |
| **Public Map** | **PASS** | Verifikasi browser Chromium WebGL pada `http://localhost:8082/map.php?from=public`: memuat MapLibre GL JS, terhubung `api/public-stations.php` (`MariaDB Aktif`), `13` kartu stasiun & `12` marker GPS (1 stasiun tanpa koordinat ditandai `Koordinat belum tersedia` tanpa marker palsu), popup detail, pencarian (`Malioboro` → `1` kartu/pin), filter (`BATTERY_SWAP` → `5` kartu/`4` pin), atribusi peta, serta mode `2D Raster Fallback` bekerja. |
| **3D Buildings** | **PASS** | Rendering browser WebGL (`qa_map3d_buildings_1440.png`) memverifikasi ekstrusi bangunan 3D (`fill-extrusion` layer `ck-3d-buildings`) pada koridor Malioboro Yogyakarta, rotasi kamera `342° → 27°` (`+45°`), serta toggle pitch `60° → 4° → 56°`. |
| **Windows Scripts** | **PASS** | `setup.bat` (idempoten, `.env` tidak ditimpa), `start.bat`, `stop.bat` (volume aman), `restart.bat`, `logs.bat`, `backup.bat`, dan `restore.bat` (menolak file hilang dengan `exit 1` & pesan `[ERROR]` jelas) lulus eksekusi tanpa mencetak password ke stdout. |

---

## 3. Pengujian yang Belum Dapat Dijalankan Secara Otomatis

Sesuai prinsip pelaporan jujur tanpa status PASS tanpa bukti, pengujian berikut **belum dijalankan di dalam sesi agent** karena membutuhkan restart sistem host Windows di luar kendali proses sandbox:

| Skenario Pengujian | Status | Alasan & Cara Verifikasi Manual oleh Tim |
|---|---|---|
| **Restart penuh Docker Desktop & Reboot OS Windows Host** | **BELUM DIJALANKAN** | Memulai ulang OS Windows / layanan host akan memutus sesi agent. Secara konfigurasi seluruh service sudah menggunakan `restart: unless-stopped` dan `start.bat` sudah menyertakan auto-launch Docker Desktop. Verifikasi manual: restart laptop Windows, buka Docker Desktop atau jalankan `start.bat`, lalu pastikan `http://localhost:8082` dan `http://localhost:8083/nagios/` kembali aktif beserta data sebelumnya. |
| **Fresh Clone di Laptop Anggota Lain (4 Anggota Tim)** | **BELUM DIJALANKAN** | Pengujian dilakukan pada mesin pengembangan lokal Windows 11. Verifikasi lintas laptop dilakukan setelah branch disetujui dan di-pull oleh Ahmad Dafa, Hafla Aqly, Aufaa Luthfia, dan Muhammad Naufal. |

---

## 4. Audit Keamanan (Security Review)

- **File `.env` & Backup SQL:** `git ls-files .env` = `0`, `git ls-files mariadb/backup/*.sql` = `0`; keduanya terkonfirmasi diabaikan oleh `.gitignore` via `git check-ignore -v`.
- **Hardcoded Credentials & API Keys:** `0` kemunculan password lama (`secret123`, `NagiosMonitor123`, `Naufal`) pada seluruh kode aplikasi, Dockerfile, konfigurasi Nagios, dan skrip Windows; `0` API key rahasia pada `apache/www/assets/js/`.
- **Rotasi Kredensial Nagios Lama:** Uji langsung `check_mysql -H dbserver -u nagios -p NagiosMonitor123` menghasilkan `Access denied (exit 2)` — kredensial lama tidak lagi aktif dan telah digantikan password acak di `.env` yang diinjeksi ke `/opt/nagios/etc/resource.cfg` (`chmod 600`).
- **Proteksi Endpoint & RBAC:** Seluruh halaman workspace, form manajemen stasiun, riwayat/laporan, dan endpoint mutasi API terlindungi session PHP + RBAC + CSRF.

---

## 5. Risiko yang Masih Tersisa

1. **Ketergantungan Internet untuk Vector Tiles 3D Default:** Style default `https://tiles.openfreemap.org/styles/dark` membutuhkan akses internet dari browser klien. Apabila presentasi dilakukan di jaringan offline/terbatas, pengguna dapat memanfaatkan tombol **`Fallback 2D`** atau mengarahkan `MAP_STYLE_3D_URL` pada `.env` ke server tile lokal.
2. **Kebutuhan WebGL pada Browser Klien:** Komputer dengan akselerasi grafis dinonaktifkan tetap dapat membuka direktori lokasi MariaDB dan menggunakan mode 2D, namun ekstrusi bangunan 3D memerlukan WebGL aktif.
3. **Direktori `storage/` Lokal (Garage):** Folder `storage/` yang belum di-commit di root lokal milik eksperimen layanan terpisah (`garage`) sengaja tidak dihapus agar tidak mengganggu pekerjaan anggota lain; anggota tim tidak perlu men-stage folder tersebut ke Git.

---

## 6. Panduan Singkat Menjalankan ChargeKita untuk Anggota Kelompok

1. Pastikan **Git** dan **Docker Desktop (WSL 2)** sudah terpasang di Windows 10/11.
2. Clone repository dan pindah ke folder proyek.
3. Klik dua kali **`setup.bat`** (cukup sekali saat pertama kali clone untuk membuat `.env` aman secara otomatis).
4. Klik dua kali **`start.bat`** untuk membangun image, menyalakan `dbserver`, `webserver`, serta `nagios_container`, dan membuka ChargeKita secara otomatis.
5. Akses layanan:
   - **ChargeKita Web & Peta 3D:** `http://localhost:8082`
   - **Dashboard Nagios Core:** `http://localhost:8083/nagios/` (username & password tersimpan di `.env` lokal pada `NAGIOSADMIN_USER` dan `NAGIOSADMIN_PASS`).
6. Gunakan **`stop.bat`** untuk mematikan layanan dengan aman (data database tetap tersimpan), **`backup.bat`** untuk membuat dump SQL, dan **`restore.bat`** untuk memulihkan backup.
