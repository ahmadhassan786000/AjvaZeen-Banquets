<?php
$page_title = 'Convenience Services'; $layout = 'public';
$rows = db_all('SELECT * FROM convenience_services WHERE is_active=1 ORDER BY id');
include APP_PATH . '/includes/header.php'; ?>
<section class="page-hero"><div class="container"><h1>Convenience Services</h1><p>Extra help for a stress-free event</p></div></section>
<div class="container py-5"><div class="alert alert-info">Availability and confirmation of these services depend on the arrangement with our team. Items marked <strong>Quotation</strong> receive a price from the admin after you request them.</div>
<div class="row g-4"><?php foreach ($rows as $r): ?><div class="col-md-6 col-lg-4"><div class="card h-100 card-hover"><div class="card-body"><i class="bi <?= e($r['icon']) ?> fs-1 text-royal"></i><h5 class="mt-2"><?= e($r['name']) ?></h5><p class="text-muted"><?= e($r['description']) ?></p>
  <p class="small"><strong>Request requirements:</strong> <?= e($r['requirements']) ?></p><div class="fw-bold text-royal"><?= e(price_label($r['price'], $r['price_type'], $r['unit_label'])) ?></div></div></div></div><?php endforeach; ?></div>
<div class="text-center mt-4"><a class="btn btn-royal" href="<?= e(url('customer/convenience')) ?>">Request a Service</a></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
