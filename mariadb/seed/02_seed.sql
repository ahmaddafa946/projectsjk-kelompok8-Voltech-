SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `mitra_lokasi` (`mitra_id`, `nama_mitra`, `jenis_mitra`, `kontak_mitra`, `email_mitra`, `alamat_kantor`)
VALUES
  (1, 'Mitra Malioboro [DEMO PENGUJIAN]', 'Pusat Perbelanjaan', '0274-550101', 'mitra.demo@chargekita.id', 'Jl. Malioboro, Kota Yogyakarta'),
  (2, 'Mitra Kaliurang & Sleman', 'Kawasan Komersial', '0274-550102', 'mitra.kaliurang.demo@chargekita.id', 'Jl. Kaliurang KM 7, Kabupaten Sleman'),
  (3, 'Mitra Koridor Selatan & Bantul', 'Fasilitas Publik', '0274-550103', 'mitra.bantul@chargekita.id', 'Jl. Jenderal Sudirman, Kabupaten Bantul')
ON DUPLICATE KEY UPDATE
  `nama_mitra` = VALUES(`nama_mitra`),
  `jenis_mitra` = VALUES(`jenis_mitra`),
  `kontak_mitra` = VALUES(`kontak_mitra`),
  `email_mitra` = VALUES(`email_mitra`),
  `alamat_kantor` = VALUES(`alamat_kantor`);

INSERT INTO `personel` (`personel_id`, `nama_personel`, `email`, `no_telepon`, `peran`, `status_aktif`)
VALUES
  (1, 'Operator Pusat [DEMO PENGUJIAN]', 'operator.demo@chargekita.id', '0274-550001', 'OPERATOR_PUSAT', 1),
  (2, 'Petugas Lokasi [DEMO PENGUJIAN]', 'petugas.demo@chargekita.id', '0274-550002', 'PETUGAS_LOKASI', 1),
  (3, 'Teknisi Lapangan [DEMO PENGUJIAN]', 'teknisi.demo@chargekita.id', '0274-550003', 'TEKNISI', 1),
  (4, 'Aditya Pratama', 'aditya.teknisi@chargekita.id', '0274-550004', 'TEKNISI', 1),
  (5, 'Nadia Kusuma', 'nadia.petugas@chargekita.id', '0274-550005', 'PETUGAS_LOKASI', 1)
