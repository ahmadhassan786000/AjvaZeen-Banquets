# Installation guide
See README.md sections 4-8 for the short version.

## Detailed steps
1. Install XAMPP (PHP 8.0 or newer). In `php.ini` make sure these are enabled: `extension=mysqli`, `extension=curl`, `extension=fileinfo`, `extension=mbstring` (they are by default).
2. Copy the project folder into `htdocs`.
3. In `C:\xampp\apache\conf\httpd.conf` the `htdocs` directory block must contain `AllowOverride All`. Restart Apache.
4. phpMyAdmin -> Import `database/ajvazeen.sql`.
5. Visit `http://localhost/AjvaZeen-Banquets/`.

## First-run test checklist (about 20 minutes)
Public: home, banquets filters, a banquet detail page, services, packages compare, contact form, FAQ, register.
Customer: login, create reservation (try over-capacity guests, then a valid one), view booking, cancel a pending booking, simulator, builder -> reservation, convenience request, submit a bank-transfer payment with a receipt, send a message, submit a complaint, check the notification bell.
Admin: log in at `/admin/login`, confirm the booking (try confirming two overlapping bookings: the second must be refused), verify the payment, mark the event completed, then as the customer leave a review and approve it as admin, open Reports and export a CSV, edit Website Settings, add a banquet with images.
Security: open `/app/config/database.php` in the browser (must be 403), open `/customer/dashboard` logged out (redirect), open `/admin/dashboard` as a customer (403), upload a `.php` file as an image (must be refused).
