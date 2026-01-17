-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sikap_db:3306
-- Generation Time: Jan 14, 2026 at 06:53 PM
-- Server version: 8.0.44
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sikap_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `disposisi`
--

CREATE TABLE `disposisi` (
  `id` int NOT NULL,
  `id_surat_masuk` int NOT NULL,
  `id_pengirim` int NOT NULL,
  `catatan_disposisi` text,
  `id_instruksi` int DEFAULT NULL,
  `file_lampiran_disposisi` varchar(255) DEFAULT NULL,
  `tanggal_disposisi` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `disposisi`
--

INSERT INTO `disposisi` (`id`, `id_surat_masuk`, `id_pengirim`, `catatan_disposisi`, `id_instruksi`, `file_lampiran_disposisi`, `tanggal_disposisi`) VALUES
(1, 1, 2, 'kerjakan', 2, '2_disp_1761807390_Referensi_DPPL.pdf', '2025-10-30 06:56:30'),
(2, 3, 2, 'laksanakan', NULL, '2_disp_1761807488_a_rizaldi.pdf', '2025-10-30 06:58:08'),
(3, 4, 2, 'Laksanakann', 2, '2_disp_1761813951_Testing___Implementasi_SI_2_18032024.pdf', '2025-10-30 08:45:51'),
(4, 5, 2, '', 2, '2_disp_1761895982_a_rizaldi.pdf', '2025-10-31 07:33:02');

-- --------------------------------------------------------

--
-- Table structure for table `disposisi_tujuan`
--

CREATE TABLE `disposisi_tujuan` (
  `id` int NOT NULL,
  `id_disposisi` int NOT NULL,
  `id_unit_tujuan` int NOT NULL,
  `status_baca` enum('Belum Dibaca','Dibaca') DEFAULT 'Belum Dibaca',
  `status_tindak_lanjut` enum('Menunggu','Selesai Dikerjakan') DEFAULT 'Menunggu',
  `catatan_tindak_lanjut` text,
  `tanggal_dibaca` datetime DEFAULT NULL,
  `tanggal_selesai` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `disposisi_tujuan`
--

INSERT INTO `disposisi_tujuan` (`id`, `id_disposisi`, `id_unit_tujuan`, `status_baca`, `status_tindak_lanjut`, `catatan_tindak_lanjut`, `tanggal_dibaca`, `tanggal_selesai`) VALUES
(1, 1, 2, 'Belum Dibaca', 'Menunggu', NULL, NULL, NULL),
(2, 2, 2, 'Belum Dibaca', 'Menunggu', NULL, NULL, NULL),
(3, 3, 3, 'Dibaca', 'Selesai Dikerjakan', 'Selesai di kerjakan', '2025-10-30 08:47:07', '2025-10-30 08:47:42'),
(4, 4, 3, 'Dibaca', 'Menunggu', NULL, '2025-10-31 07:52:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `instruksi_disposisi`
--

CREATE TABLE `instruksi_disposisi` (
  `id` int NOT NULL,
  `isi_instruksi` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `instruksi_disposisi`
--

INSERT INTO `instruksi_disposisi` (`id`, `isi_instruksi`) VALUES
(1, 'segera Laksanakan'),
(2, 'segera Kerjakan');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_surat`
--

CREATE TABLE `kategori_surat` (
  `id` int NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori_surat`
--

INSERT INTO `kategori_surat` (`id`, `nama_kategori`) VALUES
(1, 'Undangan'),
(4, 'Intruksi'),
(5, 'Peringatan');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktifitas`
--

CREATE TABLE `log_aktifitas` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `tanggal_log` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `log_aktifitas`
--

INSERT INTO `log_aktifitas` (`id`, `id_user`, `aksi`, `deskripsi`, `tanggal_log`) VALUES
(1, 2, 'TAMBAH_PENGGUNA', 'Admin menambahkan pengguna baru: staflogtest (ID: 7)', '2025-10-31 01:17:12'),
(2, 2, 'VERIFIKASI_PENGGUNA', 'Admin memverifikasi pengguna: staflogtest (ID: 7)', '2025-10-31 01:17:29'),
(3, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: staflogtest (ID: 7)', '2025-10-31 01:18:48'),
(4, 2, 'VERIFIKASI_PENGGUNA', 'Admin memverifikasi pengguna: test (ID: 8)', '2025-10-31 07:28:50'),
(5, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: test (ID: 8)', '2025-10-31 07:29:14'),
(6, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: test (ID: 8)', '2025-10-31 07:36:39'),
(7, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: test (ID: 8)', '2025-10-31 07:39:20'),
(8, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: test (ID: 8)', '2025-10-31 07:43:58'),
(9, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: test (ID: 8)', '2025-10-31 07:49:02'),
(10, 2, 'VERIFIKASI_PENGGUNA', 'Admin memverifikasi pengguna: test (ID: 8)', '2025-10-31 07:49:40'),
(11, 2, 'EDIT_PENGGUNA', 'Admin memperbarui data pengguna: tanu (ID: 5)', '2025-11-01 16:59:17');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int NOT NULL,
  `id_user_tujuan` int NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `link` varchar(255) NOT NULL,
  `status_baca` enum('Belum Dibaca','Dibaca') DEFAULT 'Belum Dibaca',
  `tanggal_buat` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `id_user_tujuan`, `pesan`, `link`, `status_baca`, `tanggal_buat`) VALUES
(1, 2, 'Pengguna baru \'test\' (Nama: test) telah mendaftar dan menunggu verifikasi.', 'manajemen_pengguna.php?tab=verifikasi', 'Dibaca', '2025-10-31 07:27:38'),
(2, 6, 'Disposisi baru: \'Undangan Wisuda\' dari Juliar.', 'detail_disposisi.php?id=4', 'Belum Dibaca', '2025-10-31 07:33:02'),
(3, 8, 'Disposisi baru: \'Undangan Wisuda\' dari Juliar.', 'detail_disposisi.php?id=4', 'Dibaca', '2025-10-31 07:33:02'),
(4, 2, 'Disposisi Anda untuk \'Undangan Wisuda\' telah dibaca oleh test.', 'detail_surat_masuk.php?id=5', 'Dibaca', '2025-10-31 07:52:01');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int NOT NULL,
  `nama_role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `nama_role`) VALUES
(1, 'Admin'),
(2, 'Pimpinan'),
(3, 'Staf Bidang'),
(5, 'Staf Khusus');

-- --------------------------------------------------------

--
-- Table structure for table `role_menu_akses`
--

CREATE TABLE `role_menu_akses` (
  `id` int NOT NULL,
  `id_role` int NOT NULL,
  `menu_key` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `role_menu_akses`
--

INSERT INTO `role_menu_akses` (`id`, `id_role`, `menu_key`) VALUES
(4, 1, 'arsip_surat'),
(1, 1, 'dashboard'),
(5, 1, 'disposisi'),
(9, 1, 'laporan'),
(10, 1, 'log_aktifitas'),
(8, 1, 'manajemen_master_data'),
(6, 1, 'manajemen_pengguna'),
(11, 1, 'profil'),
(7, 1, 'role_management'),
(3, 1, 'surat_keluar'),
(2, 1, 'surat_masuk'),
(45, 2, 'arsip_surat'),
(44, 2, 'dashboard'),
(46, 2, 'disposisi'),
(47, 2, 'laporan'),
(48, 2, 'profil'),
(52, 3, 'arsip_surat'),
(49, 3, 'dashboard'),
(53, 3, 'disposisi'),
(54, 3, 'laporan'),
(55, 3, 'profil'),
(51, 3, 'surat_keluar'),
(50, 3, 'surat_masuk'),
(56, 5, 'dashboard'),
(57, 5, 'profil');

-- --------------------------------------------------------

--
-- Table structure for table `shared_links`
--

CREATE TABLE `shared_links` (
  `id` int NOT NULL,
  `token` varchar(128) NOT NULL,
  `id_surat_masuk` int DEFAULT NULL,
  `id_surat_keluar` int DEFAULT NULL,
  `tanggal_dibuat` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_kadaluwarsa` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `shared_links`
--

INSERT INTO `shared_links` (`id`, `token`, `id_surat_masuk`, `id_surat_keluar`, `tanggal_dibuat`, `tanggal_kadaluwarsa`) VALUES
(1, 'e32b43f115225271dc008097b5eb32742c1c91d977527e171d55dc60a3439501', 5, NULL, '2025-10-31 08:39:59', '2025-11-01 15:39:59'),
(2, '283b7d8e1140799e673399233cad207571f3c18111a47f67118daffb24909cef', 4, NULL, '2025-10-31 08:50:39', '2025-11-01 15:50:39'),
(3, 'f45bd04b2633e14b8cbbe4f870200593a51c1b8fe22301710ce9e80ed1f4123d', 5, NULL, '2025-10-31 09:15:01', '2025-11-01 16:15:01'),
(4, 'c85d72532662445ff80c6bf5e031ad497af6310209477dcbfcb8c41d1538644b', 5, NULL, '2025-11-01 15:34:20', '2025-11-02 22:34:20'),
(5, '41e473c2c1c1c76ee3d7f79de7775efe4396803a7b7d0a25b9897dc110708f2d', 5, NULL, '2025-11-01 15:43:42', '2025-11-02 22:43:42'),
(6, '291945bac5fc731e1ada12d25228d81342f25d028f85161b4a065480f8377865', 5, NULL, '2025-11-01 15:59:11', '2025-11-02 22:59:11');

-- --------------------------------------------------------

--
-- Table structure for table `sifat_surat`
--

CREATE TABLE `sifat_surat` (
  `id` int NOT NULL,
  `nama_sifat` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `sifat_surat`
--

INSERT INTO `sifat_surat` (`id`, `nama_sifat`) VALUES
(1, 'Biasa'),
(4, 'Penting'),
(5, 'Sangat Penting');

-- --------------------------------------------------------

--
-- Table structure for table `surat_keluar`
--

CREATE TABLE `surat_keluar` (
  `id` int NOT NULL,
  `judul_surat` varchar(255) NOT NULL,
  `nomor_surat` varchar(100) NOT NULL,
  `tujuan_surat` varchar(150) NOT NULL,
  `tanggal_kirim` date NOT NULL,
  `id_kategori` int NOT NULL,
  `id_sifat` int NOT NULL,
  `catatan` text,
  `file_surat` varchar(255) NOT NULL,
  `id_pembuat` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `surat_keluar`
--

INSERT INTO `surat_keluar` (`id`, `judul_surat`, `nomor_surat`, `tujuan_surat`, `tanggal_kirim`, `id_kategori`, `id_sifat`, `catatan`, `file_surat`, `id_pembuat`, `created_at`) VALUES
(2, 'Rapat Wisuda', '011-22-12-2025', 'Karang Taruna Cibodas', '2025-10-31', 1, 4, 'Jadwal Wisuda Global Institu', '2_SK_1761897541_3446-7907-1-PB.pdf', 2, '2025-10-31 07:59:01');

-- --------------------------------------------------------

--
-- Table structure for table `surat_masuk`
--

CREATE TABLE `surat_masuk` (
  `id` int NOT NULL,
  `judul_surat` varchar(255) NOT NULL,
  `nomor_surat` varchar(100) NOT NULL,
  `asal_surat` varchar(150) NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tanggal_diterima` date NOT NULL,
  `id_kategori` int NOT NULL,
  `id_sifat` int NOT NULL,
  `file_surat` varchar(255) NOT NULL,
  `status` varchar(50) DEFAULT 'Diterima',
  `id_penerima` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `surat_masuk`
--

INSERT INTO `surat_masuk` (`id`, `judul_surat`, `nomor_surat`, `asal_surat`, `tanggal_surat`, `tanggal_diterima`, `id_kategori`, `id_sifat`, `file_surat`, `status`, `id_penerima`, `created_at`) VALUES
(1, 'Undangan Wisuda', '12-10-2025/Undangan', 'Global Institute', '2025-10-30', '2025-10-30', 1, 1, '2_1761799250_Panduan_Project_Akhir_SI.pdf', 'Didisposisikan', 2, '2025-10-30 04:40:50'),
(3, 'Undangan Wisuda ku', 'Undangan-25-2025', 'Uninversitas Indonesia', '2025-10-29', '2025-10-30', 1, 1, '2_1761807459_3446-7907-1-PB.pdf', 'Didisposisikan', 2, '2025-10-30 06:57:39'),
(4, 'Edaran Rapat', '07-10-Edaran', 'Karangtaruna', '2025-10-30', '2025-10-30', 1, 1, '2_1761813871_Testing___Implementasi_SI_3_25032024.pdf', 'Didisposisikan', 2, '2025-10-30 08:44:31'),
(5, 'Undangan Wisuda', '12-12-2025/Undangan', 'Global Institute', '2025-10-30', '2025-10-31', 1, 1, '2_1761895928_20__Galih_Wangsa_Putra__1234-1245_.pdf', 'Didisposisikan', 2, '2025-10-31 07:32:08'),
(6, 'Undangan Lokmin', '100/800/XI/2025', 'PKK', '2025-10-20', '2025-11-01', 1, 1, '2_1762017005_SURAT_PERMOHONAN.docx', 'Diterima', 2, '2025-11-01 17:10:05');

-- --------------------------------------------------------

--
-- Table structure for table `unit_kerja`
--

CREATE TABLE `unit_kerja` (
  `id` int NOT NULL,
  `nama_unit` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `unit_kerja`
--

INSERT INTO `unit_kerja` (`id`, `nama_unit`) VALUES
(1, 'Sekretaris Camat Cibodas'),
(2, 'Kepala Sub Umum dan Kepegawaian'),
(3, 'Pranata Komputer'),
(4, 'Seksi Tata Pemerintahan'),
(5, 'Seksi Kemasyarakatan'),
(6, 'Seksi Ekonomi Pembangunan'),
(7, 'Seksi Pelayanan Umum'),
(8, 'Seksi Ketentraman Ketertiban'),
(9, 'Sub Umum dan Kepegawaian'),
(10, 'Sub Perencanaan dan Keuangan'),
(11, 'Lurah Cibodas'),
(12, 'Lurah Cibodas Baru'),
(13, 'Lurah Cibodasari'),
(14, 'Lurah Uwung Jaya'),
(15, 'Lurah Jatiuwung'),
(16, 'Lurah Panunggangan Barat');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `id_role` int NOT NULL,
  `id_unit_kerja` int NOT NULL,
  `is_verified` tinyint(1) DEFAULT '0',
  `foto_profil` varchar(255) DEFAULT 'default.png',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `no_telp`, `username`, `email`, `password_hash`, `id_role`, `id_unit_kerja`, `is_verified`, `foto_profil`, `created_at`) VALUES
(2, 'Juliar', '081211366602', 'juliar', 'juliar.tanj@gmail.com', '$2y$12$pNZBNM.I5fFmO8RKqglTzOb0GsS/HdtnQ0PaUN2COUL9Ln7boTB2G', 1, 3, 1, '2_1761759979.png', '2025-10-29 16:53:42'),
(5, 'A Tanu Arsyad', '081211366603', 'tanu', 'tanu@gmail.com', '$2y$12$pcbHEXOsP8eY.jGdIl55Le9JpIaZZdf.n.lms.//t7TfRp4FTElwm', 1, 2, 1, 'default.png', '2025-10-29 18:47:37'),
(6, 'Aji', '081211366602', 'aji', 'aji@email.com', '$2y$12$hTh03EKxwwhWLmddcjv/HuVz2a4tckDWJx10Xwx8VdHG5fDE8rr2a', 3, 3, 1, 'default.png', '2025-10-30 08:22:10'),
(7, 'staflogtest', '081211366608', 'staflogtest', 'staflogtest@email.com', '$2y$12$dF23RdZTPT0j1sGFLWkGgOxDJXdVAalSrJX213Vpf7Q.w2AWj3vVW', 5, 2, 1, 'default.png', '2025-10-31 01:17:12'),
(8, 'test', '081211366600', 'test', 'test@email.com', '$2y$12$KkBO0B.sdOYZqd371CN65OZZL8.ymhfvPVX6Ol.gY9u3VpYGyAreW', 3, 3, 1, 'default.png', '2025-10-31 07:27:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `disposisi`
--
ALTER TABLE `disposisi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_surat_masuk` (`id_surat_masuk`),
  ADD KEY `id_pengirim` (`id_pengirim`),
  ADD KEY `id_instruksi` (`id_instruksi`);

--
-- Indexes for table `disposisi_tujuan`
--
ALTER TABLE `disposisi_tujuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_disposisi` (`id_disposisi`),
  ADD KEY `id_unit_tujuan` (`id_unit_tujuan`);

--
-- Indexes for table `instruksi_disposisi`
--
ALTER TABLE `instruksi_disposisi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kategori_surat`
--
ALTER TABLE `kategori_surat`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user_tujuan` (`id_user_tujuan`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_role` (`nama_role`);

--
-- Indexes for table `role_menu_akses`
--
ALTER TABLE `role_menu_akses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_menu` (`id_role`,`menu_key`);

--
-- Indexes for table `shared_links`
--
ALTER TABLE `shared_links`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `id_surat_masuk` (`id_surat_masuk`),
  ADD KEY `id_surat_keluar` (`id_surat_keluar`);

--
-- Indexes for table `sifat_surat`
--
ALTER TABLE `sifat_surat`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `surat_keluar`
--
ALTER TABLE `surat_keluar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kategori` (`id_kategori`),
  ADD KEY `id_sifat` (`id_sifat`),
  ADD KEY `id_pembuat` (`id_pembuat`);

--
-- Indexes for table `surat_masuk`
--
ALTER TABLE `surat_masuk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kategori` (`id_kategori`),
  ADD KEY `id_sifat` (`id_sifat`),
  ADD KEY `id_penerima` (`id_penerima`);

--
-- Indexes for table `unit_kerja`
--
ALTER TABLE `unit_kerja`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `id_role` (`id_role`),
  ADD KEY `id_unit_kerja` (`id_unit_kerja`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `disposisi`
--
ALTER TABLE `disposisi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `disposisi_tujuan`
--
ALTER TABLE `disposisi_tujuan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `instruksi_disposisi`
--
ALTER TABLE `instruksi_disposisi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kategori_surat`
--
ALTER TABLE `kategori_surat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `role_menu_akses`
--
ALTER TABLE `role_menu_akses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `shared_links`
--
ALTER TABLE `shared_links`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sifat_surat`
--
ALTER TABLE `sifat_surat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `surat_keluar`
--
ALTER TABLE `surat_keluar`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `surat_masuk`
--
ALTER TABLE `surat_masuk`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `unit_kerja`
--
ALTER TABLE `unit_kerja`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `disposisi`
--
ALTER TABLE `disposisi`
  ADD CONSTRAINT `disposisi_ibfk_1` FOREIGN KEY (`id_surat_masuk`) REFERENCES `surat_masuk` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `disposisi_ibfk_2` FOREIGN KEY (`id_pengirim`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `disposisi_ibfk_3` FOREIGN KEY (`id_instruksi`) REFERENCES `instruksi_disposisi` (`id`);

--
-- Constraints for table `disposisi_tujuan`
--
ALTER TABLE `disposisi_tujuan`
  ADD CONSTRAINT `disposisi_tujuan_ibfk_1` FOREIGN KEY (`id_disposisi`) REFERENCES `disposisi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `disposisi_tujuan_ibfk_2` FOREIGN KEY (`id_unit_tujuan`) REFERENCES `unit_kerja` (`id`);

--
-- Constraints for table `log_aktifitas`
--
ALTER TABLE `log_aktifitas`
  ADD CONSTRAINT `log_aktifitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_user_tujuan`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_menu_akses`
--
ALTER TABLE `role_menu_akses`
  ADD CONSTRAINT `role_menu_akses_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shared_links`
--
ALTER TABLE `shared_links`
  ADD CONSTRAINT `shared_links_ibfk_1` FOREIGN KEY (`id_surat_masuk`) REFERENCES `surat_masuk` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shared_links_ibfk_2` FOREIGN KEY (`id_surat_keluar`) REFERENCES `surat_keluar` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `surat_keluar`
--
ALTER TABLE `surat_keluar`
  ADD CONSTRAINT `surat_keluar_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_surat` (`id`),
  ADD CONSTRAINT `surat_keluar_ibfk_2` FOREIGN KEY (`id_sifat`) REFERENCES `sifat_surat` (`id`),
  ADD CONSTRAINT `surat_keluar_ibfk_3` FOREIGN KEY (`id_pembuat`) REFERENCES `users` (`id`);

--
-- Constraints for table `surat_masuk`
--
ALTER TABLE `surat_masuk`
  ADD CONSTRAINT `surat_masuk_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_surat` (`id`),
  ADD CONSTRAINT `surat_masuk_ibfk_2` FOREIGN KEY (`id_sifat`) REFERENCES `sifat_surat` (`id`),
  ADD CONSTRAINT `surat_masuk_ibfk_3` FOREIGN KEY (`id_penerima`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`id_unit_kerja`) REFERENCES `unit_kerja` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
