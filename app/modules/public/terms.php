<?php
$page_title = 'Terms & Conditions'; $layout = 'public';
include APP_PATH . '/includes/header.php';
page_banner('Terms & Conditions', 'Please read before booking');
?>
<section class="section"><div class="container" style="max-width:860px">
  <h2 class="h4 font-display">Booking rules</h2><p>Reservations are requests until confirmed by our team. Only confirmed bookings secure a date and time. Guest counts must not exceed the banquet capacity and must meet any stated minimum. Bookings need at least <?= (int)setting('min_notice_days', 2) ?> day(s) notice.</p>
  <h2 class="h4 font-display">Payment conditions</h2><p><?= nl2br(e(setting('advance_policy'))) ?></p>
  <h2 class="h4 font-display">Cancellation policy</h2><p><?= nl2br(e(setting('cancellation_policy'))) ?></p>
  <h2 class="h4 font-display">Refund policy</h2><p><?= nl2br(e(setting('refund_policy'))) ?></p>
  <h2 class="h4 font-display">Customer responsibilities</h2><p>Provide accurate details, follow the banquet rules, and take responsibility for damage caused by you or your guests.</p>
  <h2 class="h4 font-display">Service conditions</h2><p>Displayed prices are estimates until confirmation. Quotation-based convenience services are priced individually. Weather information is a forecast and not a guarantee.</p>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
