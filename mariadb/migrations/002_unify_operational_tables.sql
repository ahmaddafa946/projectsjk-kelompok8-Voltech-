START TRANSACTION;

CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `version` VARCHAR(64) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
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

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES
  ('001_create_akun_auth', 'Tabel akun autentikasi, relasi personel/mitra, dan trigger identitas tunggal'),
  ('002_unify_operational_tables', 'Normalisasi skema terpadu chargekita beserta tabel operasional SPKLU dan Battery Swap')
ON DUPLICATE KEY UPDATE
  `description` = VALUES(`description`);

COMMIT;
