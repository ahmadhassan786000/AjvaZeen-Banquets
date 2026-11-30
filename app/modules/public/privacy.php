<?php
$page_title = 'Privacy Policy'; $layout = 'public';
include APP_PATH . '/includes/header.php';
page_banner('Privacy Policy', 'How we handle your information');
?>
<section class="section"><div class="container" style="max-width:860px">
  <h2 class="h4 font-display">Information we collect</h2><p>Your name, email, phone number and password (stored only as a secure hash), plus event details, selected services, messages, complaints, reviews and uploaded images or payment receipts.</p>
  <h2 class="h4 font-display">How booking data is used</h2><p>We use your information to process reservations, verify payments, contact you about your event, show approved reviews and improve our service. We do not sell your data.</p>
  <h2 class="h4 font-display">Data protection</h2><p>Passwords are hashed, forms are protected against forgery, database queries are parameterised, and customers can only see their own bookings, payments and messages. Payment receipts are private and visible only to you and our administrators.</p>
  <h2 class="h4 font-display">Payment information</h2><p>AjvaZeen does not process card payments. We record the method, amount, reference and optional receipt image for cash or bank-transfer payments. We never ask for card numbers or PINs.</p>
  <h2 class="h4 font-display">Account management</h2><p>You can update your profile and password at any time from your panel. To close your account or request data removal, contact <?= e(setting('contact_email')) ?>. Booking and payment records may be kept as required for accounting.</p>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
