<?php
// Also served at /customer and /customer/dashboard (login required there)
if (str_starts_with($ROUTE_NAME ?? '', 'customer')) require APP_PATH . '/middleware/auth.php';
$page_title = 'Plan Smart. Celebrate Beautifully.'; $layout = 'public'; $page_scripts = ['home.js'];
$featured = search_banquets(['featured' => 1, 'limit' => 3]);
if (!$featured) $featured = search_banquets(['limit' => 3]);
$cities = db_all("SELECT DISTINCT city FROM banquets WHERE status='active' ORDER BY city");
$cats = db_all("SELECT id, name FROM event_categories WHERE is_active = 1 ORDER BY id");
$reviews = db_all("SELECT f.rating, f.review, u.full_name, b.name AS banquet FROM feedback f JOIN users u ON u.id = f.user_id JOIN banquets b ON b.id = f.banquet_id WHERE f.status = 'approved' ORDER BY f.created_at DESC LIMIT 3");
include APP_PATH . '/includes/header.php';
?>
<?php
// Hero slides: each links to the banquet list filtered by the matching event type (when that event type exists)
$catLink = function ($word) use ($cats) { foreach ($cats as $c) if (stripos($c['name'], $word) !== false) return url('banquets?category=' . $c['id']); return url('banquets'); };
$slides = [
  ['img' => 'images/backgrounds/hero.svg',                     'tag' => is_logged_in() ? 'Welcome back, ' . current_user()['full_name'] . '!' : setting('tagline'), 'title' => 'Plan Your Perfect Event with AjwaZeen', 'text' => 'Browse banquet halls, check real availability, customise catering and decoration, and see your full event budget before you reserve.', 'cta' => 'Explore Banquets', 'href' => url('banquets')],
  ['img' => 'images/banquets/grand-royal-hall-1.svg',          'tag' => 'Weddings & Receptions',        'title' => 'A Royal Hall for Your Big Day',         'text' => 'Spacious halls with stage, bridal suite and full catering, from intimate nikah to grand walima.',            'cta' => 'See Wedding Halls', 'href' => $catLink('Wedding')],
  ['img' => 'images/banquets/lavender-garden-lawn-1.svg',      'tag' => 'Mehndi, Birthdays & Anniversaries', 'title' => 'Open Lawns and Cosy Terraces',      'text' => 'Garden venues and rooftop terraces for colourful celebrations, with weather alerts to keep you ready.',      'cta' => 'Find a Venue', 'href' => $catLink('Mehndi')],
  ['img' => 'images/banquets/dream-crystal-hall-1.svg',        'tag' => 'Corporate Events',             'title' => 'Professional Spaces, Zero Hassle',      'text' => 'Conferences, dinners and launches with sound, lighting and convenience services handled for you.',          'cta' => 'Book a Corporate Hall', 'href' => $catLink('Corporate')],
];
// Slider images come from the banquets' own uploaded photos (featured first). The static slides above are only a fallback.
$bslides = [];
$rows = db_all("SELECT b.id, b.name, b.city, b.capacity, b.description FROM banquets b WHERE b.status = 'active' AND EXISTS (SELECT 1 FROM banquet_images bi WHERE bi.banquet_id = b.id) ORDER BY b.is_featured DESC, b.name ASC LIMIT 6");
foreach ($rows as $i => $r) {
    $desc = trim(preg_replace('/\s+/', ' ', strip_tags((string)$r['description'])));
    if (mb_strlen($desc) > 150) $desc = rtrim(mb_substr($desc, 0, 147)) . '...';
    $bslides[] = [
        'url'   => banquet_cover($r['id']),
        'tag'   => ($i === 0 && is_logged_in() ? 'Welcome back, ' . current_user()['full_name'] . ' · ' : '') . $r['city'] . ' · Up to ' . (int)$r['capacity'] . ' guests',
        'title' => $r['name'],
        'text'  => $desc !== '' ? $desc : 'Explore photos, facilities, pricing and availability for this venue.',
        'cta'   => 'View Banquet', 'href' => url('banquet/' . $r['id']),
    ];
}
if ($bslides) $slides = $bslides;
?>
<section class="hero hero-slider" aria-roledescription="carousel" aria-label="Featured event types">
  <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="3000" data-bs-pause="false">
    <div class="carousel-indicators">
      <?php foreach ($slides as $i => $sl): ?><button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?> aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?>
    </div>
    <div class="carousel-inner">
      <?php foreach ($slides as $i => $sl): ?>
      <div class="carousel-item hero-slide <?= $i === 0 ? 'active' : '' ?>">
        <div class="hero-bg" style="background-image:url('<?= e($sl['url'] ?? asset($sl['img'])) ?>')"></div>
        <div class="container hero-content">
          <p class="tagline mb-2 anim a1"><?= e($sl['tag']) ?></p>
          <<?= $i === 0 ? 'h1' : 'h2' ?> class="hero-title mb-3 anim a2"><?= e($sl['title']) ?></<?= $i === 0 ? 'h1' : 'h2' ?>>
          <p class="lead mb-4 anim a3"><?= e($sl['text']) ?></p>
          <div class="d-flex flex-wrap gap-2 anim a4">
            <a href="<?= $sl['href'] ?>" class="btn btn-gold btn-lg px-4"><?= e($sl['cta']) ?></a>
            <a href="<?= url(is_logged_in() ? 'customer/reserve' : 'register') ?>" class="btn btn-outline-light btn-lg px-4">Plan Your Event</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="hero-arrow"><i class="bi bi-chevron-left"></i></span><span class="visually-hidden">Previous</span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="hero-arrow"><i class="bi bi-chevron-right"></i></span><span class="visually-hidden">Next</span></button>
  </div>
