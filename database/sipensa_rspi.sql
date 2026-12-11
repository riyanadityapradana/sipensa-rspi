-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Des 2026 pada 01.52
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
-- Database: `sipensa_rspi`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `lampiran_pengajuan_inventaris`
--

CREATE TABLE `lampiran_pengajuan_inventaris` (
  `id_lampiran` bigint(20) UNSIGNED NOT NULL,
  `no_pengajuan` varchar(20) NOT NULL,
  `nik_uploader` varchar(20) NOT NULL,
  `jenis_lampiran` enum('SURVEI_TEKNIS','BUKTI_SERAH_TERIMA') NOT NULL,
  `nama_file_asli` varchar(150) NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `mime_type` varchar(50) NOT NULL,
  `ukuran_file` int(11) NOT NULL,
  `keterangan_gambar` varchar(200) DEFAULT NULL,
  `uploaded_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `lampiran_pengajuan_inventaris`
--

INSERT INTO `lampiran_pengajuan_inventaris` (`id_lampiran`, `no_pengajuan`, `nik_uploader`, `jenis_lampiran`, `nama_file_asli`, `path_file`, `mime_type`, `ukuran_file`, `keterangan_gambar`, `uploaded_at`) VALUES
(13, 'PI20261207001', '123.050314', 'SURVEI_TEKNIS', 'PORTAL TIKET-2026-10-23-055336.png', 'uploads/bacafd2383a32ec379226c1eb79de5dc69b2dc0b.jpg', 'image/jpeg', 624566, 'diperlukan ganti unit', '2026-12-07 13:51:44'),
(14, 'PI20261207001', '123.050314', 'BUKTI_SERAH_TERIMA', 'ponek.jpg', 'uploads/874716f69b61a0797939f1fd0c62e97d6cb16f93.jpg', 'image/jpeg', 78784, 'sudah diperbaiki dan di test', '2026-12-07 15:48:55'),
(15, 'PI20261209001', '662.140725', 'BUKTI_SERAH_TERIMA', 'WhatsApp Image 2026-10-22 at 11.48.30.jpeg', 'uploads/36c051ff20f655df905ddabd1c59271bced4f11c.jpg', 'image/jpeg', 121620, 'tes', '2026-12-09 15:18:04');

-- --------------------------------------------------------

--
-- Struktur dari tabel `login_attempts`
--

CREATE TABLE `login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `failures` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `login_attempts`
--

INSERT INTO `login_attempts` (`attempt_key`, `failures`, `locked_until`, `updated_at`) VALUES
('477d9f64244a7f8802a7420c5f1a61284f55ad262f7211bf8d99f71ec448df14', 4, NULL, '2026-12-01 11:23:57'),
('ee77ac58647829eb2ef168f8691e1c0055d738fdcf47d23a3695c20025bd26ed', 1, NULL, '2026-12-05 10:42:53'),
('ef7d85fbd2d02003afd46f18a938b8b894b816fe278be5dd34f48bed702334ec', 1, NULL, '2026-12-07 15:43:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_status_pengajuan`
--

CREATE TABLE `log_status_pengajuan` (
  `id_log` bigint(20) UNSIGNED NOT NULL,
  `no_pengajuan` varchar(20) DEFAULT NULL,
  `nik_aktor` varchar(20) DEFAULT NULL,
  `id_user_aktor` int(10) UNSIGNED NOT NULL,
  `aksi_permission` varchar(50) NOT NULL,
  `status_proses` varchar(30) DEFAULT NULL,
  `status_validasi` varchar(30) DEFAULT NULL,
  `status_tindak_lanjut` varchar(50) DEFAULT NULL,
  `catatan_log` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_status_pengajuan`
--

INSERT INTO `log_status_pengajuan` (`id_log`, `no_pengajuan`, `nik_aktor`, `id_user_aktor`, `aksi_permission`, `status_proses`, `status_validasi`, `status_tindak_lanjut`, `catatan_log`, `created_at`) VALUES
(44, 'PI20261207001', '123.050314', 6, 'LAMPIRAN_SURVEI_UPLOAD', 'Menunggu Verifikasi PJ', NULL, 'Belum Ditindaklanjuti', 'Unggah lampiran PORTAL TIKET-2026-10-23-055336.png', '2026-12-07 13:51:44'),
(45, 'PI20261207001', '123.050314', 6, 'VERIFIKASI_PJ_ACTION', 'Disetujui PJ', NULL, 'Belum Ditindaklanjuti', 'dilanjutkan pengajuan anggaran ke keuangan', '2026-12-07 13:52:05'),
(46, 'PI20261207001', '144.121214', 4, 'VALIDASI_KEUANGAN_ACTION', 'Disetujui PJ', 'Disetujui Sebagian', 'Belum Ditindaklanjuti', 'dicarikan yang murah', '2026-12-07 13:53:09'),
(47, 'PI20261207001', '123.050314', 6, 'TINDAK_LANJUT_UPDATE', 'Disetujui PJ', 'Disetujui Sebagian', 'Sedang Diproses', 'Status pelaksanaan: Sedang Diproses. | Metode: Pembelian / Pengadaan | Estimasi: 2026-12-12', '2026-12-07 13:54:19'),
(48, 'PI20261207001', '123.050314', 6, 'TINDAK_LANJUT_UPDATE', 'Disetujui PJ', 'Disetujui Sebagian', 'Sedang Diproses', 'Status pelaksanaan: Sedang Diproses. | Metode: Pengerjaan / Jasa | Estimasi: 2026-12-12', '2026-12-07 15:48:33'),
(49, 'PI20261207001', '123.050314', 6, 'LAMPIRAN_BAST_UPLOAD', 'Disetujui PJ', 'Disetujui Sebagian', 'Sedang Diproses', 'Unggah lampiran ponek.jpg', '2026-12-07 15:48:55'),
(50, 'PI20261207001', '123.050314', 6, 'TINDAK_LANJUT_CLOSE', 'Disetujui PJ', 'Disetujui Sebagian', 'Selesai', 'yang ada bisa diperbaiki | Metode: Pengerjaan / Jasa | Estimasi: 2026-12-12', '2026-12-07 15:49:22'),
(51, 'PI20261209001', '662.140725', 1, 'VERIFIKASI_PJ_ACTION', 'Disetujui PJ', NULL, 'Belum Ditindaklanjuti', 'ac memang sering mati karena faktor usia', '2026-12-09 15:10:39'),
(52, 'PI20261209001', '662.140725', 1, 'VALIDASI_KEUANGAN_ACTION', 'Disetujui PJ', 'Disetujui Keuangan', 'Belum Ditindaklanjuti', 'merek panasonic 1 pk jadwal pemasangan tanggal 10 des', '2026-12-09 15:11:57'),
(53, 'PI20261209001', '662.140725', 1, 'TINDAK_LANJUT_UPDATE', 'Disetujui PJ', 'Disetujui Keuangan', 'Sedang Diproses', 'masih proses beli di toko jaya | Metode: Pembelian / Pengadaan | Estimasi: 2026-12-13', '2026-12-09 15:13:53'),
(54, 'PI20261209001', '662.140725', 1, 'LAMPIRAN_BAST_UPLOAD', 'Disetujui PJ', 'Disetujui Keuangan', 'Sedang Diproses', 'Unggah lampiran WhatsApp Image 2026-10-22 at 11.48.30.jpeg', '2026-12-09 15:18:04'),
(55, 'PI20261209001', '662.140725', 1, 'TINDAK_LANJUT_CLOSE', 'Disetujui PJ', 'Disetujui Keuangan', 'Selesai', 'sudah di pasang | Metode: Pembelian / Pengadaan | Estimasi: 2026-12-13', '2026-12-09 15:18:24'),
(56, 'PI20261210001', '662.140725', 1, 'VERIFIKASI_PJ_ACTION', 'Disetujui PJ', NULL, 'Belum Ditindaklanjuti', 'Verifikasi PJ: Disetujui PJ.', '2026-12-10 10:45:14'),
(57, 'PI20261210001', '662.140725', 1, 'VALIDASI_KEUANGAN_ACTION', 'Disetujui PJ', 'Disetujui Keuangan', 'Belum Ditindaklanjuti', 'lanjutkan dibeli', '2026-12-10 10:45:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `master_permissions`
--

CREATE TABLE `master_permissions` (
  `kode_permission` varchar(50) NOT NULL,
  `nama_permission` varchar(100) NOT NULL,
  `modul` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `master_permissions`
--

INSERT INTO `master_permissions` (`kode_permission`, `nama_permission`, `modul`, `deskripsi`, `urutan`) VALUES
('LAMPIRAN_BAST_UPLOAD', 'Unggah/hapus bukti serah terima', 'Lampiran', NULL, 8),
('LAMPIRAN_BAST_VIEW', 'Lihat bukti serah terima', 'Lampiran', NULL, 7),
('LAMPIRAN_SURVEI_UPLOAD', 'Unggah/hapus foto survei', 'Lampiran', NULL, 6),
('LAMPIRAN_SURVEI_VIEW', 'Lihat foto survei', 'Lampiran', NULL, 5),
('LAPORAN_REKAP_VIEW', 'Lihat/ekspor rekapitulasi', 'Laporan', NULL, 14),
('MONITORING_SUMMARY_VIEW', 'Lihat ringkasan monitoring', 'Monitoring', NULL, 1),
('PENGAJUAN_DETAIL_VIEW', 'Lihat detail pengajuan', 'Pengajuan', NULL, 4),
('PENGAJUAN_FILTER_PJ_APPROVED', 'Lihat/filter Disetujui PJ', 'Pengajuan', NULL, 3),
('PENGAJUAN_QUEUE_VIEW', 'Lihat seluruh antrean', 'Pengajuan', NULL, 2),
('TINDAK_LANJUT_CLOSE', 'Tutup pekerjaan menjadi Selesai', 'Pelaksanaan', NULL, 13),
('TINDAK_LANJUT_UPDATE', 'Perbarui progres dan realisasi', 'Pelaksanaan', NULL, 12),
('USER_MANAGEMENT_MANAGE', 'Kelola akun dan hak akses', 'Administrasi', NULL, 15),
('VALIDASI_KEUANGAN_ACTION', 'Validasi anggaran', 'Keuangan', NULL, 11),
('VALIDASI_KEUANGAN_VIEW', 'Lihat validasi Keuangan', 'Keuangan', NULL, 10),
('VERIFIKASI_PJ_ACTION', 'Verifikasi teknis PJ', 'Verifikasi', NULL, 9);

-- --------------------------------------------------------

--
-- Struktur dari tabel `sync_jobs`
--

CREATE TABLE `sync_jobs` (
  `id_job` bigint(20) UNSIGNED NOT NULL,
  `no_pengajuan` varchar(20) NOT NULL,
  `nik_aktor` varchar(20) NOT NULL,
  `id_user_aktor` int(10) UNSIGNED NOT NULL,
  `target_pj` varchar(30) NOT NULL,
  `target_simrs` varchar(20) NOT NULL,
  `source_status` varchar(20) NOT NULL,
  `expected_version` int(11) NOT NULL,
  `catatan` varchar(255) NOT NULL,
  `status` enum('pending','applied','failed','review') NOT NULL DEFAULT 'pending',
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `sync_stage` enum('pj','finance') NOT NULL DEFAULT 'pj',
  `target_finance` enum('Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan') DEFAULT NULL,
  `jumlah_disetujui` decimal(15,2) DEFAULT NULL,
  `anggaran_disetujui` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `sync_jobs`
--

INSERT INTO `sync_jobs` (`id_job`, `no_pengajuan`, `nik_aktor`, `id_user_aktor`, `target_pj`, `target_simrs`, `source_status`, `expected_version`, `catatan`, `status`, `error_message`, `created_at`, `updated_at`, `sync_stage`, `target_finance`, `jumlah_disetujui`, `anggaran_disetujui`) VALUES
(5, 'PI20261207001', '144.121214', 4, 'Disetujui PJ', 'Disetujui', 'Proses Pengajuan', 2, 'dicarikan yang murah', 'applied', NULL, '2026-12-07 13:53:09', '2026-12-07 13:53:09', 'finance', 'Disetujui Sebagian', 1.00, 3000000.00),
(6, 'PI20261209001', '662.140725', 1, 'Disetujui PJ', 'Disetujui', 'Proses Pengajuan', 1, 'merek panasonic 1 pk jadwal pemasangan tanggal 10 des', 'applied', NULL, '2026-12-09 15:11:57', '2026-12-09 15:11:57', 'finance', 'Disetujui Keuangan', 1.00, 5000000.00),
(7, 'PI20261210001', '662.140725', 1, 'Disetujui PJ', 'Disetujui', 'Proses Pengajuan', 1, 'lanjutkan dibeli', 'applied', NULL, '2026-12-10 10:45:41', '2026-12-10 10:45:41', 'finance', 'Disetujui Keuangan', 2.00, 1200000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tindak_lanjut_pengajuan`
--

CREATE TABLE `tindak_lanjut_pengajuan` (
  `no_pengajuan` varchar(20) NOT NULL,
  `status_proses` enum('Menunggu Verifikasi PJ','Cek Teknis','Disetujui PJ','Ditolak PJ') NOT NULL DEFAULT 'Menunggu Verifikasi PJ',
  `jenis_pelaksanaan` enum('Pembelian / Pengadaan','Pengerjaan / Jasa','Perbaikan / Penggantian Unit RS') DEFAULT NULL,
  `status_tindak_lanjut` enum('Belum Ditindaklanjuti','Sedang Diproses','Selesai') NOT NULL DEFAULT 'Belum Ditindaklanjuti',
  `nik_pj_verifikator` varchar(20) DEFAULT NULL,
  `catatan_pj` varchar(255) DEFAULT NULL,
  `tgl_verifikasi_pj` datetime DEFAULT NULL,
  `nilai_realisasi` decimal(15,2) DEFAULT NULL,
  `no_referensi_pengadaan` varchar(100) DEFAULT NULL,
  `catatan_tindak_lanjut` varchar(255) DEFAULT NULL,
  `estimasi_selesai` date DEFAULT NULL,
  `tgl_selesai` datetime DEFAULT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tindak_lanjut_pengajuan`
--

INSERT INTO `tindak_lanjut_pengajuan` (`no_pengajuan`, `status_proses`, `jenis_pelaksanaan`, `status_tindak_lanjut`, `nik_pj_verifikator`, `catatan_pj`, `tgl_verifikasi_pj`, `nilai_realisasi`, `no_referensi_pengadaan`, `catatan_tindak_lanjut`, `estimasi_selesai`, `tgl_selesai`, `version`, `updated_at`) VALUES
('PI20261207001', 'Disetujui PJ', 'Pengerjaan / Jasa', 'Selesai', '123.050314', 'dilanjutkan pengajuan anggaran ke keuangan', '2026-12-07 13:52:05', 750000.00, 'RM123', 'yang ada bisa diperbaiki', '2026-12-12', '2026-12-07 15:49:22', 7, '2026-12-07 15:49:22'),
('PI20261209001', 'Disetujui PJ', 'Pembelian / Pengadaan', 'Selesai', '662.140725', 'ac memang sering mati karena faktor usia', '2026-12-09 15:10:39', 5000000.00, '123', 'sudah di pasang', '2026-12-13', '2026-12-09 15:18:24', 5, '2026-12-09 15:18:24'),
('PI20261210001', 'Disetujui PJ', NULL, 'Belum Ditindaklanjuti', '662.140725', NULL, '2026-12-10 10:45:14', NULL, NULL, NULL, NULL, NULL, 2, '2026-12-10 10:45:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_permissions`
--

CREATE TABLE `user_permissions` (
  `id_user` int(10) UNSIGNED NOT NULL,
  `kode_permission` varchar(50) NOT NULL,
  `granted_by_nik` varchar(20) DEFAULT NULL,
  `granted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user_permissions`
--

INSERT INTO `user_permissions` (`id_user`, `kode_permission`, `granted_by_nik`, `granted_at`) VALUES
(1, 'LAMPIRAN_BAST_UPLOAD', NULL, '2026-12-01 08:29:31'),
(1, 'LAMPIRAN_BAST_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'LAMPIRAN_SURVEI_UPLOAD', NULL, '2026-12-01 08:29:31'),
(1, 'LAMPIRAN_SURVEI_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'LAPORAN_REKAP_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'MONITORING_SUMMARY_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'PENGAJUAN_DETAIL_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'PENGAJUAN_FILTER_PJ_APPROVED', NULL, '2026-12-01 08:29:31'),
(1, 'PENGAJUAN_QUEUE_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'TINDAK_LANJUT_CLOSE', NULL, '2026-12-01 08:29:31'),
(1, 'TINDAK_LANJUT_UPDATE', NULL, '2026-12-01 08:29:31'),
(1, 'USER_MANAGEMENT_MANAGE', NULL, '2026-12-01 08:29:31'),
(1, 'VALIDASI_KEUANGAN_ACTION', NULL, '2026-12-01 08:29:31'),
(1, 'VALIDASI_KEUANGAN_VIEW', NULL, '2026-12-01 08:29:31'),
(1, 'VERIFIKASI_PJ_ACTION', NULL, '2026-12-01 08:29:31'),
(4, 'LAMPIRAN_BAST_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'LAMPIRAN_SURVEI_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'LAPORAN_REKAP_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'MONITORING_SUMMARY_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'PENGAJUAN_DETAIL_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'PENGAJUAN_FILTER_PJ_APPROVED', '662.140725', '2026-12-01 16:18:06'),
(4, 'PENGAJUAN_QUEUE_VIEW', '662.140725', '2026-12-01 16:18:06'),
(4, 'VALIDASI_KEUANGAN_ACTION', '662.140725', '2026-12-01 16:18:06'),
(4, 'VALIDASI_KEUANGAN_VIEW', '662.140725', '2026-12-01 16:18:06'),
(5, 'LAMPIRAN_BAST_UPLOAD', '662.140725', '2026-12-01 09:33:26'),
(5, 'LAMPIRAN_BAST_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'LAMPIRAN_SURVEI_UPLOAD', '662.140725', '2026-12-01 09:33:26'),
(5, 'LAMPIRAN_SURVEI_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'LAPORAN_REKAP_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'MONITORING_SUMMARY_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'PENGAJUAN_DETAIL_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'PENGAJUAN_FILTER_PJ_APPROVED', '662.140725', '2026-12-01 09:33:26'),
(5, 'PENGAJUAN_QUEUE_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'TINDAK_LANJUT_CLOSE', '662.140725', '2026-12-01 09:33:26'),
(5, 'TINDAK_LANJUT_UPDATE', '662.140725', '2026-12-01 09:33:26'),
(5, 'USER_MANAGEMENT_MANAGE', '662.140725', '2026-12-01 09:33:26'),
(5, 'VALIDASI_KEUANGAN_ACTION', '662.140725', '2026-12-01 09:33:26'),
(5, 'VALIDASI_KEUANGAN_VIEW', '662.140725', '2026-12-01 09:33:26'),
(5, 'VERIFIKASI_PJ_ACTION', '662.140725', '2026-12-01 09:33:26'),
(6, 'LAMPIRAN_BAST_UPLOAD', '662.140725', '2026-12-02 10:37:07'),
(6, 'LAMPIRAN_BAST_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'LAMPIRAN_SURVEI_UPLOAD', '662.140725', '2026-12-02 10:37:07'),
(6, 'LAMPIRAN_SURVEI_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'LAPORAN_REKAP_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'MONITORING_SUMMARY_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'PENGAJUAN_DETAIL_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'PENGAJUAN_FILTER_PJ_APPROVED', '662.140725', '2026-12-02 10:37:07'),
(6, 'PENGAJUAN_QUEUE_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'TINDAK_LANJUT_CLOSE', '662.140725', '2026-12-02 10:37:07'),
(6, 'TINDAK_LANJUT_UPDATE', '662.140725', '2026-12-02 10:37:07'),
(6, 'VALIDASI_KEUANGAN_VIEW', '662.140725', '2026-12-02 10:37:07'),
(6, 'VERIFIKASI_PJ_ACTION', '662.140725', '2026-12-02 10:37:07'),
(7, 'USER_MANAGEMENT_MANAGE', '662.140725', '2026-12-01 15:52:22');

-- --------------------------------------------------------

--
-- Struktur dari tabel `validasi_pengajuan_inventaris`
--

CREATE TABLE `validasi_pengajuan_inventaris` (
  `no_pengajuan` varchar(20) NOT NULL,
  `nik_validator` varchar(20) NOT NULL,
  `validated_at` datetime NOT NULL,
  `status_validasi` enum('Disetujui Keuangan','Disetujui Sebagian','Ditolak Keuangan') NOT NULL,
  `jumlah_disetujui` decimal(15,2) NOT NULL DEFAULT 0.00,
  `anggaran_disetujui` decimal(15,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `validasi_pengajuan_inventaris`
--

INSERT INTO `validasi_pengajuan_inventaris` (`no_pengajuan`, `nik_validator`, `validated_at`, `status_validasi`, `jumlah_disetujui`, `anggaran_disetujui`, `catatan`) VALUES
('PI20261207001', '144.121214', '2026-12-07 13:53:09', 'Disetujui Sebagian', 1.00, 3000000.00, 'dicarikan yang murah'),
('PI20261209001', '662.140725', '2026-12-09 15:11:57', 'Disetujui Keuangan', 1.00, 5000000.00, 'merek panasonic 1 pk jadwal pemasangan tanggal 10 des'),
('PI20261210001', '662.140725', '2026-12-10 10:45:41', 'Disetujui Keuangan', 2.00, 1200000.00, 'lanjutkan dibeli');

-- --------------------------------------------------------

--
-- Struktur dari tabel `web_users`
--

CREATE TABLE `web_users` (
  `id_user` int(10) UNSIGNED NOT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `nama_tampilan` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `keterangan_jabatan` varchar(100) NOT NULL DEFAULT '',
  `is_active` tinyint(4) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(4) NOT NULL DEFAULT 0,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `web_users`
--

INSERT INTO `web_users` (`id_user`, `nik`, `nama_tampilan`, `username`, `password_hash`, `keterangan_jabatan`, `is_active`, `must_change_password`, `session_version`, `created_at`, `updated_at`) VALUES
(1, '662.140725', 'Ika Aprillia, S.Kom', 'admin', '$2y$10$tbH9MEfnIjpZhxTk.RfS3.sUKaAIYDOdCnvqPsDstM.v7ywm2cYzK', 'Staff IT', 1, 0, 5, '2026-11-30 16:11:18', '2026-12-01 08:34:25'),
(4, '144.121214', 'Amaliana Chindy, SE', '144.121214', '$2y$10$MkTp0y3d4RDqgboaEgUSx.gP6pVbuFgL2GgrNl9dxxT/P1ML5j2GW', 'Kepala Seksi Perbendahara', 1, 0, 3, '2026-12-01 09:22:21', '2026-12-01 16:18:06'),
(5, '635.090125', 'Riyan Aditya Pradana, S.Kom', 'riyan', '$2y$10$enzt0oBKEvAVjLO/TjLVv.idIgvPXB1YcnT8wWNwvn2TSbP18wxdy', 'Staff IT', 1, 0, 2, '2026-12-01 09:33:26', '2026-12-01 09:35:13'),
(6, '123.050314', 'Samsul Arifin. S.Gz', '123.050314', '$2y$10$8EJsZ6Fxk1U9O.ZL2ryAoe3BoN6uEyT8GfNpe2TnC1mJ2cVc9FUUK', 'Kepala Unit Gizi', 1, 0, 2, '2026-12-01 09:56:59', '2026-12-02 10:37:07'),
(7, '097.011113', 'Qhusnul Arinda, Amd. Far', '097.011113', '$2y$10$g3lyyhP8XCk9cdnyTKmdfe3frM6QVONgQKFZ0YoowzikGpzKGt3AW', 'Kepala IT', 1, 0, 1, '2026-12-01 15:52:22', '2026-12-01 15:52:22');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `lampiran_pengajuan_inventaris`
--
ALTER TABLE `lampiran_pengajuan_inventaris`
  ADD PRIMARY KEY (`id_lampiran`),
  ADD KEY `no_pengajuan` (`no_pengajuan`),
  ADD KEY `jenis_lampiran` (`jenis_lampiran`);

--
-- Indeks untuk tabel `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_key`);

--
-- Indeks untuk tabel `log_status_pengajuan`
--
ALTER TABLE `log_status_pengajuan`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `no_pengajuan` (`no_pengajuan`),
  ADD KEY `created_at` (`created_at`);

--
-- Indeks untuk tabel `master_permissions`
--
ALTER TABLE `master_permissions`
  ADD PRIMARY KEY (`kode_permission`);

--
-- Indeks untuk tabel `sync_jobs`
--
ALTER TABLE `sync_jobs`
  ADD PRIMARY KEY (`id_job`),
  ADD KEY `no_pengajuan` (`no_pengajuan`,`status`);

--
-- Indeks untuk tabel `tindak_lanjut_pengajuan`
--
ALTER TABLE `tindak_lanjut_pengajuan`
  ADD PRIMARY KEY (`no_pengajuan`),
  ADD KEY `status_proses` (`status_proses`),
  ADD KEY `status_tindak_lanjut` (`status_tindak_lanjut`),
  ADD KEY `idx_jenis_pelaksanaan` (`jenis_pelaksanaan`),
  ADD KEY `idx_estimasi_selesai` (`estimasi_selesai`);

--
-- Indeks untuk tabel `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`id_user`,`kode_permission`),
  ADD KEY `kode_permission` (`kode_permission`);

--
-- Indeks untuk tabel `validasi_pengajuan_inventaris`
--
ALTER TABLE `validasi_pengajuan_inventaris`
  ADD PRIMARY KEY (`no_pengajuan`),
  ADD KEY `status_validasi` (`status_validasi`);

--
-- Indeks untuk tabel `web_users`
--
ALTER TABLE `web_users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `lampiran_pengajuan_inventaris`
--
ALTER TABLE `lampiran_pengajuan_inventaris`
  MODIFY `id_lampiran` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `log_status_pengajuan`
--
ALTER TABLE `log_status_pengajuan`
  MODIFY `id_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT untuk tabel `sync_jobs`
--
ALTER TABLE `sync_jobs`
  MODIFY `id_job` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `web_users`
--
ALTER TABLE `web_users`
  MODIFY `id_user` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `web_users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_permissions_ibfk_2` FOREIGN KEY (`kode_permission`) REFERENCES `master_permissions` (`kode_permission`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
