<?php
$page_title = 'Services'; $layout = 'public';
$cats = db_all("SELECT * FROM service_categories ORDER BY sort_order, name");
include APP_PATH . '/includes/header.php';
page_banner('Event Services', 'Choose what your celebration needs');
?>
<section class="section"><div class="container">
  <?php foreach ($cats as $c): $svcs = db_all("SELECT * FROM services WHERE category_id = ? AND is_active = 1 ORDER BY price", [$c['id']]); if (!$svcs) continue; ?>
    <div class="d-flex align-items-center gap-3 mb-3 mt-4"><div class="icon-circle"><i class="bi <?= e($c['icon']) ?>"></i></div><h2 class="h3 font-display mb-0"><?= e($c['name']) ?></h2></div>
    <div class="row g-4">
      <?php foreach ($svcs as $s): ?>
        <div class="col-md-6 col-lg-4"><div class="card service-card h-100">
          <img src="<?= e(upload_url($s['image'] ?: $c['image'])) ?>" alt="<?= e($s['name']) ?>" loading="lazy">
          <div class="card-body"><h3 class="h6"><?= e($s['name']) ?></h3><p class="small text-muted"><?= e($s['description']) ?></p>
            <?php if ($s['details']): ?><p class="small mb-2"><i class="bi bi-info-circle text-gold"></i> <?= e($s['details']) ?></p><?php endif; ?>
            <strong class="price"><?= e(service_price_label($s)) ?></strong></div></div></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <div class="text-center mt-5"><p class="text-muted">Prices are estimates. Final amounts are fixed when your booking is confirmed.</p><a href="<?= url(is_logged_in() ? 'customer/builder' : 'login') ?>" class="btn btn-royal">Build your own service list</a></div>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
