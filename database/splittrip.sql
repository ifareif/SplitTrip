-- Database: splittrip
-- Proyek Akhir Pemrograman Berbasis Web

CREATE DATABASE IF NOT EXISTS `splittrip` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `splittrip`;

-- --------------------------------------------------------
-- 1. Tabel: pengguna
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pelunasan`;
DROP TABLE IF EXISTS `pembagian_biaya`;
DROP TABLE IF EXISTS `pengeluaran`;
DROP TABLE IF EXISTS `itinerary`;
DROP TABLE IF EXISTS `peserta`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `trip`;
DROP TABLE IF EXISTS `pengguna`;

CREATE TABLE `pengguna` (
  `id_pengguna` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel: trip
-- --------------------------------------------------------
CREATE TABLE `trip` (
  `id_trip` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pengguna` INT NOT NULL,
  `nama_trip` VARCHAR(150) NOT NULL,
  `tujuan` VARCHAR(150) NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_trip_pengguna` FOREIGN KEY (`id_pengguna`) 
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel: peserta
-- --------------------------------------------------------
CREATE TABLE `peserta` (
  `id_peserta` INT AUTO_INCREMENT PRIMARY KEY,
  `id_trip` INT NOT NULL,
  `nama_peserta` VARCHAR(100) NOT NULL,
  `no_telepon` VARCHAR(20) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_peserta_trip` FOREIGN KEY (`id_trip`) 
    REFERENCES `trip` (`id_trip`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel: kategori
-- --------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(50) NOT NULL,
  `ikon` VARCHAR(50) DEFAULT 'bi-tag'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel: pengeluaran
-- --------------------------------------------------------
CREATE TABLE `pengeluaran` (
  `id_pengeluaran` INT AUTO_INCREMENT PRIMARY KEY,
  `id_trip` INT NOT NULL,
  `id_kategori` INT NOT NULL,
  `id_pembayar` INT NOT NULL,
  `deskripsi` VARCHAR(255) NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `tanggal` DATE NOT NULL,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pengeluaran_trip` FOREIGN KEY (`id_trip`) 
    REFERENCES `trip` (`id_trip`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pengeluaran_kategori` FOREIGN KEY (`id_kategori`) 
    REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pengeluaran_pembayar` FOREIGN KEY (`id_pembayar`) 
    REFERENCES `peserta` (`id_peserta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel: pembagian_biaya
-- --------------------------------------------------------
CREATE TABLE `pembagian_biaya` (
  `id_pembagian` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pengeluaran` INT NOT NULL,
  `id_peserta` INT NOT NULL,
  `jumlah_tanggungan` DECIMAL(15,2) NOT NULL,
  CONSTRAINT `fk_pembagian_pengeluaran` FOREIGN KEY (`id_pengeluaran`) 
    REFERENCES `pengeluaran` (`id_pengeluaran`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pembagian_peserta` FOREIGN KEY (`id_peserta`) 
    REFERENCES `peserta` (`id_peserta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabel: pelunasan
-- --------------------------------------------------------
CREATE TABLE `pelunasan` (
  `id_pelunasan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_trip` INT NOT NULL,
  `id_dari` INT NOT NULL,
  `id_ke` INT NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `tanggal` DATE NOT NULL,
  `catatan` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pelunasan_trip` FOREIGN KEY (`id_trip`) 
    REFERENCES `trip` (`id_trip`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pelunasan_dari` FOREIGN KEY (`id_dari`) 
    REFERENCES `peserta` (`id_peserta`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pelunasan_ke` FOREIGN KEY (`id_ke`) 
    REFERENCES `peserta` (`id_peserta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Tabel: itinerary
-- --------------------------------------------------------
CREATE TABLE `itinerary` (
  `id_itinerary` INT AUTO_INCREMENT PRIMARY KEY,
  `id_trip` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `waktu` TIME NOT NULL,
  `kegiatan` VARCHAR(255) NOT NULL,
  `lokasi` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_itinerary_trip` FOREIGN KEY (`id_trip`) 
    REFERENCES `trip` (`id_trip`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- DUMMY DATA UNTUK DEMO & TESTING
-- --------------------------------------------------------

-- Default Password untuk user demo: 'patungan123'
-- Hash di bawah dihasilkan dari password_hash('patungan123', PASSWORD_BCRYPT)
INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `password`) VALUES
(1, 'Arif', 'arif@gmail.com', '$2y$10$j5GMdVPwhEZNb6Jx8fenj.BTcL1HhdWMm9Afzp7GPOI5rMRv0HPYC'),
(2, 'Demo Pengguna', 'demo@example.com', '$2y$10$wTf31J8N22N3Zkm.qSbgO.h/iB1xJb6kZp7w6E7H9rK3eH5F2r1y2');

-- Data Kategori Master
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `ikon`) VALUES
(1, 'Penginapan / Hotel', 'bi-house-door'),
(2, 'Transportasi / Bensin', 'bi-car-front'),
(3, 'Makanan & Minuman', 'bi-cup-hot'),
(4, 'Tiket Wisata / Hiburan', 'bi-ticket-perforated'),
(5, 'Belanja / Oleh-oleh', 'bi-bag-check'),
(6, 'Lain-lain', 'bi-three-dots');

-- Data Trip Contoh
INSERT INTO `trip` (`id_trip`, `id_pengguna`, `nama_trip`, `tujuan`, `tanggal_mulai`, `tanggal_selesai`, `deskripsi`) VALUES
(1, 1, 'Liburan ke Bandung', 'Bandung, Jawa Barat', '2026-12-10', '2026-12-13', 'Trip akhir tahun bersama teman-teman keliling Lembang dan kulineran di Kota Bandung.');

-- Data Peserta Trip
INSERT INTO `peserta` (`id_peserta`, `id_trip`, `nama_peserta`, `no_telepon`) VALUES
(1, 1, 'Andi (Ketua Trip)', '081234567890'),
(2, 1, 'Budi Santoso', '081234567891'),
(3, 1, 'Citra Lestari', '081234567892');

-- Data Pengeluaran
-- Pengeluaran 1: Penginapan Villa Lembang Rp 600.000 dibayar Andi untuk 3 orang (Andi, Budi, Citra) -> masing-masing Rp 200.000
INSERT INTO `pengeluaran` (`id_pengeluaran`, `id_trip`, `id_kategori`, `id_pembayar`, `deskripsi`, `jumlah`, `tanggal`, `catatan`) VALUES
(1, 1, 1, 1, 'Sewa Villa 1 Malam Lembang', 600000.00, '2026-12-10', 'Termasuk 2 kamar dan fasilitas kolam renang');

INSERT INTO `pembagian_biaya` (`id_pengeluaran`, `id_peserta`, `jumlah_tanggungan`) VALUES
(1, 1, 200000.00),
(1, 2, 200000.00),
(1, 3, 200000.00);

-- Pengeluaran 2: Bensin & Tol dibayar Budi Rp 150.000 untuk 3 orang -> masing-masing Rp 50.000
INSERT INTO `pengeluaran` (`id_pengeluaran`, `id_trip`, `id_kategori`, `id_pembayar`, `deskripsi`, `jumlah`, `tanggal`, `catatan`) VALUES
(2, 1, 2, 2, 'Bensin & Saldo E-Toll', 150000.00, '2026-12-10', 'Pengisian bensin Pertamax dan top-up kartu e-toll');

INSERT INTO `pembagian_biaya` (`id_pengeluaran`, `id_peserta`, `jumlah_tanggungan`) VALUES
(2, 1, 50000.00),
(2, 2, 50000.00),
(2, 3, 50000.00);

-- Pengeluaran 3: Makan Siang Ikan Bakar dibayar Citra Rp 180.000 untuk 3 orang -> masing-masing Rp 60.000
INSERT INTO `pengeluaran` (`id_pengeluaran`, `id_trip`, `id_kategori`, `id_pembayar`, `deskripsi`, `jumlah`, `tanggal`, `catatan`) VALUES
(3, 1, 3, 3, 'Makan Siang Resto Sunda', 180000.00, '2026-12-11', 'Menu paket liwet komplit untuk 3 porsi');

INSERT INTO `pembagian_biaya` (`id_pengeluaran`, `id_peserta`, `jumlah_tanggungan`) VALUES
(3, 1, 60000.00),
(3, 2, 60000.00),
(3, 3, 60000.00);

-- Data Pelunasan Contoh: Budi mencicil bayar ke Andi Rp 100.000
INSERT INTO `pelunasan` (`id_pelunasan`, `id_trip`, `id_dari`, `id_ke`, `jumlah`, `tanggal`, `catatan`) VALUES
(1, 1, 2, 1, 100000.00, '2026-12-12', 'Transfer BCA untuk talangan villa');

-- Data Itinerary
INSERT INTO `itinerary` (`id_itinerary`, `id_trip`, `tanggal`, `waktu`, `kegiatan`, `lokasi`) VALUES
(1, 1, '2026-12-10', '08:00:00', 'Kumpul di titik temu & berangkat bersama', 'Rest Area KM 57'),
(2, 1, '2026-12-10', '14:00:00', 'Check-in Villa & istirahat', 'Villa Lembang'),
(3, 1, '2026-12-11', '09:00:00', 'Jalan-jalan & foto bersama di Tangkuban Perahu', 'Tangkuban Perahu'),
(4, 1, '2026-12-11', '12:30:00', 'Makan siang bersama', 'Resto Sunda Punclut');
