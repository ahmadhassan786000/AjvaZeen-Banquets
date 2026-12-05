<?php
// ---------- Automatic, idempotent schema upgrade ----------
// Runs once (remembered in website_settings), so existing databases get the new table/column
// without re-importing the dump. The same statements are also in database/migrations/.
function schema_refunds_upgrade() {
    if (setting('schema_refunds_v1') === '1') return;
    global $conn;
    try {
        // 1) convenience lines can be "cancelled" when their booking is cancelled
        mysqli_query($conn, "ALTER TABLE booking_convenience_services MODIFY `status` ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending'");
        // 2) refund requests (one per cancelled/rejected booking that has verified payments)
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `refunds` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // 3) clean up bookings that were cancelled/rejected before this upgrade
        mysqli_query($conn, "UPDATE booking_convenience_services c JOIN bookings b ON b.id = c.booking_id SET c.status = 'cancelled' WHERE b.status IN ('cancelled','rejected') AND c.status IN ('pending','approved')");
        mysqli_query($conn, "INSERT IGNORE INTO refunds (booking_id, user_id, status)
            SELECT b.id, b.user_id, 'awaiting_details' FROM bookings b
            WHERE b.status IN ('cancelled','rejected') AND EXISTS (SELECT 1 FROM payments p WHERE p.booking_id = b.id AND p.status = 'verified')");
        mysqli_query($conn, "INSERT INTO website_settings (setting_key, setting_value) VALUES ('schema_refunds_v1', '1') ON DUPLICATE KEY UPDATE setting_value = '1'");
    } catch (Throwable $e) {
        error_log('Schema upgrade failed: ' . $e->getMessage());
    }
}

// Convenience requests have three decisions only: pending, approved, rejected (plus "cancelled", set by the system
// when a booking is cancelled). Old "completed" rows become "approved".
function schema_conv_status_upgrade() {
    if (setting('schema_conv_status_v2') === '1') return;
    global $conn;
    try {
        mysqli_query($conn, "UPDATE booking_convenience_services SET status = 'approved' WHERE status = 'completed'");
        mysqli_query($conn, "ALTER TABLE booking_convenience_services MODIFY `status` ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending'");
        // advance of open bookings = the configured percentage of the amount that is binding (fixes values saved before this rule)
        $pct = (float)setting('advance_payment_percent', 30);
        mysqli_query($conn, "UPDATE bookings SET advance_required = CEIL(COALESCE(confirmed_amount, total_amount) * " . $pct . " / 100) WHERE status IN ('pending','confirmed')");
        mysqli_query($conn, "INSERT INTO website_settings (setting_key, setting_value) VALUES ('schema_conv_status_v2', '1') ON DUPLICATE KEY UPDATE setting_value = '1'");
    } catch (Throwable $e) {
        error_log('Schema upgrade (convenience status) failed: ' . $e->getMessage());
    }
}

// Complaints no longer have a priority: remove the old column from existing databases.
function schema_complaint_priority_upgrade() {
    global $conn;
    try {
        $has = mysqli_query($conn, "SHOW COLUMNS FROM complaints LIKE 'priority'");
        if ($has && mysqli_num_rows($has) > 0) mysqli_query($conn, "ALTER TABLE complaints DROP COLUMN priority");
    } catch (Throwable $e) {
        error_log('Schema upgrade (complaint priority) failed: ' . $e->getMessage());
    }
}

function ensure_schema_updates() {
    schema_refunds_upgrade();
    schema_conv_status_upgrade();
    schema_complaint_priority_upgrade();
}
