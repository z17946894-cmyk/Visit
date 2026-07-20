-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 13 Jul 2026 pada 03.58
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
-- Database: `visit`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `aktivitas` varchar(255) NOT NULL,
  `detail` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `banners`
--

CREATE TABLE `banners` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `posisi` varchar(50) NOT NULL DEFAULT 'home' COMMENT 'home / sidebar',
  `status` varchar(30) NOT NULL DEFAULT 'active' COMMENT 'active / inactive',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bazaars`
--

CREATE TABLE `bazaars` (
  `id` int(11) NOT NULL,
  `nama_bazaar` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `biaya_tenant` decimal(12,2) NOT NULL DEFAULT 0.00,
  `poster` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bazaar_registrations`
--

CREATE TABLE `bazaar_registrations` (
  `id` int(11) NOT NULL,
  `bazaar_id` int(11) NOT NULL,
  `nama_usaha` varchar(255) NOT NULL,
  `nama_pemilik` varchar(150) NOT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `produk` text DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `business_categories`
--

CREATE TABLE `business_categories` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `business_categories`
--

INSERT INTO `business_categories` (`id`, `nama_kategori`) VALUES
(1, 'Supplier'),
(2, 'Services'),
(3, 'Food & Beverage'),
(4, 'Health & Clinic'),
(5, 'Entertainment');

-- --------------------------------------------------------

--
-- Struktur dari tabel `business_directory`
--

CREATE TABLE `business_directory` (
  `id` int(11) NOT NULL,
  `nama_bisnis` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `maps_link` varchar(500) DEFAULT NULL,
  `telepon` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `jam_buka` time DEFAULT NULL,
  `jam_tutup` time DEFAULT NULL,
  `harga_range` varchar(100) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `paket` varchar(30) NOT NULL DEFAULT 'free',
  `status` varchar(30) NOT NULL DEFAULT 'aktif',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `business_directory`
--

INSERT INTO `business_directory` (`id`, `nama_bisnis`, `slug`, `kategori_id`, `deskripsi`, `alamat`, `latitude`, `longitude`, `maps_link`, `telepon`, `whatsapp`, `email`, `website`, `jam_buka`, `jam_tutup`, `harga_range`, `gambar`, `paket`, `status`, `is_featured`, `created_at`) VALUES
(1, 'qaswedrtyhujhg', NULL, 5, 'dfghjkjhgfdfgyhuj', 'aswdfghjhgds', 0.0000000, 0.0000000, '', '083103006624', '1234567898765', 'ruby@gmail.com', 'https', '00:00:07', '00:00:17', '23456', '1783307538_batam-wonderfood--art-ramadhan-banner.png', 'free', 'pending', 1, '2026-07-06 10:12:18');

-- --------------------------------------------------------

--
-- Struktur dari tabel `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `nama_event` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `tanggal` datetime NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gambar` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `events`
--

INSERT INTO `events` (`id`, `nama_event`, `slug`, `deskripsi`, `lokasi`, `tanggal`, `harga`, `gambar`, `is_featured`, `views`, `created_at`) VALUES
(1, 'lomba lari', 'lomba-lari', 'sdfghjhgfds', 'jawa timur', '2026-07-07 09:33:00', 10.00, '1783305235_batam-wonderfood--art-ramadhan-banner.png', 1, 18, '2026-07-06 09:33:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `event_favorites`
--

CREATE TABLE `event_favorites` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `module_type` varchar(50) NOT NULL,
  `item_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `guides`
--

CREATE TABLE `guides` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `isi` text DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `guides`
--

INSERT INTO `guides` (`id`, `judul`, `slug`, `isi`, `kategori`, `lokasi`, `gambar`, `is_featured`, `views`, `created_at`) VALUES
(1, 'love', 'love', 'asdfghngfxzxcvb', 'wisata', 'jawa timur', '1783305638_batam-wonderfood--art-ramadhan-banner.png', 1, 10, '2026-07-06 09:40:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `investment_requests`
--

CREATE TABLE `investment_requests` (
  `id` int(11) NOT NULL,
  `nama_usaha` varchar(255) NOT NULL,
  `nama_pemilik` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `lama_usaha` varchar(100) DEFAULT NULL,
  `omzet_bulanan` decimal(15,2) DEFAULT NULL,
  `kebutuhan_dana` decimal(15,2) DEFAULT NULL,
  `tujuan_pendanaan` text DEFAULT NULL,
  `proposal` varchar(255) DEFAULT NULL COMMENT 'file proposal',
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `lost_found`
--

CREATE TABLE `lost_found` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `jenis` varchar(20) NOT NULL COMMENT 'lost / found',
  `judul` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `kontak` varchar(30) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `order_id` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `payment_type` varchar(50) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `lost_found`
--

INSERT INTO `lost_found` (`id`, `user_id`, `jenis`, `judul`, `deskripsi`, `lokasi`, `tanggal`, `kontak`, `gambar`, `status`, `is_featured`, `is_paid`, `order_id`, `created_at`, `payment_type`, `payment_date`) VALUES
(1, 2, 'found', 'love', 'asdfgbhjkl;lkjhgf', 'batam', '2026-07-06', '083103006624', '1783317428_0_6a4b43b461458.png', 'approved', 1, 1, NULL, '2026-07-06 12:57:08', NULL, NULL),
(2, 2, 'lost', 'Konser Taylor', 'sdfghgfd', 'fr4', '2026-07-06', '083103006624', '1783321022_0_6a4b51be739b4.png', 'pending', 0, 0, 'LOST_1783321022_2_580', '2026-07-06 13:57:02', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_boosts`
--

CREATE TABLE `marketplace_boosts` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `paket` varchar(50) DEFAULT NULL,
  `durasi` int(11) DEFAULT NULL COMMENT 'dalam hari',
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `tanggal_mulai` datetime DEFAULT NULL,
  `tanggal_berakhir` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `order_id` varchar(100) DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT 'pending',
  `payment_type` varchar(50) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `marketplace_boosts`
--

INSERT INTO `marketplace_boosts` (`id`, `post_id`, `user_id`, `paket`, `durasi`, `harga`, `status`, `tanggal_mulai`, `tanggal_berakhir`, `created_at`, `order_id`, `payment_status`, `payment_type`, `payment_date`) VALUES
(1, 3, 2, 'Bronze', 7, 25000.00, 'aktif', '2026-07-06 08:26:19', '2026-07-13 08:26:19', '2026-07-06 06:26:19', NULL, 'pending', NULL, NULL),
(2, 4, 2, 'Gold', 30, 100000.00, 'aktif', '2026-07-06 08:35:19', '2026-08-05 08:35:19', '2026-07-06 06:35:19', NULL, 'pending', NULL, NULL),
(4, 5, 2, 'Silver', 14, 50000.00, 'pending', '2026-07-06 08:58:28', '2026-07-20 08:58:28', '2026-07-06 06:58:28', 'BOOST_1783321108_2_853', 'pending', NULL, NULL),
(5, 5, 2, 'Silver', 14, 50000.00, 'pending', '2026-07-06 09:00:52', '2026-07-20 09:00:52', '2026-07-06 07:00:52', 'BOOST_1783321252_2_132', 'pending', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_categories`
--

CREATE TABLE `marketplace_categories` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `marketplace_categories`
--

INSERT INTO `marketplace_categories` (`id`, `nama_kategori`, `slug`) VALUES
(1, 'Lainnya', 'lainnya'),
(2, 'Makanan', 'makanan'),
(3, 'Minuman', 'minuman'),
(4, 'Snack & Cemilan', 'snack-cemilan'),
(5, 'Makanan Kering', 'makanan-kering'),
(6, 'Makanan Basah', 'makanan-basah'),
(7, 'Peralatan Elektronik', 'peralatan-elektronik'),
(8, 'Pakaian & Aksesoris', 'pakaian-aksesoris'),
(9, 'Peralatan Rumah Tangga', 'peralatan-rumah-tangga'),
(10, 'Mainan & Hobi', 'mainan-hobi'),
(11, 'Kendaraan', 'kendaraan'),
(12, 'Perlengkapan Olahraga', 'perlengkapan-olahraga'),
(13, 'Kesehatan', 'kesehatan'),
(14, 'Kecantikan', 'kecantikan'),
(15, 'Perlengkapan Bayi', 'perlengkapan-bayi'),
(16, 'Perlengkapan Sekolah', 'perlengkapan-sekolah'),
(17, 'Alat Musik', 'alat-musik'),
(18, 'Pets & Hewan', 'pets-hewan'),
(19, 'Tiket & Voucher', 'tiket-voucher');

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_chat_rooms`
--

CREATE TABLE `marketplace_chat_rooms` (
  `id` int(11) NOT NULL,
  `marketplace_id` int(11) NOT NULL COMMENT 'referensi ke marketplace_posts.id',
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_favorites`
--

CREATE TABLE `marketplace_favorites` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_messages`
--

CREATE TABLE `marketplace_messages` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `room_type` enum('personal','group') DEFAULT 'personal',
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `marketplace_messages`
--

INSERT INTO `marketplace_messages` (`id`, `room_id`, `room_type`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `deleted_at`) VALUES
(3, 0, 'personal', 1, 1, 'p', 1, '2026-07-07 07:37:10', NULL),
(4, 0, 'personal', 1, 1, 'p', 1, '2026-07-07 07:37:47', NULL),
(5, 0, 'personal', 1, 1, 'saya inggin transaksi', 1, '2026-07-07 07:37:55', NULL),
(6, 0, 'personal', 1, 1, 'untuk melakukan marketplace terpilih', 1, '2026-07-07 07:38:08', NULL),
(7, 0, 'personal', 2, 1, 'baik', 1, '2026-07-07 08:00:43', NULL),
(8, 0, 'personal', 2, 1, 'haloo', 1, '2026-07-12 08:47:49', NULL),
(9, 0, 'personal', 1, 2, 'halo admin', 1, '2026-07-12 09:46:05', NULL),
(10, 0, 'personal', 1, 2, 'halo admin', 1, '2026-07-12 09:46:18', NULL),
(11, 0, 'personal', 1, 2, 'halo', 1, '2026-07-12 10:24:00', NULL),
(12, 0, 'personal', 1, 2, 'p', 1, '2026-07-12 10:27:00', NULL),
(13, 0, 'personal', 1, 2, 'i', 1, '2026-07-12 10:27:11', NULL),
(14, 0, 'personal', 1, 2, 's', 1, '2026-07-12 10:29:17', NULL),
(15, 0, 'personal', 1, 2, 't', 1, '2026-07-12 10:29:27', NULL),
(16, 0, 'personal', 1, 2, 'r', 1, '2026-07-12 10:32:21', NULL),
(17, 0, 'personal', 1, 2, 'j', 1, '2026-07-12 10:33:01', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `marketplace_posts`
--

CREATE TABLE `marketplace_posts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `judul` varchar(255) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kondisi` varchar(30) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `nomor_wa` varchar(30) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_premium` tinyint(1) NOT NULL DEFAULT 0,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `order_id` varchar(100) DEFAULT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `payment_type` varchar(50) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `marketplace_posts`
--

INSERT INTO `marketplace_posts` (`id`, `user_id`, `kategori_id`, `judul`, `harga`, `kondisi`, `deskripsi`, `lokasi`, `kota`, `latitude`, `longitude`, `nomor_wa`, `gambar`, `status`, `is_featured`, `is_premium`, `is_paid`, `order_id`, `views`, `created_at`, `payment_type`, `payment_date`) VALUES
(3, 2, 1, 'love', 100000.00, 'Premium', 'sdfghjkljhgfd', 'jawa timur', 'Batam', 1.1300000, 104.0530000, '083103006624', '1783317347_0_6a4b436352637.png', 'pending', 0, 1, 0, 'ORDER_1783317347_2_266', 2, '2026-07-06 12:55:47', NULL, NULL),
(4, 2, 7, 'sepeda listrik', 100000.00, 'Premium', 'sdghjk.jhgf', 'London, Inggris', 'Batam', 1.1300000, 104.0530000, '083103006624', '1783319706_0_6a4b4c9a2346f.png', 'pending', 0, 1, 0, 'ORDER_1783319706_2_847', 0, '2026-07-06 13:35:06', NULL, NULL),
(5, 2, 16, 'baju seragam', 100000.00, 'Premium', 'sdfghjdfghj', 'batam', 'Batam', 1.1300000, 104.0530000, '083103006624', '1783320806_0_6a4b50e6b25ec.png', 'pending', 0, 1, 0, 'ORDER_1783320806_2_118', 1, '2026-07-06 13:53:26', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `isi` text NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `news`
--

INSERT INTO `news` (`id`, `judul`, `slug`, `isi`, `gambar`, `is_featured`, `views`, `created_at`) VALUES
(1, 'Batam Perkuat Posisi sebagai Destinasi Wisata dan Investasi Unggulan di Indonesia', 'batam-perkuat-posisi-sebagai-destinasi-wisata-dan-investasi-unggulan-di-indonesia', 'Kota Batam terus menunjukkan perkembangan yang pesat sebagai salah satu destinasi wisata dan pusat investasi unggulan di Indonesia. Berbagai pembangunan infrastruktur, peningkatan fasilitas publik, serta pengembangan kawasan ekonomi telah memberikan dampak positif terhadap pertumbuhan sektor pariwisata dan dunia usaha. Letaknya yang strategis di dekat Singapura dan Malaysia menjadikan Batam sebagai pintu gerbang perdagangan internasional sekaligus tujuan favorit bagi wisatawan domestik maupun mancanegara.\r\n\r\nSelain memiliki potensi industri yang besar, Batam juga menawarkan berbagai destinasi wisata menarik seperti Jembatan Barelang, Pantai Nongsa, Ocarina, dan berbagai pusat kuliner khas yang menjadi daya tarik tersendiri. Pemerintah bersama pelaku usaha terus berupaya meningkatkan kualitas pelayanan, keamanan, dan kenyamanan agar pengalaman wisata di Batam semakin baik dari waktu ke waktu.\r\n\r\nDi sisi lain, peluang investasi di Batam terus berkembang seiring dengan meningkatnya pembangunan kawasan bisnis, teknologi, dan ekonomi kreatif. Berbagai program pengembangan UMKM serta dukungan terhadap pelaku usaha lokal diharapkan mampu meningkatkan daya saing daerah sekaligus membuka lapangan pekerjaan baru bagi masyarakat. Dengan berbagai potensi yang dimiliki, Batam optimistis dapat terus tumbuh sebagai kota modern yang menjadi kebanggaan Indonesia serta destinasi pilihan untuk berwisata, berbisnis, dan berinvestasi.', '1783315642_images.jfif', 1, 8, '2026-07-06 12:27:22'),
(2, 'love', 'love', 'sdfgfcdxzsedrtyhy', '1783427510_typographyy.jpg', 1, 5, '2026-07-07 19:31:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama_user` varchar(150) DEFAULT NULL,
  `email_user` varchar(150) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(30) DEFAULT NULL COMMENT 'transfer / qris / ewallet',
  `status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT 'paid / pending / failed',
  `order_id` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `module_type` varchar(50) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `alasan` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `reports_listing`
--

CREATE TABLE `reports_listing` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `module_type` varchar(50) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `alasan` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `module_type` varchar(50) NOT NULL,
  `item_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sellers`
--

CREATE TABLE `sellers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_toko` varchar(150) NOT NULL,
  `deskripsi_toko` text DEFAULT NULL,
  `alamat_toko` varchar(255) DEFAULT NULL,
  `no_wa_bisnis` varchar(30) DEFAULT NULL,
  `kategori_usaha` varchar(100) DEFAULT NULL,
  `foto_toko` varchar(255) DEFAULT NULL,
  `surat_izin` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `sellers`
--

INSERT INTO `sellers` (`id`, `user_id`, `nama_toko`, `deskripsi_toko`, `alamat_toko`, `no_wa_bisnis`, `kategori_usaha`, `foto_toko`, `surat_izin`, `status`, `created_at`) VALUES
(1, 1, 'ayzora', 'sdertgyhujkjhgfdsa', 'werhgfdsdfghgfdsdfgh', '083103006624', 'UMKM Lainnya', '1783326039_6a4b65571fd13.png', '1783326039_6a4b655720a7e.png', 'approved', '2026-07-06 15:20:39');

-- --------------------------------------------------------

--
-- Struktur dari tabel `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `nama_paket` varchar(150) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `durasi` int(11) DEFAULT NULL COMMENT 'dalam hari',
  `fitur` text DEFAULT NULL COMMENT 'bisa JSON atau comma-separated',
  `whatsapp` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `subscription_packages`
--

CREATE TABLE `subscription_packages` (
  `id` int(11) NOT NULL,
  `nama_paket` varchar(150) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `durasi` int(11) DEFAULT NULL COMMENT 'dalam hari',
  `fitur` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `umkm_brands`
--

CREATE TABLE `umkm_brands` (
  `id` int(11) NOT NULL,
  `nama_brand` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `pemilik` varchar(150) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `kontak` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `instagram` varchar(150) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'aktif',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `umkm_brands`
--

INSERT INTO `umkm_brands` (`id`, `nama_brand`, `slug`, `pemilik`, `deskripsi`, `kategori`, `alamat`, `kontak`, `whatsapp`, `instagram`, `website`, `logo`, `status`, `is_featured`, `created_at`) VALUES
(1, 'PT. jaya pratama', 'pt-jaya-pratama', NULL, 'sdfghjkjhgfd', 'elektronik', 'sdfghgfdxsz', '083103006624', NULL, NULL, 'https:/example/', '1783326733_Gemini_Generated_Image_5ysyl5ysyl5ysyl5.png', 'aktif', 1, '2026-07-06 15:32:13');

-- --------------------------------------------------------

--
-- Struktur dari tabel `umkm_products`
--

CREATE TABLE `umkm_products` (
  `id` int(11) NOT NULL,
  `brand_id` int(11) DEFAULT NULL COMMENT 'referensi ke umkm_brands.id',
  `nama_produk` varchar(255) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(30) DEFAULT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'user',
  `status` varchar(30) NOT NULL DEFAULT 'aktif',
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password`, `no_hp`, `role`, `status`, `email_verified`, `foto`, `created_at`) VALUES
(1, 'ruby', 'ruby@gmail.com', '202cb962ac59075b964b07152d234b70', '083103006624', 'seller', 'aktif', 0, '1783304408_desain-ruang-terbuka-hijau-1.jpg', '2026-07-06 02:00:27'),
(2, 'Administrator', 'admin@visit.com', '202cb962ac59075b964b07152d234b70', '08123456789', 'admin', 'aktif', 0, NULL, '2026-07-06 02:29:46'),
(3, 'rara', 'rara@gmail.com', '202cb962ac59075b964b07152d234b70', '083103006624', 'user', 'active', 0, NULL, '2026-07-06 09:45:23'),
(4, 'zizi', 'zizi@gmail.com', '202cb962ac59075b964b07152d234b70', '083103006624', 'user', 'suspended', 0, NULL, '2026-07-10 12:08:29');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_subscriptions`
--

CREATE TABLE `user_subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_berakhir` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `bazaars`
--
ALTER TABLE `bazaars`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `bazaar_registrations`
--
ALTER TABLE `bazaar_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bazaar_id` (`bazaar_id`);

--
-- Indeks untuk tabel `business_categories`
--
ALTER TABLE `business_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `business_directory`
--
ALTER TABLE `business_directory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Indeks untuk tabel `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indeks untuk tabel `event_favorites`
--
ALTER TABLE `event_favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `guides`
--
ALTER TABLE `guides`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indeks untuk tabel `investment_requests`
--
ALTER TABLE `investment_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `lost_found`
--
ALTER TABLE `lost_found`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `marketplace_boosts`
--
ALTER TABLE `marketplace_boosts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `marketplace_categories`
--
ALTER TABLE `marketplace_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `marketplace_chat_rooms`
--
ALTER TABLE `marketplace_chat_rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `marketplace_id` (`marketplace_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indeks untuk tabel `marketplace_favorites`
--
ALTER TABLE `marketplace_favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `marketplace_messages`
--
ALTER TABLE `marketplace_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `idx_sender_receiver` (`sender_id`,`receiver_id`),
  ADD KEY `idx_receiver_read` (`receiver_id`,`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indeks untuk tabel `marketplace_posts`
--
ALTER TABLE `marketplace_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Indeks untuk tabel `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `reports_listing`
--
ALTER TABLE `reports_listing`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `sellers`
--
ALTER TABLE `sellers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `subscription_packages`
--
ALTER TABLE `subscription_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `umkm_brands`
--
ALTER TABLE `umkm_brands`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `umkm_products`
--
ALTER TABLE `umkm_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `brand_id` (`brand_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `subscription_id` (`subscription_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bazaars`
--
ALTER TABLE `bazaars`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bazaar_registrations`
--
ALTER TABLE `bazaar_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `business_categories`
--
ALTER TABLE `business_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `business_directory`
--
ALTER TABLE `business_directory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `event_favorites`
--
ALTER TABLE `event_favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `guides`
--
ALTER TABLE `guides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `investment_requests`
--
ALTER TABLE `investment_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `lost_found`
--
ALTER TABLE `lost_found`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `marketplace_boosts`
--
ALTER TABLE `marketplace_boosts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `marketplace_categories`
--
ALTER TABLE `marketplace_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT untuk tabel `marketplace_chat_rooms`
--
ALTER TABLE `marketplace_chat_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `marketplace_favorites`
--
ALTER TABLE `marketplace_favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `marketplace_messages`
--
ALTER TABLE `marketplace_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `marketplace_posts`
--
ALTER TABLE `marketplace_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `reports_listing`
--
ALTER TABLE `reports_listing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `sellers`
--
ALTER TABLE `sellers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `subscription_packages`
--
ALTER TABLE `subscription_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `umkm_brands`
--
ALTER TABLE `umkm_brands`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `umkm_products`
--
ALTER TABLE `umkm_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `bazaar_registrations`
--
ALTER TABLE `bazaar_registrations`
  ADD CONSTRAINT `bazaar_registrations_ibfk_1` FOREIGN KEY (`bazaar_id`) REFERENCES `bazaars` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `business_directory`
--
ALTER TABLE `business_directory`
  ADD CONSTRAINT `business_directory_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `business_categories` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `event_favorites`
--
ALTER TABLE `event_favorites`
  ADD CONSTRAINT `event_favorites_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_favorites_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `lost_found`
--
ALTER TABLE `lost_found`
  ADD CONSTRAINT `lost_found_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `marketplace_boosts`
--
ALTER TABLE `marketplace_boosts`
  ADD CONSTRAINT `marketplace_boosts_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `marketplace_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `marketplace_boosts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `marketplace_chat_rooms`
--
ALTER TABLE `marketplace_chat_rooms`
  ADD CONSTRAINT `marketplace_chat_rooms_ibfk_1` FOREIGN KEY (`marketplace_id`) REFERENCES `marketplace_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `marketplace_chat_rooms_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `marketplace_chat_rooms_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `marketplace_favorites`
--
ALTER TABLE `marketplace_favorites`
  ADD CONSTRAINT `marketplace_favorites_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `marketplace_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `marketplace_favorites_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `marketplace_messages`
--
ALTER TABLE `marketplace_messages`
  ADD CONSTRAINT `marketplace_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `marketplace_posts`
--
ALTER TABLE `marketplace_posts`
  ADD CONSTRAINT `marketplace_posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `marketplace_posts_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `marketplace_categories` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `reports_listing`
--
ALTER TABLE `reports_listing`
  ADD CONSTRAINT `reports_listing_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `sellers`
--
ALTER TABLE `sellers`
  ADD CONSTRAINT `sellers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `umkm_products`
--
ALTER TABLE `umkm_products`
  ADD CONSTRAINT `umkm_products_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `umkm_brands` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `user_subscriptions`
--
ALTER TABLE `user_subscriptions`
  ADD CONSTRAINT `user_subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_subscriptions_ibfk_2` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
