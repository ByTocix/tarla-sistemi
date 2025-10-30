-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1:3306
-- Üretim Zamanı: 30 Eki 2025, 20:08:20
-- Sunucu sürümü: 11.8.3-MariaDB-log
-- PHP Sürümü: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `u927553505_tarla`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `cities`
--

CREATE TABLE `cities` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) DEFAULT NULL,
  `plate_code` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `cities`
--

INSERT INTO `cities` (`id`, `name`, `code`, `plate_code`) VALUES
(1, 'Kırklareli', '39', '39');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `districts`
--

CREATE TABLE `districts` (
  `id` int(11) NOT NULL,
  `city_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `districts`
--

INSERT INTO `districts` (`id`, `city_id`, `name`, `code`) VALUES
(1, 1, 'Pınarhisar', '');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `driver_logs`
--

CREATE TABLE `driver_logs` (
  `id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `log_type` enum('login','logout','task_start','task_complete','break_start','break_end') NOT NULL,
  `field_id` int(11) DEFAULT NULL,
  `task_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Tablo döküm verisi `driver_logs`
--

INSERT INTO `driver_logs` (`id`, `driver_id`, `log_type`, `field_id`, `task_id`, `latitude`, `longitude`, `notes`, `created_at`, `updated_at`) VALUES
(1, 9, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-26 02:18:24', '2025-10-26 02:18:24'),
(2, 9, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-26 02:21:07', '2025-10-26 02:21:07'),
(3, 9, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-26 02:21:09', '2025-10-26 02:21:09'),
(4, 9, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 09:49:38', '2025-10-29 09:49:38'),
(5, 6, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 21:08:43', '2025-10-29 21:08:43'),
(6, 6, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 21:41:08', '2025-10-29 21:41:08'),
(7, 6, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 21:42:48', '2025-10-29 21:42:48'),
(8, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 21:43:42', '2025-10-29 21:43:42'),
(9, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 21:58:07', '2025-10-29 21:58:07'),
(10, 6, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 21:58:15', '2025-10-29 21:58:15'),
(11, 6, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 21:59:45', '2025-10-29 21:59:45'),
(12, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 21:59:50', '2025-10-29 21:59:50'),
(13, 6, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:02:06', '2025-10-29 22:02:06'),
(14, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:02:18', '2025-10-29 22:02:18'),
(15, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:06:43', '2025-10-29 22:06:43'),
(16, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:07:13', '2025-10-29 22:07:13'),
(17, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:07:34', '2025-10-29 22:07:34'),
(18, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:09:59', '2025-10-29 22:09:59'),
(19, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:12:05', '2025-10-29 22:12:05'),
(20, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:12:09', '2025-10-29 22:12:09'),
(21, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:12:40', '2025-10-29 22:12:40'),
(22, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:12:54', '2025-10-29 22:12:54'),
(23, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:13:05', '2025-10-29 22:13:05'),
(24, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:20:37', '2025-10-29 22:20:37'),
(25, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:20:42', '2025-10-29 22:20:42'),
(26, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:24:26', '2025-10-29 22:24:26'),
(27, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:24:31', '2025-10-29 22:24:31'),
(28, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:38:10', '2025-10-29 22:38:10'),
(29, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:38:20', '2025-10-29 22:38:20'),
(30, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-29 22:42:32', '2025-10-29 22:42:32'),
(31, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:42:43', '2025-10-29 22:42:43'),
(32, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 22:44:06', '2025-10-29 22:44:06'),
(33, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-29 23:23:57', '2025-10-29 23:23:57'),
(34, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-30 06:04:43', '2025-10-30 06:04:43'),
(35, 6, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-30 17:02:05', '2025-10-30 17:02:05'),
(36, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-30 17:02:26', '2025-10-30 17:02:26'),
(37, 10, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-30 17:03:36', '2025-10-30 17:03:36'),
(38, 6, 'logout', NULL, NULL, NULL, NULL, 'Web çıkışı', '2025-10-30 17:10:18', '2025-10-30 17:10:18'),
(39, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-30 17:10:24', '2025-10-30 17:10:24'),
(40, 10, 'login', NULL, NULL, NULL, NULL, 'Web girişi', '2025-10-30 19:33:53', '2025-10-30 19:33:53');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `farms`
--

CREATE TABLE `farms` (
  `id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `total_area` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `farms`
--

INSERT INTO `farms` (`id`, `owner_id`, `name`, `location`, `total_area`, `created_at`) VALUES
(2, 5, 'Yılmaz Çiftliği', 'Kırklareli', 0.00, '2025-10-25 22:58:38');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `farm_drivers`
--

CREATE TABLE `farm_drivers` (
  `id` int(11) NOT NULL,
  `farm_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `farm_drivers`
--

INSERT INTO `farm_drivers` (`id`, `farm_id`, `driver_id`, `created_at`) VALUES
(2, 2, 6, '2025-10-25 23:01:19');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `fields`
--

CREATE TABLE `fields` (
  `id` int(11) NOT NULL,
  `farm_id` int(11) NOT NULL,
  `product_group_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `kml_path` varchar(255) DEFAULT NULL,
  `area_hectare` decimal(10,2) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(10,8) DEFAULT NULL,
  `il` varchar(50) DEFAULT NULL,
  `ilce` varchar(50) DEFAULT NULL,
  `mahalle` varchar(100) DEFAULT NULL,
  `ada` varchar(20) DEFAULT NULL,
  `parsel_no` varchar(20) DEFAULT NULL,
  `pafta` varchar(50) DEFAULT NULL,
  `nitelik` varchar(50) DEFAULT NULL,
  `mevkii` varchar(100) DEFAULT NULL,
  `is_rented` tinyint(1) DEFAULT 0,
  `rented_from` varchar(100) DEFAULT NULL,
  `rent_start` date DEFAULT NULL,
  `rent_end` date DEFAULT NULL,
  `product_group` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `fields`
--

INSERT INTO `fields` (`id`, `farm_id`, `product_group_id`, `name`, `description`, `kml_path`, `area_hectare`, `latitude`, `longitude`, `il`, `ilce`, `mahalle`, `ada`, `parsel_no`, `pafta`, `nitelik`, `mevkii`, `is_rented`, `rented_from`, `rent_start`, `rent_end`, `product_group`, `is_active`, `created_by`, `created_at`) VALUES
(1, 2, NULL, '356/1', NULL, NULL, 0.44, NULL, NULL, '', '', '', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 1, 5, '2025-10-26 03:46:11'),
(2, 2, NULL, 'saLİH', NULL, NULL, 2.27, NULL, NULL, '', '', '', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 1, 5, '2025-10-26 16:32:50'),
(5, 2, NULL, '2641.kml', '', '/uploads/kml/5/field_1761760642_6902558221434.kml', 0.43, NULL, NULL, 'İstanbul', 'Büyükçekmece', 'Karahıdır', '', '', '', '', '', 0, NULL, NULL, NULL, NULL, 1, 5, '2025-10-29 17:57:22'),
(23, 2, 14, '118/1', '', '/uploads/kml/5/field_1761769544_690278489b0f0.kml', 1873.74, NULL, NULL, 'Kırklareli', 'Pınarhisar', 'Sütlüce', '118', '1', 'E19-D-22-C-3', 'Tarla', 'Tavukhane', 0, NULL, NULL, NULL, NULL, 1, 5, '2025-10-29 20:25:44'),
(25, 2, 13, '264/1', '', '/uploads/kml/5/field_1761769942_690279d61dbcf.kml', 0.43, NULL, NULL, '', '', '', '', '', '', '', '', 0, NULL, NULL, NULL, NULL, 1, 5, '2025-10-29 20:32:22');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `field_coordinates`
--

CREATE TABLE `field_coordinates` (
  `id` int(11) NOT NULL,
  `field_id` int(11) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(10,8) NOT NULL,
  `point_order` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `field_coordinates`
--

INSERT INTO `field_coordinates` (`id`, `field_id`, `latitude`, `longitude`, `point_order`, `created_at`) VALUES
(1, 1, 41.50071761, 27.58388639, 0, '2025-10-26 03:46:11'),
(2, 1, 41.50037370, 27.58418664, 1, '2025-10-26 03:46:11'),
(3, 1, 41.50077868, 27.58488150, 2, '2025-10-26 03:46:11'),
(4, 1, 41.50111938, 27.58469706, 3, '2025-10-26 03:46:11'),
(5, 2, 41.51554432, 27.58122002, 0, '2025-10-26 16:32:50'),
(6, 2, 41.51461243, 27.58074820, 1, '2025-10-26 16:32:50'),
(7, 2, 41.51515871, 27.58337325, 2, '2025-10-26 16:32:50'),
(8, 2, 41.51586566, 27.58326172, 3, '2025-10-26 16:32:50'),
(17, 5, 41.52233054, 27.58146812, 0, '2025-10-29 17:57:22'),
(18, 5, 41.52211563, 27.58144514, 1, '2025-10-29 17:57:22'),
(19, 5, 41.52211965, 27.58007007, 2, '2025-10-29 17:57:22'),
(20, 5, 41.52241057, 27.58011123, 3, '2025-10-29 17:57:22'),
(21, 5, 41.52233054, 27.58146812, 4, '2025-10-29 17:57:22'),
(153, 23, 41.50116000, 27.59421000, 0, '2025-10-29 20:25:44'),
(154, 23, 41.50109000, 27.59450000, 1, '2025-10-29 20:25:44'),
(155, 23, 41.50138000, 27.59461000, 2, '2025-10-29 20:25:44'),
(156, 23, 41.50142000, 27.59438000, 3, '2025-10-29 20:25:44'),
(157, 23, 41.50147000, 27.59414000, 4, '2025-10-29 20:25:44'),
(158, 23, 41.50148000, 27.59395000, 5, '2025-10-29 20:25:44'),
(159, 23, 41.50148000, 27.59382000, 6, '2025-10-29 20:25:44'),
(160, 23, 41.50141000, 27.59384000, 7, '2025-10-29 20:25:44'),
(161, 23, 41.50132000, 27.59388000, 8, '2025-10-29 20:25:44'),
(162, 23, 41.50127000, 27.59391000, 9, '2025-10-29 20:25:44'),
(163, 23, 41.50121000, 27.59392000, 10, '2025-10-29 20:25:44'),
(164, 23, 41.50116000, 27.59421000, 11, '2025-10-29 20:25:44'),
(177, 25, 41.52233054, 27.58146812, 0, '2025-10-29 20:32:22'),
(178, 25, 41.52211563, 27.58144514, 1, '2025-10-29 20:32:22'),
(179, 25, 41.52211965, 27.58007007, 2, '2025-10-29 20:32:22'),
(180, 25, 41.52241057, 27.58011123, 3, '2025-10-29 20:32:22'),
(181, 25, 41.52233054, 27.58146812, 4, '2025-10-29 20:32:22');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `field_owners`
--

CREATE TABLE `field_owners` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `tc_kimlik` varchar(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `field_owners`
--

INSERT INTO `field_owners` (`id`, `full_name`, `phone`, `email`, `tc_kimlik`, `address`, `created_by`, `created_at`) VALUES
(1, 'caglanyan tünbel', '', '', NULL, '', 5, '2025-10-29 20:21:41');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `neighborhoods`
--

CREATE TABLE `neighborhoods` (
  `id` int(11) NOT NULL,
  `district_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `neighborhoods`
--

INSERT INTO `neighborhoods` (`id`, `district_id`, `name`, `code`) VALUES
(1, 1, 'Sütlüce', ''),
(2, 1, 'Cevizköy', '');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `operation_categories`
--

CREATE TABLE `operation_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(7) DEFAULT '#3388ff',
  `icon` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `operation_types`
--

CREATE TABLE `operation_types` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `estimated_hours` decimal(4,2) DEFAULT NULL,
  `fuel_consumption` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `operation_types`
--

INSERT INTO `operation_types` (`id`, `category_id`, `created_by`, `name`, `description`, `estimated_hours`, `fuel_consumption`, `created_at`) VALUES
(1, NULL, 5, 'sulama', 'Sulama işlemi', NULL, NULL, '2025-10-26 04:06:45'),
(2, NULL, NULL, 'gübreleme', 'Gübreleme işlemi', NULL, NULL, '2025-10-26 04:06:45');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `product_groups`
--

CREATE TABLE `product_groups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(7) DEFAULT '#3388ff',
  `created_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `product_groups`
--

INSERT INTO `product_groups` (`id`, `name`, `color`, `created_by`, `is_active`, `created_at`) VALUES
(13, 'Buğday', '#3388ff', 5, 1, '2025-10-29 19:33:27'),
(14, 'Ayçiçeği', '#ff3333', 5, 1, '2025-10-29 19:36:50');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'admin', 'Sistem yöneticisi - tüm yetkiler', '2025-10-25 22:54:16'),
(2, 'moderator', 'Çiftlik sahibi - kendi çiftliğini yönetir', '2025-10-25 22:54:16'),
(3, 'user', 'Şoför - sadece atanan işleri yapar', '2025-10-25 22:54:16');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `field_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `operation_type_id` int(11) NOT NULL,
  `scheduled_date` date DEFAULT NULL,
  `performed_at` datetime DEFAULT NULL,
  `completed_date` datetime DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `estimated_hours` decimal(4,2) DEFAULT NULL,
  `actual_hours` decimal(4,2) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `fuel_used` decimal(6,2) DEFAULT NULL,
  `machine_used` varchar(100) DEFAULT NULL,
  `task_latitude` decimal(10,8) DEFAULT NULL,
  `task_longitude` decimal(10,8) DEFAULT NULL,
  `before_image` varchar(255) DEFAULT NULL,
  `after_image` varchar(255) DEFAULT NULL,
  `gps_track_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `description` text DEFAULT NULL,
  `required_equipment` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `tasks`
--

INSERT INTO `tasks` (`id`, `field_id`, `driver_id`, `operation_type_id`, `scheduled_date`, `performed_at`, `completed_date`, `status`, `notes`, `estimated_hours`, `actual_hours`, `created_by`, `fuel_used`, `machine_used`, `task_latitude`, `task_longitude`, `before_image`, `after_image`, `gps_track_path`, `created_at`, `priority`, `description`, `required_equipment`) VALUES
(3, 2, 9, 2, '0000-00-00', NULL, NULL, 'pending', '', 0.00, NULL, 5, NULL, '', NULL, NULL, NULL, NULL, NULL, '2025-10-26 16:38:48', 'medium', '', NULL),
(4, 1, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'Test iş - Debug', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 00:18:52', 'medium', NULL, NULL),
(5, 1, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'Test from debug page', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 00:26:34', 'medium', NULL, NULL),
(6, 1, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'fss', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 19:34:05', 'medium', NULL, NULL),
(7, 23, 10, 2, '2025-10-30', NULL, NULL, 'pending', 'deneme iş', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 19:37:19', 'medium', NULL, NULL),
(8, 1, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'deneme asd aw daw daw wa', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 19:50:44', 'medium', NULL, NULL),
(9, 23, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'iş ler işler', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 19:55:36', 'medium', NULL, NULL),
(10, 1, 10, 1, '2025-10-30', NULL, NULL, 'pending', 'uasıgıua s as as', NULL, NULL, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-30 20:03:27', 'medium', NULL, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_banned` tinyint(1) DEFAULT 0,
  `ban_reason` text DEFAULT NULL,
  `ban_until` datetime DEFAULT NULL,
  `subscription_type` enum('free','premium') DEFAULT 'free',
  `subscription_until` date DEFAULT NULL,
  `max_drivers` int(11) DEFAULT 1,
  `max_fields` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `role_id`, `username`, `password_hash`, `full_name`, `email`, `phone`, `profile_image`, `is_active`, `created_by`, `last_login`, `created_at`, `is_banned`, `ban_reason`, `ban_until`, `subscription_type`, `subscription_until`, `max_drivers`, `max_fields`) VALUES
(4, 1, 'admin', '$2y$10$d3BMl6gWyNZYZyWm6Jvr9eMx5pLC0ux5/v8pBbwVxcw7JUOs5f7zy', 'Ömer Özbek', 'admin@tarla.com', NULL, 'https://tarla.omerozbek.com/uploads/avatars/avatar_4_1761441096.jpg', 1, NULL, '2025-10-29 17:06:34', '2025-10-25 22:54:29', 0, NULL, NULL, 'premium', '2026-10-26', 50, 1000),
(5, 2, 'moderator', '$2y$10$d3BMl6gWyNZYZyWm6Jvr9eMx5pLC0ux5/v8pBbwVxcw7JUOs5f7zy', 'Ahmet Çiftçi', 'ahmet@ciftlik.com', NULL, 'https://tarla.omerozbek.com/uploads/avatars/avatar_5_1761441497.png', 1, NULL, '2025-10-30 17:03:50', '2025-10-25 22:54:29', 0, NULL, NULL, 'premium', '2025-11-28', 5, 100),
(6, 3, 'user', '$2y$10$d3BMl6gWyNZYZyWm6Jvr9eMx5pLC0ux5/v8pBbwVxcw7JUOs5f7zy', 'Mehmet Şoför', 'mehmet@ciftlik.com', NULL, NULL, 1, 5, '2025-10-30 17:02:05', '2025-10-25 22:54:29', 0, NULL, NULL, 'free', NULL, 1, 5),
(8, 2, 'dogukan', '$2y$10$oENZxTFWQMbeJArFBURVCuVjTsT2zi02kk6jly1HD3Dte6HHY9ew6', 'Doğukan Akkır', 'deneme@gmail.com', NULL, NULL, 1, 4, '2025-10-26 01:52:11', '2025-10-26 00:54:11', 0, NULL, NULL, 'free', NULL, 1, 8),
(9, 3, 'dogukan1', '$2y$10$fDh5V5gdM7lIgiCpaQ/TAuOOGJu0d1H4SUrXhu268AkWhoaTLEaBW', 'Doğukan Akkır1', 'deneme1@gmail.com', '+905061208474', 'https://tarla.omerozbek.com/uploads/avatars/avatar_9_1761448468.png', 1, 8, '2025-10-29 09:49:38', '2025-10-26 00:55:09', 0, NULL, NULL, 'free', NULL, 1, 5),
(10, 3, '123456', '$2y$10$1Oo6RZsv98xa1PFASOexjO3tSxh.PjHhbfj4.jJj/vZstbO5huZRu', 'ömer özbek', 'bytocix00122@gmail.com', '+905300427964', NULL, 1, 5, '2025-10-30 19:33:53', '2025-10-29 21:43:30', 0, NULL, NULL, 'free', NULL, 1, 5);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `user_location_logs`
--

CREATE TABLE `user_location_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `log_type` enum('manual_refresh','auto_track','periodic_log') DEFAULT 'manual_refresh',
  `speed` decimal(5,2) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `user_location_logs`
--

INSERT INTO `user_location_logs` (`id`, `user_id`, `latitude`, `longitude`, `log_type`, `speed`, `created_at`) VALUES
(1, 10, 41.57310000, 27.51750000, 'manual_refresh', 0.00, '2025-10-27 22:24:16'),
(2, 10, 41.57400000, 27.51800000, 'auto_track', 5.50, '2025-10-28 22:24:16'),
(3, 10, 41.57500000, 27.51900000, 'periodic_log', 3.20, '2025-10-29 10:24:16'),
(4, 10, 41.57600000, 27.52000000, 'manual_refresh', 0.00, '2025-10-29 16:24:16'),
(5, 10, 41.57700000, 27.52100000, 'auto_track', 7.80, '2025-10-29 19:24:16'),
(6, 10, 41.57800000, 27.52200000, 'periodic_log', 4.10, '2025-10-29 21:24:16'),
(7, 10, 41.57900000, 27.52300000, 'manual_refresh', 0.00, '2025-10-29 21:54:16');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `weather_data`
--

CREATE TABLE `weather_data` (
  `id` int(11) NOT NULL,
  `location` varchar(100) NOT NULL,
  `temperature` decimal(5,2) DEFAULT NULL,
  `humidity` decimal(5,2) DEFAULT NULL,
  `rainfall` decimal(6,2) DEFAULT NULL,
  `wind_speed` decimal(5,2) DEFAULT NULL,
  `weather_condition` varchar(50) DEFAULT NULL,
  `forecast_data` text DEFAULT NULL,
  `recorded_at` datetime NOT NULL,
  `source` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `work_types`
--

CREATE TABLE `work_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `work_types`
--

INSERT INTO `work_types` (`id`, `name`, `description`, `created_by`, `created_at`, `is_active`) VALUES
(10, 'Sürme', 'Tarla sürme işlemi', 5, '2025-10-29 20:48:20', 1),
(11, 'Tırmık', 'Tırmık çekme işlemi', 5, '2025-10-29 20:48:20', 1),
(12, 'Ekim', 'Tohum ekim işlemi', 5, '2025-10-29 20:48:20', 1),
(13, 'A İlaç Atma', 'A tipi ilaçlama', 5, '2025-10-29 20:48:20', 1),
(14, 'B İlaç Atma', 'B tipi ilaçlama', 5, '2025-10-29 20:48:20', 1),
(15, 'Gübreleme', 'Gübre atma işlemi', 5, '2025-10-29 20:48:20', 1),
(16, 'Biçme', 'Ürün biçme işlemi', 5, '2025-10-29 20:48:20', 1),
(17, 'Taşıma', 'Ürün taşıma işlemi', 5, '2025-10-29 20:48:20', 1),
(18, 'Sulama', 'Tarla sulama işlemi', 5, '2025-10-29 20:48:20', 1);

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `city_id` (`city_id`);

--
-- Tablo için indeksler `driver_logs`
--
ALTER TABLE `driver_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `field_id` (`field_id`),
  ADD KEY `task_id` (`task_id`);

--
-- Tablo için indeksler `farms`
--
ALTER TABLE `farms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Tablo için indeksler `farm_drivers`
--
ALTER TABLE `farm_drivers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `farm_id` (`farm_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Tablo için indeksler `fields`
--
ALTER TABLE `fields`
  ADD PRIMARY KEY (`id`),
  ADD KEY `farm_id` (`farm_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `product_group_id` (`product_group_id`);

--
-- Tablo için indeksler `field_coordinates`
--
ALTER TABLE `field_coordinates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `field_id` (`field_id`);

--
-- Tablo için indeksler `field_owners`
--
ALTER TABLE `field_owners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Tablo için indeksler `neighborhoods`
--
ALTER TABLE `neighborhoods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `district_id` (`district_id`);

--
-- Tablo için indeksler `operation_categories`
--
ALTER TABLE `operation_categories`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `operation_types`
--
ALTER TABLE `operation_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Tablo için indeksler `product_groups`
--
ALTER TABLE `product_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Tablo için indeksler `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Tablo için indeksler `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `field_id` (`field_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `operation_type_id` (`operation_type_id`);

--
-- Tablo için indeksler `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Tablo için indeksler `user_location_logs`
--
ALTER TABLE `user_location_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_location` (`user_id`,`created_at`);

--
-- Tablo için indeksler `weather_data`
--
ALTER TABLE `weather_data`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `work_types`
--
ALTER TABLE `work_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `cities`
--
ALTER TABLE `cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `districts`
--
ALTER TABLE `districts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `driver_logs`
--
ALTER TABLE `driver_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- Tablo için AUTO_INCREMENT değeri `farms`
--
ALTER TABLE `farms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `farm_drivers`
--
ALTER TABLE `farm_drivers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `fields`
--
ALTER TABLE `fields`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Tablo için AUTO_INCREMENT değeri `field_coordinates`
--
ALTER TABLE `field_coordinates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=182;

--
-- Tablo için AUTO_INCREMENT değeri `field_owners`
--
ALTER TABLE `field_owners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `neighborhoods`
--
ALTER TABLE `neighborhoods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `operation_categories`
--
ALTER TABLE `operation_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `operation_types`
--
ALTER TABLE `operation_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `product_groups`
--
ALTER TABLE `product_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Tablo için AUTO_INCREMENT değeri `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Tablo için AUTO_INCREMENT değeri `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Tablo için AUTO_INCREMENT değeri `user_location_logs`
--
ALTER TABLE `user_location_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Tablo için AUTO_INCREMENT değeri `weather_data`
--
ALTER TABLE `weather_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `work_types`
--
ALTER TABLE `work_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `districts`
--
ALTER TABLE `districts`
  ADD CONSTRAINT `districts_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`);

--
-- Tablo kısıtlamaları `driver_logs`
--
ALTER TABLE `driver_logs`
  ADD CONSTRAINT `driver_logs_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_logs_ibfk_2` FOREIGN KEY (`field_id`) REFERENCES `fields` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `driver_logs_ibfk_3` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `farms`
--
ALTER TABLE `farms`
  ADD CONSTRAINT `farms_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `farm_drivers`
--
ALTER TABLE `farm_drivers`
  ADD CONSTRAINT `farm_drivers_ibfk_1` FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`),
  ADD CONSTRAINT `farm_drivers_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `fields`
--
ALTER TABLE `fields`
  ADD CONSTRAINT `fields_ibfk_1` FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`),
  ADD CONSTRAINT `fields_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fields_ibfk_3` FOREIGN KEY (`product_group_id`) REFERENCES `product_groups` (`id`);

--
-- Tablo kısıtlamaları `field_coordinates`
--
ALTER TABLE `field_coordinates`
  ADD CONSTRAINT `field_coordinates_ibfk_1` FOREIGN KEY (`field_id`) REFERENCES `fields` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `field_owners`
--
ALTER TABLE `field_owners`
  ADD CONSTRAINT `field_owners_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `neighborhoods`
--
ALTER TABLE `neighborhoods`
  ADD CONSTRAINT `neighborhoods_ibfk_1` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`);

--
-- Tablo kısıtlamaları `operation_types`
--
ALTER TABLE `operation_types`
  ADD CONSTRAINT `operation_types_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `operation_categories` (`id`),
  ADD CONSTRAINT `operation_types_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `product_groups`
--
ALTER TABLE `product_groups`
  ADD CONSTRAINT `product_groups_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`field_id`) REFERENCES `fields` (`id`),
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`operation_type_id`) REFERENCES `operation_types` (`id`);

--
-- Tablo kısıtlamaları `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Tablo kısıtlamaları `user_location_logs`
--
ALTER TABLE `user_location_logs`
  ADD CONSTRAINT `user_location_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `work_types`
--
ALTER TABLE `work_types`
  ADD CONSTRAINT `work_types_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
