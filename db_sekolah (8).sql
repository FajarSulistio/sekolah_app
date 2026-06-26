-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 24 Jun 2026 pada 12.03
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
-- Database: `db_sekolah`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `absensi`
--

CREATE TABLE `absensi` (
  `id_absensi` int(11) NOT NULL,
  `siswa_id` varchar(10) NOT NULL,
  `jadwal_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('hadir','izin','sakit','alfa') NOT NULL DEFAULT 'hadir',
  `jam_masuk` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `absensi`
--

INSERT INTO `absensi` (`id_absensi`, `siswa_id`, `jadwal_id`, `tanggal`, `status`, `jam_masuk`) VALUES
(61, '24257002', 120, '2026-05-06', 'hadir', NULL),
(62, '25268027', 120, '2026-05-06', 'hadir', NULL),
(63, '24257003', 120, '2026-05-06', 'hadir', NULL),
(64, '24257004', 120, '2026-05-06', 'hadir', NULL),
(65, '24257005', 120, '2026-05-06', 'hadir', NULL),
(66, '24257007', 120, '2026-05-06', 'hadir', NULL),
(67, '24257008', 120, '2026-05-06', 'hadir', NULL),
(68, '24257009', 120, '2026-05-06', 'hadir', NULL),
(69, '24257010', 120, '2026-05-06', 'hadir', NULL),
(70, '24257011', 120, '2026-05-06', 'hadir', NULL),
(71, '24257012', 120, '2026-05-06', 'hadir', NULL),
(72, '24257013', 120, '2026-05-06', 'hadir', NULL),
(73, '25268023', 120, '2026-05-06', 'hadir', NULL),
(74, '24257014', 120, '2026-05-06', 'hadir', NULL),
(75, '24257016', 120, '2026-05-06', 'hadir', NULL),
(76, '24257017', 120, '2026-05-06', 'hadir', NULL),
(77, '24257020', 120, '2026-05-06', 'hadir', NULL),
(78, '24267018', 120, '2026-05-06', 'hadir', NULL),
(79, '25268022', 120, '2026-05-06', 'hadir', NULL),
(80, '24257002', 126, '2026-06-07', 'hadir', NULL),
(81, '25268027', 126, '2026-06-07', 'hadir', NULL),
(82, '24257003', 126, '2026-06-07', 'hadir', NULL),
(83, '24257004', 126, '2026-06-07', 'hadir', NULL),
(84, '24257005', 126, '2026-06-07', 'hadir', NULL),
(85, '24257007', 126, '2026-06-07', 'hadir', NULL),
(86, '24257008', 126, '2026-06-07', 'hadir', NULL),
(87, '24257009', 126, '2026-06-07', 'hadir', NULL),
(88, '24257010', 126, '2026-06-07', 'hadir', NULL),
(89, '24257011', 126, '2026-06-07', 'hadir', NULL),
(90, '24257012', 126, '2026-06-07', 'hadir', NULL),
(91, '24257013', 126, '2026-06-07', 'hadir', NULL),
(92, '25268023', 126, '2026-06-07', 'hadir', NULL),
(93, '24257014', 126, '2026-06-07', 'hadir', NULL),
(94, '24257016', 126, '2026-06-07', 'hadir', NULL),
(95, '24257017', 126, '2026-06-07', 'hadir', NULL),
(96, '24257020', 126, '2026-06-07', 'hadir', NULL),
(97, '24267018', 126, '2026-06-07', 'hadir', NULL),
(98, '25268022', 126, '2026-06-07', 'hadir', NULL),
(99, '24257002', 123, '2026-06-07', 'hadir', NULL),
(100, '25268027', 123, '2026-06-07', 'hadir', NULL),
(101, '24257003', 123, '2026-06-07', 'hadir', NULL),
(102, '24257004', 123, '2026-06-07', 'hadir', NULL),
(103, '24257005', 123, '2026-06-07', 'hadir', NULL),
(104, '24257007', 123, '2026-06-07', 'hadir', NULL),
(105, '24257008', 123, '2026-06-07', 'hadir', NULL),
(106, '24257009', 123, '2026-06-07', 'hadir', NULL),
(107, '24257010', 123, '2026-06-07', 'hadir', NULL),
(108, '24257011', 123, '2026-06-07', 'hadir', NULL),
(109, '24257012', 123, '2026-06-07', 'hadir', NULL),
(110, '24257013', 123, '2026-06-07', 'hadir', NULL),
(111, '25268023', 123, '2026-06-07', 'hadir', NULL),
(112, '24257014', 123, '2026-06-07', 'hadir', NULL),
(113, '24257016', 123, '2026-06-07', 'hadir', NULL),
(114, '24257017', 123, '2026-06-07', 'hadir', NULL),
(115, '24257020', 123, '2026-06-07', 'hadir', NULL),
(116, '24267018', 123, '2026-06-07', 'hadir', NULL),
(117, '25268022', 123, '2026-06-07', 'hadir', NULL),
(118, '24257002', 120, '2026-06-07', 'hadir', NULL),
(119, '25268027', 120, '2026-06-07', 'hadir', NULL),
(120, '24257003', 120, '2026-06-07', 'hadir', NULL),
(121, '24257004', 120, '2026-06-07', 'hadir', NULL),
(122, '24257005', 120, '2026-06-07', 'hadir', NULL),
(123, '24257007', 120, '2026-06-07', 'hadir', NULL),
(124, '24257008', 120, '2026-06-07', 'hadir', NULL),
(125, '24257009', 120, '2026-06-07', 'hadir', NULL),
(126, '24257010', 120, '2026-06-07', 'hadir', NULL),
(127, '24257011', 120, '2026-06-07', 'hadir', NULL),
(128, '24257012', 120, '2026-06-07', 'hadir', NULL),
(129, '24257013', 120, '2026-06-07', 'hadir', NULL),
(130, '25268023', 120, '2026-06-07', 'hadir', NULL),
(131, '24257014', 120, '2026-06-07', 'hadir', NULL),
(132, '24257016', 120, '2026-06-07', 'hadir', NULL),
(133, '24257017', 120, '2026-06-07', 'hadir', NULL),
(134, '24257020', 120, '2026-06-07', 'hadir', NULL),
(135, '24267018', 120, '2026-06-07', 'hadir', NULL),
(136, '25268022', 120, '2026-06-07', 'hadir', NULL),
(137, '23247001', 154, '2026-06-11', 'hadir', '09:59:41'),
(138, '25269023', 154, '2026-06-11', 'hadir', '09:59:41'),
(139, '22237003', 154, '2026-06-11', 'hadir', '09:59:41'),
(140, '23247002', 154, '2026-06-11', 'hadir', '09:59:41'),
(141, '23247018', 154, '2026-06-11', 'hadir', '09:59:41'),
(142, '23247022', 154, '2026-06-11', 'hadir', '09:59:41'),
(143, '23247003', 154, '2026-06-11', 'hadir', '09:59:41'),
(144, '24258019', 154, '2026-06-11', 'hadir', '09:59:41'),
(145, '23247005', 154, '2026-06-11', 'hadir', '09:59:41'),
(146, '23247006', 154, '2026-06-11', 'hadir', '09:59:41'),
(147, '23247007', 154, '2026-06-11', 'hadir', '09:59:41'),
(148, '23247008', 154, '2026-06-11', 'hadir', '09:59:41'),
(149, '25269024', 154, '2026-06-11', 'hadir', '09:59:41'),
(150, '00001', 154, '2026-06-11', 'hadir', '09:59:41'),
(151, '00002', 154, '2026-06-11', 'hadir', '09:59:41'),
(152, '23247010', 154, '2026-06-11', 'hadir', '09:59:41'),
(153, '23247011', 154, '2026-06-11', 'hadir', '09:59:41'),
(154, '23247012', 154, '2026-06-11', 'hadir', '09:59:41'),
(155, '23247014', 154, '2026-06-11', 'hadir', '09:59:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `absensi_kelas`
--

CREATE TABLE `absensi_kelas` (
  `id_absensi_kelas` int(11) NOT NULL,
  `kelas_id` int(11) NOT NULL,
  `siswa_id` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('hadir','izin','sakit','alfa') NOT NULL DEFAULT 'hadir',
  `dicatat_oleh` varchar(10) NOT NULL COMMENT 'siswa_id sekretaris yang mengisi',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `absensi_kelas`
--

INSERT INTO `absensi_kelas` (`id_absensi_kelas`, `kelas_id`, `siswa_id`, `tanggal`, `status`, `dicatat_oleh`, `created_at`, `updated_at`) VALUES
(1, 1, '25267025', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(2, 1, '25267001', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(3, 1, '25267002', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(4, 1, '25267026', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(5, 1, '25267003', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(6, 1, '25267028', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(7, 1, '25267004', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(8, 1, '25267005', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(9, 1, '25267006', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(10, 1, '25267007', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(11, 1, '25267008', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(12, 1, '25267009', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(13, 1, '25267010', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(14, 1, '25267011', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(15, 1, '25267012', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(16, 1, '25267013', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(17, 1, '25267014', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(18, 1, '25267015', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(19, 1, '25267016', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(20, 1, '25267017', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(21, 1, '25267018', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(22, 1, '25267019', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(23, 1, '25267020', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15'),
(24, 1, '25267021', '2026-06-22', 'hadir', '25267025', '2026-06-22 11:23:15', '2026-06-22 11:23:15');

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id_guru` varchar(10) NOT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `mapel` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id_guru`, `nama_guru`, `mapel`) VALUES
('G001', 'Hj. Wasiatul Mulkhi, S.Pd., Gr.', 'Pend. Agama Islam, Prakarya'),
('G002', 'Minkhoiri, S.MI, M.M.', 'Pend. Pancasila, Matematika'),
('G003', 'Muhammad Nur Supriatna, S.S., Gr.', 'Bahasa Inggris'),
('G004', 'Ramdanny', 'Informatika'),
('G005', 'Drs. Wareka', 'IPS'),
('G006', 'Nurmalasari Saifullah, S.Pd.', 'Pend. Agama Islam, Literasi'),
('G007', 'Enur Sutrisna, S.Pd.', 'BTQ'),
('G008', 'Ricky Hidayat, S.Pd.', 'IPA'),
('G009', 'Ahmad Dirga Tabbusalla', 'PJOK'),
('G010', 'Sri Wuryani Palipur Hati, S.Pd.', 'Bahasa Indonesia'),
('G011', 'Suhelmi, S.Pd.', 'IPS, TIK'),
('G012', 'Zulfa, S.Pd.', 'Bahasa Indonesia, Prakarya'),
('G013', 'Arif Rahman Setyadi, S.Pd.', 'Matematika');

-- --------------------------------------------------------

--
-- Struktur dari tabel `hari_libur`
--

CREATE TABLE `hari_libur` (
  `id_libur` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(200) NOT NULL,
  `jenis` enum('nasional','sekolah') NOT NULL DEFAULT 'nasional',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `hari_libur`
--

INSERT INTO `hari_libur` (`id_libur`, `tanggal`, `keterangan`, `jenis`, `created_at`) VALUES
(9, '2026-01-01', 'Tahun Baru Masehi 2026', 'nasional', '2026-06-10 19:00:12'),
(10, '2026-01-16', 'Isra Mikraj Nabi Muhammad SAW', 'nasional', '2026-06-10 19:00:12'),
(11, '2026-02-17', 'Tahun Baru Imlek 2577 Kongzili', 'nasional', '2026-06-10 19:00:12'),
(12, '2026-03-19', 'Hari Suci Nyepi Tahun Baru Saka 1948', 'nasional', '2026-06-10 19:00:12'),
(13, '2026-03-21', 'Hari Raya Idulfitri 1447 H', 'nasional', '2026-06-10 19:00:12'),
(14, '2026-03-22', 'Hari Raya Idulfitri 1447 H (Kedua)', 'nasional', '2026-06-10 19:00:12'),
(15, '2026-04-03', 'Wafat Yesus Kristus', 'nasional', '2026-06-10 19:00:12'),
(16, '2026-04-05', 'Hari Paskah', 'nasional', '2026-06-10 19:00:12'),
(17, '2026-05-01', 'Hari Buruh Internasional', 'nasional', '2026-06-10 19:00:12'),
(18, '2026-05-14', 'Kenaikan Yesus Kristus', 'nasional', '2026-06-10 19:00:12'),
(19, '2026-05-27', 'Hari Raya Iduladha 1447 H', 'nasional', '2026-06-10 19:00:12'),
(20, '2026-05-31', 'Hari Raya Waisak 2570', 'nasional', '2026-06-10 19:00:12'),
(21, '2026-06-01', 'Hari Lahir Pancasila', 'nasional', '2026-06-10 19:00:12'),
(22, '2026-06-16', 'Tahun Baru Islam 1448 H', 'nasional', '2026-06-10 19:00:12'),
(23, '2026-08-17', 'Hari Kemerdekaan Republik Indonesia', 'nasional', '2026-06-10 19:00:12'),
(24, '2026-08-25', 'Maulid Nabi Muhammad SAW', 'nasional', '2026-06-10 19:00:12'),
(25, '2026-12-25', 'Hari Raya Natal', 'nasional', '2026-06-10 19:00:12'),
(26, '2026-02-16', 'Cuti Bersama Tahun Baru Imlek', 'sekolah', '2026-06-10 19:00:12'),
(27, '2026-03-18', 'Cuti Bersama Hari Suci Nyepi', 'sekolah', '2026-06-10 19:00:12'),
(28, '2026-03-20', 'Cuti Bersama Idulfitri 1447 H', 'sekolah', '2026-06-10 19:00:12'),
(29, '2026-03-23', 'Cuti Bersama Idulfitri 1447 H', 'sekolah', '2026-06-10 19:00:12'),
(30, '2026-03-24', 'Cuti Bersama Idulfitri 1447 H', 'sekolah', '2026-06-10 19:00:12'),
(31, '2026-05-15', 'Cuti Bersama Kenaikan Yesus Kristus', 'sekolah', '2026-06-10 19:00:12'),
(32, '2026-05-28', 'Cuti Bersama Hari Raya Iduladha', 'sekolah', '2026-06-10 19:00:12'),
(33, '2026-12-24', 'Cuti Bersama Hari Raya Natal', 'sekolah', '2026-06-10 19:00:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal`
--

CREATE TABLE `jadwal` (
  `id_jadwal` int(11) NOT NULL,
  `guru_id` varchar(10) NOT NULL,
  `kelas_id` int(11) NOT NULL,
  `hari` varchar(20) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `mata_pelajaran` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jadwal`
--

INSERT INTO `jadwal` (`id_jadwal`, `guru_id`, `kelas_id`, `hari`, `jam_mulai`, `jam_selesai`, `mata_pelajaran`) VALUES
(119, 'G013', 1, 'Senin', '08:10:00', '09:30:00', 'Matematika'),
(120, 'G002', 2, 'Senin', '08:10:00', '09:30:00', 'Pend. Pancasila'),
(121, 'G010', 3, 'Senin', '08:10:00', '09:30:00', 'Bahasa Indonesia'),
(122, 'G007', 1, 'Senin', '09:50:00', '11:10:00', 'BTQ'),
(123, 'G010', 2, 'Senin', '09:50:00', '11:10:00', 'Bahasa Indonesia'),
(124, 'G013', 3, 'Senin', '09:50:00', '11:10:00', 'Matematika'),
(125, 'G002', 1, 'Senin', '11:10:00', '12:30:00', 'Pend. Pancasila'),
(126, 'G001', 2, 'Senin', '11:10:00', '12:30:00', 'Pend. Agama Islam'),
(127, 'G007', 3, 'Senin', '11:10:00', '12:30:00', 'BTQ'),
(128, 'G009', 1, 'Selasa', '07:30:00', '08:50:00', 'PJOK'),
(129, 'G003', 2, 'Selasa', '07:30:00', '08:50:00', 'Bahasa Inggris'),
(130, 'G002', 3, 'Selasa', '07:30:00', '08:50:00', 'Pend. Pancasila'),
(131, 'G001', 1, 'Selasa', '08:50:00', '10:10:00', 'Prakarya'),
(132, 'G009', 2, 'Selasa', '08:50:00', '10:10:00', 'PJOK'),
(133, 'G003', 3, 'Selasa', '08:50:00', '10:10:00', 'Bahasa Inggris'),
(134, 'G003', 1, 'Selasa', '10:30:00', '11:50:00', 'Bahasa Inggris'),
(135, 'G002', 2, 'Selasa', '10:30:00', '11:50:00', 'Matematika'),
(136, 'G009', 3, 'Selasa', '10:30:00', '11:50:00', 'PJOK'),
(137, 'G008', 1, 'Rabu', '07:30:00', '08:50:00', 'IPA'),
(138, 'G010', 2, 'Rabu', '07:30:00', '08:50:00', 'Bahasa Indonesia'),
(139, 'G005', 3, 'Rabu', '07:30:00', '08:50:00', 'IPS'),
(140, 'G005', 1, 'Rabu', '08:50:00', '10:10:00', 'IPS'),
(141, 'G002', 2, 'Rabu', '08:50:00', '10:10:00', 'Matematika'),
(142, 'G003', 3, 'Rabu', '08:50:00', '10:10:00', 'Bahasa Inggris'),
(143, 'G003', 1, 'Rabu', '10:30:00', '11:50:00', 'Bahasa Inggris'),
(144, 'G007', 2, 'Rabu', '10:30:00', '11:50:00', 'BTQ'),
(145, 'G010', 3, 'Rabu', '10:30:00', '11:50:00', 'Bahasa Indonesia'),
(146, 'G012', 1, 'Kamis', '07:30:00', '08:50:00', 'Bahasa Indonesia'),
(147, 'G008', 2, 'Kamis', '07:30:00', '08:50:00', 'IPA'),
(148, 'G006', 3, 'Kamis', '07:30:00', '08:50:00', 'Literasi'),
(149, 'G006', 1, 'Kamis', '08:50:00', '10:10:00', 'Literasi'),
(150, 'G012', 2, 'Kamis', '08:50:00', '10:10:00', 'Prakarya'),
(151, 'G008', 3, 'Kamis', '08:50:00', '10:10:00', 'IPA'),
(152, 'G008', 1, 'Kamis', '10:30:00', '11:50:00', 'IPA'),
(153, 'G006', 2, 'Kamis', '10:30:00', '11:50:00', 'Literasi'),
(154, 'G001', 3, 'Kamis', '10:30:00', '11:50:00', 'Pend. Agama Islam'),
(155, 'G005', 1, 'Jumat', '07:30:00', '08:40:00', 'IPS'),
(156, 'G003', 2, 'Jumat', '07:30:00', '08:40:00', 'Bahasa Inggris'),
(157, 'G008', 3, 'Jumat', '07:30:00', '08:40:00', 'IPA'),
(158, 'G006', 1, 'Jumat', '08:40:00', '09:50:00', 'Pend. Agama Islam'),
(159, 'G008', 2, 'Jumat', '08:40:00', '09:50:00', 'IPA'),
(160, 'G005', 3, 'Jumat', '08:40:00', '09:50:00', 'IPS'),
(161, 'G013', 1, 'Sabtu', '07:30:00', '08:50:00', 'Matematika'),
(162, 'G004', 2, 'Sabtu', '07:30:00', '08:50:00', 'Informatika'),
(163, 'G011', 3, 'Sabtu', '07:30:00', '08:50:00', 'TIK'),
(164, 'G004', 1, 'Sabtu', '08:50:00', '10:10:00', 'Informatika'),
(165, 'G011', 2, 'Sabtu', '08:50:00', '10:10:00', 'IPS'),
(166, 'G012', 3, 'Sabtu', '08:50:00', '10:10:00', 'Prakarya'),
(167, 'G012', 1, 'Sabtu', '10:30:00', '11:50:00', 'Bahasa Indonesia'),
(168, 'G011', 2, 'Sabtu', '10:30:00', '11:50:00', 'IPS'),
(169, 'G013', 3, 'Sabtu', '10:30:00', '11:50:00', 'Matematika');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id_kelas` int(11) NOT NULL,
  `nama_kelas` varchar(20) NOT NULL,
  `sekretaris_id` varchar(10) DEFAULT NULL COMMENT 'siswa_id yang menjadi sekretaris kelas'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id_kelas`, `nama_kelas`, `sekretaris_id`) VALUES
(1, '7', '25267025'),
(2, '8', '24257007'),
(3, '9', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `orangtua`
--

CREATE TABLE `orangtua` (
  `id_orangtua` int(11) NOT NULL,
  `nama_orangtua` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `siswa_id` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `username_ortu` varchar(50) DEFAULT NULL,
  `password_ortu` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `orangtua`
--

INSERT INTO `orangtua` (`id_orangtua`, `nama_orangtua`, `no_hp`, `siswa_id`, `created_at`, `username_ortu`, `password_ortu`) VALUES
(1, 'rusli', '0812xxxxxx', '25267008', '2026-06-10 18:37:40', 'ortu_24257002', NULL),
(2, 'aan', '0812xxxxxx', '25267025', '2026-06-18 05:15:40', 'ortu_25267025', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` varchar(10) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `nama_siswa`, `kelas_id`) VALUES
('00001', 'Muhamad Rian Alidiano', 3),
('00002', 'Muhammad Fadhilah Wiratama', 3),
('22237003', 'Alya Tri Nesani', 3),
('23247001', 'Airin Natalia', 3),
('23247002', 'Ariza Kiara Putri', 3),
('23247003', 'Bayu Surya Sahputra', 3),
('23247005', 'Intan Agus Yulianty', 3),
('23247006', 'Iswara Bayu Pramana', 3),
('23247007', 'Kevin Okta Sebastian', 3),
('23247008', 'Lela Viani', 3),
('23247010', 'Putri Indah Sari', 3),
('23247011', 'Reren Alnisa', 3),
('23247012', 'Resqi Nugraha', 3),
('23247014', 'Tiara Dina Kamila', 3),
('23247018', 'Aurelliani Rudianto', 3),
('23247022', 'Azzahra Juliyanti', 3),
('24257002', 'Ahmad Nurrohman', 2),
('24257003', 'Asyifa Aulia', 2),
('24257004', 'Deviona Fariza', 2),
('24257005', 'Endah Sri Widari', 2),
('24257007', 'Hana Aprian', 2),
('24257008', 'Irmansyah', 2),
('24257009', 'Jopan Ramadhan', 2),
('24257010', 'Muhamad Riski Januar', 2),
('24257011', 'Muhamad Saputra', 2),
('24257012', 'Muhamad Taki', 2),
('24257013', 'Muhammad Pardhan Ahya Maulana', 2),
('24257014', 'Naila Afika Setiani', 2),
('24257016', 'Pira Saskiya Jelita', 2),
('24257017', 'Rizky Fadillah', 2),
('24257020', 'Roby Kurniawan', 2),
('24258019', 'Fajril Haqi Anazili', 3),
('24267018', 'Tegar Septian Saputra', 2),
('25267001', 'Ahmad Faris Hamijan', 1),
('25267002', 'Alan Diansyah', 1),
('25267003', 'Anis Dianti', 1),
('25267004', 'Fatmawati', 1),
('25267005', 'Guntoro', 1),
('25267006', 'Ira Ayu Arika', 1),
('25267007', 'Laura Monica', 1),
('25267008', 'Meila Nuraini', 1),
('25267009', 'Melly Yanah Putri', 1),
('25267010', 'Miftahul Khoiriah', 1),
('25267011', 'Muhammad Ijam Al Akbar', 1),
('25267012', 'Naira Junita Putri', 1),
('25267013', 'Nurul Anggraeni', 1),
('25267014', 'Rahma Fitria', 1),
('25267015', 'Raisa Meicantika', 1),
('25267016', 'Rangga Ramdani', 1),
('25267017', 'Riski Aditya Pratama', 1),
('25267018', 'Shifa Amira Lubis', 1),
('25267019', 'Shintya Febriyani', 1),
('25267020', 'Siti Nayla Salsabila', 1),
('25267021', 'Widya Afrilliani', 1),
('25267025', 'Afhia Rachma', 1),
('25267026', 'Alfina Nurulayni', 1),
('25267028', 'Azka Javalen Ramadhan', 1),
('25268022', 'Widya Rokhiyatulchasanah', 2),
('25268023', 'Muhammad Rizki Aditya', 2),
('25268027', 'Assyifa Adelia Putri', 2),
('25269023', 'Alpiani Agustina', 3),
('25269024', 'Mario Teguh', 3);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password` varchar(50) NOT NULL,
  `role` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'staff01', '123', 'staff'),
(154, 'Afhia Rachma', '25267025', 'siswa'),
(155, 'Ahmad Faris Hamijan', '25267001', 'siswa'),
(156, 'Alan Diansyah', '25267002', 'siswa'),
(157, 'Alfina Nurulayni', '25267026', 'siswa'),
(158, 'Anis Dianti', '25267003', 'siswa'),
(159, 'Azka Javalen Ramadha', '25267028', 'siswa'),
(160, 'Fatmawati', '25267004', 'siswa'),
(161, 'Guntoro', '25267005', 'siswa'),
(162, 'Ira Ayu Arika', '25267006', 'siswa'),
(163, 'Laura Monica', '25267007', 'siswa'),
(164, 'Meila Nuraini', '25267008', 'siswa'),
(165, 'Melly Yanah Putri', '25267009', 'siswa'),
(166, 'Miftahul Khoiriah', '25267010', 'siswa'),
(167, 'Muhammad Ijam Al Akb', '25267011', 'siswa'),
(168, 'Naira Junita Putri', '25267012', 'siswa'),
(169, 'Nurul Anggraeni', '25267013', 'siswa'),
(170, 'Rahma Fitria', '25267014', 'siswa'),
(171, 'Raisa Meicantika', '25267015', 'siswa'),
(172, 'Rangga Ramdani', '25267016', 'siswa'),
(173, 'Riski Aditya Pratama', '25267017', 'siswa'),
(174, 'Shifa Amira Lubis', '25267018', 'siswa'),
(175, 'Shintya Febriyani', '25267019', 'siswa'),
(176, 'Siti Nayla Salsabila', '25267020', 'siswa'),
(177, 'Widya Afrilliani', '25267021', 'siswa'),
(178, 'Ahmad Nurrohman', '24257002', 'siswa'),
(179, 'Assyifa Adelia Putri', '25268027', 'siswa'),
(180, 'Asyifa Aulia', '24257003', 'siswa'),
(181, 'Deviona Fariza', '24257004', 'siswa'),
(182, 'Endah Sri Widari', '24257005', 'siswa'),
(183, 'Hana Aprian', '24257007', 'siswa'),
(184, 'Irmansyah', '24257008', 'siswa'),
(185, 'Jopan Ramadhan', '24257009', 'siswa'),
(186, 'Muhamad Riski Januar', '24257010', 'siswa'),
(187, 'Muhamad Saputra', '24257011', 'siswa'),
(188, 'Muhamad Taki', '24257012', 'siswa'),
(189, 'Muhammad Pardhan Ahy', '24257013', 'siswa'),
(190, 'Muhammad Rizki Adity', '25268023', 'siswa'),
(191, 'Naila Afika Setiani', '24257014', 'siswa'),
(192, 'Pira Saskiya Jelita', '24257016', 'siswa'),
(193, 'Rizky Fadillah', '24257017', 'siswa'),
(194, 'Roby Kurniawan', '24257020', 'siswa'),
(195, 'Tegar Septian Saputr', '24267018', 'siswa'),
(196, 'Widya Rokhiyatulchas', '25268022', 'siswa'),
(197, 'Airin Natalia', '23247001', 'siswa'),
(198, 'Alpiani Agustina', '25269023', 'siswa'),
(199, 'Alya Tri Nesani', '22237003', 'siswa'),
(200, 'Ariza Kiara Putri', '23247002', 'siswa'),
(201, 'Aurelliani Rudianto', '23247018', 'siswa'),
(202, 'Azzahra Juliyanti', '23247022', 'siswa'),
(203, 'Bayu Surya Sahputra', '23247003', 'siswa'),
(204, 'Fajril Haqi Anazili', '24258019', 'siswa'),
(205, 'Intan Agus Yulianty', '23247005', 'siswa'),
(206, 'Iswara Bayu Pramana', '23247006', 'siswa'),
(207, 'Kevin Okta Sebastian', '23247007', 'siswa'),
(208, 'Lela Viani', '23247008', 'siswa'),
(209, 'Mario Teguh', '25269024', 'siswa'),
(210, 'Muhamad Rian Alidian', '00001', 'siswa'),
(211, 'Muhammad Fadhilah Wi', '00002', 'siswa'),
(212, 'Putri Indah Sari', '23247010', 'siswa'),
(213, 'Reren Alnisa', '23247011', 'siswa'),
(214, 'Resqi Nugraha', '23247012', 'siswa'),
(215, 'Tiara Dina Kamila', '23247014', 'siswa'),
(242, 'G001', '123', 'guru'),
(243, 'G002', '123', 'guru'),
(244, 'G003', '123', 'guru'),
(245, 'G004', '123', 'guru'),
(246, 'G005', '123', 'guru'),
(247, 'G006', '123', 'guru'),
(248, 'G007', '123', 'guru'),
(249, 'G008', '123', 'guru'),
(250, 'G009', '123', 'guru'),
(251, 'G010', '123', 'guru'),
(252, 'G011', '123', 'guru'),
(253, 'G012', '123', 'guru'),
(254, 'G013', '123', 'guru'),
(256, 'ortu_24257002', '1234', 'orangtua'),
(257, 'ortu_25267025', '123', 'orangtua');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id_absensi`),
  ADD UNIQUE KEY `uk_absensi` (`siswa_id`,`jadwal_id`,`tanggal`),
  ADD KEY `idx_jadwal_tanggal` (`jadwal_id`,`tanggal`);

