START TRANSACTION;

CREATE TABLE IF NOT EXISTS `akun` (
  `akun_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `personel_id` bigint(20) UNSIGNED DEFAULT NULL,
  `mitra_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`akun_id`),
  UNIQUE KEY `uq_akun_email` (`email`),
  UNIQUE KEY `uq_akun_personel` (`personel_id`),
  UNIQUE KEY `uq_akun_mitra` (`mitra_id`),
  CONSTRAINT `fk_akun_personel` FOREIGN KEY (`personel_id`) REFERENCES `personel` (`personel_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_akun_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TRIGGER IF EXISTS `trg_akun_identitas_bi`;
CREATE TRIGGER `trg_akun_identitas_bi`
BEFORE INSERT ON `akun`
FOR EACH ROW
SET NEW.`email` = IF((NEW.`personel_id` IS NULL) <> (NEW.`mitra_id` IS NULL), NEW.`email`, NULL);

DROP TRIGGER IF EXISTS `trg_akun_identitas_bu`;
CREATE TRIGGER `trg_akun_identitas_bu`
BEFORE UPDATE ON `akun`
FOR EACH ROW
SET NEW.`email` = IF((NEW.`personel_id` IS NULL) <> (NEW.`mitra_id` IS NULL), NEW.`email`, NULL);

INSERT INTO `personel` (`nama_personel`, `email`, `no_telepon`, `peran`, `status_aktif`)
VALUES
  ('Operator Pusat [DEMO PENGUJIAN]', 'operator.demo@chargekita.id', '0274-550001', 'OPERATOR_PUSAT', 1),
  ('Petugas Lokasi [DEMO PENGUJIAN]', 'petugas.demo@chargekita.id', '0274-550002', 'PETUGAS_LOKASI', 1),
  ('Teknisi Lapangan [DEMO PENGUJIAN]', 'teknisi.demo@chargekita.id', '0274-550003', 'TEKNISI', 1)
ON DUPLICATE KEY UPDATE
  `nama_personel` = VALUES(`nama_personel`),
  `peran` = VALUES(`peran`),
  `status_aktif` = VALUES(`status_aktif`);

INSERT INTO `mitra_lokasi` (`nama_mitra`, `jenis_mitra`, `kontak_mitra`, `email_mitra`, `alamat_kantor`)
SELECT 'Mitra Malioboro [DEMO PENGUJIAN]', 'Pusat Perbelanjaan', '0274-550101', 'mitra.demo@chargekita.id', 'Jl. Malioboro, Kota Yogyakarta'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `mitra_lokasi` WHERE `email_mitra` = 'mitra.demo@chargekita.id'
);

INSERT INTO `mitra_lokasi` (`nama_mitra`, `jenis_mitra`, `kontak_mitra`, `email_mitra`, `alamat_kantor`)
SELECT 'Mitra Kaliurang [DEMO PENGUJIAN]', 'Kawasan Komersial', '0274-550102', 'mitra.kaliurang.demo@chargekita.id', 'Jl. Kaliurang, Sleman'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `mitra_lokasi` WHERE `email_mitra` = 'mitra.kaliurang.demo@chargekita.id'
);

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT
  'operator.demo@chargekita.id',
  '$2y$10$pe/goelHa8obc5T4.mKf9u8mLwfpEXQAEGDOzvUDUO3MLLVeWgEda',
  p.`personel_id`,
  NULL,
  1,
  1
FROM `personel` p
WHERE p.`email` = 'operator.demo@chargekita.id'
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `status_aktif` = VALUES(`status_aktif`),
  `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT
  'petugas.demo@chargekita.id',
  '$2y$10$2WT7Bira7XSBIIcbF5X37u9cxObpaKiCust/M6R2Q6C9HQbueV1CK',
  p.`personel_id`,
  NULL,
  1,
  1
FROM `personel` p
WHERE p.`email` = 'petugas.demo@chargekita.id'
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `status_aktif` = VALUES(`status_aktif`),
  `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT
  'teknisi.demo@chargekita.id',
  '$2y$10$6wY1Mrh4xxDsJcNvHktOAOeRPLkI0plsJW6x6tzEsBZ7/BQIZMQxi',
  p.`personel_id`,
  NULL,
  1,
  1
FROM `personel` p
WHERE p.`email` = 'teknisi.demo@chargekita.id'
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `status_aktif` = VALUES(`status_aktif`),
  `is_demo` = 1;

INSERT INTO `akun` (`email`, `password_hash`, `personel_id`, `mitra_id`, `status_aktif`, `is_demo`)
SELECT
  'mitra.demo@chargekita.id',
  '$2y$10$pJb.jdKbl0MZUPYKkWLwcOOJy04I8Hq9lXESa0vLkbDxf1oW5nhua',
  NULL,
  m.`mitra_id`,
  1,
  1
FROM `mitra_lokasi` m
WHERE m.`email_mitra` = 'mitra.demo@chargekita.id'
LIMIT 1
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `status_aktif` = VALUES(`status_aktif`),
  `is_demo` = 1;

COMMIT;
