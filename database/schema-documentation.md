# Database schema documentation

Database: `ajvazeen` (MySQL / MariaDB, InnoDB, utf8mb4). 28 tables. Import file: `ajvazeen.sql` (schema + seed). `seed-data.sql` contains only the seed part.

## Tables

### `users`
Customers and admins (role). Passwords stored only as hashes.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `full_name` | VARCHAR(100) NOT NULL |
| `email` | VARCHAR(150) NOT NULL |
| `phone` | VARCHAR(25) NOT NULL DEFAULT '' |
| `password_hash` | VARCHAR(255) NOT NULL |
| `role` | ENUM('customer','admin') NOT NULL DEFAULT 'customer' |
| `status` | ENUM('active','inactive') NOT NULL DEFAULT 'active' |
| `profile_image` | VARCHAR(255) DEFAULT NULL |
| `reset_token_hash` | CHAR(64) DEFAULT NULL |
| `reset_expires` | DATETIME DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

Unique: (email)

### `remember_tokens`
Secure "remember me" tokens (selector + hashed validator).

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `user_id` | INT UNSIGNED NOT NULL |
| `selector` | CHAR(18) NOT NULL |
| `token_hash` | CHAR(64) NOT NULL |
| `expires_at` | DATETIME NOT NULL |

Foreign keys: `user_id` -> `users.id` ON DELETE CASCADE

Unique: (selector)

