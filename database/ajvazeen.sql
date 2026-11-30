-- =====================================================================
-- AjvaZeen: A Smart Banquet Reservation and Event Management System
-- Database schema (MySQL 5.7+ / MariaDB 10.3+)  -  import with phpMyAdmin
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `ajvazeen` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ajvazeen`;
SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS notifications, complaint_replies, complaints, messages, conversations, contact_messages, feedback,
  payment_history, payments, booking_convenience_services, booking_services, booking_status_history, bookings,
  convenience_services, package_services, service_packages, services, service_categories, banquet_availability,
  banquet_facilities, banquet_images, banquet_categories, banquets, event_categories, login_attempts, remember_tokens,
  website_settings, users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(25) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  profile_image VARCHAR(255) DEFAULT NULL,
  reset_token_hash CHAR(64) DEFAULT NULL,
  reset_expires DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(18) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  UNIQUE KEY uq_remember_selector (selector),
  CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempt_email (email, attempted_at),
  KEY idx_attempt_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE event_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_event_cat_name (name)
) ENGINE=InnoDB;

CREATE TABLE banquets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(80) NOT NULL,
  latitude DECIMAL(9,6) DEFAULT NULL,
  longitude DECIMAL(9,6) DEFAULT NULL,
  map_embed_url VARCHAR(500) DEFAULT NULL,
  capacity INT UNSIGNED NOT NULL,
  min_guests INT UNSIGNED NOT NULL DEFAULT 1,
  base_price DECIMAL(12,2) NOT NULL,
  extra_hour_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  rules_policies TEXT,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_banquets_status (status), KEY idx_banquets_city (city), KEY idx_banquets_price (base_price), KEY idx_banquets_capacity (capacity)
) ENGINE=InnoDB;

CREATE TABLE banquet_categories (
  banquet_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (banquet_id, category_id),
  CONSTRAINT fk_bc_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id) ON DELETE CASCADE,
  CONSTRAINT fk_bc_category FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE banquet_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  banquet_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_bi_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id) ON DELETE CASCADE,
  KEY idx_bi_banquet (banquet_id)
) ENGINE=InnoDB;

CREATE TABLE banquet_facilities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  banquet_id INT UNSIGNED NOT NULL,
  facility_name VARCHAR(80) NOT NULL,
  icon VARCHAR(40) DEFAULT 'bi-check2',
  CONSTRAINT fk_bf_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id) ON DELETE CASCADE,
  KEY idx_bf_name (facility_name)
) ENGINE=InnoDB;

CREATE TABLE banquet_availability (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  banquet_id INT UNSIGNED NOT NULL,
  blocked_date DATE NOT NULL,
  reason VARCHAR(150) DEFAULT NULL,
  UNIQUE KEY uq_ba (banquet_id, blocked_date),
  CONSTRAINT fk_ba_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE service_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(40) DEFAULT 'bi-stars',
  image VARCHAR(255) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_sc_name (name)
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  details VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  pricing_type ENUM('fixed','per_guest','per_unit') NOT NULL DEFAULT 'fixed',
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  unit_label VARCHAR(40) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_services_cat FOREIGN KEY (category_id) REFERENCES service_categories(id),
  KEY idx_services_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE service_packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  event_category_id INT UNSIGNED DEFAULT NULL,
  price DECIMAL(12,2) NOT NULL,
  guests_included INT UNSIGNED NOT NULL DEFAULT 100,
  extra_guest_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_customizable TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pkg_cat FOREIGN KEY (event_category_id) REFERENCES event_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE package_services (
  package_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (package_id, service_id),
  CONSTRAINT fk_ps_pkg FOREIGN KEY (package_id) REFERENCES service_packages(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE convenience_services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  icon VARCHAR(40) DEFAULT 'bi-stars',
  pricing_type ENUM('fixed','quotation') NOT NULL DEFAULT 'fixed',
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  unit_label VARCHAR(40) DEFAULT 'unit',
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  banquet_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED DEFAULT NULL,
  package_id INT UNSIGNED DEFAULT NULL,
  package_name VARCHAR(120) DEFAULT NULL,
  event_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  guests INT UNSIGNED NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  customer_phone VARCHAR(25) NOT NULL,
  customer_email VARCHAR(150) NOT NULL,
  special_requirements TEXT,
  banquet_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  package_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  services_subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  services_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  convenience_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  advance_required DECIMAL(12,2) NOT NULL DEFAULT 0,
  confirmed_amount DECIMAL(12,2) DEFAULT NULL,
  status ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  cancellation_reason VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_booking_ref (reference),
  KEY idx_bk_user (user_id), KEY idx_bk_slot (banquet_id, event_date, status), KEY idx_bk_status (status), KEY idx_bk_date (event_date),
  CONSTRAINT fk_bk_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_bk_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id),
  CONSTRAINT fk_bk_category FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_bk_package FOREIGN KEY (package_id) REFERENCES service_packages(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE booking_status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  old_status VARCHAR(20) DEFAULT NULL,
  new_status VARCHAR(20) NOT NULL,
  changed_by INT UNSIGNED DEFAULT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bsh_booking (booking_id),
  CONSTRAINT fk_bsh_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE booking_services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED DEFAULT NULL,
  service_name VARCHAR(120) NOT NULL,
  category_name VARCHAR(80) DEFAULT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  source ENUM('custom','package') NOT NULL DEFAULT 'custom',
  KEY idx_bsv_booking (booking_id), KEY idx_bsv_service (service_id),
  CONSTRAINT fk_bsv_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bsv_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE booking_convenience_services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  convenience_id INT UNSIGNED DEFAULT NULL,
  service_name VARCHAR(120) NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_quotation TINYINT(1) NOT NULL DEFAULT 0,
  instructions VARCHAR(500) DEFAULT NULL,
  status ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bcs_booking (booking_id),
  CONSTRAINT fk_bcs_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bcs_conv FOREIGN KEY (convenience_id) REFERENCES convenience_services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('cash','bank_transfer') NOT NULL,
  transaction_ref VARCHAR(80) DEFAULT NULL,
  receipt_path VARCHAR(255) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) DEFAULT NULL,
  verified_by INT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_txn (transaction_ref),
  KEY idx_pay_booking (booking_id), KEY idx_pay_status (status),
  CONSTRAINT fk_pay_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE payment_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id INT UNSIGNED NOT NULL,
  old_status VARCHAR(20) DEFAULT NULL,
  new_status VARCHAR(20) NOT NULL,
  changed_by INT UNSIGNED DEFAULT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ph_payment (payment_id),
  CONSTRAINT fk_ph_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feedback (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  banquet_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  review TEXT NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_feedback_booking (booking_id),
  KEY idx_fb_banquet (banquet_id, status),
  CONSTRAINT fk_fb_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_fb_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_fb_banquet FOREIGN KEY (banquet_id) REFERENCES banquets(id)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','read','resolved') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cm_status (status)
) ENGINE=InnoDB;

CREATE TABLE conversations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED DEFAULT NULL,
  subject VARCHAR(150) NOT NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_conv_user (user_id),
  CONSTRAINT fk_conv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_conv_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT UNSIGNED NOT NULL,
  sender_id INT UNSIGNED NOT NULL,
  sender_role ENUM('customer','admin') NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_msg_conv (conversation_id),
  CONSTRAINT fk_msg_conv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE complaints (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED DEFAULT NULL,
  category ENUM('booking','payment','service','banquet','staff','other') NOT NULL DEFAULT 'other',
  priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  subject VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_complaint_ref (reference),
  KEY idx_cp_user (user_id), KEY idx_cp_status (status),
  CONSTRAINT fk_cp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE complaint_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  sender_role ENUM('customer','admin') NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cr_complaint (complaint_id),
  CONSTRAINT fk_cr_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
  CONSTRAINT fk_cr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) DEFAULT NULL,
  type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_nt_user (user_id, is_read, created_at),
  CONSTRAINT fk_nt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE website_settings (
  setting_key VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value TEXT,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
-- =====================================================================
-- Seed data: default admin, settings, event categories, sample banquets,
-- services, packages and convenience services.
-- No fake customers, bookings, payments or reviews are inserted.
-- Default admin:  admin@ajvazeen.local  /  Admin@12345   (change after first login!)
-- Prices below are SAMPLE values - edit them in Admin > Service Management.
-- =====================================================================
USE `ajvazeen`;
SET NAMES utf8mb4;

INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES
('AjvaZeen Administrator', 'admin@ajvazeen.local', '+92 300 0000000', '$2b$10$siPBcNV7q4ulUBdB72X3a.z5PwovvTQrEqxZtEUk6Ikkk/cET2XtG', 'admin', 'active');

INSERT INTO website_settings (setting_key, setting_value) VALUES
('site_name', 'AjvaZeen Banquets'),
('tagline', 'Plan Smart. Celebrate Beautifully.'),
('contact_email', 'info@ajvazeen.local'),
('contact_phone', '+92 51 1234567'),
('business_address', 'Blue Area, Jinnah Avenue, Islamabad, Pakistan'),
('contact_map_embed', 'https://www.google.com/maps?q=33.7103,73.0551&output=embed'),
('facebook_url', ''), ('instagram_url', ''), ('whatsapp_number', ''),
('logo', ''),
('advance_payment_percent', '30'),
('cancellation_min_days', '7'),
('min_notice_days', '2'),
('included_hours', '5'),
('weekend_surcharge_percent', '10'),
('bulk_discount_min_services', '4'),
('bulk_discount_percent', '5'),
('bank_account_details', 'Bank: Sample Bank Ltd\nAccount title: AjvaZeen Banquets\nIBAN: PK00 SAMP 0000 0000 0000 0000\n(Admin: replace with your real account details in Website Settings)'),
('advance_policy', 'An advance payment (default 30% of the estimated total) is required to confirm a reservation. The remaining balance is payable before the event date. Payments are accepted by cash or bank transfer and are counted only after verification by our team.'),
('cancellation_policy', 'Pending requests can be cancelled at any time. Confirmed bookings can be cancelled online up to 7 days before the event date; later cancellations must be discussed with our team through Messages.'),
('refund_policy', 'Verified advance payments are refundable according to the cancellation policy and the discretion of management. Refunds are processed manually by the admin after the cancellation is approved.');

INSERT INTO event_categories (id, name) VALUES
(1,'Wedding'),(2,'Engagement'),(3,'Mehndi'),(4,'Birthday'),(5,'Corporate Event'),(6,'Anniversary'),(7,'Other');

INSERT INTO banquets (id, name, description, address, city, latitude, longitude, capacity, min_guests, base_price, extra_hour_charge, rules_policies, is_featured, status) VALUES
(1,'Grand Royal Hall','A grand ballroom with crystal chandeliers, a raised stage and a separate bridal suite. Ideal for large weddings and receptions that need space, elegance and a dramatic entrance.','Blue Area, Jinnah Avenue','Islamabad',33.710300,73.055100,500,100,50000,5000,'Outside catering is not allowed.\nMusic must stop at 11:30 PM.\nDecoration setup access starts 3 hours before the event.\nNo open flames or confetti cannons inside the hall.',1,'active'),
(2,'Elegant Pearl Hall','A refined mid-sized hall with pearl-white interiors, warm lighting and a spacious dance floor. Popular for weddings, engagements and corporate galas.','Saddar Road','Rawalpindi',33.597800,73.047900,300,80,35000,4000,'Outside catering is not allowed.\nMusic must stop at 11:30 PM.\nDamage to property will be charged to the host.',1,'active'),
(3,'Dream Crystal Hall','An intimate crystal-lit hall for engagements, mehndi nights and family celebrations with a cosy stage and bridal lounge.','Gulberg III, Main Boulevard','Lahore',31.510500,74.343000,200,50,30000,3500,'Outside catering is not allowed.\nSetup access starts 2 hours before the event.',1,'active'),
(4,'Lavender Garden Lawn','An open-air lawn surrounded by lavender hedges and fairy lights, with a covered stage and a banquet tent for backup. Best for evening weddings and mehndi events.','Park Road','Islamabad',33.676600,73.101900,800,150,75000,7000,'Outdoor event - weather backup tent must be booked for monsoon months.\nMusic must stop at 11:30 PM.\nNo fireworks without written permission.',1,'active'),
(5,'Golden Orchid Terrace','A rooftop terrace with golden accents and a skyline view, perfect for birthdays, anniversaries and small receptions.','Bahria Town, Phase 4','Rawalpindi',33.521400,73.119500,120,30,22000,2500,'Smoking only in the designated corner.\nMusic must stop at 10:30 PM (residential area).',0,'active');

INSERT INTO banquet_categories (banquet_id, category_id) VALUES
(1,1),(1,2),(1,5),(1,6),(2,1),(2,2),(2,5),(2,6),(3,2),(3,3),(3,4),(3,6),(4,1),(4,3),(4,6),(5,4),(5,6),(5,5),(5,2),(1,7),(2,7);

INSERT INTO banquet_images (banquet_id, image_path, is_primary, sort_order) VALUES
(1,'assets/images/banquets/grand-royal-hall-1.svg',1,1),(1,'assets/images/banquets/grand-royal-hall-2.svg',0,2),(1,'assets/images/banquets/grand-royal-hall-3.svg',0,3),
(2,'assets/images/banquets/elegant-pearl-hall-1.svg',1,1),(2,'assets/images/banquets/elegant-pearl-hall-2.svg',0,2),(2,'assets/images/banquets/elegant-pearl-hall-3.svg',0,3),
(3,'assets/images/banquets/dream-crystal-hall-1.svg',1,1),(3,'assets/images/banquets/dream-crystal-hall-2.svg',0,2),(3,'assets/images/banquets/dream-crystal-hall-3.svg',0,3),
(4,'assets/images/banquets/lavender-garden-lawn-1.svg',1,1),(4,'assets/images/banquets/lavender-garden-lawn-2.svg',0,2),(4,'assets/images/banquets/lavender-garden-lawn-3.svg',0,3),
(5,'assets/images/banquets/golden-orchid-terrace-1.svg',1,1),(5,'assets/images/banquets/golden-orchid-terrace-2.svg',0,2),(5,'assets/images/banquets/golden-orchid-terrace-3.svg',0,3);

INSERT INTO banquet_facilities (banquet_id, facility_name, icon) VALUES
(1,'Air Conditioning','bi-snow'),(1,'Parking','bi-car-front'),(1,'Bridal Suite','bi-gem'),(1,'Generator Backup','bi-lightning-charge'),(1,'Stage','bi-easel'),(1,'Wi-Fi','bi-wifi'),
(2,'Air Conditioning','bi-snow'),(2,'Parking','bi-car-front'),(2,'Bridal Suite','bi-gem'),(2,'Generator Backup','bi-lightning-charge'),(2,'Stage','bi-easel'),
(3,'Air Conditioning','bi-snow'),(3,'Parking','bi-car-front'),(3,'Bridal Suite','bi-gem'),(3,'Stage','bi-easel'),
(4,'Open Air Lawn','bi-tree'),(4,'Parking','bi-car-front'),(4,'Generator Backup','bi-lightning-charge'),(4,'Bridal Suite','bi-gem'),(4,'Backup Tent','bi-umbrella'),(4,'Stage','bi-easel'),
(5,'Rooftop View','bi-building'),(5,'Parking','bi-car-front'),(5,'Generator Backup','bi-lightning-charge'),(5,'Wi-Fi','bi-wifi');

INSERT INTO service_categories (id, name, icon, image, sort_order) VALUES
(1,'Catering','bi-cup-hot','assets/images/services/catering.svg',1),
(2,'Decoration','bi-flower1','assets/images/services/decoration.svg',2),
(3,'Photography','bi-camera','assets/images/services/photography.svg',3),
(4,'Videography','bi-camera-video','assets/images/services/videography.svg',4),
(5,'Sound System','bi-speaker','assets/images/services/sound.svg',5),
(6,'Stage Setup','bi-easel','assets/images/services/stage.svg',6),
(7,'Lighting','bi-lightbulb','assets/images/services/lighting.svg',7),
(8,'Event Equipment','bi-tools','assets/images/services/equipment.svg',8);

INSERT INTO services (id, category_id, name, description, details, image, pricing_type, price, unit_label) VALUES
(1,1,'Standard Menu','Three-course buffet with two main dishes, rice, salad, naan, one dessert and soft drinks.','Charged per guest','assets/images/services/catering.svg','per_guest',1200,'guest'),
(2,1,'Premium Menu','Four main dishes, BBQ live counter, two desserts, soft drinks and tea/coffee service.','Charged per guest','assets/images/services/catering.svg','per_guest',1800,'guest'),
(3,1,'Deluxe Royal Menu','Six main dishes, live BBQ and pasta counters, three desserts, mocktail bar and tea/coffee service.','Charged per guest','assets/images/services/catering.svg','per_guest',2500,'guest'),
(4,2,'Classic Floral Decoration','Fresh and artificial floral arrangements for entrance, tables and photo corner.','Single package for the whole hall','assets/images/services/decoration.svg','fixed',40000,NULL),
(5,2,'Royal Stage & Hall Decoration','Full hall theme, floral stage backdrop, aisle runner, table centrepieces and entrance arch.','Single package for the whole hall','assets/images/services/decoration.svg','fixed',85000,NULL),
(6,3,'Basic Photography','One photographer for up to 4 hours with 150 edited photos in a digital gallery.','Up to 4 hours','assets/images/services/photography.svg','fixed',25000,NULL),
(7,3,'Premium Photography','Two photographers for the full event, pre-event shoot and a printed 30-page album.','Full event coverage','assets/images/services/photography.svg','fixed',55000,NULL),
(8,4,'Highlights Videography','One videographer with a 5-minute highlight film.','Up to 4 hours','assets/images/services/videography.svg','fixed',35000,NULL),
(9,4,'Cinematic Videography','Two cameras, drone shots, a 15-minute cinematic film and full-length recording.','Full event coverage','assets/images/services/videography.svg','fixed',70000,NULL),
(10,5,'Standard Sound System','Speakers, two wireless microphones and a sound operator.','Full event','assets/images/services/sound.svg','fixed',15000,NULL),
(11,5,'Professional DJ & Sound','Line-array speakers, DJ console, four microphones and a professional DJ.','Full event','assets/images/services/sound.svg','fixed',30000,NULL),
(12,6,'Standard Stage','Raised stage with sofa seating and basic backdrop.','Standard size','assets/images/services/stage.svg','fixed',20000,NULL),
(13,6,'Royal Stage','Large raised stage with royal throne seating, LED backdrop and floral runway.','Large size','assets/images/services/stage.svg','fixed',45000,NULL),
(14,7,'Ambient Lighting','Warm uplighters and fairy-light ceiling.','Whole hall','assets/images/services/lighting.svg','fixed',18000,NULL),
(15,7,'Premium Truss & Effects Lighting','Moving heads, truss lighting, dance-floor effects and a lighting operator.','Whole hall','assets/images/services/lighting.svg','fixed',40000,NULL),
(16,8,'Extra Round Tables (10 seats)','Additional decorated round tables with chairs.','Price per table','assets/images/services/equipment.svg','per_unit',3500,'table'),
(17,8,'Portable Heaters / Coolers','Heaters or coolers for outdoor or large areas.','Price per unit','assets/images/services/equipment.svg','per_unit',4000,'unit'),
(18,8,'Generator Backup (Extra)','Additional generator for the event area.','Single unit','assets/images/services/equipment.svg','fixed',12000,NULL);

INSERT INTO service_packages (id, name, description, event_category_id, price, guests_included, extra_guest_price, is_customizable) VALUES
(1,'Basic Wedding Package','Standard menu, classic floral decoration and a standard sound system for a simple, elegant wedding.',1,215000,150,1100,1),
(2,'Standard Wedding Package','Premium menu, royal decoration, basic photography, professional DJ and a standard stage.',1,560000,250,1700,1),
(3,'Premium Wedding Package','Deluxe royal menu, royal decoration, premium photography, cinematic videography, DJ, royal stage and premium lighting.',1,1200000,400,2300,1),
(4,'Birthday Package','Standard menu, classic decoration and a standard sound system for a joyful birthday party.',4,155000,100,1100,1),
(5,'Engagement Package','Premium menu, classic decoration, basic photography and ambient lighting for a graceful engagement.',2,320000,150,1700,1);

INSERT INTO package_services (package_id, service_id, quantity) VALUES
(1,1,1),(1,4,1),(1,10,1),
(2,2,1),(2,5,1),(2,6,1),(2,11,1),(2,12,1),
(3,3,1),(3,5,1),(3,7,1),(3,9,1),(3,11,1),(3,13,1),(3,15,1),
(4,1,1),(4,4,1),(4,10,1),
(5,2,1),(5,4,1),(5,6,1),(5,14,1);

INSERT INTO convenience_services (id, name, description, icon, pricing_type, price, unit_label) VALUES
(1,'Transportation','Guest and bridal transport by coaster, bus or luxury car. The price depends on distance, vehicles and timing, so our team prepares a quotation for you.','bi-bus-front','quotation',0,'vehicle'),
(2,'Guest Accommodation','Hotel rooms for out-of-town guests. The price depends on hotel, nights and rooms, so our team prepares a quotation for you.','bi-building','quotation',0,'room'),
(3,'Invitation Cards','Designed and printed wedding or event invitation cards with envelopes.','bi-envelope-paper-heart','fixed',150,'card'),
(4,'Makeup Services','Professional bridal or party makeup and hairstyling session.','bi-brush','fixed',25000,'session'),
(5,'Additional Event Equipment','Extra equipment sets such as red carpet, standing tables or LED screens.','bi-box-seam','fixed',2500,'set');
