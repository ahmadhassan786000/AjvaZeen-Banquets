# Architecture
- **Front controller:** `index.php` loads config, DB, helpers, starts a hardened session, matches the route against a table and `require`s the module file. `.htaccess` rewrites unknown paths to `index.php?route=...` and blocks private folders.
- **Layers:** `app/config` (settings), `app/includes` (layouts, DB wrappers, shared functions), `app/middleware` (guest/auth/admin guards), `app/helpers` (security, validation, pricing engine, booking rules, banquet queries), `app/modules/*` (one file per page/action).
- **Pricing engine** (`helpers/pricing.php`): the single source of truth. Browser JS only displays values returned by `api/estimate`; saving a booking recalculates everything.
- **Booking integrity:** reservations run in a transaction that locks the banquet row (`SELECT ... FOR UPDATE`) and re-checks conflicts. Only `confirmed` bookings and admin-blocked dates block a slot. Admin confirmation uses the same lock and conflict check. Status changes are written to `booking_status_history`; prices are snapshotted in `bookings`, `booking_services`, `booking_convenience_services`.
- **Payments:** `payments` (customer submissions) + `payment_history` (audit). Only verified payments count; verified/rejected rows are locked.
- **Notifications:** `notifications` table written by `notify()`; the bell polls `api/notifications` every 30 s.
- **Weather:** `modules/weather/weather-service.php` (cURL to OpenWeather, documented risk thresholds).
- **Security:** CSRF on every POST (form field or `X-CSRF-Token`), prepared statements, output escaping with `e()`, upload validation, role checks in middleware, login throttling table.
