# AjvaZeen Banquets
**AjvaZeen: A Smart Banquet Reservation and Event Management System**
*Plan Smart. Celebrate Beautifully.*

A complete PHP 8 + MySQLi web application with a public website, a customer panel and an admin panel.
Procedural PHP, Bootstrap 5, vanilla JavaScript, no frameworks.

## 1. Features
**Public website:** home, about, how it works, banquet listing (search/filter/sort), banquet details (gallery, map, reviews), services, packages (+ comparison), convenience services, contact (stored in DB), FAQ, login, registration, forgot password, privacy policy, terms.

**Customer panel:** dashboard, explore banquets, 7-step reservation wizard (live cost, availability check, conflict prevention), my bookings, booking details + printable summary, **Event Change Impact Simulator**, **Weather Alerts** (OpenWeather), **Custom Service Builder**, convenience service requests, payments (cash / bank transfer + receipt upload), messages, **complaint management**, **notifications (bell + page)**, feedback & reviews, profile.

**Admin panel:** dashboard (Chart.js), banquet CRUD (multi-image upload, blocked dates), booking management (confirm / reject / complete / cancel + history), customers, services & categories, packages, convenience services & quotations, payment verification (audit history), feedback moderation, contact messages, customer messages, **complaint management**, notifications, reports (date filter, charts, print, CSV), website settings, profile.

**Security:** `password_hash`, prepared statements everywhere, CSRF tokens, session hardening + regeneration, role checks on every request, ownership checks, login throttling, secure uploads (MIME + image validation, random names, no execution in `uploads/`), private payment receipts served through PHP, protected private folders.

## 2. Technology
HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, JavaScript (Fetch API), PHP 8+, MySQLi, PHP sessions, PHP cURL, MySQL/MariaDB, Chart.js, SweetAlert2, OpenWeather API.

## 3. Folder structure
```
AjvaZeen-Banquets/
├── index.php  .htaccess  README.md        <- the ONLY files in the root
├── app/        config/ includes/ middleware/ helpers/ modules/
├── database/   ajvazeen.sql  seed-data.sql  schema-documentation.md
├── assets/     css/ js/ images/ vendor/
├── uploads/    banquets/ profiles/ payments/ feedback/ services/ branding/
├── storage/    logs/
└── documentation/  installation.md user-guide.md admin-guide.md project-architecture.md
```

## 4. Requirements
XAMPP with **PHP 8.0+** (with `mysqli`, `curl`, `fileinfo`, `mbstring`), Apache with **mod_rewrite** and **AllowOverride All**, MySQL/MariaDB. An internet connection in the browser (Bootstrap, icons, Chart.js, SweetAlert2 and Google Fonts load from CDNs).

## 5. Installation (XAMPP)
1. Copy the `AjvaZeen-Banquets` folder to `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open `http://localhost/phpmyadmin` -> **Import** -> choose `database/ajvazeen.sql` -> Go. (It creates the `ajvazeen` database.)
4. Open `http://localhost/AjvaZeen-Banquets/`.

If your MySQL root user has a password, copy `app/config/local.example.php` to `app/config/local.php` and set `DB_PASS`.

## 6. Configuration
`app/config/local.php` (create it from `local.example.php`; it is optional):
```php
define('DB_HOST','localhost'); define('DB_USER','root'); define('DB_PASS',''); define('DB_NAME','ajvazeen');
define('OPENWEATHER_API_KEY','your-key');   // weather alerts
define('MAIL_ENABLED', false);              // true only if PHP mail()/SMTP really works
```
Business settings (name, contacts, advance %, cancellation days, weekend surcharge, discounts, policies, bank details, logo) are edited in **Admin > Website Settings**.

## 7. Weather API
Create a free key at openweathermap.org and set `OPENWEATHER_API_KEY`. The app uses the 5-day / 3-hour forecast, so it only shows forecasts for about the next 5 days; later dates show "forecast not available yet". Without a key the page explains that weather is not configured. Risk rules are documented in `app/modules/weather/weather-service.php` and shown to users.

## 8. Default admin login
`http://localhost/AjvaZeen-Banquets/admin/login`
- Email: `admin@ajvazeen.local`
- Password: `Admin@12345`  **<- change it immediately in Admin > Profile.**

## 9. Customers
Visitors register at `/register` (always the *customer* role). Admin accounts can never be created from the public site.

## 10. Pricing rules (all calculated in PHP)
`Total = banquet (base + extra hours + weekend surcharge) + package (fixed price + extra guests) + additional services - bulk discount + fixed-price convenience services`.
Quotation-based convenience services count as Rs. 0 until the admin quotes them. Advance = configured % of the total. Remaining balance = confirmed amount (or estimate before confirmation) - **verified** payments. Sample prices in the seed data are placeholders; edit them in the admin panel.

## 11. Known limitations (please read)
- **Password reset e-mail:** works only when `MAIL_ENABLED` is true and PHP `mail()` is configured. Otherwise the page says so honestly, and admins can generate a temporary password in Admin > Customers.
- **E-mail change** is protected by re-entering the current password (no e-mail verification link without SMTP).
- **Payments:** cash and manual bank transfer only. No online gateway is simulated; JazzCash/Easypaisa need official merchant credentials.
- **Images:** the bundled banquet/service pictures are generated vector illustrations. Replace them with real photographs (Admin > Banquet Management > upload).
- **PDF summary:** the booking summary is a print-friendly page (Print / Save as PDF from the browser).
- **Google Maps:** uses key-less embed URLs (from latitude/longitude or an embed link).
- Third-party libraries load from CDNs; to run offline, download them into `assets/vendor/` and change the links in `app/includes/header.php` and `footer.php`.
- This delivery was written without a PHP/MySQL runtime available to the author, so it has been checked statically only (file/route/include cross-checks and bracket balance). **Run the checklist in `documentation/installation.md` after importing** and report any error found in `storage/logs/php-error.log`.

## 12. Troubleshooting
| Problem | Fix |
|---|---|
| 404 on every page except home | Enable `mod_rewrite` and set `AllowOverride All` for htdocs in `httpd.conf`, restart Apache |
| "Database connection failed" | Start MySQL, import `database/ajvazeen.sql`, check `app/config/local.php` |
| Blank page | Set `define('APP_DEBUG', true);` in `local.php` and read `storage/logs/php-error.log` |
| Images/CSS not styled | Check internet access (CDN) and that the folder name matches the URL |
| Uploads fail | Ensure `uploads/` is writable and PHP `upload_max_filesize` >= 4M |
| Weather says "not configured" | Add `OPENWEATHER_API_KEY` to `local.php` |
