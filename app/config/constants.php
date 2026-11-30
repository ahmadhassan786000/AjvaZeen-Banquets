<?php
// Application-wide constants (no secrets here)
define('APP_NAME', 'AjvaZeen Banquets');
define('APP_VERSION', '1.0.0');

define('ROLE_CUSTOMER', 'customer');
define('ROLE_ADMIN', 'admin');

define('BOOKING_STATUSES', ['pending', 'confirmed', 'rejected', 'cancelled', 'completed']);
define('PAYMENT_STATUSES', ['pending', 'verified', 'rejected']);
define('COMPLAINT_STATUSES', ['open', 'in_progress', 'resolved', 'closed']);

define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024);          // 3 MB per image
define('MAX_RECEIPT_BYTES', 4 * 1024 * 1024);         // 4 MB per receipt
define('ALLOWED_IMAGE_MIMES', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
define('ALLOWED_RECEIPT_MIMES', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf']);

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);
define('REMEMBER_DAYS', 30);
