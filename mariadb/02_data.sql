-- ============================================================================
-- ChargeKita - Demo seed data
-- Tujuan : mengisi data DEMO untuk pengujian dan presentasi aplikasi.
-- Catatan: seluruh nama mitra, personel, tiket, dan stasiun di bawah adalah
--          data fiktif. Koordinat merupakan titik ilustratif/pendekatan area,
--          BUKAN klaim lokasi stasiun ChargeKita yang benar-benar beroperasi.
-- Import : jalankan SETELAH 01_schema.sql pada database pengembangan/demo.
-- Aman   : memakai ID demo 9001+ agar tidak menimpa data uji ber-ID rendah.
--          File dapat dijalankan ulang; tidak menghapus baris lain.
-- ============================================================================

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. MITRA LOKASI
INSERT INTO mitra_lokasi
    (mitra_id, nama_mitra, jenis_mitra, kontak_mitra, email_mitra, alamat_kantor)
VALUES
    (9001, 'Mitra Demo Kota Yogyakarta', 'PENGELOLA_LOKASI', '000-0000-9001', 'mitra.yogya@chargekita.test', 'Alamat simulasi, Kota Yogyakarta'),
    (9002, 'Mitra Demo Sleman', 'PENGELOLA_LOKASI', '000-0000-9002', 'mitra.sleman@chargekita.test', 'Alamat simulasi, Kabupaten Sleman'),
    (9003, 'Mitra Demo Bantul', 'PENGELOLA_LOKASI', '000-0000-9003', 'mitra.bantul@chargekita.test', 'Alamat simulasi, Kabupaten Bantul')
ON DUPLICATE KEY UPDATE
    nama_mitra = VALUES(nama_mitra),
    jenis_mitra = VALUES(jenis_mitra),
    kontak_mitra = VALUES(kontak_mitra),
    email_mitra = VALUES(email_mitra),
    alamat_kantor = VALUES(alamat_kantor);

-- 2. PERSONEL
INSERT INTO personel
    (personel_id, nama_personel, email, no_telepon, peran, status_aktif)
VALUES
    (9101, 'Operator Demo ChargeKita', 'operator.demo@chargekita.test', '000-0000-9101', 'OPERATOR_PUSAT', TRUE),
    (9102, 'Petugas Lokasi Yogyakarta Demo', 'petugas.yogya@chargekita.test', '000-0000-9102', 'PETUGAS_LOKASI', TRUE),
    (9103, 'Petugas Lokasi Sleman Demo', 'petugas.sleman@chargekita.test', '000-0000-9103', 'PETUGAS_LOKASI', TRUE),
    (9104, 'Teknisi Demo Satu', 'teknisi.satu@chargekita.test', '000-0000-9104', 'TEKNISI', TRUE),
    (9105, 'Teknisi Demo Dua', 'teknisi.dua@chargekita.test', '000-0000-9105', 'TEKNISI', TRUE)
ON DUPLICATE KEY UPDATE
    nama_personel = VALUES(nama_personel),
    email = VALUES(email),
    no_telepon = VALUES(no_telepon),
    peran = VALUES(peran),
    status_aktif = VALUES(status_aktif);

-- 3. STASIUN
-- Status ketersediaan sengaja memakai nilai yang dikenali API public-stations.php:
-- TERSEDIA, DIGUNAKAN, OFFLINE, PERAWATAN.
INSERT INTO stasiun
    (stasiun_id, mitra_id, nama_stasiun, jenis_stasiun, alamat, kota,
     latitude, longitude, status_operasional, status_ketersediaan, waktu_update_status)
VALUES
    (9201, 9001, 'DEMO - SPKLU Malioboro', 'SPKLU', 'Area simulasi Malioboro', 'Kota Yogyakarta', -7.7936000, 110.3660000, 'NORMAL', 'TERSEDIA', '2026-12-20 08:00:00'),
    (9202, 9001, 'DEMO - SPKLU Kotabaru', 'SPKLU', 'Area simulasi Kotabaru', 'Kota Yogyakarta', -7.7833000, 110.3770000, 'NORMAL', 'DIGUNAKAN', '2026-12-20 08:10:00'),
    (9203, 9002, 'DEMO - SPKLU Gejayan', 'SPKLU', 'Area simulasi Gejayan', 'Kabupaten Sleman', -7.7717000, 110.3894000, 'GANGGUAN', 'OFFLINE', '2026-12-20 07:45:00'),
    (9204, 9002, 'DEMO - SPKLU Ring Road Utara', 'SPKLU', 'Area simulasi Ring Road Utara', 'Kabupaten Sleman', -7.7580000, 110.3981000, 'PERAWATAN', 'PERAWATAN', '2026-12-20 07:30:00'),
    (9205, 9001, 'DEMO - Battery Swap Tugu', 'BATTERY_SWAP', 'Area simulasi sekitar Stasiun Tugu', 'Kota Yogyakarta', -7.7893000, 110.3638000, 'NORMAL', 'TERSEDIA', '2026-12-20 08:15:00'),
    (9206, 9002, 'DEMO - Battery Swap Seturan', 'BATTERY_SWAP', 'Area simulasi Seturan', 'Kabupaten Sleman', -7.7798000, 110.4140000, 'NORMAL', 'DIGUNAKAN', '2026-12-20 08:20:00'),
    (9207, 9003, 'DEMO - Battery Swap Bantul', 'BATTERY_SWAP', 'Area simulasi Kabupaten Bantul', 'Kabupaten Bantul', -7.8330000, 110.3745000, 'NORMAL', 'TERSEDIA', '2026-12-20 08:25:00')
