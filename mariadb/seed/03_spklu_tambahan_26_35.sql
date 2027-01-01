SET NAMES utf8mb4;
START TRANSACTION;

-- Pastikan mitra 'Mitra Pengujian ChargeKita' tersedia
INSERT IGNORE INTO `mitra_lokasi`
  (`nama_mitra`, `jenis_mitra`, `kontak_mitra`, `email_mitra`, `alamat_kantor`)
VALUES
  ('Mitra Pengujian ChargeKita', 'Operasional Jaringan', '0274-550100', 'mitra.pengujian@chargekita.id', 'D.I. Yogyakarta');

SET @mitra_pengujian_id := (
  SELECT `mitra_id`
  FROM `mitra_lokasi`
  WHERE `nama_mitra` = 'Mitra Pengujian ChargeKita'
  ORDER BY `mitra_id` ASC
  LIMIT 1
);

-- ============================================================================
-- 1. Tabel `spklu_yogyakarta` (SPK-26 s.d. SPK-35)
-- ============================================================================
INSERT IGNORE INTO `spklu_yogyakarta`
  (`id`, `nama_stasiun`, `tipe`, `wilayah`, `alamat`, `latitude`, `longitude`, `status_operasional`, `catatan`)
VALUES
  (26, 'SPKLU Oase Malioboro (PLN 120 kW)', 'SPKLU', 'Kota Yogyakarta', 'Jl. Margo Utomo, Kota Yogyakarta 55232', -7.7883750, 110.3667650, 'aktif', 'SPK-26 - Tersedia'),
  (27, 'SPKLU Daya Plus Notoyudan', 'SPKLU', 'Kota Yogyakarta', 'Jl. Letjen Suprapto, Notoyudan, Kota Yogyakarta', -7.7947510, 110.3566370, 'aktif', 'SPK-27 - Tersedia'),
  (28, 'SPKLU Universitas Teknologi Yogyakarta (UTY)', 'SPKLU', 'Kabupaten Sleman', 'Jl. Ring Road Utara, Mlati, Kab. Sleman 55291', -7.7471580, 110.3551910, 'aktif', 'SPK-28 - Tersedia'),
  (29, 'Voltron McDonald''s Jombor', 'SPKLU', 'Kabupaten Sleman', 'Jl. Magelang No.3 / KM 6,3, Mlati Dukuh, Sendangadi, Mlati, Kab. Sleman 55242', -7.7486120, 110.3620730, 'aktif', 'SPK-29 - Tersedia'),
  (30, 'SPKLU Jogja Sport Society Palagan (PLN 180 kW)', 'SPKLU', 'Kabupaten Sleman', 'Jl. Jengger, Palagan, Kab. Sleman', -7.7453200, 110.3751440, 'aktif', 'SPK-30 - Tersedia'),
  (31, 'Daya Green - Pulang Ke Uttara', 'SPKLU', 'Kabupaten Sleman', 'Jl. Kaliurang KM 5,5, Depok, Kab. Sleman', -7.7583920, 110.3816050, 'aktif', 'SPK-31 - Tersedia'),
  (32, 'SPKLU RS JIH Yogyakarta (RS JIHYK)', 'SPKLU', 'Kabupaten Sleman', 'Jl. Ring Road Utara, Condongcatur, Depok, Kab. Sleman', -7.7574180, 110.4043940, 'aktif', 'SPK-32 - Tersedia'),
  (33, 'Yogyakarta Marriott Hotel (Destination Charger)', 'SPKLU', 'Kabupaten Sleman', 'Jl. Kaliwaru / Ring Road Utara, Condongcatur, Depok, Kab. Sleman 55281', -7.7615450, 110.3986160, 'aktif', 'SPK-33 - Tersedia'),
  (34, 'Voltron SPBU 44.558.01 Siyono', 'SPKLU', 'Kabupaten Gunungkidul', 'Jl. Raya Wonosari-Yogyakarta, Siyono, Kab. Gunungkidul 55861', -7.9491120, 110.5856680, 'aktif', 'SPK-34 - Tersedia'),
  (35, 'Kantor Pos KC Wonosari (Charge+)', 'SPKLU', 'Kabupaten Gunungkidul', 'Jl. Brigjen Katamso No.12, Trimulyo I, Kepek, Wonosari, Kab. Gunungkidul 55813', -7.9657040, 110.6000850, 'aktif', 'SPK-35 - Tersedia');

-- ============================================================================
-- 2. Tabel `stasiun` (SPK-26 s.d. SPK-35, tanpa duplikasi nama_stasiun)
-- ============================================================================
INSERT INTO `stasiun`
  (`mitra_id`, `nama_stasiun`, `jenis_stasiun`, `alamat`, `kota`, `latitude`, `longitude`, `status_operasional`, `status_ketersediaan`, `waktu_update_status`)
