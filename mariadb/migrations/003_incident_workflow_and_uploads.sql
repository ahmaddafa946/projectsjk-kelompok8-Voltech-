SET NAMES utf8mb4;

ALTER TABLE `gangguan`
  MODIFY COLUMN `pelapor_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `kode_tiket` VARCHAR(24) DEFAULT NULL AFTER `gangguan_id`,
  ADD COLUMN IF NOT EXISTS `pelapor_mitra_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `pelapor_id`,
  ADD COLUMN IF NOT EXISTS `kategori_gangguan` VARCHAR(60) NOT NULL DEFAULT 'Kelistrikan & Daya' AFTER `teknisi_id`,
  ADD COLUMN IF NOT EXISTS `lampiran_foto` VARCHAR(255) DEFAULT NULL AFTER `status_penanganan`,
  ADD COLUMN IF NOT EXISTS `catatan_penugasan` TEXT DEFAULT NULL AFTER `lampiran_foto`,
  ADD COLUMN IF NOT EXISTS `waktu_penugasan` DATETIME DEFAULT NULL AFTER `waktu_lapor`,
  ADD COLUMN IF NOT EXISTS `catatan_pemeriksaan` TEXT DEFAULT NULL AFTER `waktu_selesai`,
  ADD COLUMN IF NOT EXISTS `tindakan_perbaikan` TEXT DEFAULT NULL AFTER `catatan_pemeriksaan`,
  ADD COLUMN IF NOT EXISTS `lampiran_perbaikan` VARCHAR(255) DEFAULT NULL AFTER `tindakan_perbaikan`;

ALTER TABLE `gangguan`
  ADD UNIQUE INDEX IF NOT EXISTS `uq_gangguan_kode_tiket` (`kode_tiket`),
  ADD INDEX IF NOT EXISTS `fk_gangguan_pelapor_mitra` (`pelapor_mitra_id`);

SET @has_fk_gangguan_mitra := (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'gangguan'
    AND CONSTRAINT_NAME = 'fk_gangguan_pelapor_mitra'
);
SET @sql_fk_gangguan_mitra := IF(
  @has_fk_gangguan_mitra = 0,
  'ALTER TABLE `gangguan` ADD CONSTRAINT `fk_gangguan_pelapor_mitra` FOREIGN KEY (`pelapor_mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`)',
  'SELECT 1'
);
PREPARE stmt_fk1 FROM @sql_fk_gangguan_mitra;
EXECUTE stmt_fk1;
DEALLOCATE PREPARE stmt_fk1;

ALTER TABLE `riwayat_aktivitas`
  MODIFY COLUMN `personel_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `mitra_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `personel_id`,
  ADD INDEX IF NOT EXISTS `fk_aktivitas_mitra` (`mitra_id`);

SET @has_fk_akt_mitra := (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'riwayat_aktivitas'
    AND CONSTRAINT_NAME = 'fk_aktivitas_mitra'
);
SET @sql_fk_akt_mitra := IF(
  @has_fk_akt_mitra = 0,
  'ALTER TABLE `riwayat_aktivitas` ADD CONSTRAINT `fk_aktivitas_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`)',
  'SELECT 1'
);
PREPARE stmt_fk2 FROM @sql_fk_akt_mitra;
EXECUTE stmt_fk2;
DEALLOCATE PREPARE stmt_fk2;

UPDATE `gangguan`
SET `kode_tiket` = CONCAT('TKT-', LPAD(`gangguan_id`, 3, '0'))
WHERE `kode_tiket` IS NULL OR `kode_tiket` = '';

UPDATE `gangguan`
SET `status_penanganan` = CASE
    WHEN `teknisi_id` IS NOT NULL THEN 'DITUGASKAN'
    ELSE 'MENUNGGU'
  END
WHERE `status_penanganan` = 'MENUNGGU_TEKNISI';

UPDATE `gangguan`
SET `waktu_penugasan` = COALESCE(`waktu_mulai_tangani`, `waktu_lapor`)
WHERE `teknisi_id` IS NOT NULL AND `waktu_penugasan` IS NULL;

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES (
  '003_incident_workflow_and_uploads',
  'Penambahan kolom kode_tiket, kategori, penugasan, progres perbaikan, lampiran foto, dan dukungan pelapor mitra'
)
ON DUPLICATE KEY UPDATE
  `description` = VALUES(`description`);