ON DUPLICATE KEY UPDATE
    mitra_id = VALUES(mitra_id),
    nama_stasiun = VALUES(nama_stasiun),
    jenis_stasiun = VALUES(jenis_stasiun),
    alamat = VALUES(alamat),
    kota = VALUES(kota),
    latitude = VALUES(latitude),
    longitude = VALUES(longitude),
    status_operasional = VALUES(status_operasional),
    status_ketersediaan = VALUES(status_ketersediaan),
    waktu_update_status = VALUES(waktu_update_status);

-- 4. GANGGUAN
INSERT INTO gangguan
    (gangguan_id, stasiun_id, pelapor_id, teknisi_id, judul, deskripsi, prioritas,
     status_penanganan, waktu_lapor, waktu_mulai_tangani, waktu_selesai)
VALUES
    (9301, 9203, 9102, 9104, 'DEMO - Konektor tidak merespons', 'Simulasi laporan: konektor tidak memberikan respons saat pemeriksaan.', 'TINGGI', 'SELESAI', '2026-12-17 08:45:00', '2026-12-17 09:10:00', '2026-12-17 10:25:00'),
    (9302, 9202, 9103, 9104, 'DEMO - Proses pengisian melambat', 'Simulasi laporan: proses pengisian terpantau lebih lambat dari kondisi normal.', 'SEDANG', 'DIPROSES', '2026-12-19 09:15:00', '2026-12-19 10:00:00', NULL),
    (9303, 9206, 9103, NULL, 'DEMO - Loker baterai perlu pemeriksaan', 'Simulasi laporan: salah satu loker memerlukan pemeriksaan petugas teknis.', 'SEDANG', 'MENUNGGU_TEKNISI', '2026-12-20 08:30:00', NULL, NULL),
    (9304, 9204, 9102, 9105, 'DEMO - Pemeriksaan berkala unit', 'Simulasi laporan: unit masuk pemeriksaan dan perawatan terjadwal.', 'RENDAH', 'SELESAI', '2026-12-16 13:00:00', '2026-12-16 13:30:00', '2026-12-16 15:00:00')
ON DUPLICATE KEY UPDATE
    stasiun_id = VALUES(stasiun_id),
    pelapor_id = VALUES(pelapor_id),
    teknisi_id = VALUES(teknisi_id),
    judul = VALUES(judul),
    deskripsi = VALUES(deskripsi),
    prioritas = VALUES(prioritas),
    status_penanganan = VALUES(status_penanganan),
    waktu_lapor = VALUES(waktu_lapor),
    waktu_mulai_tangani = VALUES(waktu_mulai_tangani),
    waktu_selesai = VALUES(waktu_selesai);

-- 5. RIWAYAT AKTIVITAS
INSERT INTO riwayat_aktivitas
    (aktivitas_id, personel_id, stasiun_id, jenis_aktivitas, detail_aktivitas, waktu_aktivitas)
VALUES
    (9401, 9101, NULL, 'TAMBAH_MITRA', 'Menambahkan mitra demo Kota Yogyakarta ke data mitra lokasi.', '2026-12-16 08:00:00'),
    (9402, 9101, 9201, 'TAMBAH_STASIUN', 'Mendaftarkan DEMO - SPKLU Malioboro untuk kebutuhan demonstrasi.', '2026-12-16 08:20:00'),
    (9403, 9102, 9202, 'UBAH_STATUS_STASIUN', 'Memperbarui status ketersediaan menjadi DIGUNAKAN (data simulasi).', '2026-12-17 09:00:00'),
    (9404, 9102, 9203, 'BUAT_LAPORAN_GANGGUAN', 'Membuat laporan DEMO - Konektor tidak merespons.', '2026-12-17 08:45:00'),
    (9405, 9101, 9203, 'TUGASKAN_TEKNISI', 'Menugaskan Teknisi Demo Satu untuk memeriksa laporan gangguan.', '2026-12-17 09:00:00'),
    (9406, 9104, 9203, 'MULAI_PENANGANAN_GANGGUAN', 'Teknisi memulai penanganan gangguan simulasi.', '2026-12-17 09:10:00'),
    (9407, 9104, 9203, 'SELESAIKAN_GANGGUAN', 'Penanganan gangguan simulasi dinyatakan selesai.', '2026-12-17 10:25:00'),
    (9408, 9103, 9206, 'BUAT_LAPORAN_GANGGUAN', 'Membuat laporan DEMO - Loker baterai perlu pemeriksaan.', '2026-12-20 08:30:00'),
    (9409, 9105, 9204, 'SELESAIKAN_GANGGUAN', 'Pemeriksaan berkala unit simulasi telah diselesaikan.', '2026-12-16 15:00:00'),
    (9410, 9101, NULL, 'UBAH_DATA_MITRA', 'Memperbarui informasi kontak mitra demo.', '2026-12-18 11:15:00')
ON DUPLICATE KEY UPDATE
    personel_id = VALUES(personel_id),
    stasiun_id = VALUES(stasiun_id),
    jenis_aktivitas = VALUES(jenis_aktivitas),
    detail_aktivitas = VALUES(detail_aktivitas),
    waktu_aktivitas = VALUES(waktu_aktivitas);

COMMIT;
