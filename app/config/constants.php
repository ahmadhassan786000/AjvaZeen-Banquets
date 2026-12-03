<?php
// Application-wide constants (no secrets here)
define('APP_NAME', 'AjwaZeen Banquets');
define('APP_VERSION', '1.0.0');

define('ROLE_CUSTOMER', 'customer');
define('ROLE_ADMIN', 'admin');

define('DEFAULT_EVENT_START', '18:00');   // start time pre-filled in the booking forms
define('DEFAULT_EVENT_HOURS', 4);          // default event length in hours (end time = start + this)
define('BOOKING_STATUSES', ['pending', 'confirmed', 'rejected', 'cancelled', 'completed']);
define('PAYMENT_STATUSES', ['pending', 'verified', 'rejected']);
define('COMPLAINT_STATUSES', ['open', 'in_progress', 'resolved', 'closed']);

define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024);          // 3 MB per image
define('MAX_RECEIPT_BYTES', 4 * 1024 * 1024);         // 4 MB per receipt
define('ALLOWED_IMAGE_MIMES', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
define('ALLOWED_RECEIPT_MIMES', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf']);

define('REMEMBER_DAYS', 30);