ON DUPLICATE KEY UPDATE
  `nama_personel` = VALUES(`nama_personel`),
  `no_telepon` = VALUES(`no_telepon`),
  `peran` = VALUES(`peran`),
  `status_aktif` = VALUES(`status_aktif`);

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT 'operator.demo@chargekita.id', '$2y$10$pe/goelHa8obc5T4.mKf9u8mLwfpEXQAEGDOzvUDUO3MLLVeWgEda', p.`personel_id`, NULL, 1, 1
FROM `personel` p WHERE p.`email` = 'operator.demo@chargekita.id'
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `status_aktif` = 1, `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT 'petugas.demo@chargekita.id', '$2y$10$2WT7Bira7XSBIIcbF5X37u9cxObpaKiCust/M6R2Q6C9HQbueV1CK', p.`personel_id`, NULL, 1, 1
FROM `personel` p WHERE p.`email` = 'petugas.demo@chargekita.id'
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `status_aktif` = 1, `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT 'teknisi.demo@chargekita.id', '$2y$10$6wY1Mrh4xxDsJcNvHktOAOeRPLkI0plsJW6x6tzEsBZ7/BQIZMQxi', p.`personel_id`, NULL, 1, 1
FROM `personel` p WHERE p.`email` = 'teknisi.demo@chargekita.id'
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `status_aktif` = 1, `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT 'mitra.demo@chargekita.id', '$2y$10$pJb.jdKbl0MZUPYKkWLwcOOJy04I8Hq9lXESa0vLkbDxf1oW5nhua', NULL, m.`mitra_id`, 1, 1
FROM `mitra_lokasi` m WHERE m.`email_mitra` = 'mitra.demo@chargekita.id' LIMIT 1
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `status_aktif` = 1, `is_demo` = 1;

INSERT INTO `stasiun`
  (`stasiun_id`, `mitra_id`, `nama_stasiun`, `jenis_stasiun`, `alamat`, `kota`, `latitude`, `longitude`, `status_operasional`, `status_ketersediaan`, `waktu_update_status`)
VALUES
  (1, 1, 'SPKLU Mall Malioboro', 'SPKLU', 'Jl. Malioboro No. 52-58, Suryatmajan, Danurejan', 'Kota Yogyakarta', -7.7928000, 110.3658000, 'AKTIF', 'TERSEDIA', '2026-12-29 08:15:00'),
  (2, 1, 'SPKLU PLN UP3 Gedongkuning', 'SPKLU', 'Jl. Gedongkuning No. 3, Banguntapan', 'Kota Yogyakarta', -7.8087000, 110.4023000, 'AKTIF', 'TERSEDIA', '2026-12-29 08:20:00'),
  (3, 1, 'SPKLU Kawasan Prawirotaman', 'SPKLU', 'Jl. Prawirotaman, Brontokusuman, Mergangsan', 'Kota Yogyakarta', -7.8188000, 110.3694000, 'AKTIF', 'DIGUNAKAN', '2026-12-29 08:30:00'),
  (4, 2, 'SPKLU UGM Bulaksumur', 'SPKLU', 'Kawasan Kampus UGM Bulaksumur, Depok', 'Kabupaten Sleman', -7.7707000, 110.3777000, 'AKTIF', 'TERSEDIA', '2026-12-29 08:40:00'),
  (5, 2, 'SPKLU Kawasan Kaliurang', 'SPKLU', 'Jl. Kaliurang KM 8.5, Ngaglik', 'Kabupaten Sleman', -7.6875000, 110.4142000, 'AKTIF', 'DIGUNAKAN', '2026-12-29 08:45:00'),
  (6, 2, 'SPKLU Ringroad Utara', 'SPKLU', 'Jl. Ring Road Utara, Condongcatur, Depok', 'Kabupaten Sleman', -7.7584000, 110.3980000, 'OFFLINE', 'OFFLINE', '2026-12-29 09:00:00'),
  (7, 2, 'SPKLU Maguwoharjo Adisutjipto', 'SPKLU', 'Jl. Raya Solo KM 9, Maguwoharjo, Depok', 'Kabupaten Sleman', -7.7830000, 110.4316000, 'AKTIF', 'TERSEDIA', '2026-12-29 09:05:00'),
  (8, 3, 'SPKLU Paseban Bantul', 'SPKLU', 'Jl. RW Monginsidi, Bantul', 'Kabupaten Bantul', -7.8895000, 110.3289000, 'AKTIF', 'TERSEDIA', '2026-12-29 09:10:00'),
  (9, 1, 'Battery Swap Stasiun Tugu', 'BATTERY_SWAP', 'Jl. Pasar Kembang, Sosromenduran, Gedongtengen', 'Kota Yogyakarta', -7.7892000, 110.3635000, 'PERAWATAN', 'PERAWATAN', '2026-12-29 09:15:00'),
  (10, 2, 'Battery Swap Hub Seturan', 'BATTERY_SWAP', 'Jl. Seturan Raya, Caturtunggal, Depok', 'Kabupaten Sleman', -7.7681000, 110.4095000, 'AKTIF', 'TERSEDIA', '2026-12-29 09:20:00'),
  (11, 2, 'Battery Swap Gejayan Colombo', 'BATTERY_SWAP', 'Jl. Affandi Gejayan, Caturtunggal, Depok', 'Kabupaten Sleman', -7.7772000, 110.3897000, 'AKTIF', 'DIGUNAKAN', '2026-12-29 09:25:00'),
  (12, 3, 'Battery Swap Sewon Ringroad Selatan', 'BATTERY_SWAP', 'Jl. Parangtritis KM 4.5, Sewon', 'Kabupaten Bantul', -7.8342000, 110.3665000, 'AKTIF', 'TERSEDIA', '2026-12-29 09:30:00'),
  (13, 2, 'Battery Swap Pakem Sleman Utara', 'BATTERY_SWAP', 'Jl. Kaliurang KM 17, Pakembinangun, Pakem', 'Kabupaten Sleman', NULL, NULL, 'AKTIF', 'TERSEDIA', '2026-12-29 09:35:00')
ON DUPLICATE KEY UPDATE
  `mitra_id` = VALUES(`mitra_id`),
  `nama_stasiun` = VALUES(`nama_stasiun`),
  `jenis_stasiun` = VALUES(`jenis_stasiun`),
  `alamat` = VALUES(`alamat`),
  `kota` = VALUES(`kota`),
  `latitude` = VALUES(`latitude`),
  `longitude` = VALUES(`longitude`),
  `status_operasional` = VALUES(`status_operasional`),
  `status_ketersediaan` = VALUES(`status_ketersediaan`),
  `waktu_update_status` = VALUES(`waktu_update_status`);

INSERT INTO `spklu_yogyakarta`
  (`id`, `nama_stasiun`, `tipe`, `wilayah`, `alamat`, `latitude`, `longitude`, `status_operasional`, `catatan`)
VALUES
  (1, 'SPKLU Mall Malioboro', 'CCS2 & Type 2 (50 kW)', 'Kota Yogyakarta', 'Jl. Malioboro No. 52-58, Suryatmajan, Danurejan', -7.7928000, 110.3658000, 'aktif', '3 konektor aktif'),
  (2, 'SPKLU PLN UP3 Gedongkuning', 'Ultra Fast DC (100 kW)', 'Kota Yogyakarta', 'Jl. Gedongkuning No. 3, Banguntapan', -7.8087000, 110.4023000, 'aktif', '2 konektor DC'),
  (3, 'SPKLU Kawasan Prawirotaman', 'AC Type 2 (22 kW)', 'Kota Yogyakarta', 'Jl. Prawirotaman, Brontokusuman, Mergangsan', -7.8188000, 110.3694000, 'aktif', 'Sedang digunakan'),
  (4, 'SPKLU UGM Bulaksumur', 'Fast Charging (50 kW)', 'Kabupaten Sleman', 'Kawasan Kampus UGM Bulaksumur, Depok', -7.7707000, 110.3777000, 'aktif', '2 konektor kampus'),
  (5, 'SPKLU Kawasan Kaliurang', 'CCS2 Fast (60 kW)', 'Kabupaten Sleman', 'Jl. Kaliurang KM 8.5, Ngaglik', -7.6875000, 110.4142000, 'aktif', '2 konektor'),
  (6, 'SPKLU Ringroad Utara', 'CCS2 & CHAdeMO (50 kW)', 'Kabupaten Sleman', 'Jl. Ring Road Utara, Condongcatur, Depok', -7.7584000, 110.3980000, 'nonaktif', 'Pemeriksaan suplai daya'),
  (7, 'SPKLU Maguwoharjo Adisutjipto', 'Fast Charging (50 kW)', 'Kabupaten Sleman', 'Jl. Raya Solo KM 9, Maguwoharjo, Depok', -7.7830000, 110.4316000, 'aktif', 'Koridor timur DIY'),
  (8, 'SPKLU Paseban Bantul', 'AC Type 2 (22 kW)', 'Kabupaten Bantul', 'Jl. RW Monginsidi, Bantul', -7.8895000, 110.3289000, 'aktif', 'Pusat kota Bantul')
ON DUPLICATE KEY UPDATE
  `tipe` = VALUES(`tipe`),
  `wilayah` = VALUES(`wilayah`),
  `alamat` = VALUES(`alamat`),
  `latitude` = VALUES(`latitude`),
  `longitude` = VALUES(`longitude`),
  `status_operasional` = VALUES(`status_operasional`),
  `catatan` = VALUES(`catatan`);

INSERT INTO `battery_swap_lokasi`
  (`id`, `nama`, `alamat`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `plus_code`, `latitude`, `longitude`, `tipe`, `status`)
VALUES
  (1, 'Battery Swap Stasiun Tugu', 'Jl. Pasar Kembang, Sosromenduran, Gedongtengen', 'Gedongtengen', 'Kota Yogyakarta', 'DI Yogyakarta', '55271', '6967+8C', -7.7892000, 110.3635000, 'battery_swap', 'maintenance'),
  (2, 'Battery Swap Hub Seturan', 'Jl. Seturan Raya, Caturtunggal, Depok', 'Depok', 'Sleman', 'DI Yogyakarta', '55281', '6CJ5+QR', -7.7681000, 110.4095000, 'battery_swap', 'aktif'),
  (3, 'Battery Swap Gejayan Colombo', 'Jl. Affandi Gejayan, Caturtunggal, Depok', 'Depok', 'Sleman', 'DI Yogyakarta', '55281', '69FQ+4V', -7.7772000, 110.3897000, 'battery_swap', 'aktif'),
  (4, 'Battery Swap Sewon Ringroad Selatan', 'Jl. Parangtritis KM 4.5, Sewon', 'Sewon', 'Bantul', 'DI Yogyakarta', '55188', '5988+8J', -7.8342000, 110.3665000, 'battery_swap', 'aktif'),
  (5, 'Battery Swap Pakem Sleman Utara', 'Jl. Kaliurang KM 17, Pakembinangun, Pakem', 'Pakem', 'Sleman', 'DI Yogyakarta', '55582', NULL, NULL, NULL, 'battery_swap', 'aktif')
ON DUPLICATE KEY UPDATE
  `alamat` = VALUES(`alamat`),
  `kecamatan` = VALUES(`kecamatan`),
  `kabupaten` = VALUES(`kabupaten`),
  `provinsi` = VALUES(`provinsi`),
  `kode_pos` = VALUES(`kode_pos`),
  `latitude` = VALUES(`latitude`),
  `longitude` = VALUES(`longitude`),
  `status` = VALUES(`status`);

INSERT INTO `ck_stations`
  (`code`, `name`, `category`, `latitude`, `longitude`, `partner`, `capacity`, `status`)
VALUES
  ('SPK-01', 'SPKLU Mall Malioboro', 'SPKLU', -7.7928000, 110.3658000, 'Mitra Malioboro', '3 konektor', 'Tersedia'),
  ('SPK-02', 'SPKLU Kawasan Kaliurang', 'SPKLU', -7.6875000, 110.4142000, 'Mitra Kaliurang & Sleman', '2 konektor', 'Digunakan'),
  ('SPK-03', 'SPKLU Ringroad Utara', 'SPKLU', -7.7584000, 110.3980000, 'Mitra Kaliurang & Sleman', '2 konektor', 'Offline'),
  ('SPK-04', 'SPKLU PLN UP3 Gedongkuning', 'SPKLU', -7.8087000, 110.4023000, 'Mitra Malioboro', '2 konektor', 'Tersedia'),
  ('SPK-05', 'SPKLU UGM Bulaksumur', 'SPKLU', -7.7707000, 110.3777000, 'Mitra Kaliurang & Sleman', '2 konektor', 'Tersedia'),
  ('SWP-01', 'Battery Swap Hub Seturan', 'BATTERY_SWAP', -7.7681000, 110.4095000, 'Mitra Kaliurang & Sleman', '12 slot', 'Tersedia'),
  ('SWP-02', 'Battery Swap Stasiun Tugu', 'BATTERY_SWAP', -7.7892000, 110.3635000, 'Mitra Malioboro', '10 slot', 'Perawatan'),
  ('SWP-03', 'Battery Swap Gejayan Colombo', 'BATTERY_SWAP', -7.7772000, 110.3897000, 'Mitra Kaliurang & Sleman', '8 slot', 'Digunakan')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `category` = VALUES(`category`),
  `latitude` = VALUES(`latitude`),
  `longitude` = VALUES(`longitude`),
  `partner` = VALUES(`partner`),
  `capacity` = VALUES(`capacity`),
  `status` = VALUES(`status`);

INSERT INTO `gangguan`
  (`gangguan_id`, `kode_tiket`, `stasiun_id`, `pelapor_id`, `teknisi_id`, `kategori_gangguan`, `judul`, `deskripsi`, `prioritas`, `status_penanganan`, `catatan_penugasan`, `waktu_lapor`, `waktu_penugasan`, `waktu_mulai_tangani`, `waktu_selesai`, `catatan_pemeriksaan`, `tindakan_perbaikan`)
VALUES
  (1, 'TKT-001', 6, 2, 3, 'Kelistrikan & Daya', 'Gangguan pasokan daya SPKLU Ringroad Utara', 'Tegangan suplai utama turun pada panel distribusi sehingga unit SPKLU Ringroad Utara dinonaktifkan sementara untuk pemeriksaan pengaman.', 'TINGGI', 'DIPROSES', 'Periksa kontaktor utama dan proteksi tegangan lebih pada panel MDP.', '2026-12-28 09:15:00', '2026-12-28 09:40:00', '2026-12-28 10:00:00', NULL, 'Tegangan fasa R turun di bawah ambang proteksi; sedang dilakukan pengujian ulang beban.', NULL),
  (2, 'TKT-002', 9, 5, 4, 'Loker & Modul Baterai', 'Kalibrasi modul pengunci loker Battery Swap Tugu', 'Dua slot loker memerlukan kalibrasi sensor kunci mekanis pada jadwal pemeliharaan berkala.', 'SEDANG', 'DITUGASKAN', 'Lakukan kalibrasi aktuator slot 4 dan slot 7 sesuai jadwal pemeliharaan.', '2026-12-29 07:45:00', '2026-12-29 08:10:00', NULL, NULL, NULL, NULL),
  (3, 'TKT-003', 1, 2, 3, 'Konektor & Kabel', 'Inspeksi konektor Type 2 SPKLU Mall Malioboro', 'Pemeriksaan termal dan pembersihan pin konektor Type 2 selesai dilaksanakan dengan hasil normal.', 'RENDAH', 'SELESAI', 'Inspeksi rutin berkala koridor pusat kota.', '2026-12-26 13:10:00', '2026-12-26 13:20:00', '2026-12-26 13:40:00', '2026-12-26 15:05:00', 'Suhu kontak pin berada dalam batas normal (< 42°C).', 'Pembersihan kontak pin konektor Type 2 dan kalibrasi sensor suhu.'),
  (4, 'TKT-004', 10, 5, 4, 'Jaringan & Telemetri', 'Sinkronisasi telemetri loker Hub Seturan', 'Pembaruan firmware modul telemetri 12 slot loker selesai tanpa kendala.', 'SEDANG', 'SELESAI', 'Sinkronisasi firmware gateway telemetri v2.4.', '2026-12-27 08:20:00', '2026-12-27 08:30:00', '2026-12-27 08:50:00', '2026-12-27 10:15:00', 'Seluruh 12 slot loker terbaca namun interval heartbeat tertunda.', 'Pembaruan firmware modul telemetri dan sinkronisasi ulang ke server pusat.')
ON DUPLICATE KEY UPDATE
  `kode_tiket` = VALUES(`kode_tiket`),
  `stasiun_id` = VALUES(`stasiun_id`),
  `pelapor_id` = VALUES(`pelapor_id`),
  `teknisi_id` = VALUES(`teknisi_id`),
  `kategori_gangguan` = VALUES(`kategori_gangguan`),
  `judul` = VALUES(`judul`),
  `deskripsi` = VALUES(`deskripsi`),
  `prioritas` = VALUES(`prioritas`),
  `status_penanganan` = VALUES(`status_penanganan`),
  `catatan_penugasan` = VALUES(`catatan_penugasan`),
  `waktu_lapor` = VALUES(`waktu_lapor`),
  `waktu_penugasan` = VALUES(`waktu_penugasan`),
  `waktu_mulai_tangani` = VALUES(`waktu_mulai_tangani`),
  `waktu_selesai` = VALUES(`waktu_selesai`),
  `catatan_pemeriksaan` = VALUES(`catatan_pemeriksaan`),
  `tindakan_perbaikan` = VALUES(`tindakan_perbaikan`);

INSERT INTO `riwayat_aktivitas`
  (`aktivitas_id`, `personel_id`, `stasiun_id`, `jenis_aktivitas`, `detail_aktivitas`, `waktu_aktivitas`)
VALUES
  (1, 1, 1, 'REGISTRASI_STASIUN', 'Memverifikasi integrasi titik SPKLU Mall Malioboro pada basis data pusat ChargeKita.', '2026-12-26 08:30:00'),
  (2, 3, 1, 'SELESAIKAN_PEMELIHARAAN', 'Menyelesaikan inspeksi konektor Type 2 pada SPKLU Mall Malioboro dengan status siap operasi.', '2026-12-26 15:05:00'),
  (3, 4, 10, 'SINKRONISASI_UNIT', 'Memperbarui telemetri 12 slot loker Battery Swap Hub Seturan.', '2026-12-27 10:15:00'),
  (4, 2, 6, 'LAPOR_GANGGUAN', 'Melaporkan gangguan suplai daya pada SPKLU Ringroad Utara.', '2026-12-28 09:15:00'),
  (5, 1, 6, 'PENUGASAN_TEKNISI', 'Menugaskan Teknisi Lapangan untuk menangani gangguan daya SPKLU Ringroad Utara.', '2026-12-28 09:40:00'),
  (6, 5, 9, 'JADWAL_PERAWATAN', 'Mengaktifkan status perawatan terjadwal pada Battery Swap Stasiun Tugu.', '2026-12-29 07:45:00')
ON DUPLICATE KEY UPDATE
  `personel_id` = VALUES(`personel_id`),
  `stasiun_id` = VALUES(`stasiun_id`),
  `jenis_aktivitas` = VALUES(`jenis_aktivitas`),
  `detail_aktivitas` = VALUES(`detail_aktivitas`),
  `waktu_aktivitas` = VALUES(`waktu_aktivitas`);

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES
  ('001_create_akun_auth', 'Tabel akun autentikasi, relasi personel/mitra, dan trigger identitas tunggal'),
  ('002_unify_operational_tables', 'Normalisasi skema terpadu chargekita beserta tabel operasional SPKLU dan Battery Swap'),
  ('003_incident_workflow_and_uploads', 'Penambahan kolom kode_tiket, kategori, penugasan, progres perbaikan, lampiran foto, dan dukungan pelapor mitra')
ON DUPLICATE KEY UPDATE
  `description` = VALUES(`description`);

COMMIT;
