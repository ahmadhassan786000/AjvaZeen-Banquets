<?php
$page_title = 'About Us'; $layout = 'public';
include APP_PATH . '/includes/header.php';
page_banner('About AjvaZeen', 'A smart way to reserve banquets and plan events');
?>
<section class="section"><div class="container">
  <div class="row g-5 align-items-center">
    <div class="col-lg-6"><h2 class="section-title">Who we are</h2><div class="gold-rule"></div>
      <p>AjvaZeen Banquets is an online banquet reservation and event management platform. Customers explore banquet halls, check availability, customise services and see their event cost before they reserve. Our team manages every booking, payment and request from one admin panel.</p>
      <p>We built AjvaZeen so that planning a wedding, engagement or birthday feels organised instead of stressful.</p></div>
    <div class="col-lg-6"><img class="img-fluid rounded-4 shadow" src="<?= asset('images/banquets/grand-royal-hall-2.svg') ?>" alt="Decorated banquet hall"></div>
  </div>
  <div class="row g-4 mt-4">
    <div class="col-md-6"><div class="card h-100 p-4"><h3 class="h4"><i class="bi bi-bullseye text-gold"></i> Our mission</h3><p class="mb-0">To make event reservations simple, transparent and reliable for every family and organisation we serve.</p></div></div>
    <div class="col-md-6"><div class="card h-100 p-4"><h3 class="h4"><i class="bi bi-eye text-gold"></i> Our vision</h3><p class="mb-0">To be the most trusted event-planning platform, where every celebration starts with clear information and ends with happy guests.</p></div></div>
  </div>
  <h2 class="section-title mt-5">Platform objectives</h2><div class="gold-rule"></div>
  <div class="row g-4">
    <?php foreach ([['bi-calendar2-check','Reliable reservations','Only confirmed bookings block a date, and double booking is prevented by the system.'],['bi-receipt','Honest pricing','Prices come from our price list and are recalculated by the server before saving.'],['bi-cloud-sun','Smarter decisions','Weather checks and the impact simulator help you plan with real data.'],['bi-headset','Direct support','Messages, complaints and notifications keep you in touch with our team.']] as $o): ?>
      <div class="col-md-6 col-lg-3"><div class="step-card"><div class="icon-circle mb-3"><i class="bi <?= $o[0] ?>"></i></div><h3 class="h6"><?= $o[1] ?></h3><p class="small text-muted mb-0"><?= $o[2] ?></p></div></div>
    <?php endforeach; ?>
  </div>
  <h2 class="section-title mt-5">How the system helps you</h2><div class="gold-rule"></div>
  <p class="section-sub">You can compare halls, build a custom service list, simulate changes in guests or date, track payments and message the team, all without visiting the office. Our commitment is convenient reservations with clear communication at every step.</p>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
