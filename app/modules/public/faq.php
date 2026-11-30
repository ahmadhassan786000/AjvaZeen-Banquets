<?php
$page_title = 'FAQ'; $layout = 'public';
$faqs = [
 'Registration' => [['Do I need an account to browse?','No. Banquets, services and packages are open to everyone. You need an account to submit a reservation.'],['Can I register as an admin?','No. Public registration always creates a customer account.']],
 'Banquet availability' => [['How is availability decided?','A banquet is unavailable for a slot only if another booking is confirmed for an overlapping time, or if the admin blocked the date.'],['Does a pending request hold my date?','No. A date is secured only after the admin confirms your booking.']],
 'Booking process' => [['How do I make a reservation?','Log in, open Create Reservation, and follow the seven steps: banquet, event details, your details, services, convenience services, cost review and submit.'],['Can the price change after I submit?','The estimate is calculated from our current price list. The binding amount is fixed when the admin confirms your booking.']],
 'Advance payment' => [['How much is the advance?','The advance percentage is set by management (shown in your cost review). Payment is by cash or bank transfer and counts after verification.']],
 'Cancellation' => [['Can I cancel?','Pending requests can be cancelled anytime. Confirmed bookings can be cancelled online until the cut-off set in our cancellation policy; later cancellations go through our team.']],
 'Weather alerts' => [['How far ahead can I see the forecast?','Forecasts are available for about the next five days. For later dates we show that no reliable forecast exists yet.']],
 'Custom packages' => [['Can I change a package?','Yes. Packages are starting points: add extra services or switch options before submitting.']],
 'Convenience services' => [['What are convenience services?','Transport, guest accommodation, invitation cards, makeup and extra equipment. Some have fixed prices; others need a quotation from our team.']],
 'Booking confirmation' => [['How will I know my booking is confirmed?','You will see the status change in My Bookings and receive an in-app notification.']],
];
include APP_PATH . '/includes/header.php';
page_banner('Frequently Asked Questions', 'Quick answers before you book');
?>
<section class="section"><div class="container" style="max-width:860px">
  <?php $n = 0; foreach ($faqs as $group => $items): ?>
    <h2 class="h4 font-display mt-4"><?= e($group) ?></h2>
    <div class="accordion" id="g<?= $n ?>">
      <?php foreach ($items as $i => $q): $id = "q{$n}_{$i}"; ?>
        <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $id ?>"><?= e($q[0]) ?></button></h3>
          <div id="<?= $id ?>" class="accordion-collapse collapse" data-bs-parent="#g<?= $n ?>"><div class="accordion-body"><?= e($q[1]) ?></div></div></div>
      <?php endforeach; ?>
    </div>
  <?php $n++; endforeach; ?>
  <div class="text-center mt-5"><p>Still have a question?</p><a href="<?= url('contact') ?>" class="btn btn-royal">Contact us</a></div>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
