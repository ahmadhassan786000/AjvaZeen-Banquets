<?php
$page_title = 'How It Works'; $layout = 'public';
include APP_PATH . '/includes/header.php';
page_banner('How AjvaZeen Works', 'A step-by-step guide for first-time visitors');
$sections = [
 ['A','Finding a Banquet','bi-search',[['Browse banquet halls','Open Banquets to see every active hall with photos, city, capacity and starting price.'],['Compare facilities','Use filters for location, capacity, price and facilities such as parking, bridal suite or generator.'],['Check capacity and pricing','Each hall shows its maximum capacity and base price. Extra hours and weekends may add charges.']]],
 ['B','Making a Reservation','bi-calendar-plus',[['Select date and time','Choose your event date, start and end time and your expected guests.'],['Enter your details','Confirm your name, phone, email and any special requirements.'],['Check availability','The system checks confirmed bookings and blocked dates for your slot.'],['Submit the request','Your request is sent to our team as Pending until it is confirmed.']]],
 ['C','Customizing Your Event','bi-sliders',[['Select catering','Menus are priced per guest, so the total follows your guest count.'],['Choose decoration','Pick a classic or royal decoration package.'],['Add photography','Choose photographer and videographer coverage.'],['Sound, stage and lighting','Add sound systems, stage setups and lighting. Or start from a ready package.']]],
 ['D','Smart Planning','bi-lightbulb',[['Weather alerts','For events within the next five days we show the real forecast and a Low, Moderate or High risk level with clear rules.'],['Event Impact Simulator','Change guests, date, timing or services and compare the old and new cost side by side.'],['Guests, budget and capacity','If your guest count passes the hall capacity, the simulator warns you by how many guests.']]],
 ['E','Payment','bi-credit-card',[['Advance payment','After confirmation, pay the advance (a percentage set by management).'],['Payment verification','Pay by cash or bank transfer and submit the reference or receipt. Our team verifies it.'],['Remaining balance','The balance is the confirmed amount minus verified payments.']]],
 ['F','Managing Bookings','bi-clipboard-check',[['View reservations','My Bookings lists every request with its status.'],['Check status','Pending, Confirmed, Rejected, Cancelled or Completed, with notifications on every change.'],['Cancellation rules','See our cancellation policy on the booking page and in the Terms.'],['Give feedback','After a completed event, rate the banquet and share a review.']]],
];
?>
<section class="section"><div class="container">
  <?php foreach ($sections as $s): ?>
    <div class="row g-4 mb-5">
      <div class="col-lg-3"><div class="icon-circle mb-2"><i class="bi <?= $s[2] ?>"></i></div><h2 class="h3 font-display">Section <?= $s[0] ?>: <?= $s[1] ?></h2></div>
      <div class="col-lg-9"><div class="row g-3">
        <?php foreach ($s[3] as $i => $st): ?>
          <div class="col-md-6"><div class="step-card"><div class="step-num"><?= $i + 1 ?></div><h3 class="h6"><?= $st[0] ?></h3><p class="small text-muted mb-0"><?= $st[1] ?></p></div></div>
        <?php endforeach; ?>
      </div></div>
    </div>
  <?php endforeach; ?>
  <div class="card p-4 bg-lavender mb-4"><h2 class="h4 font-display">Example: planning a wedding for 200 guests</h2>
    <ol class="mb-0"><li>Search Islamabad halls for 200+ guests and open Grand Royal Hall.</li><li>Pick a Saturday. The weekend surcharge appears in the cost review.</li><li>Choose the Standard Wedding Package and add Premium Photography.</li><li>Open the Simulator and raise guests to 300 to see the extra cost and the capacity warning if any.</li><li>Submit. After confirmation, pay the advance and track everything in your panel.</li></ol></div>
  <div class="text-center"><a href="<?= url('banquets') ?>" class="btn btn-royal btn-lg me-2">Explore banquets</a><a href="<?= url('register') ?>" class="btn btn-outline-royal btn-lg">Create account</a></div>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