SELECT v.`mitra_id`, v.`nama_stasiun`, 'SPKLU', v.`alamat`, v.`kota`, v.`latitude`, v.`longitude`, 'aktif', 'TERSEDIA', NOW()
FROM (
  SELECT @mitra_pengujian_id AS `mitra_id`, 'SPKLU Oase Malioboro (PLN 120 kW)' AS `nama_stasiun`, 'Jl. Margo Utomo, Kota Yogyakarta 55232' AS `alamat`, 'Kota Yogyakarta' AS `kota`, -7.7883750 AS `latitude`, 110.3667650 AS `longitude`
  UNION ALL SELECT @mitra_pengujian_id, 'SPKLU Daya Plus Notoyudan', 'Jl. Letjen Suprapto, Notoyudan, Kota Yogyakarta', 'Kota Yogyakarta', -7.7947510, 110.3566370
  UNION ALL SELECT @mitra_pengujian_id, 'SPKLU Universitas Teknologi Yogyakarta (UTY)', 'Jl. Ring Road Utara, Mlati, Kab. Sleman 55291', 'Kabupaten Sleman', -7.7471580, 110.3551910
  UNION ALL SELECT @mitra_pengujian_id, 'Voltron McDonald''s Jombor', 'Jl. Magelang No.3 / KM 6,3, Mlati Dukuh, Sendangadi, Mlati, Kab. Sleman 55242', 'Kabupaten Sleman', -7.7486120, 110.3620730
  UNION ALL SELECT @mitra_pengujian_id, 'SPKLU Jogja Sport Society Palagan (PLN 180 kW)', 'Jl. Jengger, Palagan, Kab. Sleman', 'Kabupaten Sleman', -7.7453200, 110.3751440
  UNION ALL SELECT @mitra_pengujian_id, 'Daya Green - Pulang Ke Uttara', 'Jl. Kaliurang KM 5,5, Depok, Kab. Sleman', 'Kabupaten Sleman', -7.7583920, 110.3816050
  UNION ALL SELECT @mitra_pengujian_id, 'SPKLU RS JIH Yogyakarta (RS JIHYK)', 'Jl. Ring Road Utara, Condongcatur, Depok, Kab. Sleman', 'Kabupaten Sleman', -7.7574180, 110.4043940
  UNION ALL SELECT @mitra_pengujian_id, 'Yogyakarta Marriott Hotel (Destination Charger)', 'Jl. Kaliwaru / Ring Road Utara, Condongcatur, Depok, Kab. Sleman 55281', 'Kabupaten Sleman', -7.7615450, 110.3986160
  UNION ALL SELECT @mitra_pengujian_id, 'Voltron SPBU 44.558.01 Siyono', 'Jl. Raya Wonosari-Yogyakarta, Siyono, Kab. Gunungkidul 55861', 'Kabupaten Gunungkidul', -7.9491120, 110.5856680
  UNION ALL SELECT @mitra_pengujian_id, 'Kantor Pos KC Wonosari (Charge+)', 'Jl. Brigjen Katamso No.12, Trimulyo I, Kepek, Wonosari, Kab. Gunungkidul 55813', 'Kabupaten Gunungkidul', -7.9657040, 110.6000850
) AS v
WHERE NOT EXISTS (
  SELECT 1 FROM `stasiun` s WHERE s.`nama_stasiun` = v.`nama_stasiun`
);

-- ============================================================================
-- 3. Tabel `ck_stations` (kode SPK-26 s.d. SPK-35)
-- ============================================================================
INSERT IGNORE INTO `ck_stations`
  (`code`, `name`, `category`, `latitude`, `longitude`, `partner`, `capacity`, `status`)
VALUES
  ('SPK-26', 'SPKLU Oase Malioboro (PLN 120 kW)', 'SPKLU', -7.7884, 110.3668, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-27', 'SPKLU Daya Plus Notoyudan', 'SPKLU', -7.7948, 110.3566, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-28', 'SPKLU Universitas Teknologi Yogyakarta (UTY)', 'SPKLU', -7.7472, 110.3552, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-29', 'Voltron McDonald''s Jombor', 'SPKLU', -7.7486, 110.3621, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-30', 'SPKLU Jogja Sport Society Palagan (PLN 180 kW)', 'SPKLU', -7.7453, 110.3751, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-31', 'Daya Green - Pulang Ke Uttara', 'SPKLU', -7.7584, 110.3816, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-32', 'SPKLU RS JIH Yogyakarta (RS JIHYK)', 'SPKLU', -7.7574, 110.4044, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-33', 'Yogyakarta Marriott Hotel (Destination Charger)', 'SPKLU', -7.7615, 110.3986, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-34', 'Voltron SPBU 44.558.01 Siyono', 'SPKLU', -7.9491, 110.5857, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia'),
  ('SPK-35', 'Kantor Pos KC Wonosari (Charge+)', 'SPKLU', -7.9657, 110.6001, 'Mitra Pengujian ChargeKita', 'SPKLU', 'Tersedia');

COMMIT;
