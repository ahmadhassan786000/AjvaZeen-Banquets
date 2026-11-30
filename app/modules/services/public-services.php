<?php
$page_title = 'Services'; $layout = 'public';
$cats = db_all('SELECT * FROM service_categories WHERE is_active=1 ORDER BY sort_order, id');
include APP_PATH . '/includes/header.php'; ?>
<section class="page-hero"><div class="container"><h1>Our Services</h1><p>Make your event extra special</p></div></section>
<div class="container py-5">
<?php foreach ($cats as $c): $svcs = db_all('SELECT * FROM services WHERE category_id=? AND is_active=1 ORDER BY price', 'i', array($c['id'])); if (!$svcs) continue; ?>
  <div class="row g-4 mb-5 align-items-start"><div class="col-lg-4"><img class="img-fluid rounded-4 shadow" src="<?= e(media($c['image_path'] ?: 'assets/images/services/decoration.svg')) ?>" alt="<?= e($c['name']) ?>"><h3 class="font-serif mt-3"><?= e($c['name']) ?></h3><p class="text-muted"><?= e($c['description']) ?></p></div>
  <div class="col-lg-8"><div class="row g-3"><?php foreach ($svcs as $s): ?><div class="col-md-6"><div class="card h-100"><div class="card-body"><h6><?= e($s['name']) ?></h6><p class="small text-muted mb-2"><?= e($s['description']) ?></p><p class="small mb-2"><?= e($s['details']) ?></p><div class="fw-bold text-royal"><?= e(price_label($s['price'], $s['price_type'], $s['unit_label'])) ?></div></div></div></div><?php endforeach; ?></div></div></div>
<?php endforeach; ?>
<div class="text-center"><a href="<?= e(url('packages')) ?>" class="btn btn-royal">View Packages</a> <a href="<?= e(url('customer/custom-services')) ?>" class="btn btn-outline-royal">Build Custom Services</a></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
