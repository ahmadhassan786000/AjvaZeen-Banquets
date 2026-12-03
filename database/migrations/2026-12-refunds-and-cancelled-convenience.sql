-- AjvaZeen Banquets - upgrade for databases created before this change
-- (The application also applies this automatically on the first page load; running it by hand is optional.)
--  1) convenience requests of a cancelled booking become 'cancelled' (no admin approval needed)
--  2) refunds: when a booking with verified payments is cancelled, the customer sends bank details and the admin returns the money

ALTER TABLE `booking_convenience_services`
  MODIFY `status` ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending';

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

-- clean up bookings that were cancelled/rejected before this upgrade
UPDATE `booking_convenience_services` c JOIN `bookings` b ON b.id = c.booking_id
   SET c.status = 'cancelled' WHERE b.status IN ('cancelled','rejected') AND c.status IN ('pending','approved');
INSERT IGNORE INTO `refunds` (booking_id, user_id, status)
   SELECT b.id, b.user_id, 'awaiting_details' FROM `bookings` b
   WHERE b.status IN ('cancelled','rejected') AND EXISTS (SELECT 1 FROM `payments` p WHERE p.booking_id = b.id AND p.status = 'verified');

INSERT INTO `website_settings` (setting_key, setting_value) VALUES ('schema_refunds_v1', '1') ON DUPLICATE KEY UPDATE setting_value = '1';
