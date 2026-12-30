SET NAMES utf8mb4;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `version` VARCHAR(64) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mitra_lokasi` (
  `mitra_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_mitra` VARCHAR(120) NOT NULL,
  `jenis_mitra` VARCHAR(40) DEFAULT NULL,
  `kontak_mitra` VARCHAR(30) DEFAULT NULL,
  `email_mitra` VARCHAR(120) DEFAULT NULL,
  `alamat_kantor` TEXT DEFAULT NULL,
  PRIMARY KEY (`mitra_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `personel` (
  `personel_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_personel` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `no_telepon` VARCHAR(30) DEFAULT NULL,
  `peran` ENUM('OPERATOR_PUSAT','PETUGAS_LOKASI','TEKNISI') NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`personel_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `stasiun` (
  `stasiun_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `mitra_id` BIGINT(20) UNSIGNED NOT NULL,
  `nama_stasiun` VARCHAR(120) NOT NULL,
  `jenis_stasiun` ENUM('SPKLU','BATTERY_SWAP') NOT NULL,
  `alamat` TEXT NOT NULL,
  `kota` VARCHAR(80) NOT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `status_operasional` VARCHAR(30) NOT NULL,
  `status_ketersediaan` VARCHAR(30) NOT NULL,
  `waktu_update_status` DATETIME DEFAULT NULL,
  PRIMARY KEY (`stasiun_id`),
  KEY `fk_stasiun_mitra` (`mitra_id`),
  CONSTRAINT `fk_stasiun_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `akun` (
  `akun_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `personel_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `mitra_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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

CREATE TABLE IF NOT EXISTS `gangguan` (
  `gangguan_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_tiket` VARCHAR(24) DEFAULT NULL,
  `stasiun_id` BIGINT(20) UNSIGNED NOT NULL,
  `pelapor_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `pelapor_mitra_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `teknisi_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `kategori_gangguan` VARCHAR(60) NOT NULL DEFAULT 'Kelistrikan & Daya',
  `judul` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `prioritas` VARCHAR(20) NOT NULL,
  `status_penanganan` VARCHAR(30) NOT NULL,
  `lampiran_foto` VARCHAR(255) DEFAULT NULL,
  `catatan_penugasan` TEXT DEFAULT NULL,
  `waktu_lapor` DATETIME NOT NULL,
  `waktu_penugasan` DATETIME DEFAULT NULL,
  `waktu_mulai_tangani` DATETIME DEFAULT NULL,
  `waktu_selesai` DATETIME DEFAULT NULL,
  `catatan_pemeriksaan` TEXT DEFAULT NULL,
  `tindakan_perbaikan` TEXT DEFAULT NULL,
  `lampiran_perbaikan` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`gangguan_id`),
  UNIQUE KEY `uq_gangguan_kode_tiket` (`kode_tiket`),
  KEY `fk_gangguan_stasiun` (`stasiun_id`),
  KEY `fk_gangguan_pelapor` (`pelapor_id`),
  KEY `fk_gangguan_pelapor_mitra` (`pelapor_mitra_id`),
  KEY `fk_gangguan_teknisi` (`teknisi_id`),
  CONSTRAINT `fk_gangguan_stasiun` FOREIGN KEY (`stasiun_id`) REFERENCES `stasiun` (`stasiun_id`),
  CONSTRAINT `fk_gangguan_pelapor` FOREIGN KEY (`pelapor_id`) REFERENCES `personel` (`personel_id`),
  CONSTRAINT `fk_gangguan_pelapor_mitra` FOREIGN KEY (`pelapor_mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`),
  CONSTRAINT `fk_gangguan_teknisi` FOREIGN KEY (`teknisi_id`) REFERENCES `personel` (`personel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `riwayat_aktivitas` (
  `aktivitas_id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `personel_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `mitra_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `stasiun_id` BIGINT(20) UNSIGNED DEFAULT NULL,
  `jenis_aktivitas` VARCHAR(60) NOT NULL,
  `detail_aktivitas` TEXT DEFAULT NULL,
  `waktu_aktivitas` DATETIME NOT NULL,
  PRIMARY KEY (`aktivitas_id`),
  KEY `fk_aktivitas_personel` (`personel_id`),
  KEY `fk_aktivitas_mitra` (`mitra_id`),
  KEY `fk_aktivitas_stasiun` (`stasiun_id`),
  CONSTRAINT `fk_aktivitas_personel` FOREIGN KEY (`personel_id`) REFERENCES `personel` (`personel_id`),
  CONSTRAINT `fk_aktivitas_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`),
  CONSTRAINT `fk_aktivitas_stasiun` FOREIGN KEY (`stasiun_id`) REFERENCES `stasiun` (`stasiun_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `spklu_yogyakarta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_stasiun` VARCHAR(150) NOT NULL,
  `tipe` VARCHAR(50) NOT NULL DEFAULT 'SPKLU',
  `wilayah` VARCHAR(80) NOT NULL,
  `alamat` TEXT NOT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `status_operasional` VARCHAR(30) NOT NULL DEFAULT 'aktif',
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spklu_yogya_nama` (`nama_stasiun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `battery_swap_lokasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(150) NOT NULL,
  `alamat` TEXT NOT NULL,
  `kecamatan` VARCHAR(80) DEFAULT NULL,
  `kabupaten` VARCHAR(80) DEFAULT 'Sleman',
  `provinsi` VARCHAR(80) DEFAULT 'DI Yogyakarta',
  `kode_pos` VARCHAR(15) DEFAULT NULL,
  `plus_code` VARCHAR(30) DEFAULT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `tipe` VARCHAR(40) DEFAULT 'battery_swap',
  `status` VARCHAR(30) DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_battery_swap_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ck_stations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `category` ENUM('SPKLU','BATTERY_SWAP') NOT NULL DEFAULT 'SPKLU',
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `partner` VARCHAR(120) NOT NULL DEFAULT '',
  `capacity` VARCHAR(60) NOT NULL DEFAULT '2 konektor',
  `status` ENUM('Tersedia','Digunakan','Offline','Perawatan') NOT NULL DEFAULT 'Tersedia',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ck_stations_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
