
# Proyek Akhir SJK — Kelompok 8

Proyek akhir mata kuliah **Sistem Jaringan Komputer (SJK)** yang mengimplementasikan infrastruktur layanan berbasis container menggunakan Docker.

## Topologi Sistem

Sistem terdiri dari tiga container utama yang saling terhubung:

| Container | Teknologi | Fungsi |
|---|---|---|
| `dbserver` | MariaDB | Mengelola dan menyimpan data aplikasi. |
| `webserver` | Apache + PHP | Menyediakan layanan web dan menjalankan aplikasi berbasis PHP. |
| `nagios_container` | Nagios Core | Memantau kondisi dan ketersediaan layanan container. |

### Gambaran Arsitektur

```text
              CLIENT
                 |
                 v
          +-------------+
          |  webserver  |
          | Apache + PHP|
          +-------------+
                 |
                 v
          +-------------+
          |  dbserver   |
          |   MariaDB   |
          +-------------+

          +----------------+
          | nagios_container|
          |   Nagios Core  |
          +----------------+
                 |
                 v
        Monitoring Services
```

## Anggota Kelompok

<<<<<<< HEAD
| NIM | Nama | Tanggung Jawab dan Tugas |
|---|---|---|
| 25523179 | Ahmad Dafa Ardevanda | System Analyst & QA, dbserver (MariaDB), dan konfigurasi repositori. |
| 25523191 | Hafla Aqly | Project Manager, manajemen proyek. |
| 25523197 | Aufaa Luthfia Surya | UI/UX Designer & Technical Writer, nagios_container (Nagios Core), dan dokumentasi. |
| 25523240 | Muhammad Naufal Arliansyah | Full Stack Developer & DBA, konfigurasi NRPE, dan pengujian konektivitas web-database. |
=======
| NIM | Nama | Tugas |
|-----|------|-------|
| 25523179 | Ahmad Dafa Ardevanda | dbserver (MariaDB) & konfigurasi repositori |
| 25523191 | Hafla Aqly | manajemen proyek |
| 25523197 | Aufaa Luthfia Surya | nagios_container (Nagios Core) & dokumentasi |
| 25523240 | Muhammad Naufal Arliansyah | Konfigurasi NRPE & pengujian konektivitas |
>>>>>>> ae862c1 (Tambah data anggota 25523191)

## Teknologi yang Digunakan

- **Docker** — Containerization.
- **MariaDB** — Database Management System.
- **Apache HTTP Server** — Web Server.
- **PHP** — Backend Application.
- **Nagios Core** — Infrastructure Monitoring.

## Cara Menjalankan

1. **Membuat jaringan Docker:**

   ```bash
   docker network create sjk-net
   ```

---

**Proyek Akhir Sistem Jaringan Komputer (SJK) — Kelompok 8**
| 25523240 | Muhammad Naufal Arliansyah | Pengujian koneksi web-database & dokumentasi |

## Cara Menjalankan

1. **Membuat jaringan Docker:**
   ```bash
   docker network create sjk-net