-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 09:33 AM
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
(2, 'Elegant Pearl Hall', 'A refined mid-sized hall with pearl-white interiors, warm lighting and a spacious dance floor. Popular for weddings, engagements and corporate galas.', 'Saddar Road', 'Rawalpindi', 33.597800, 73.047900, NULL, 300, 80, 35000.00, 4000.00, 'Outside catering is not allowed.\r\nMusic must stop at 11:30 PM.\r\nDamage to property will be charged to the host.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:41:41'),
(3, 'Dream Crystal Hall', 'An intimate crystal-lit hall for engagements, mehndi nights and family celebrations with a cosy stage and bridal lounge.', 'Gulberg III, Main Boulevard', 'Lahore', 31.510500, 74.343000, NULL, 200, 50, 30000.00, 3500.00, 'Outside catering is not allowed.\r\nSetup access starts 2 hours before the event.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:41:22'),
(4, 'Lavender Garden Lawn', 'An open-air lawn surrounded by lavender hedges and fairy lights, with a covered stage and a banquet tent for backup. Best for evening weddings and mehndi events.', 'Park Road', 'Islamabad', 33.676600, 73.101900, NULL, 800, 150, 75000.00, 7000.00, 'Outdoor event - weather backup tent must be booked for monsoon months.\r\nMusic must stop at 11:30 PM.\r\nNo fireworks without written permission.', 1, 'active', '2026-12-01 06:08:51', '2026-12-01 07:44:11'),
(5, 'Golden Orchid Terrace', 'A rooftop terrace with golden accents and a skyline view, perfect for birthdays, anniversaries and small receptions.', 'Bahria Town, Phase 4', 'Rawalpindi', 33.521400, 73.119500, NULL, 120, 30, 22000.00, 2500.00, 'Smoking only in the designated corner.\r\nMusic must stop at 10:30 PM (residential area).', 0, 'active', '2026-12-01 06:08:51', '2026-12-01 07:42:03');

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
(3, 4, 'Welcome to AjwaZeen Banquets', 'Your account is ready. Explore banquets and plan your first event.', 'customer/banquets', 'success', 0, '2026-12-01 08:27:12');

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
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `selector` char(18) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `remember_tokens`
--