--
-- Indeks untuk tabel `absensi_kelas`
--
ALTER TABLE `absensi_kelas`
  ADD PRIMARY KEY (`id_absensi_kelas`),
  ADD UNIQUE KEY `uk_absensi_kelas` (`kelas_id`,`siswa_id`,`tanggal`),
  ADD KEY `idx_kelas_tanggal` (`kelas_id`,`tanggal`),
  ADD KEY `absensi_kelas_ibfk_siswa` (`siswa_id`),
  ADD KEY `absensi_kelas_ibfk_dicatat` (`dicatat_oleh`);

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id_guru`);

--
-- Indeks untuk tabel `hari_libur`
--
ALTER TABLE `hari_libur`
  ADD PRIMARY KEY (`id_libur`),
  ADD UNIQUE KEY `tanggal` (`tanggal`);

--
-- Indeks untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `guru_id` (`guru_id`),
  ADD KEY `kelas_id` (`kelas_id`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id_kelas`),
  ADD KEY `kelas_ibfk_sekretaris` (`sekretaris_id`);

--
-- Indeks untuk tabel `orangtua`
--
ALTER TABLE `orangtua`
  ADD PRIMARY KEY (`id_orangtua`),
  ADD KEY `siswa_id` (`siswa_id`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`),
  ADD KEY `kelas_id` (`kelas_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id_absensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT untuk tabel `absensi_kelas`
--
ALTER TABLE `absensi_kelas`
  MODIFY `id_absensi_kelas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT untuk tabel `hari_libur`
--
ALTER TABLE `hari_libur`
  MODIFY `id_libur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=170;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id_kelas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `orangtua`
--
ALTER TABLE `orangtua`
  MODIFY `id_orangtua` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=258;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id_siswa`),
  ADD CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id_jadwal`);

--
-- Ketidakleluasaan untuk tabel `absensi_kelas`
--
ALTER TABLE `absensi_kelas`
  ADD CONSTRAINT `absensi_kelas_ibfk_dicatat` FOREIGN KEY (`dicatat_oleh`) REFERENCES `siswa` (`id_siswa`),
  ADD CONSTRAINT `absensi_kelas_ibfk_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id_kelas`),
  ADD CONSTRAINT `absensi_kelas_ibfk_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id_siswa`);

--
-- Ketidakleluasaan untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD CONSTRAINT `jadwal_ibfk_1` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id_guru`),
  ADD CONSTRAINT `jadwal_ibfk_2` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id_kelas`);

--
-- Ketidakleluasaan untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `kelas_ibfk_sekretaris` FOREIGN KEY (`sekretaris_id`) REFERENCES `siswa` (`id_siswa`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `orangtua`
--
ALTER TABLE `orangtua`
  ADD CONSTRAINT `orangtua_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id_kelas`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