### `login_attempts`
Failed logins for throttling.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `email` | VARCHAR(150) NOT NULL |
| `ip_address` | VARCHAR(45) NOT NULL |
| `attempted_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

### `event_categories`
Wedding, Engagement, Birthday...

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(80) NOT NULL |
| `is_active` | TINYINT(1) NOT NULL DEFAULT 1 |

Unique: (name)

### `banquets`
Banquet halls: capacity, pricing, status (active/inactive/archived).

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(120) NOT NULL |
| `description` | TEXT |
| `address` | VARCHAR(255) NOT NULL |
| `city` | VARCHAR(80) NOT NULL |
| `latitude` | DECIMAL(9,6) DEFAULT NULL |
| `longitude` | DECIMAL(9,6) DEFAULT NULL |
| `map_embed_url` | VARCHAR(500) DEFAULT NULL |
| `capacity` | INT UNSIGNED NOT NULL |
| `min_guests` | INT UNSIGNED NOT NULL DEFAULT 1 |
| `base_price` | DECIMAL(12,2) NOT NULL |
| `extra_hour_charge` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `rules_policies` | TEXT |
| `is_featured` | TINYINT(1) NOT NULL DEFAULT 0 |
| `status` | ENUM('active','inactive','archived') NOT NULL DEFAULT 'active' |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

### `banquet_categories`
Event types each banquet supports (many-to-many).

| Column | Definition |
|---|---|
| `banquet_id` | INT UNSIGNED NOT NULL |
| `category_id` | INT UNSIGNED NOT NULL |

Foreign keys: `banquet_id` -> `banquets.id` ON DELETE CASCADE; `category_id` -> `event_categories.id` ON DELETE CASCADE

### `banquet_images`
Gallery images, one primary.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `banquet_id` | INT UNSIGNED NOT NULL |
| `image_path` | VARCHAR(255) NOT NULL |
| `is_primary` | TINYINT(1) NOT NULL DEFAULT 0 |
| `sort_order` | INT NOT NULL DEFAULT 0 |

Foreign keys: `banquet_id` -> `banquets.id` ON DELETE CASCADE

### `banquet_facilities`
Facilities per banquet.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `banquet_id` | INT UNSIGNED NOT NULL |
| `facility_name` | VARCHAR(80) NOT NULL |
| `icon` | VARCHAR(40) DEFAULT 'bi-check2' |

Foreign keys: `banquet_id` -> `banquets.id` ON DELETE CASCADE

### `banquet_availability`
Dates blocked by admin.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `banquet_id` | INT UNSIGNED NOT NULL |
| `blocked_date` | DATE NOT NULL |
| `reason` | VARCHAR(150) DEFAULT NULL |

Foreign keys: `banquet_id` -> `banquets.id` ON DELETE CASCADE

Unique: (banquet_id, blocked_date)

### `service_categories`
Catering, Decoration...

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(80) NOT NULL |
| `icon` | VARCHAR(40) DEFAULT 'bi-stars' |
| `image` | VARCHAR(255) DEFAULT NULL |
| `sort_order` | INT NOT NULL DEFAULT 0 |

Unique: (name)

### `services`
Priced services (fixed / per guest / per unit).

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `category_id` | INT UNSIGNED NOT NULL |
| `name` | VARCHAR(120) NOT NULL |
| `description` | TEXT |
| `details` | VARCHAR(255) DEFAULT NULL |
| `image` | VARCHAR(255) DEFAULT NULL |
| `pricing_type` | ENUM('fixed','per_guest','per_unit') NOT NULL DEFAULT 'fixed' |
| `price` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `unit_label` | VARCHAR(40) DEFAULT NULL |
| `is_active` | TINYINT(1) NOT NULL DEFAULT 1 |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `category_id` -> `service_categories.id`

### `service_packages`
Predefined bundles.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(120) NOT NULL |
| `description` | TEXT |
| `event_category_id` | INT UNSIGNED DEFAULT NULL |
| `price` | DECIMAL(12,2) NOT NULL |
| `guests_included` | INT UNSIGNED NOT NULL DEFAULT 100 |
| `extra_guest_price` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `is_customizable` | TINYINT(1) NOT NULL DEFAULT 1 |
| `is_active` | TINYINT(1) NOT NULL DEFAULT 1 |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `event_category_id` -> `event_categories.id` ON DELETE SET NULL

### `package_services`
Services included in a package.

| Column | Definition |
|---|---|
| `package_id` | INT UNSIGNED NOT NULL |
| `service_id` | INT UNSIGNED NOT NULL |
| `quantity` | INT UNSIGNED NOT NULL DEFAULT 1 |

Foreign keys: `package_id` -> `service_packages.id` ON DELETE CASCADE; `service_id` -> `services.id` ON DELETE CASCADE

### `convenience_services`
Transport, accommodation, cards, makeup, equipment (fixed or quotation).

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(120) NOT NULL |
| `description` | TEXT |
| `icon` | VARCHAR(40) DEFAULT 'bi-stars' |
| `pricing_type` | ENUM('fixed','quotation') NOT NULL DEFAULT 'fixed' |
| `price` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `unit_label` | VARCHAR(40) DEFAULT 'unit' |
| `is_active` | TINYINT(1) NOT NULL DEFAULT 1 |

### `bookings`
Reservations with price snapshots and status.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `reference` | VARCHAR(20) NOT NULL |
| `user_id` | INT UNSIGNED NOT NULL |
| `banquet_id` | INT UNSIGNED NOT NULL |
| `category_id` | INT UNSIGNED DEFAULT NULL |
| `package_id` | INT UNSIGNED DEFAULT NULL |
| `package_name` | VARCHAR(120) DEFAULT NULL |
| `event_date` | DATE NOT NULL |
| `start_time` | TIME NOT NULL |
| `end_time` | TIME NOT NULL |
| `guests` | INT UNSIGNED NOT NULL |
| `customer_name` | VARCHAR(100) NOT NULL |
| `customer_phone` | VARCHAR(25) NOT NULL |
| `customer_email` | VARCHAR(150) NOT NULL |
| `special_requirements` | TEXT |
| `banquet_total` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `package_charge` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `services_subtotal` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `discount_amount` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `services_total` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `convenience_total` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `total_amount` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `advance_required` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `confirmed_amount` | DECIMAL(12,2) DEFAULT NULL |
| `status` | ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending' |
| `cancellation_reason` | VARCHAR(255) DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

Foreign keys: `user_id` -> `users.id`; `banquet_id` -> `banquets.id`; `category_id` -> `event_categories.id` ON DELETE SET NULL; `package_id` -> `service_packages.id` ON DELETE SET NULL

Unique: (reference)

### `booking_status_history`
Audit trail of status changes.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `booking_id` | INT UNSIGNED NOT NULL |
| `old_status` | VARCHAR(20) DEFAULT NULL |
| `new_status` | VARCHAR(20) NOT NULL |
| `changed_by` | INT UNSIGNED DEFAULT NULL |
| `note` | VARCHAR(255) DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `booking_id` -> `bookings.id` ON DELETE CASCADE

### `booking_services`
Service lines snapshotted at booking time.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `booking_id` | INT UNSIGNED NOT NULL |
| `service_id` | INT UNSIGNED DEFAULT NULL |
| `service_name` | VARCHAR(120) NOT NULL |
| `category_name` | VARCHAR(80) DEFAULT NULL |
| `quantity` | INT UNSIGNED NOT NULL DEFAULT 1 |
| `unit_price` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `line_total` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `source` | ENUM('custom','package') NOT NULL DEFAULT 'custom' |

Foreign keys: `booking_id` -> `bookings.id` ON DELETE CASCADE; `service_id` -> `services.id` ON DELETE SET NULL

### `booking_convenience_services`
Convenience requests per booking with quote and status.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `booking_id` | INT UNSIGNED NOT NULL |
| `convenience_id` | INT UNSIGNED DEFAULT NULL |
| `service_name` | VARCHAR(120) NOT NULL |
| `quantity` | INT UNSIGNED NOT NULL DEFAULT 1 |
| `unit_price` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `line_total` | DECIMAL(12,2) NOT NULL DEFAULT 0 |
| `is_quotation` | TINYINT(1) NOT NULL DEFAULT 0 |
| `instructions` | VARCHAR(500) DEFAULT NULL |
| `status` | ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending' |
| `admin_note` | VARCHAR(255) DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `booking_id` -> `bookings.id` ON DELETE CASCADE; `convenience_id` -> `convenience_services.id` ON DELETE SET NULL

### `payments`
Customer payment submissions; only verified ones count.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `booking_id` | INT UNSIGNED NOT NULL |
| `user_id` | INT UNSIGNED NOT NULL |
| `amount` | DECIMAL(12,2) NOT NULL |
| `method` | ENUM('cash','bank_transfer') NOT NULL |
| `transaction_ref` | VARCHAR(80) DEFAULT NULL |
| `receipt_path` | VARCHAR(255) DEFAULT NULL |
| `notes` | VARCHAR(255) DEFAULT NULL |
| `status` | ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending' |
| `admin_note` | VARCHAR(255) DEFAULT NULL |
| `verified_by` | INT UNSIGNED DEFAULT NULL |
| `verified_at` | DATETIME DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `booking_id` -> `bookings.id`; `user_id` -> `users.id`

Unique: (transaction_ref)

### `payment_history`
Audit trail of payment status changes.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `payment_id` | INT UNSIGNED NOT NULL |
| `old_status` | VARCHAR(20) DEFAULT NULL |
| `new_status` | VARCHAR(20) NOT NULL |
| `changed_by` | INT UNSIGNED DEFAULT NULL |
| `note` | VARCHAR(255) DEFAULT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `payment_id` -> `payments.id` ON DELETE CASCADE

### `feedback`
One review per completed booking, moderated.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `booking_id` | INT UNSIGNED NOT NULL |
| `user_id` | INT UNSIGNED NOT NULL |
| `banquet_id` | INT UNSIGNED NOT NULL |
| `rating` | TINYINT UNSIGNED NOT NULL |
| `review` | TEXT NOT NULL |
| `image` | VARCHAR(255) DEFAULT NULL |
| `status` | ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending' |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `booking_id` -> `bookings.id`; `user_id` -> `users.id`; `banquet_id` -> `banquets.id`

Unique: (booking_id)

### `contact_messages`
Public contact form submissions.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `name` | VARCHAR(100) NOT NULL |
| `email` | VARCHAR(150) NOT NULL |
| `subject` | VARCHAR(150) NOT NULL |
| `message` | TEXT NOT NULL |
| `status` | ENUM('new','read','resolved') NOT NULL DEFAULT 'new' |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

### `conversations`
Customer-admin conversations.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `user_id` | INT UNSIGNED NOT NULL |
| `booking_id` | INT UNSIGNED DEFAULT NULL |
| `subject` | VARCHAR(150) NOT NULL |
| `status` | ENUM('open','closed') NOT NULL DEFAULT 'open' |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

Foreign keys: `user_id` -> `users.id` ON DELETE CASCADE; `booking_id` -> `bookings.id` ON DELETE SET NULL

### `messages`
Messages inside conversations.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `conversation_id` | INT UNSIGNED NOT NULL |
| `sender_id` | INT UNSIGNED NOT NULL |
| `sender_role` | ENUM('customer','admin') NOT NULL |
| `body` | TEXT NOT NULL |
| `is_read` | TINYINT(1) NOT NULL DEFAULT 0 |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `conversation_id` -> `conversations.id` ON DELETE CASCADE; `sender_id` -> `users.id` ON DELETE CASCADE

### `complaints`
Complaint tickets.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `reference` | VARCHAR(20) NOT NULL |
| `user_id` | INT UNSIGNED NOT NULL |
| `booking_id` | INT UNSIGNED DEFAULT NULL |
| `category` | ENUM('booking','payment','service','banquet','staff','other') NOT NULL DEFAULT 'other' |
| `priority` | ENUM('low','medium','high') NOT NULL DEFAULT 'medium' |
| `subject` | VARCHAR(150) NOT NULL |
| `description` | TEXT NOT NULL |
| `status` | ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open' |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

Foreign keys: `user_id` -> `users.id` ON DELETE CASCADE; `booking_id` -> `bookings.id` ON DELETE SET NULL

Unique: (reference)

### `complaint_replies`
Replies on complaints.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `complaint_id` | INT UNSIGNED NOT NULL |
| `user_id` | INT UNSIGNED NOT NULL |
| `sender_role` | ENUM('customer','admin') NOT NULL |
| `body` | TEXT NOT NULL |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `complaint_id` -> `complaints.id` ON DELETE CASCADE; `user_id` -> `users.id` ON DELETE CASCADE

### `notifications`
In-app notifications.

| Column | Definition |
|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT PRIMARY KEY |
| `user_id` | INT UNSIGNED NOT NULL |
| `title` | VARCHAR(150) NOT NULL |
| `message` | VARCHAR(500) NOT NULL |
| `link` | VARCHAR(255) DEFAULT NULL |
| `type` | ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info' |
| `is_read` | TINYINT(1) NOT NULL DEFAULT 0 |
| `created_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP |

Foreign keys: `user_id` -> `users.id` ON DELETE CASCADE

### `website_settings`
Key/value site settings and pricing rules.

| Column | Definition |
|---|---|
| `setting_key` | VARCHAR(60) NOT NULL PRIMARY KEY |
| `setting_value` | TEXT |
| `updated_at` | TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP |

## Key relationships

- `users 1-N bookings`, `banquets 1-N bookings`, `bookings 1-N booking_services / booking_convenience_services / payments / booking_status_history`.
- `banquets N-N event_categories` through `banquet_categories`; `service_packages N-N services` through `package_services`.
- `bookings 1-1 feedback` (unique `booking_id`).
- Historical consistency: bookings store price snapshots and service/package names, so later price edits or deletions do not change past bookings.

## Default data

Admin account, website settings, 7 event categories, 5 sample banquets, 8 service categories, 18 services, 5 packages and 5 convenience services. No customers, bookings, payments or reviews are inserted.