INSERT INTO `remember_tokens` (`id`, `user_id`, `selector`, `token_hash`, `expires_at`) VALUES
(4, 4, '137ca8fcef858c7867', '1d0dd22603e3456f9f3880daa329ae9de828293daf837ef84e78f1546afa6811', '2026-12-31 13:27:22');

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
(1, 1, 'Standard Menu', 'Three-course buffet with two main dishes, rice, salad, naan, one dessert and soft drinks.', 'Charged per guest', 'assets/images/services/catering.svg', 'per_guest', 1200.00, 'guest', 1, '2026-12-01 06:08:51'),
(2, 1, 'Premium Menu', 'Four main dishes, BBQ live counter, two desserts, soft drinks and tea/coffee service.', 'Charged per guest', 'assets/images/services/catering.svg', 'per_guest', 1800.00, 'guest', 1, '2026-12-01 06:08:51'),
(3, 1, 'Deluxe Royal Menu', 'Six main dishes, live BBQ and pasta counters, three desserts, mocktail bar and tea/coffee service.', 'Charged per guest', 'assets/images/services/catering.svg', 'per_guest', 2500.00, 'guest', 1, '2026-12-01 06:08:51'),
(4, 2, 'Classic Floral Decoration', 'Fresh and artificial floral arrangements for entrance, tables and photo corner.', 'Single package for the whole hall', 'assets/images/services/decoration.svg', 'fixed', 40000.00, NULL, 1, '2026-12-01 06:08:51'),
(5, 2, 'Royal Stage & Hall Decoration', 'Full hall theme, floral stage backdrop, aisle runner, table centrepieces and entrance arch.', 'Single package for the whole hall', 'assets/images/services/decoration.svg', 'fixed', 85000.00, NULL, 1, '2026-12-01 06:08:51'),
(6, 3, 'Basic Photography', 'One photographer for up to 4 hours with 150 edited photos in a digital gallery.', 'Up to 4 hours', 'assets/images/services/photography.svg', 'fixed', 25000.00, NULL, 1, '2026-12-01 06:08:51'),
(7, 3, 'Premium Photography', 'Two photographers for the full event, pre-event shoot and a printed 30-page album.', 'Full event coverage', 'assets/images/services/photography.svg', 'fixed', 55000.00, NULL, 1, '2026-12-01 06:08:51'),
(8, 4, 'Highlights Videography', 'One videographer with a 5-minute highlight film.', 'Up to 4 hours', 'assets/images/services/videography.svg', 'fixed', 35000.00, NULL, 1, '2026-12-01 06:08:51'),
(9, 4, 'Cinematic Videography', 'Two cameras, drone shots, a 15-minute cinematic film and full-length recording.', 'Full event coverage', 'assets/images/services/videography.svg', 'fixed', 70000.00, NULL, 1, '2026-12-01 06:08:51'),
(10, 5, 'Standard Sound System', 'Speakers, two wireless microphones and a sound operator.', 'Full event', 'assets/images/services/sound.svg', 'fixed', 15000.00, NULL, 1, '2026-12-01 06:08:51'),
(11, 5, 'Professional DJ & Sound', 'Line-array speakers, DJ console, four microphones and a professional DJ.', 'Full event', 'assets/images/services/sound.svg', 'fixed', 30000.00, NULL, 1, '2026-12-01 06:08:51'),
(12, 6, 'Standard Stage', 'Raised stage with sofa seating and basic backdrop.', 'Standard size', 'assets/images/services/stage.svg', 'fixed', 20000.00, NULL, 1, '2026-12-01 06:08:51'),
(13, 6, 'Royal Stage', 'Large raised stage with royal throne seating, LED backdrop and floral runway.', 'Large size', 'assets/images/services/stage.svg', 'fixed', 45000.00, NULL, 1, '2026-12-01 06:08:51'),
(14, 7, 'Ambient Lighting', 'Warm uplighters and fairy-light ceiling.', 'Whole hall', 'assets/images/services/lighting.svg', 'fixed', 18000.00, NULL, 1, '2026-12-01 06:08:51'),
(15, 7, 'Premium Truss & Effects Lighting', 'Moving heads, truss lighting, dance-floor effects and a lighting operator.', 'Whole hall', 'assets/images/services/lighting.svg', 'fixed', 40000.00, NULL, 1, '2026-12-01 06:08:51'),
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
(3, 'Ajwa Zeenat', 'admin@gmail.com', '03250794101', '$2y$10$H6LcIGcE8XM9hiO7Efiej.uy2Djg2agwYTWEfS.A3SNAe3Q9K2qZK', 'admin', 'active', NULL, NULL, NULL, '2026-12-01 08:24:30', '2026-12-01 08:26:02'),
(4, 'Anni', 'user@gmail.com', '03250794101', '$2y$10$mMYjE.Z0ACux2Oo9l0URxeM9KGlUoqNI7KVtaTMnr5lXIazboEsN2', 'customer', 'active', 'uploads/profiles/d6dcfd28b410a318f7a5be22.jpg', NULL, NULL, '2026-12-01 08:27:12', '2026-12-01 08:27:36');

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
('advance_payment_percent', '30', '2026-12-01 06:08:51'),
('advance_policy', 'An advance payment (default 30% of the estimated total) is required to confirm a reservation. The remaining balance is payable before the event date. Payments are accepted by cash or bank transfer and are counted only after verification by our team.', '2026-12-01 06:08:51'),
('bank_account_details', 'Bank: Sample Bank Ltd\r\nAccount title: AjwaZeen Banquets\r\nIBAN: PK00 SAMP 0000 0000 0000 0000\r\n(Admin: replace with your real account details in Website Settings)', '2026-12-01 08:29:31'),
('bulk_discount_min_services', '4', '2026-12-01 06:08:51'),
('bulk_discount_percent', '5', '2026-12-01 06:08:51'),
('business_address', 'Blue Area, Jinnah Avenue, Islamabad, Pakistan', '2026-12-01 06:08:51'),
('cancellation_min_days', '7', '2026-12-01 06:08:51'),
('cancellation_policy', 'Pending requests can be cancelled at any time. Confirmed bookings can be cancelled online up to 7 days before the event date; later cancellations must be discussed with our team through Messages.', '2026-12-01 06:08:51'),
('contact_email', 'info@ajvazeen.local', '2026-12-01 06:08:51'),
('contact_map_embed', 'https://www.google.com/maps?q=33.7103,73.0551&output=embed', '2026-12-01 06:08:51'),
('contact_phone', '+92 51 1234567', '2026-12-01 06:08:51'),
('facebook_url', '', '2026-12-01 06:08:51'),
('included_hours', '5', '2026-12-01 06:08:51'),
('instagram_url', '', '2026-12-01 06:08:51'),
('logo', '', '2026-12-01 06:08:51'),
('min_notice_days', '2', '2026-12-01 06:08:51'),
('refund_policy', 'Verified advance payments are refundable according to the cancellation policy and the discretion of management. Refunds are processed manually by the admin after the cancellation is approved.', '2026-12-01 06:08:51'),
('site_name', 'AjwaZeen Banquets', '2026-12-01 08:29:31'),
('tagline', 'Plan Smart. Celebrate Beautifully.', '2026-12-01 06:08:51'),
('weekend_surcharge_percent', '10', '2026-12-01 06:08:51'),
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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_convenience_services`
--
ALTER TABLE `booking_convenience_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_services`
--
ALTER TABLE `booking_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
--
-- Table structure for table `refunds` (money returned after a booking is cancelled)
--

CREATE TABLE IF NOT EXISTS `refunds` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_refund_booking` (`booking_id`),
  KEY `idx_refund_status` (`status`),
  KEY `idx_refund_user` (`user_id`),
  CONSTRAINT `fk_refund_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_refund_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `website_settings` (`setting_key`, `setting_value`) VALUES ('schema_refunds_v1', '1') ON DUPLICATE KEY UPDATE `setting_value` = '1';

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
