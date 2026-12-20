-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Nov 2026 pada 09.14
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `chargekita`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `gangguan`
--

CREATE TABLE `gangguan` (
  `gangguan_id` bigint(20) UNSIGNED NOT NULL,
  `stasiun_id` bigint(20) UNSIGNED NOT NULL,
  `pelapor_id` bigint(20) UNSIGNED NOT NULL,
  `teknisi_id` bigint(20) UNSIGNED DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text NOT NULL,
  `prioritas` varchar(20) NOT NULL,
  `status_penanganan` varchar(30) NOT NULL,
  `waktu_lapor` datetime NOT NULL,
  `waktu_mulai_tangani` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `mitra_lokasi`
--

CREATE TABLE `mitra_lokasi` (
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `nama_mitra` varchar(120) NOT NULL,
  `jenis_mitra` varchar(40) DEFAULT NULL,
  `kontak_mitra` varchar(30) DEFAULT NULL,
  `email_mitra` varchar(120) DEFAULT NULL,
  `alamat_kantor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mitra_lokasi`
--

INSERT INTO `mitra_lokasi` (`mitra_id`, `nama_mitra`, `jenis_mitra`, `kontak_mitra`, `email_mitra`, `alamat_kantor`) VALUES
(1, 'Mitra Pengujian ChargeKita', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `personel`
--

CREATE TABLE `personel` (
  `personel_id` bigint(20) UNSIGNED NOT NULL,
  `nama_personel` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `no_telepon` varchar(30) DEFAULT NULL,
  `peran` enum('OPERATOR_PUSAT','PETUGAS_LOKASI','TEKNISI') NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `personel`
--

INSERT INTO `personel` (`personel_id`, `nama_personel`, `email`, `no_telepon`, `peran`, `status_aktif`) VALUES
(1, 'Operator Uji', 'operator@chargekita.id', NULL, 'OPERATOR_PUSAT', 1),
(2, 'Operator Uji', 'uji.unique@chargekita.id', NULL, 'OPERATOR_PUSAT', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_aktivitas`
--

CREATE TABLE `riwayat_aktivitas` (
  `aktivitas_id` bigint(20) UNSIGNED NOT NULL,
  `personel_id` bigint(20) UNSIGNED NOT NULL,
  `stasiun_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jenis_aktivitas` varchar(60) NOT NULL,
  `detail_aktivitas` text DEFAULT NULL,
  `waktu_aktivitas` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stasiun`
--

CREATE TABLE `stasiun` (
  `stasiun_id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `nama_stasiun` varchar(120) NOT NULL,
  `jenis_stasiun` enum('SPKLU','BATTERY_SWAP') NOT NULL,
  `alamat` text NOT NULL,
  `kota` varchar(80) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `status_operasional` varchar(30) NOT NULL,
  `status_ketersediaan` varchar(30) NOT NULL,
  `waktu_update_status` datetime DEFAULT NULL
) ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `gangguan`
--
ALTER TABLE `gangguan`
  ADD PRIMARY KEY (`gangguan_id`),
  ADD KEY `fk_gangguan_stasiun` (`stasiun_id`),
  ADD KEY `fk_gangguan_pelapor` (`pelapor_id`),
  ADD KEY `fk_gangguan_teknisi` (`teknisi_id`);

--
-- Indeks untuk tabel `mitra_lokasi`
--
ALTER TABLE `mitra_lokasi`
  ADD PRIMARY KEY (`mitra_id`);

--
-- Indeks untuk tabel `personel`
--
ALTER TABLE `personel`
  ADD PRIMARY KEY (`personel_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `riwayat_aktivitas`
--
ALTER TABLE `riwayat_aktivitas`
  ADD PRIMARY KEY (`aktivitas_id`),
  ADD KEY `fk_aktivitas_personel` (`personel_id`),
  ADD KEY `fk_aktivitas_stasiun` (`stasiun_id`);

--
-- Indeks untuk tabel `stasiun`
--
ALTER TABLE `stasiun`
  ADD PRIMARY KEY (`stasiun_id`),
  ADD KEY `fk_stasiun_mitra` (`mitra_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `gangguan`
--
ALTER TABLE `gangguan`
  MODIFY `gangguan_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `mitra_lokasi`
--
ALTER TABLE `mitra_lokasi`
  MODIFY `mitra_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `personel`
--
ALTER TABLE `personel`
  MODIFY `personel_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `riwayat_aktivitas`
--
ALTER TABLE `riwayat_aktivitas`
  MODIFY `aktivitas_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stasiun`
--
ALTER TABLE `stasiun`
  MODIFY `stasiun_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `gangguan`
--
ALTER TABLE `gangguan`
  ADD CONSTRAINT `fk_gangguan_pelapor` FOREIGN KEY (`pelapor_id`) REFERENCES `personel` (`personel_id`),
  ADD CONSTRAINT `fk_gangguan_stasiun` FOREIGN KEY (`stasiun_id`) REFERENCES `stasiun` (`stasiun_id`),
  ADD CONSTRAINT `fk_gangguan_teknisi` FOREIGN KEY (`teknisi_id`) REFERENCES `personel` (`personel_id`);

--
-- Ketidakleluasaan untuk tabel `riwayat_aktivitas`
--
ALTER TABLE `riwayat_aktivitas`
  ADD CONSTRAINT `fk_aktivitas_personel` FOREIGN KEY (`personel_id`) REFERENCES `personel` (`personel_id`),
  ADD CONSTRAINT `fk_aktivitas_stasiun` FOREIGN KEY (`stasiun_id`) REFERENCES `stasiun` (`stasiun_id`);

--
-- Ketidakleluasaan untuk tabel `stasiun`
--
ALTER TABLE `stasiun`
  ADD CONSTRAINT `fk_stasiun_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra_lokasi` (`mitra_id`);

CREATE TABLE `akun` (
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

CREATE TRIGGER `trg_akun_identitas_bi`
BEFORE INSERT ON `akun`
FOR EACH ROW
SET NEW.`email` = IF((NEW.`personel_id` IS NULL) <> (NEW.`mitra_id` IS NULL), NEW.`email`, NULL);

CREATE TRIGGER `trg_akun_identitas_bu`
BEFORE UPDATE ON `akun`
FOR EACH ROW
SET NEW.`email` = IF((NEW.`personel_id` IS NULL) <> (NEW.`mitra_id` IS NULL), NEW.`email`, NULL);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
