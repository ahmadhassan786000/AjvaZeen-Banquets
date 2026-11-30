<?php
$page_title = 'Convenience Services'; $layout = 'public';
$list = db_all("SELECT * FROM convenience_services WHERE is_active = 1 ORDER BY id");
include APP_PATH . '/includes/header.php';
page_banner('Convenience Services', 'Extra help around your event');
?>
<section class="section"><div class="container">
  <div class="alert alert-info">Availability and confirmation depend on the service arrangement. Some services have a fixed price; others need a quotation prepared by our team after you send your requirements.</div>
  <div class="row g-4">
    <?php foreach ($list as $c): ?>
      <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="icon-circle mb-3"><i class="bi <?= e($c['icon']) ?>"></i></div>
        <h2 class="h5 font-display"><?= e($c['name']) ?></h2><p class="small text-muted"><?= e($c['description']) ?></p>
        <div class="mt-auto"><?= $c['pricing_type'] === 'quotation' ? '<span class="badge bg-info text-dark">Quotation required</span>' : '<strong class="price">' . money($c['price']) . ' / ' . e($c['unit_label']) . '</strong>' ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="text-center mt-5"><a href="<?= url(is_logged_in() ? 'customer/convenience' : 'login') ?>" class="btn btn-royal btn-lg">Request a service</a></div>
</div></section>
<?php include APP_PATH . '/includes/footer.php';
