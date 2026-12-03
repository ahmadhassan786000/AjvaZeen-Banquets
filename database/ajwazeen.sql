-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 08:33 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ajwazeen`
--

-- --------------------------------------------------------

--
-- Table structure for table `banquets`
--

CREATE TABLE `banquets` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(80) NOT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `map_embed_url` varchar(500) DEFAULT NULL,
  `capacity` int(10) UNSIGNED NOT NULL,
  `min_guests` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `base_price` decimal(12,2) NOT NULL,
  `extra_hour_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rules_policies` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banquets`
--

INSERT INTO `banquets` (`id`, `name`, `description`, `address`, `city`, `latitude`, `longitude`, `map_embed_url`, `capacity`, `min_guests`, `base_price`, `extra_hour_charge`, `rules_policies`, `is_featured`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Grand Royal Hall', 'A grand ballroom with crystal chandeliers, a raised stage and a separate bridal suite. Ideal for large weddings and receptions that need space, elegance and a dramatic entrance.', 'Blue Area, Jinnah Avenue', 'Islamabad', 33.710300, 73.055100, NULL, 500, 100, 50000.00, 5000.00, 'Outside catering is not allowed.\r\nMusic must stop at 11:30 PM.\r\nDecoration setup access starts 3 hours before the event.\r\nNo open flames or confetti cannons inside the hall.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:42:20'),
(2, 'Elegant Pearl Hall', 'A refined mid-sized hall with pearl-white interiors, warm lighting and a spacious dance floor. Popular for weddings, engagements and corporate galas.', 'Saddar Road', 'Rawalpindi', 33.597800, 73.047900, NULL, 300, 80, 35000.00, 4000.00, 'Outside catering is not allowed.\r\nMusic must stop at 11:30 PM.\r\nDamage to property will be charged to the host.', 1, 'active', '2026-12-01 06:08:51', '2026-12-03 06:47:17'),
(3, 'Dream Crystal Hall', 'An intimate crystal-lit hall for engagements, mehndi nights and family celebrations with a cosy stage and bridal lounge.', 'Gulberg III, Main Boulevard', 'Lahore', 31.510500, 74.343000, NULL, 200, 50, 30000.00, 3500.00, 'Outside catering is not allowed.\r\nSetup access starts 2 hours before the event.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:41:22'),
(4, 'Lavender Garden Lawn', 'An open-air lawn surrounded by lavender hedges and fairy lights, with a covered stage and a banquet tent for backup. Best for evening weddings and mehndi events.', 'Park Road', 'Islamabad', 33.676600, 73.101900, NULL, 800, 150, 75000.00, 7000.00, 'Outdoor event - weather backup tent must be booked for monsoon months.\r\nMusic must stop at 11:30 PM.\r\nNo fireworks without written permission.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:44:11'),
(5, 'Golden Orchid Terrace', 'A rooftop terrace with golden accents and a skyline view, perfect for birthdays, anniversaries and small receptions.', 'Bahria Town, Phase 4', 'Rawalpindi', 33.521400, 73.119500, NULL, 120, 30, 22000.00, 2500.00, 'Smoking only in the designated corner.\r\nMusic must stop at 10:30 PM (residential area).', 0, 'active', '2026-12-01 06:08:51', '2026-12-03 06:47:20');

-- --------------------------------------------------------

--
-- Table structure for table `banquet_availability`
--

CREATE TABLE `banquet_availability` (
  `id` int(10) UNSIGNED NOT NULL,
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `blocked_date` date NOT NULL,
  `reason` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `banquet_categories`
--

CREATE TABLE `banquet_categories` (
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banquet_categories`
--

INSERT INTO `banquet_categories` (`banquet_id`, `category_id`) VALUES
(1, 1),
(1, 2),
(1, 5),
(1, 6),
(1, 7),
(2, 1),
(2, 2),
(2, 5),
(2, 6),
(2, 7),
(3, 2),
(3, 3),
(3, 4),
(3, 6),
(4, 1),
(4, 3),
(4, 6),
(5, 2),
(5, 4),
(5, 5),
(5, 6);

-- --------------------------------------------------------

--
-- Table structure for table `banquet_facilities`
--

CREATE TABLE `banquet_facilities` (
  `id` int(10) UNSIGNED NOT NULL,
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `facility_name` varchar(80) NOT NULL,
  `icon` varchar(40) DEFAULT 'bi-check2'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banquet_facilities`
--

INSERT INTO `banquet_facilities` (`id`, `banquet_id`, `facility_name`, `icon`) VALUES
(26, 3, 'Air Conditioning', 'bi-snow'),
(27, 3, 'Parking', 'bi-car-front'),
(28, 3, 'Bridal Suite', 'bi-gem'),
(29, 3, 'Stage', 'bi-easel'),
(30, 2, 'Air Conditioning', 'bi-snow'),
(31, 2, 'Parking', 'bi-car-front'),
(32, 2, 'Bridal Suite', 'bi-gem'),
(33, 2, 'Generator Backup', 'bi-lightning-charge'),
(34, 2, 'Stage', 'bi-easel'),
(35, 5, 'Rooftop View', 'bi-building'),
(36, 5, 'Parking', 'bi-car-front'),
(37, 5, 'Generator Backup', 'bi-lightning-charge'),
(38, 5, 'Wi-Fi', 'bi-wifi'),
(39, 1, 'Air Conditioning', 'bi-snow'),
(40, 1, 'Parking', 'bi-car-front'),
(41, 1, 'Bridal Suite', 'bi-gem'),
(42, 1, 'Generator Backup', 'bi-lightning-charge'),
(43, 1, 'Stage', 'bi-easel'),
(44, 1, 'Wi-Fi', 'bi-wifi'),
(51, 4, 'Open Air Lawn', 'bi-tree'),
(52, 4, 'Parking', 'bi-car-front'),
(53, 4, 'Generator Backup', 'bi-lightning-charge'),
(54, 4, 'Bridal Suite', 'bi-gem'),
(55, 4, 'Backup Tent', 'bi-umbrella'),
(56, 4, 'Stage', 'bi-easel');

-- --------------------------------------------------------

--
-- Table structure for table `banquet_images`
--

CREATE TABLE `banquet_images` (
  `id` int(10) UNSIGNED NOT NULL,
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banquet_images`
--

INSERT INTO `banquet_images` (`id`, `banquet_id`, `image_path`, `is_primary`, `sort_order`) VALUES
(16, 3, 'uploads/banquets/cc819f94002e947cb531f513.jpg', 1, 1),
(17, 2, 'uploads/banquets/6e43fb3caba235c58a97a252.jpg', 1, 1),
(18, 5, 'uploads/banquets/04cafcac663ca9e58902bee8.png', 1, 1),
(19, 1, 'uploads/banquets/cd97ffd00aaf0a382a0624cc.png', 1, 1),
(20, 4, 'uploads/banquets/4fecb03d6ced3ee44a8f13a5.jpg', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference` varchar(20) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `package_id` int(10) UNSIGNED DEFAULT NULL,
  `package_name` varchar(120) DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `guests` int(10) UNSIGNED NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(25) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `special_requirements` text DEFAULT NULL,
  `banquet_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `package_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `services_subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `services_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `convenience_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `advance_required` decimal(12,2) NOT NULL DEFAULT 0.00,
  `confirmed_amount` decimal(12,2) DEFAULT NULL,
  `status` enum('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `reference`, `user_id`, `banquet_id`, `category_id`, `package_id`, `package_name`, `event_date`, `start_time`, `end_time`, `guests`, `customer_name`, `customer_phone`, `customer_email`, `special_requirements`, `banquet_total`, `package_charge`, `services_subtotal`, `discount_amount`, `services_total`, `convenience_total`, `total_amount`, `advance_required`, `confirmed_amount`, `status`, `cancellation_reason`, `created_at`, `updated_at`) VALUES
(1, 'AZ26120177299', 4, 3, 1, NULL, NULL, '2026-12-05', '18:00:00', '22:00:00', 134, 'Anni', '03250794101', 'user@gmail.com', '', 33000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 33000.00, 9900.00, NULL, 'cancelled', '', '2026-12-01 09:58:54', '2026-12-01 10:08:29'),
(2, 'AZ261201C00F9', 5, 3, 1, NULL, NULL, '2026-12-05', '18:00:00', '23:00:00', 135, 'shaida', '03250794101', 'user1@gmail.com', '', 33000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 33000.00, 9900.00, 33000.00, 'confirmed', NULL, '2026-12-01 09:59:25', '2026-12-01 10:00:41'),
(3, 'AZ261201A3408', 4, 1, 2, NULL, NULL, '2026-12-06', '18:00:00', '23:00:00', 345, 'Anni', '03250794101', 'user@gmail.com', '', 50000.00, 0.00, 761000.00, 38050.00, 722950.00, 453.00, 773403.00, 386702.00, 773403.00, 'cancelled', NULL, '2026-12-01 10:23:49', '2026-12-02 08:04:13'),
(4, 'AZ261201A023A', 4, 4, 6, NULL, NULL, '2026-12-08', '18:00:00', '23:00:00', 234, 'Anni', '03250794101', 'user@gmail.com', '', 75000.00, 0.00, 0.00, 0.00, 0.00, 9500.00, 84500.00, 42250.00, 84500.00, 'completed', NULL, '2026-12-01 10:26:02', '2026-12-02 07:45:34'),
(5, 'AZ2612023260A', 4, 3, 5, NULL, NULL, '2026-12-06', '18:00:00', '23:00:00', 154, 'Anni', '03250794101', 'user@gmail.com', '', 30000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 30000.00, 15000.00, NULL, 'rejected', 'this day is busy for vip movements.', '2026-12-02 11:40:26', '2026-12-02 11:40:58'),
(6, 'AZ261202B5B11', 4, 1, 4, NULL, NULL, '2026-12-11', '18:00:00', '23:00:00', 324, 'Anni', '03250794101', 'user@gmail.com', '', 50000.00, 0.00, 0.00, 0.00, 0.00, 170.00, 50170.00, 25085.00, NULL, 'pending', NULL, '2026-12-02 11:42:50', '2026-12-03 07:18:24'),
(7, 'AZ261202E8E4E', 4, 1, 5, NULL, NULL, '2026-12-09', '18:00:00', '23:00:00', 453, 'Anni', '03250794101', 'user@gmail.com', '', 50000.00, 0.00, 0.00, 0.00, 0.00, 150.00, 50150.00, 25075.00, NULL, 'rejected', NULL, '2026-12-02 12:01:42', '2026-12-03 06:46:03'),
(8, 'AZ26120366AB6', 4, 1, 3, 4, 'Birthday Package', '2026-12-17', '18:00:00', '23:00:00', 345, 'Anni', '03250794101', 'user@gmail.com', '', 50000.00, 424500.00, 35000.00, 0.00, 35000.00, 200.00, 509700.00, 254850.00, 509700.00, 'completed', NULL, '2026-12-03 06:49:00', '2026-12-03 07:12:34'),
(9, 'AZ261203F1E26', 4, 1, 4, NULL, NULL, '2026-12-18', '18:00:00', '23:00:00', 424, 'Anni', '03250794101', 'user@gmail.com', '', 50000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 50000.00, 25000.00, 80000.00, 'completed', NULL, '2026-12-03 06:57:57', '2026-12-03 07:10:16');

-- --------------------------------------------------------

--
-- Table structure for table `booking_convenience_services`
--

CREATE TABLE `booking_convenience_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `convenience_id` int(10) UNSIGNED DEFAULT NULL,
  `service_name` varchar(120) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_quotation` tinyint(1) NOT NULL DEFAULT 0,
  `instructions` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_convenience_services`
--

INSERT INTO `booking_convenience_services` (`id`, `booking_id`, `convenience_id`, `service_name`, `quantity`, `unit_price`, `line_total`, `is_quotation`, `instructions`, `status`, `admin_note`, `created_at`) VALUES
(1, 3, 1, 'Transportation', 1, 453.00, 453.00, 1, NULL, 'cancelled', NULL, '2026-12-01 10:23:49'),
(2, 3, 2, 'Guest Accommodation', 1, 0.00, 0.00, 1, NULL, 'cancelled', NULL, '2026-12-01 10:23:49'),
(3, 4, 1, 'Transportation', 5, 1000.00, 5000.00, 1, NULL, 'completed', NULL, '2026-12-01 10:26:02'),
(4, 4, 2, 'Guest Accommodation', 3, 1500.00, 4500.00, 1, NULL, 'completed', NULL, '2026-12-01 10:26:02'),
(5, 6, 1, 'Transportation', 5, 34.00, 170.00, 1, NULL, 'cancelled', NULL, '2026-12-02 11:42:50'),
(6, 6, 2, 'Guest Accommodation', 12, 0.00, 0.00, 1, NULL, 'cancelled', NULL, '2026-12-02 11:42:50'),
(7, 7, 1, 'Transportation', 4, 0.00, 0.00, 1, NULL, 'cancelled', 'Booking cancelled', '2026-12-02 12:01:42'),
(8, 7, 3, 'Invitation Cards', 1, 150.00, 150.00, 0, NULL, 'cancelled', 'Booking cancelled', '2026-12-02 12:01:42'),
(9, 8, 1, 'Transportation', 1, 200.00, 200.00, 1, NULL, 'approved', NULL, '2026-12-03 06:49:00');

-- --------------------------------------------------------

--
-- Table structure for table `booking_services`
--

CREATE TABLE `booking_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED DEFAULT NULL,
  `service_name` varchar(120) NOT NULL,
  `category_name` varchar(80) DEFAULT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `source` enum('custom','package') NOT NULL DEFAULT 'custom'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_services`
--

INSERT INTO `booking_services` (`id`, `booking_id`, `service_id`, `service_name`, `category_name`, `quantity`, `unit_price`, `line_total`, `source`) VALUES
(1, 3, 2, 'Premium Menu', 'Catering', 345, 1800.00, 621000.00, 'custom'),
(2, 3, 4, 'Classic Floral Decoration', 'Decoration', 1, 40000.00, 40000.00, 'custom'),
(3, 3, 7, 'Premium Photography', 'Photography', 1, 55000.00, 55000.00, 'custom'),
(4, 3, 13, 'Royal Stage', 'Stage Setup', 1, 45000.00, 45000.00, 'custom'),
(5, 8, 1, 'Standard Menu', '', 1, 0.00, 0.00, 'package'),
(6, 8, 4, 'Classic Floral Decoration', '', 1, 0.00, 0.00, 'package'),
(7, 8, 10, 'Standard Sound System', '', 1, 0.00, 0.00, 'package'),
(8, 8, 8, 'Highlights Videography', 'Videography', 1, 35000.00, 35000.00, 'custom');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `description`, `image`, `status`, `created_at`) VALUES
(1, 'Nursing', 'Access professional nursing care for health monitoring, medication assistance, wound care, and other nursing needs. Services are provided by qualified healthcare professionals according to individual care requirements.', 'uploads/services/ce22bc8a4350b73fc266aecf2ce769c1.jpg', 'Active', '2026-10-13 06:22:25'),
(2, 'Personal Assistance', 'Get reliable support with daily activities, personal tasks, mobility, and household needs. Our assistance services help individuals maintain their independence, comfort, and quality of life.', 'uploads/services/521ddc9db6cc149605e5dadc51c7f2c7.jpg', 'Active', '2026-10-13 06:22:38'),
(3, 'Daily Care', 'Receive compassionate and personalized care for elderly individuals and people who need extra support in their daily lives. Our care services focus on comfort, dignity, safety, and overall well-being.', 'uploads/services/fcc62df7b5dfd064abae23875b4cc9f9.jpg', 'Active', '2026-10-14 06:55:42'),
(4, 'Grocery & Shopping', 'Help with grocery shopping, purchasing essentials, and running errands.', 'uploads/services/70c102a203bbb15b50cb65da6ece2519.jpg', 'Active', '2026-10-19 10:20:53'),
(5, 'Transportation Assistance', 'Assistance with travelling to hospitals, appointments, and essential destinations.', 'uploads/services/4eb92aed6dd5a8b7c1bca91033cb88e4.jpg', 'Active', '2026-10-19 10:23:01'),
(6, 'Meal Preparation', 'Assistance with preparing meals and arranging food according to client needs.', 'uploads/services/4fd68843fe21930685cb444de2034f57.jpg', 'Active', '2026-10-19 10:24:19');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference` varchar(20) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `category` enum('booking','payment','service','banquet','staff','other') NOT NULL DEFAULT 'other',
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `subject` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `status` enum('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','resolved') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `convenience_services`
--

CREATE TABLE `convenience_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(40) DEFAULT 'bi-stars',
  `pricing_type` enum('fixed','quotation') NOT NULL DEFAULT 'fixed',
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_label` varchar(40) DEFAULT 'unit',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `convenience_services`
--

INSERT INTO `convenience_services` (`id`, `name`, `description`, `icon`, `pricing_type`, `price`, `unit_label`, `is_active`) VALUES
(1, 'Transportation', 'Guest and bridal transport by coaster, bus or luxury car. The price depends on distance, vehicles and timing, so our team prepares a quotation for you.', 'bi-bus-front', 'quotation', 0.00, 'vehicle', 1),
(2, 'Guest Accommodation', 'Hotel rooms for out-of-town guests. The price depends on hotel, nights and rooms, so our team prepares a quotation for you.', 'bi-building', 'quotation', 0.00, 'room', 1),
(3, 'Invitation Cards', 'Designed and printed wedding or event invitation cards with envelopes.', 'bi-envelope-paper-heart', 'fixed', 150.00, 'card', 1),
(4, 'Makeup Services', 'Professional bridal or party makeup and hairstyling session.', 'bi-brush', 'fixed', 25000.00, 'session', 1),
(5, 'Additional Event Equipment', 'Extra equipment sets such as red carpet, standing tables or LED screens.', 'bi-box-seam', 'fixed', 2500.00, 'set', 1);

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `user_id`, `booking_id`, `subject`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 3, 'Booking AZ261201A3408', 'open', '2026-12-02 07:22:49', '2026-12-02 07:24:29'),
(2, 4, NULL, 'General question', 'open', '2026-12-02 07:26:09', '2026-12-03 06:45:51');

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `is_active`) VALUES
(1, 'Wedding', 1),
(2, 'Engagement', 1),
(3, 'Mehndi', 1),
(4, 'Birthday', 1),
(5, 'Corporate Event', 1),
(6, 'Anniversary', 1),
(7, 'Other', 1);

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `provider_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `provider_id`, `created_at`) VALUES
(8, 3, 1, '2026-10-13 11:35:31'),
(9, 7, 2, '2026-10-15 09:58:00');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `banquet_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','hidden') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `booking_id`, `user_id`, `banquet_id`, `rating`, `review`, `image`, `status`, `created_at`) VALUES
(1, 4, 4, 4, 3, 'this is very outstanding .', NULL, 'approved', '2026-12-03 07:05:34');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `sender_role` enum('customer','admin') NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `sender_role`, `body`, `is_read`, `created_at`) VALUES
(1, 1, 4, 'customer', 'hy', 1, '2026-12-02 07:22:49'),
(2, 1, 4, 'customer', 'abi tk ap ny myri booking confirm q ni ki ??', 1, '2026-12-02 07:23:26'),
(3, 1, 3, 'admin', 'acha ma isi pr kaam kr rha hoo ma dykhta hoo', 1, '2026-12-02 07:24:15'),
(4, 1, 4, 'customer', 'ok kb tk or kitna time lagy gaa ??', 1, '2026-12-02 07:24:29'),
(5, 2, 4, 'customer', 'ye myra general message hy', 1, '2026-12-02 07:26:09'),
(6, 2, 3, 'admin', 'ok', 1, '2026-12-03 06:45:51');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `type` enum('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link`, `type`, `is_read`, `created_at`) VALUES
(2, 3, 'Welcome to AjwaZeen Banquets', 'Your account is ready. Explore banquets and plan your first event.', 'customer/banquets', 'success', 0, '2026-12-01 08:24:30'),
(3, 4, 'Welcome to AjwaZeen Banquets', 'Your account is ready. Explore banquets and plan your first event.', 'customer/banquets', 'success', 0, '2026-12-01 08:27:12'),
(4, 5, 'Welcome to AjwaZeen Banquets', 'Your account is ready. Explore banquets and plan your first event.', 'customer/banquets', 'success', 0, '2026-12-01 09:57:26'),
(5, 3, 'New reservation request', 'AZ26120177299 - Dream Crystal Hall on Sat, 05 Dec 2026 by Anni', 'admin/booking/1', 'info', 0, '2026-12-01 09:58:54'),
(6, 4, 'Reservation submitted', 'Your request AZ26120177299 is pending review. We will confirm it soon.', 'customer/booking/1', 'success', 0, '2026-12-01 09:58:54'),
(7, 3, 'New reservation request', 'AZ261201C00F9 - Dream Crystal Hall on Sat, 05 Dec 2026 by shaida', 'admin/booking/2', 'info', 0, '2026-12-01 09:59:25'),
(8, 5, 'Reservation submitted', 'Your request AZ261201C00F9 is pending review. We will confirm it soon.', 'customer/booking/2', 'success', 0, '2026-12-01 09:59:25'),
(9, 5, 'Booking confirmed', 'Your booking AZ261201C00F9 is confirmed. Please pay the advance to secure it.', 'customer/booking/2', 'success', 0, '2026-12-01 10:00:41'),
(10, 3, 'Booking cancelled', 'AZ26120177299 was cancelled by Anni', 'admin/booking/1', 'warning', 0, '2026-12-01 10:08:29'),
(11, 4, 'Booking cancelled', 'Your booking AZ26120177299 has been cancelled.', 'customer/booking/1', 'info', 0, '2026-12-01 10:08:29'),
(12, 3, 'New reservation request', 'AZ261201A3408 - Grand Royal Hall on Sun, 06 Dec 2026 by Anni', 'admin/booking/3', 'info', 0, '2026-12-01 10:23:49'),
(13, 4, 'Reservation submitted', 'Your request AZ261201A3408 is pending review. We will confirm it soon.', 'customer/booking/3', 'success', 0, '2026-12-01 10:23:49'),
(14, 3, 'New reservation request', 'AZ261201A023A - Lavender Garden Lawn on Tue, 08 Dec 2026 by Anni', 'admin/booking/4', 'info', 0, '2026-12-01 10:26:03'),
(15, 4, 'Reservation submitted', 'Your request AZ261201A023A is pending review. We will confirm it soon.', 'customer/booking/4', 'success', 0, '2026-12-01 10:26:03'),
(16, 4, 'Service request pending', 'Transportation for AZ261201A023A is pending. Quoted: Rs. 5,000', 'customer/booking/4', 'success', 0, '2026-12-01 10:30:41'),
(17, 4, 'Service request pending', 'Guest Accommodation for AZ261201A023A is pending. Quoted: Rs. 4,500', 'customer/booking/4', 'success', 0, '2026-12-01 10:30:55'),
(18, 4, 'Service request pending', 'Transportation for AZ261201A023A is pending. Quoted: Rs. 5,000', 'customer/booking/4', 'success', 0, '2026-12-01 10:31:08'),
(19, 4, 'Service request approved', 'Transportation for AZ261201A023A is approved. Quoted: Rs. 5,000', 'customer/booking/4', 'success', 0, '2026-12-01 10:31:13'),
(20, 4, 'Service request pending', 'Guest Accommodation for AZ261201A023A is pending. Quoted: Rs. 4,500', 'customer/booking/4', 'success', 0, '2026-12-01 10:31:16'),
(21, 4, 'Service request pending', 'Guest Accommodation for AZ261201A023A is pending. Quoted: Rs. 4,500', 'customer/booking/4', 'success', 0, '2026-12-01 10:31:17'),
(22, 4, 'Service request approved', 'Guest Accommodation for AZ261201A023A is approved. Quoted: Rs. 4,500', 'customer/booking/4', 'success', 0, '2026-12-01 10:31:19'),
(23, 4, 'Booking confirmed', 'Your booking AZ261201A023A is confirmed. Please pay the advance to secure it.', 'customer/booking/4', 'success', 0, '2026-12-01 10:40:02'),
(24, 4, 'Service request completed', 'Transportation for AZ261201A023A is completed. Quoted: Rs. 5,000', 'customer/booking/4', 'success', 0, '2026-12-01 11:04:13'),
(25, 4, 'Service request completed', 'Guest Accommodation for AZ261201A023A is completed. Quoted: Rs. 4,500', 'customer/booking/4', 'success', 0, '2026-12-01 11:04:17'),
(26, 3, 'New message', 'Anni: Booking AZ261201A3408', 'admin/messages/1', 'info', 0, '2026-12-02 07:22:49'),
(27, 4, 'New message from support', 'acha ma isi pr kaam kr rha hoo ma dykhta hoo', 'customer/messages/1', 'info', 0, '2026-12-02 07:24:15'),
(28, 3, 'New reply', 'Anni sent a message', 'admin/messages/1', 'info', 0, '2026-12-02 07:24:29'),
(29, 3, 'New message', 'Anni: General question', 'admin/messages/2', 'info', 0, '2026-12-02 07:26:09'),
(30, 3, 'Payment submitted', 'Rs. 42,250 (bank_transfer) for AZ261201A023A awaits verification', 'admin/payments', 'info', 0, '2026-12-02 07:42:30'),
(31, 4, 'Payment verified', 'Rs. 42,250 for AZ261201A023A was verified.', 'customer/payments?booking=4', 'success', 0, '2026-12-02 07:43:34'),
(32, 3, 'Payment submitted', 'Rs. 42,250 (bank_transfer) for AZ261201A023A awaits verification', 'admin/payments', 'info', 0, '2026-12-02 07:48:48'),
(33, 4, 'Payment verified', 'Rs. 42,250 for AZ261201A023A was verified. Note: payment is completed', 'customer/payments?booking=4', 'success', 0, '2026-12-02 07:49:48'),
(34, 3, 'Payment submitted', 'Rs. 772,945 (bank_transfer) for AZ261201A3408 awaits verification', 'admin/payments', 'info', 0, '2026-12-02 07:52:44'),
(35, 4, 'Payment rejected', 'Rs. 772,945 for AZ261201A3408 was rejected. Note: you enter fake documents', 'customer/payments?booking=3', 'danger', 0, '2026-12-02 07:53:38'),
(36, 3, 'Payment submitted', 'Rs. 772,945 (bank_transfer) for AZ261201A3408 awaits verification', 'admin/payments', 'info', 0, '2026-12-02 07:54:21'),
(37, 4, 'Payment verified', 'Rs. 772,945 for AZ261201A3408 was verified. Note: payment is completed', 'customer/payments?booking=3', 'success', 0, '2026-12-02 07:56:04'),
(38, 4, 'Cash payment recorded', 'Rs. 3 received for AZ261201A3408.', 'customer/payments?booking=3', 'success', 1, '2026-12-02 07:57:23'),
(39, 4, 'Booking confirmed', 'Your booking AZ261201A3408 is confirmed. Please pay the advance to secure it.', 'customer/booking/3', 'success', 0, '2026-12-02 07:58:35'),
(40, 4, 'Booking cancelled', 'Your booking AZ261201A3408 was cancelled.', 'customer/booking/3', 'warning', 1, '2026-12-02 07:59:17'),
(41, 4, 'Service request approved', 'Transportation for AZ261201A3408 is approved. Quoted: Rs. 453', 'customer/booking/3', 'success', 0, '2026-12-02 08:04:13'),
(42, 4, 'Service request pending', 'Guest Accommodation for AZ261201A3408 is pending.', 'customer/booking/3', 'success', 0, '2026-12-02 09:24:40'),
(43, 3, 'New reservation request', 'AZ2612023260A - Dream Crystal Hall on Sun, 06 Dec 2026 by Anni', 'admin/booking/5', 'info', 0, '2026-12-02 11:40:26'),
(44, 4, 'Reservation submitted', 'Your request AZ2612023260A is pending review. We will confirm it soon.', 'customer/booking/5', 'success', 0, '2026-12-02 11:40:26'),
(45, 4, 'Booking rejected', 'Your booking AZ2612023260A could not be accepted. Reason: this day is busy for vip movements.', 'customer/booking/5', 'warning', 0, '2026-12-02 11:40:58'),
(46, 3, 'New reservation request', 'AZ261202B5B11 - Grand Royal Hall on Fri, 11 Dec 2026 by Anni', 'admin/booking/6', 'info', 0, '2026-12-02 11:42:50'),
(47, 4, 'Reservation submitted', 'Your request AZ261202B5B11 is pending review. We will confirm it soon.', 'customer/booking/6', 'success', 0, '2026-12-02 11:42:50'),
(48, 4, 'Booking rejected', 'Your booking AZ261202B5B11 could not be accepted.', 'customer/booking/6', 'warning', 0, '2026-12-02 11:43:58'),
(49, 4, 'Service request pending', 'Transportation for AZ261202B5B11 is pending.', 'customer/booking/6', 'success', 0, '2026-12-02 11:44:10'),
(50, 4, 'Service request pending', 'Transportation for AZ261202B5B11 is pending. Quoted: Rs. 170', 'customer/booking/6', 'success', 0, '2026-12-02 11:44:21'),
(51, 4, 'Service request approved', 'Transportation for AZ261202B5B11 is approved. Quoted: Rs. 170', 'customer/booking/6', 'success', 0, '2026-12-02 11:44:24'),
(52, 3, 'New reservation request', 'AZ261202E8E4E - Grand Royal Hall on Wed, 09 Dec 2026 by Anni', 'admin/booking/7', 'info', 0, '2026-12-02 12:01:42'),
(53, 4, 'Reservation submitted', 'Your request AZ261202E8E4E is pending review. We will confirm it soon.', 'customer/booking/7', 'success', 0, '2026-12-02 12:01:42'),
(54, 4, 'New message from support', 'ok', 'customer/messages/2', 'info', 0, '2026-12-03 06:45:51'),
(55, 4, 'Booking rejected', 'Your booking AZ261202E8E4E could not be accepted.', 'customer/booking/7', 'warning', 0, '2026-12-03 06:46:03'),
(56, 3, 'New reservation request', 'AZ26120366AB6 - Grand Royal Hall on Thu, 17 Dec 2026 by Anni', 'admin/booking/8', 'info', 0, '2026-12-03 06:49:00'),
(57, 4, 'Reservation submitted', 'Your request AZ26120366AB6 is pending review. We will confirm it soon.', 'customer/booking/8', 'success', 0, '2026-12-03 06:49:00'),
(58, 3, 'Payment submitted', 'Rs. 254,750 (bank_transfer) for AZ26120366AB6 awaits verification', 'admin/payments', 'info', 0, '2026-12-03 06:50:02'),
(59, 4, 'Booking confirmed', 'Your booking AZ26120366AB6 is confirmed. Please pay the advance to secure it.', 'customer/booking/8', 'success', 0, '2026-12-03 06:50:41'),
(60, 4, 'Service request approved', 'Transportation for AZ26120366AB6 is approved. Quoted: Rs. 200', 'customer/booking/8', 'success', 0, '2026-12-03 06:55:20'),
(61, 3, 'New reservation request', 'AZ261203F1E26 - Grand Royal Hall on Fri, 18 Dec 2026 by Anni', 'admin/booking/9', 'info', 0, '2026-12-03 06:57:57'),
(62, 4, 'Reservation submitted', 'Your request AZ261203F1E26 is pending review. We will confirm it soon.', 'customer/booking/9', 'success', 0, '2026-12-03 06:57:57'),
(63, 3, 'Refund details received', 'AZ261201A3408: Anni sent bank details for a refund of Rs. 772,948.', 'admin/payments?booking=3', 'info', 0, '2026-12-03 06:59:12'),
(64, 4, 'Refund sent', 'Rs. 772,948 for AZ261201A3408 was returned to you (ref: 3464236).', 'customer/payments?booking=3', 'success', 0, '2026-12-03 07:00:20'),
(65, 4, 'Payment verified', 'Rs. 254,750 for AZ26120366AB6 was verified.', 'customer/payments?booking=8', 'success', 0, '2026-12-03 07:00:59'),
(66, 4, 'Booking confirmed', 'Your booking AZ261203F1E26 is confirmed. You can now pay the advance (Rs. 25,000) in Payments to secure it.', 'customer/payments?booking=9', 'success', 0, '2026-12-03 07:01:34'),
(67, 3, 'New review to moderate', 'Anni rated 3/5 for AZ261201A023A', 'admin/feedback', 'info', 0, '2026-12-03 07:05:34'),
(68, 4, 'Review approved', 'Your review is now visible on the banquet page. Thank you!', 'customer/feedback', 'success', 0, '2026-12-03 07:06:58');

-- --------------------------------------------------------

--
-- Table structure for table `package_services`
--

CREATE TABLE `package_services` (
  `package_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `package_services`
--

INSERT INTO `package_services` (`package_id`, `service_id`, `quantity`) VALUES
(1, 1, 1),
(1, 4, 1),
(1, 10, 1),
(2, 2, 1),
(2, 5, 1),
(2, 6, 1),
(2, 11, 1),
(2, 12, 1),
(3, 3, 1),
(3, 5, 1),
(3, 7, 1),
(3, 9, 1),
(3, 11, 1),
(3, 13, 1),
(3, 15, 1),
(4, 1, 1),
(4, 4, 1),
(4, 10, 1),
(5, 2, 1),
(5, 4, 1),
(5, 6, 1),
(5, 14, 1);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('cash','bank_transfer') NOT NULL,
  `transaction_ref` varchar(80) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `user_id`, `amount`, `method`, `transaction_ref`, `receipt_path`, `notes`, `status`, `admin_note`, `verified_by`, `verified_at`, `created_at`) VALUES
(1, 4, 4, 42250.00, 'bank_transfer', '4536254724', 'uploads/payments/0097204201f88ba8df8b3449.jpg', '', 'verified', NULL, 3, '2026-12-02 12:43:34', '2026-12-02 07:42:30'),
(2, 4, 4, 42250.00, 'bank_transfer', '657848876', 'uploads/payments/cdde825f2c75f0b4d3cf1015.jpg', '', 'verified', 'payment is completed', 3, '2026-12-02 12:49:48', '2026-12-02 07:48:48'),
(3, 3, 4, 772945.00, 'bank_transfer', '3543642245', 'uploads/payments/687d28826458152eb457de75.jpg', '', 'rejected', 'you enter fake documents', 3, '2026-12-02 12:53:38', '2026-12-02 07:52:44'),
(4, 3, 4, 772945.00, 'bank_transfer', '452652624', 'uploads/payments/98c246dc96f97ed5846194b7.jpg', '', 'verified', 'payment is completed', 3, '2026-12-02 12:56:04', '2026-12-02 07:54:21'),
(5, 3, 4, 3.00, 'cash', NULL, NULL, 'it is received in cash form', 'verified', NULL, 3, '2026-12-02 12:57:23', '2026-12-02 07:57:23'),
(6, 8, 4, 254750.00, 'bank_transfer', '345264452', 'uploads/payments/c580ad63bcdfdfb77791aaf8.jpg', '', 'verified', NULL, 3, '2026-12-03 12:00:59', '2026-12-03 06:50:02');

-- --------------------------------------------------------

--
-- Table structure for table `providers`
--

CREATE TABLE `providers` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `location` varchar(190) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `verification_status` enum('Not Submitted','Pending','Approved','Rejected') NOT NULL DEFAULT 'Not Submitted',
  `verification_note` varchar(500) DEFAULT NULL,
  `account_status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `providers`
--

INSERT INTO `providers` (`id`, `user_id`, `name`, `email`, `phone`, `location`, `photo`, `bio`, `skills`, `verification_status`, `verification_note`, `account_status`, `created_at`) VALUES
(1, 2, 'Ahmad Hassan', 'provider@gmail.com', '03250794101', 'sahiwal', 'uploads/providers/d194dbe11f3317bc74f0ee7b9c7087bc.jpg', 'A developer biodata is a short, structured document that lists your personal details, skills, education, and work experience, often used for job applications and professional profiles.', 'deveolper', 'Approved', NULL, 'Active', '2026-10-13 06:23:07'),
(2, 5, 'arslan', 'provider2@gmail.com', '03245893453', 'lahore', 'uploads/providers/939e017744d69b33209f68d022e17887.webp', 'just  a demo id for teting.', 'care , assitance', 'Approved', NULL, 'Active', '2026-10-14 07:45:52'),
(3, 6, 'hamza', 'provider3@gmail.com', '03335647823', 'okara', NULL, 'A nursing bio is a professional summary that highlights your education, experience, skills, and personal qualities, helping you present yourself effectively to employers, colleagues, or patients.', 'nursing', 'Approved', NULL, 'Active', '2026-10-14 08:00:06'),
(4, 14, 'islam', 'islam@gmail.com', NULL, NULL, NULL, NULL, NULL, 'Approved', NULL, 'Active', '2026-10-19 07:04:57'),
(5, 15, 'imran', 'imran@gmail.com', NULL, NULL, NULL, NULL, NULL, 'Approved', NULL, 'Active', '2026-10-19 07:05:28'),
(6, 16, 'salman', 'salman@gmail.com', NULL, NULL, NULL, NULL, NULL, 'Approved', NULL, 'Active', '2026-10-19 07:05:52'),
(7, 17, 'kashif', 'kashif@gmail.com', NULL, NULL, NULL, NULL, NULL, 'Rejected', NULL, 'Active', '2026-10-19 08:03:40'),
(8, 18, 'umer', 'umer@gmail.com', NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, 'Inactive', '2026-10-19 08:09:51');

-- --------------------------------------------------------

--
-- Table structure for table `provider_categories`
--

CREATE TABLE `provider_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `provider_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_categories`
--

INSERT INTO `provider_categories` (`id`, `provider_id`, `category_id`) VALUES
(1, 1, 1),
(2, 1, 2),
(4, 2, 3),
(5, 3, 1),
(8, 4, 2),
(10, 5, 1),
(9, 6, 3),
(11, 7, 2);

-- --------------------------------------------------------

--
-- Table structure for table `provider_documents`
--

CREATE TABLE `provider_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `provider_id` int(10) UNSIGNED NOT NULL,
  `document_type` varchar(80) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `verification_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_documents`
--

INSERT INTO `provider_documents` (`id`, `provider_id`, `document_type`, `document_path`, `verification_status`, `uploaded_at`) VALUES
(1, 1, 'Experience Certificate', 'uploads/documents/00bc80b0b72503e8b670e6809091de04.jpg', 'Approved', '2026-10-15 11:10:06'),
(2, 1, 'Other', 'uploads/documents/640813699ed9f4a37d02e7860195af02.png', 'Approved', '2026-10-15 11:10:14');

-- --------------------------------------------------------

--
-- Table structure for table `provider_offerings`
--

CREATE TABLE `provider_offerings` (
  `id` int(10) UNSIGNED NOT NULL,
  `provider_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `availability` varchar(255) DEFAULT NULL,
  `experience` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_offerings`
--

INSERT INTO `provider_offerings` (`id`, `provider_id`, `category_id`, `title`, `description`, `price`, `availability`, `experience`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Post-Surgery Assistance', 'this is first serice form me', 2000.00, 'Mon-Fri, 9 AM - 5 PM', '2 year', '2026-10-13 06:25:06', '2026-10-19 10:14:42'),
(2, 1, 2, 'Household Support', NULL, 50000.00, 'Mon-Fri, 9 AM - 5 PM', '3 year', '2026-10-13 06:25:23', '2026-10-19 10:14:25'),
(3, 1, 1, 'Disability Support Service', 'i ma fantastic in this service.', 3000.00, 'Mon-Friday_Any-Time', '1 year', '2026-10-14 06:49:23', '2026-10-19 10:14:12'),
(4, 2, 3, 'physiotherapy', 'Dr. Yawar Hussain has the following degrees: DPT (Doctor of Physical Therapy), Postgraduate Diploma In Pain Management', 7000.00, 'Mon-Friday_Any-Time', '3 years', '2026-10-14 07:49:22', '2026-10-14 07:49:22'),
(5, 3, 1, 'overnight care', 'Overnight care services provide a range of support to ensure the safety and comfort of individuals, particularly seniors or those with health challenges.', 8000.00, 'Mon-Friday_Any-Time', '8 yeas', '2026-10-14 08:03:11', '2026-10-14 08:03:11'),
(7, 1, 1, 'Fall prevention and safety monitoring', 'Fall prevention and safety monitoring involve identifying fall risks, reducing hazards, and using trained personnel or systems to protect individuals—especially patients, older adults, and workers—from fall-related injuries.', 5500.00, 'mondy-friday', '2 years', '2026-10-19 05:53:43', '2026-10-19 07:44:08'),
(8, 4, 2, 'Companion Service', 'Companionship, conversation, and emotional support for clients.', 1000.00, 'Mon-Fri, 9 AM - 5 PM', '2 year', '2026-10-19 07:15:40', '2026-10-19 07:15:40'),
(9, 6, 3, 'Patient Care at Home', 'Assistance with patient comfort, mobility, and daily care needs.', 2500.00, 'Mon-Fri, 9 AM - 5 PM', '3 year', '2026-10-19 07:18:01', '2026-10-19 07:18:01'),
(10, 5, 1, 'Basic Nursing Care', 'Basic nursing assistance and routine patient care at home.', 1500.00, 'Mon-Fri, 9 AM - 5 PM', '4 years', '2026-10-19 07:19:04', '2026-10-19 07:19:04'),
(11, 7, 2, 'Dily Activity Help', NULL, 1700.00, NULL, '4 years', '2026-10-19 08:05:10', '2026-10-19 08:05:10');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `provider_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `booking_id`, `user_id`, `provider_id`, `rating`, `review`, `created_at`) VALUES
(1, 2, 3, 1, 3, 'average', '2026-10-13 07:37:22'),
(2, 1, 3, 1, 5, 'good', '2026-10-13 07:37:29'),
(3, 25, 13, 1, 3, 'trusted person and more caring services.', '2026-10-19 05:59:02'),
(4, 10, 3, 3, 4, 'nice service', '2026-10-19 07:02:56'),
(5, 13, 3, 2, 2, 'average servie', '2026-10-19 07:03:10'),
(6, 31, 3, 1, 5, 'excellent', '2026-10-19 07:03:29'),
(7, 35, 3, 6, 3, 'woh good services', '2026-10-19 08:02:02'),
(8, 34, 3, 5, 3, 'descipline services', '2026-10-19 08:02:23'),
(9, 33, 3, 4, 2, 'average but not fantastic services', '2026-10-19 08:02:49');

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `status` enum('awaiting_details','requested','refunded','rejected') NOT NULL DEFAULT 'awaiting_details',
  `account_title` varchar(120) DEFAULT NULL,
  `bank_name` varchar(120) DEFAULT NULL,
  `account_number` varchar(60) DEFAULT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `customer_note` varchar(250) DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `refund_reference` varchar(80) DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `admin_note` varchar(250) DEFAULT NULL,
  `processed_by` int(10) UNSIGNED DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `booking_id`, `user_id`, `status`, `account_title`, `bank_name`, `account_number`, `contact_phone`, `customer_note`, `amount`, `refund_reference`, `proof_path`, `admin_note`, `processed_by`, `processed_at`, `created_at`, `updated_at`) VALUES
(1, 3, 4, 'refunded', 'Anni', 'jazcsh', '03250794101', '03250794101', NULL, 772948.00, '3464236', 'uploads/payments/d809bfff7aa9fd07d4470163.jpg', NULL, 3, '2026-12-03 12:00:20', '2026-12-03 06:42:21', '2026-12-03 07:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `selector` char(18) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `details` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `pricing_type` enum('fixed','per_guest','per_unit') NOT NULL DEFAULT 'fixed',
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_label` varchar(40) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `details`, `image`, `pricing_type`, `price`, `unit_label`, `is_active`, `created_at`) VALUES
(1, 1, 'Standard Menu', 'Three-course buffet with two main dishes, rice, salad, naan, one dessert and soft drinks.', 'Charged per guest', 'uploads/services/5a2af57d421e3c9a624c3a94.png', 'per_guest', 1200.00, 'guest', 1, '2026-12-01 06:08:51'),
(2, 1, 'Premium Menu', 'Four main dishes, BBQ live counter, two desserts, soft drinks and tea/coffee service.', 'Charged per guest', 'uploads/services/f6cb8bb9900d202ba748737f.png', 'per_guest', 1800.00, 'guest', 1, '2026-12-01 06:08:51'),
(3, 1, 'Deluxe Royal Menu', 'Six main dishes, live BBQ and pasta counters, three desserts, mocktail bar and tea/coffee service.', 'Charged per guest', 'uploads/services/8db7e567d4fb57d12f814207.png', 'per_guest', 2500.00, 'guest', 1, '2026-12-01 06:08:51'),
(4, 2, 'Classic Floral Decoration', 'Fresh and artificial floral arrangements for entrance, tables and photo corner.', 'Single package for the whole hall', 'uploads/services/3d2614fbfe31ab5b8d2a7618.png', 'fixed', 40000.00, NULL, 1, '2026-12-01 06:08:51'),
(5, 2, 'Royal Stage & Hall Decoration', 'Full hall theme, floral stage backdrop, aisle runner, table centrepieces and entrance arch.', 'Single package for the whole hall', 'uploads/services/f8f0ffe567653cc9262346c0.png', 'fixed', 85000.00, NULL, 1, '2026-12-01 06:08:51'),
(6, 3, 'Basic Photography', 'One photographer for up to 4 hours with 150 edited photos in a digital gallery.', 'Up to 4 hours', 'uploads/services/051636c735bcb010f962bc40.png', 'fixed', 25000.00, NULL, 1, '2026-12-01 06:08:51'),
(7, 3, 'Premium Photography', 'Two photographers for the full event, pre-event shoot and a printed 30-page album.', 'Full event coverage', 'uploads/services/8c5d23f3634798fe6e4f6e0d.png', 'fixed', 55000.00, NULL, 1, '2026-12-01 06:08:51'),
(8, 4, 'Highlights Videography', 'One videographer with a 5-minute highlight film.', 'Up to 4 hours', 'uploads/services/8546a802dfbea356ac233183.png', 'fixed', 35000.00, NULL, 1, '2026-12-01 06:08:51'),
(9, 4, 'Cinematic Videography', 'Two cameras, drone shots, a 15-minute cinematic film and full-length recording.', 'Full event coverage', 'uploads/services/5e720aa54c7e7ba70bd23560.png', 'fixed', 70000.00, NULL, 1, '2026-12-01 06:08:51'),
(10, 5, 'Standard Sound System', 'Speakers, two wireless microphones and a sound operator.', 'Full event', 'uploads/services/ccd1a47744d6797df2cda02c.png', 'fixed', 15000.00, NULL, 1, '2026-12-01 06:08:51'),
(11, 5, 'Professional DJ & Sound', 'Line-array speakers, DJ console, four microphones and a professional DJ.', 'Full event', 'uploads/services/c54dc653428c7cbb348c1d09.png', 'fixed', 30000.00, NULL, 1, '2026-12-01 06:08:51'),
(12, 6, 'Standard Stage', 'Raised stage with sofa seating and basic backdrop.', 'Standard size', 'uploads/services/ab320493d2d4b7ad4f3592e9.png', 'fixed', 20000.00, NULL, 1, '2026-12-01 06:08:51'),
(13, 6, 'Royal Stage', 'Large raised stage with royal throne seating, LED backdrop and floral runway.', 'Large size', 'uploads/services/b10fb6a97cb69862cf18d0de.png', 'fixed', 45000.00, NULL, 1, '2026-12-01 06:08:51'),
(14, 7, 'Ambient Lighting', 'Warm uplighters and fairy-light ceiling.', 'Whole hall', 'uploads/services/5b1ad49c9eb7b67c4cf13dfe.png', 'fixed', 18000.00, NULL, 1, '2026-12-01 06:08:51'),
(15, 7, 'Premium Truss & Effects Lighting', 'Moving heads, truss lighting, dance-floor effects and a lighting operator.', 'Whole hall', 'uploads/services/e5df0064d06b86518f213183.png', 'fixed', 40000.00, NULL, 1, '2026-12-01 06:08:51'),
(16, 8, 'Extra Round Tables (10 seats)', 'Additional decorated round tables with chairs.', 'Price per table', 'assets/images/services/equipment.svg', 'per_unit', 3500.00, 'table', 1, '2026-12-01 06:08:51'),
(17, 8, 'Portable Heaters / Coolers', 'Heaters or coolers for outdoor or large areas.', 'Price per unit', 'assets/images/services/equipment.svg', 'per_unit', 4000.00, 'unit', 1, '2026-12-01 06:08:51'),
(18, 8, 'Generator Backup (Extra)', 'Additional generator for the event area.', 'Single unit', 'assets/images/services/equipment.svg', 'fixed', 12000.00, NULL, 1, '2026-12-01 06:08:51');

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `icon` varchar(40) DEFAULT 'bi-stars',
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `selection_mode` enum('single','multiple') NOT NULL DEFAULT 'single'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `icon`, `image`, `sort_order`, `selection_mode`) VALUES
(1, 'Catering', 'bi-cup-hot', 'assets/images/services/catering.svg', 1, 'single'),
(2, 'Decoration', 'bi-flower1', 'assets/images/services/decoration.svg', 2, 'single'),
(3, 'Photography', 'bi-camera', 'assets/images/services/photography.svg', 3, 'single'),
(4, 'Videography', 'bi-camera-video', 'assets/images/services/videography.svg', 4, 'single'),
(5, 'Sound System', 'bi-speaker', 'assets/images/services/sound.svg', 5, 'single'),
(6, 'Stage Setup', 'bi-easel', 'assets/images/services/stage.svg', 6, 'single'),
(7, 'Lighting', 'bi-lightbulb', 'assets/images/services/lighting.svg', 7, 'single'),
(8, 'Event Equipment', 'bi-tools', 'assets/images/services/equipment.svg', 8, 'multiple');

-- --------------------------------------------------------

--
-- Table structure for table `service_packages`
--

CREATE TABLE `service_packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `event_category_id` int(10) UNSIGNED DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `guests_included` int(10) UNSIGNED NOT NULL DEFAULT 100,
  `extra_guest_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_customizable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_packages`
--

INSERT INTO `service_packages` (`id`, `name`, `description`, `event_category_id`, `price`, `guests_included`, `extra_guest_price`, `is_customizable`, `is_active`, `created_at`) VALUES
(1, 'Basic Wedding Package', 'Standard menu, classic floral decoration and a standard sound system for a simple, elegant wedding.', 1, 215000.00, 150, 1100.00, 1, 1, '2026-12-01 06:08:51'),
(2, 'Standard Wedding Package', 'Premium menu, royal decoration, basic photography, professional DJ and a standard stage.', 1, 560000.00, 250, 1700.00, 1, 1, '2026-12-01 06:08:51'),
(3, 'Premium Wedding Package', 'Deluxe royal menu, royal decoration, premium photography, cinematic videography, DJ, royal stage and premium lighting.', 1, 1200000.00, 400, 2300.00, 1, 1, '2026-12-01 06:08:51'),
(4, 'Birthday Package', 'Standard menu, classic decoration and a standard sound system for a joyful birthday party.', 4, 155000.00, 100, 1100.00, 1, 1, '2026-12-01 06:08:51'),
(5, 'Engagement Package', 'Premium menu, classic decoration, basic photography and ambient lighting for a graceful engagement.', 2, 320000.00, 150, 1700.00, 1, 1, '2026-12-01 06:08:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(25) NOT NULL DEFAULT '',
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL,
  `reset_token_hash` char(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`, `profile_image`, `reset_token_hash`, `reset_expires`, `created_at`, `updated_at`) VALUES
(3, 'Ajwa Zeenat', 'admin@gmail.com', '03250794101', '$2y$10$H6LcIGcE8XM9hiO7Efiej.uy2Djg2agwYTWEfS.A3SNAe3Q9K2qZK', 'admin', 'active', 'uploads/profiles/cabd2e2739bd76daeb051585.jpg', NULL, NULL, '2026-12-01 08:24:30', '2026-12-02 08:28:31'),
(4, 'Anni', 'user@gmail.com', '03250794101', '$2y$10$mMYjE.Z0ACux2Oo9l0URxeM9KGlUoqNI7KVtaTMnr5lXIazboEsN2', 'customer', 'active', 'uploads/profiles/d6dcfd28b410a318f7a5be22.jpg', NULL, NULL, '2026-12-01 08:27:12', '2026-12-01 08:27:36'),
(5, 'shaida', 'user1@gmail.com', '03250794101', '$2y$10$HMv9bpMcqOyjUvZ5x.j.CO0eJtQPRmGpsJAqIc4IOsf3imwhtE0Lu', 'customer', 'active', NULL, NULL, NULL, '2026-12-01 09:57:26', '2026-12-01 09:57:26');

-- --------------------------------------------------------

--
-- Table structure for table `user_documents`
--

CREATE TABLE `user_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `original_name` varchar(150) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_documents`
--

INSERT INTO `user_documents` (`id`, `user_id`, `document_path`, `original_name`, `uploaded_at`) VALUES
(2, 13, 'uploads/user_documents/d2b8cf0b3f1cf2e8330f29fafa0bb8fb.jpg', '01 gettyimages-1129788053_resized', '2026-10-19 05:49:55');

-- --------------------------------------------------------

--
-- Table structure for table `website_settings`
--

CREATE TABLE `website_settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `website_settings`
--

INSERT INTO `website_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('advance_payment_percent', '50', '2026-12-01 10:11:21'),
('advance_policy', 'An advance payment (default 30% of the estimated total) is required to confirm a reservation. The remaining balance is payable before the event date. Payments are accepted by cash or bank transfer and are counted only after verification by our team.', '2026-12-01 06:08:51'),
('bank_account_details', 'Bank: Jazcash\r\nAccount title: Muhammad Ahmad Hassan\r\nIBAN: 0325-0794101', '2026-12-02 07:55:40'),
('bulk_discount_min_services', '4', '2026-12-01 06:08:51'),
('bulk_discount_percent', '5', '2026-12-01 06:08:51'),
('business_address', 'Blue Area, Jinnah Avenue, Islamabad, Pakistan', '2026-12-01 06:08:51'),
('cancellation_min_days', '7', '2026-12-01 06:08:51'),
('cancellation_policy', 'Pending requests can be cancelled at any time. Confirmed bookings can be cancelled online up to 7 days before the event date; later cancellations must be discussed with our team through Messages.', '2026-12-01 06:08:51'),
('contact_email', 'info@ajvazeen.local', '2026-12-01 06:08:51'),
('contact_map_embed', 'https://www.google.com/maps?q=33.7103,73.0551&output=embed', '2026-12-01 06:08:51'),
('contact_phone', '+92 3250794101', '2026-12-01 11:02:44'),
('facebook_url', '', '2026-12-01 06:08:51'),
('included_hours', '5', '2026-12-01 06:08:51'),
('instagram_url', '', '2026-12-01 06:08:51'),
('logo', '', '2026-12-01 06:08:51'),
('min_notice_days', '2', '2026-12-01 06:08:51'),
('refund_policy', 'Verified advance payments are refundable according to the cancellation policy and the discretion of management. Refunds are processed manually by the admin after the cancellation is approved.', '2026-12-01 06:08:51'),
('schema_refunds_v1', '1', '2026-12-03 06:42:21'),
('site_name', 'AjwaZeen Banquets', '2026-12-01 08:29:31'),
('tagline', 'Plan Smart. Celebrate Beautifully.', '2026-12-01 06:08:51'),
('weekend_surcharge_percent', '0', '2026-12-01 10:13:13'),
('whatsapp_number', '', '2026-12-01 06:08:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `banquets`
--
ALTER TABLE `banquets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_banquets_status` (`status`),
  ADD KEY `idx_banquets_city` (`city`),
  ADD KEY `idx_banquets_price` (`base_price`),
  ADD KEY `idx_banquets_capacity` (`capacity`);

--
-- Indexes for table `banquet_availability`
--
ALTER TABLE `banquet_availability`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ba` (`banquet_id`,`blocked_date`);

--
-- Indexes for table `banquet_categories`
--
ALTER TABLE `banquet_categories`
  ADD PRIMARY KEY (`banquet_id`,`category_id`),
  ADD KEY `fk_bc_category` (`category_id`);

--
-- Indexes for table `banquet_facilities`
--
ALTER TABLE `banquet_facilities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_bf_banquet` (`banquet_id`),
  ADD KEY `idx_bf_name` (`facility_name`);

--
-- Indexes for table `banquet_images`
--
ALTER TABLE `banquet_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bi_banquet` (`banquet_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_ref` (`reference`),
  ADD KEY `idx_bk_user` (`user_id`),
  ADD KEY `idx_bk_slot` (`banquet_id`,`event_date`,`status`),
  ADD KEY `idx_bk_status` (`status`),
  ADD KEY `idx_bk_date` (`event_date`),
  ADD KEY `fk_bk_category` (`category_id`),
  ADD KEY `fk_bk_package` (`package_id`);

--
-- Indexes for table `booking_convenience_services`
--
ALTER TABLE `booking_convenience_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bcs_booking` (`booking_id`),
  ADD KEY `fk_bcs_conv` (`convenience_id`);

--
-- Indexes for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bsv_booking` (`booking_id`),
  ADD KEY `idx_bsv_service` (`service_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_complaint_ref` (`reference`),
  ADD KEY `idx_cp_user` (`user_id`),
  ADD KEY `idx_cp_status` (`status`),
  ADD KEY `fk_cp_booking` (`booking_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cm_status` (`status`);

--
-- Indexes for table `convenience_services`
--
ALTER TABLE `convenience_services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conv_user` (`user_id`),
  ADD KEY `fk_conv_booking` (`booking_id`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_event_cat_name` (`name`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_fav` (`user_id`,`provider_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feedback_booking` (`booking_id`),
  ADD KEY `idx_fb_banquet` (`banquet_id`,`status`),
  ADD KEY `fk_fb_user` (`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msg_conv` (`conversation_id`),
  ADD KEY `fk_msg_sender` (`sender_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nt_user` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `package_services`
--
ALTER TABLE `package_services`
  ADD PRIMARY KEY (`package_id`,`service_id`),
  ADD KEY `fk_ps_service` (`service_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payment_txn` (`transaction_ref`),
  ADD KEY `idx_pay_booking` (`booking_id`),
  ADD KEY `idx_pay_status` (`status`),
  ADD KEY `fk_pay_user` (`user_id`);

--
-- Indexes for table `providers`
--
ALTER TABLE `providers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `verification_status` (`verification_status`,`account_status`);

--
-- Indexes for table `provider_categories`
--
ALTER TABLE `provider_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pc` (`provider_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `provider_documents`
--
ALTER TABLE `provider_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `provider_offerings`
--
ALTER TABLE `provider_offerings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_offering_title` (`provider_id`,`category_id`,`title`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_refund_booking` (`booking_id`),
  ADD KEY `idx_refund_status` (`status`),
  ADD KEY `idx_refund_user` (`user_id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_remember_selector` (`selector`),
  ADD KEY `fk_remember_user` (`user_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_services_cat` (`category_id`),
  ADD KEY `idx_services_active` (`is_active`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sc_name` (`name`);

--
-- Indexes for table `service_packages`
--
ALTER TABLE `service_packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pkg_cat` (`event_category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- Indexes for table `user_documents`
--
ALTER TABLE `user_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_documents_user` (`user_id`);

--
-- Indexes for table `website_settings`
--
ALTER TABLE `website_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `banquets`
--
ALTER TABLE `banquets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `banquet_availability`
--
ALTER TABLE `banquet_availability`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `banquet_facilities`
--
ALTER TABLE `banquet_facilities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `banquet_images`
--
ALTER TABLE `banquet_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `booking_convenience_services`
--
ALTER TABLE `booking_convenience_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `booking_services`
--
ALTER TABLE `booking_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `convenience_services`
--
ALTER TABLE `convenience_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `service_packages`
--
ALTER TABLE `service_packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `banquet_availability`
--
ALTER TABLE `banquet_availability`
  ADD CONSTRAINT `fk_ba_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `banquet_categories`
--
ALTER TABLE `banquet_categories`
  ADD CONSTRAINT `fk_bc_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bc_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `banquet_facilities`
--
ALTER TABLE `banquet_facilities`
  ADD CONSTRAINT `fk_bf_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `banquet_images`
--
ALTER TABLE `banquet_images`
  ADD CONSTRAINT `fk_bi_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bk_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`),
  ADD CONSTRAINT `fk_bk_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bk_package` FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `booking_convenience_services`
--
ALTER TABLE `booking_convenience_services`
  ADD CONSTRAINT `fk_bcs_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bcs_conv` FOREIGN KEY (`convenience_id`) REFERENCES `convenience_services` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD CONSTRAINT `fk_bsv_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bsv_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `fk_cp_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_cp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `fk_conv_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_conv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `fk_fb_banquet` FOREIGN KEY (`banquet_id`) REFERENCES `banquets` (`id`),
  ADD CONSTRAINT `fk_fb_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `fk_fb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_nt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `package_services`
--
ALTER TABLE `package_services`
  ADD CONSTRAINT `fk_ps_pkg` FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ps_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_pay_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `fk_refund_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_refund_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `fk_services_cat` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`);

--
-- Constraints for table `service_packages`
--
ALTER TABLE `service_packages`
  ADD CONSTRAINT `fk_pkg_cat` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