</section>

<div class="container quick-search">
  <div class="card"><form action="<?= url('banquets') ?>" method="get" class="row g-3 align-items-end">
    <div class="col-md-3"><label class="form-label" for="qs-date">Event date</label><input type="date" class="form-control" id="qs-date" name="date" min="<?= date('Y-m-d') ?>"></div>
    <div class="col-md-2"><label class="form-label" for="qs-guests">Guests</label><input type="number" class="form-control" id="qs-guests" name="min_capacity" min="1" max="5000" placeholder="e.g. 250"></div>
    <div class="col-md-3"><label class="form-label" for="qs-type">Event type</label><select class="form-select" id="qs-type" name="category"><option value="">Any type</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label" for="qs-city">Location</label><select class="form-select" id="qs-city" name="city"><option value="">Any city</option><?php foreach ($cities as $c): ?><option><?= e($c['city']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-royal w-100" type="submit"><i class="bi bi-search"></i> Search</button></div>
  </form></div>
</div>

<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div><h2 class="section-title mb-0">Featured Banquets</h2><div class="gold-rule"></div></div>
      <a href="<?= url('banquets') ?>" class="btn btn-outline-royal">View all banquets</a>
    </div>
    <div class="row g-4">
      <?php foreach ($featured as $b) echo render_banquet_card($b); ?>
      <?php if (!$featured): ?><div class="empty-state"><i class="bi bi-buildings"></i>Banquets will appear here once the admin adds them.</div><?php endif; ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="text-center mb-5"><h2 class="section-title">Our Services</h2><div class="gold-rule"></div><p class="section-sub mx-auto">Everything your event needs, priced clearly and added with a click.</p></div>
    <div class="row g-4">
      <?php foreach ([['bi-cup-hot','Catering','Menus priced per guest'],['bi-flower1','Decoration','Floral and themed hall styling'],['bi-camera','Photography','Candid and cinematic coverage'],['bi-speaker','Sound System','DJ, speakers and microphones'],['bi-easel','Stage','Stage and seating setups'],['bi-tools','Event Equipment','Tables, heaters, generators']] as $s): ?>
        <div class="col-6 col-md-4 col-lg-2"><a class="service-tile d-block text-decoration-none text-dark" href="<?= url('services') ?>"><i class="bi <?= $s[0] ?>"></i><h3 class="h6 mt-2 mb-1"><?= $s[1] ?></h3><small class="text-muted"><?= $s[2] ?></small></a></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="text-center mb-5"><h2 class="section-title">How AjwaZeen Works</h2><div class="gold-rule"></div></div>
    <div class="row g-3">
      <?php $steps = [['Explore Banquets','Browse halls, photos, capacity and prices.'],['Select Event Date','Pick your date and timing.'],['Check Availability','See if the hall is free for your slot.'],['Customize Services','Add catering, decoration and more.'],['Calculate Budget','Watch the estimate update live.'],['Review Weather Conditions','Check the forecast for your date.'],['Confirm Reservation','Submit your request and pay the advance.'],['Manage Your Event','Track bookings, payments and messages.']];
      foreach ($steps as $i => $s): ?>
        <div class="col-sm-6 col-lg-3"><div class="step-card"><div class="step-num"><?= $i + 1 ?></div><h3 class="h6"><?= $s[0] ?></h3><p class="small text-muted mb-0"><?= $s[1] ?></p></div></div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4"><a href="<?= url('how-it-works') ?>" class="btn btn-outline-royal">Read the full guide</a></div>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="text-center mb-5"><h2 class="section-title">Smart Planning Features</h2><div class="gold-rule"></div></div>
    <div class="row g-4">
      <div class="col-md-4"><div class="feature-box"><div class="icon-circle"><i class="bi bi-cloud-sun"></i></div><div><h3 class="h5">Weather Risk Assessment</h3><p class="text-white-50 mb-0">Real forecast data for your date and venue, with clear rules for low, moderate and high risk.</p></div></div></div>
      <div class="col-md-4"><div class="feature-box"><div class="icon-circle"><i class="bi bi-graph-up-arrow"></i></div><div><h3 class="h5">Event Impact Simulator</h3><p class="text-white-50 mb-0">See how more guests, a new date or extra services change your cost and venue capacity.</p></div></div></div>
      <div class="col-md-4"><div class="feature-box"><div class="icon-circle"><i class="bi bi-sliders"></i></div><div><h3 class="h5">Custom Package Builder</h3><p class="text-white-50 mb-0">Build your own service combination and see the total before you commit.</p></div></div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="text-center mb-5"><h2 class="section-title">Why Choose AjwaZeen?</h2><div class="gold-rule"></div></div>
    <div class="row g-4">
      <?php foreach ([['bi-calendar2-check','Easy reservations','Request a date in a few guided steps.'],['bi-receipt','Transparent pricing','Every charge is itemised from our price list.'],['bi-sliders2','Customizable services','Mix packages and single services freely.'],['bi-lightbulb','Smart event planning','Budget, capacity and weather checks in one place.'],['bi-bus-front','Convenient services','Transport, rooms, cards and makeup on request.']] as $f): ?>
        <div class="col-md-6 col-lg-4"><div class="feature-box"><div class="icon-circle"><i class="bi <?= $f[0] ?>"></i></div><div><h3 class="h6 mb-1"><?= $f[1] ?></h3><p class="small text-muted mb-0"><?= $f[2] ?></p></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="text-center mb-4"><h2 class="section-title">What Our Customers Say</h2><div class="gold-rule"></div></div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($reviews as $r): ?>
        <div class="col-md-4"><div class="testimonial"><?= stars($r['rating']) ?><p class="mt-2">&ldquo;<?= e(mb_strimwidth($r['review'], 0, 220, '...')) ?>&rdquo;</p><strong><?= e($r['full_name']) ?></strong><div class="small text-muted"><?= e($r['banquet']) ?></div></div></div>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><div class="col-md-8 text-center text-muted"><i class="bi bi-chat-heart fs-2 text-gold"></i><p class="mt-2">Reviews from completed events will appear here after our team approves them.</p></div><?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5"><h2 class="section-title">Questions?</h2><div class="gold-rule"></div><p class="section-sub">Quick answers about booking, payments and cancellations.</p><a href="<?= url('faq') ?>" class="btn btn-outline-royal">See all FAQs</a></div>
      <div class="col-lg-7"><div class="accordion" id="faqPrev">
        <?php foreach ([['How do I reserve a banquet?','Register, choose a banquet, pick your date and services, then submit the reservation request. Our team reviews and confirms it.'],['Is my date held when I submit?','No. A request is pending until the admin confirms it, and only confirmed bookings block a date.'],['How does the advance payment work?','After confirmation you pay the advance by cash or bank transfer. Payments count once our team verifies them.']] as $i => $q): ?>
          <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#fq<?= $i ?>"><?= e($q[0]) ?></button></h3>
            <div id="fq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqPrev"><div class="accordion-body"><?= e($q[1]) ?></div></div></div>
        <?php endforeach; ?>
      </div></div>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container"><div class="cta-band text-center">
    <h2 class="font-display display-6">Ready to celebrate beautifully?</h2>
    <?php if (is_logged_in()): ?>
    <p class="mb-4 text-white-50">Start a new reservation, or talk to our team about your event.</p>
    <a href="<?= url('customer/reserve') ?>" class="btn btn-gold btn-lg me-2">Create Reservation</a>
    <?php else: ?>
    <p class="mb-4 text-white-50">Create a free account and plan your event in minutes, or talk to our team first.</p>
    <a href="<?= url('register') ?>" class="btn btn-gold btn-lg me-2">Get started</a>
    <?php endif; ?><a href="<?= url('contact') ?>" class="btn btn-outline-light btn-lg">Contact us</a>
  </div></div>
</section>
<?php include APP_PATH . '/includes/footer.php';
