<?php
$page_title = 'Packages'; $layout = 'public';
$packages = db_all("SELECT p.*, c.name AS category FROM service_packages p LEFT JOIN event_categories c ON c.id = p.event_category_id WHERE p.is_active = 1 ORDER BY p.price");
$inc = [];
foreach ($packages as $p) $inc[$p['id']] = db_all("SELECT s.name FROM package_services ps JOIN services s ON s.id = ps.service_id WHERE ps.package_id = ? ORDER BY s.category_id", [$p['id']]);
$cmp = array_filter(array_map('intval', explode(',', get('compare'))));
$cmpPk = array_values(array_filter($packages, fn($p) => in_array((int)$p['id'], $cmp, true)));
include APP_PATH . '/includes/header.php';
page_banner('Event Packages', 'Ready-made bundles you can customise');
?>
<section class="section"><div class="container">
  <form method="get" id="cmpForm"><input type="hidden" name="compare" id="cmpIds">
  <div class="row g-4">
    <?php foreach ($packages as $p): ?>
      <div class="col-md-6 col-lg-4"><div class="package-card <?= $p['price'] >= 1000000 ? 'featured' : '' ?>">
        <div class="d-flex justify-content-between"><span class="badge bg-light text-dark"><?= e($p['category'] ?: 'Any event') ?></span>
          <div class="form-check"><input class="form-check-input cmp" type="checkbox" value="<?= $p['id'] ?>" id="c<?= $p['id'] ?>" <?= in_array((int)$p['id'], $cmp, true) ? 'checked' : '' ?>><label class="form-check-label small" for="c<?= $p['id'] ?>">Compare</label></div></div>
        <h2 class="h4 font-display mt-2"><?= e($p['name']) ?></h2><p class="small text-muted"><?= e($p['description']) ?></p>
        <ul><?php foreach ($inc[$p['id']] as $s): ?><li><i class="bi bi-check-circle-fill"></i><?= e($s['name']) ?></li><?php endforeach; ?></ul>
        <div class="mt-auto"><div class="price fs-4 fw-bold"><?= money($p['price']) ?></div><div class="small text-muted mb-3">Includes up to <?= (int)$p['guests_included'] ?> guests, then <?= money($p['extra_guest_price']) ?> / extra guest<?= $p['is_customizable'] ? '. Customisable.' : '.' ?></div>
          <a class="btn btn-royal w-100" href="<?= url(is_logged_in() ? 'customer/reserve?package=' . $p['id'] : 'login') ?>">Use this package</a></div>
      </div></div>
    <?php endforeach; ?>
    <?php if (!$packages): ?><div class="empty-state"><i class="bi bi-box2-heart"></i>No packages available right now.</div><?php endif; ?>
  </div>
  <div class="text-center mt-4"><button class="btn btn-outline-royal" type="submit" id="cmpBtn">Compare selected (max 3)</button></div></form>

  <?php if (count($cmpPk) >= 2): ?>
    <h2 class="h3 font-display mt-5">Package comparison</h2>
    <div class="table-responsive"><table class="table table-bordered compare-table bg-white">
      <thead><tr><th></th><?php foreach ($cmpPk as $p): ?><th><?= e($p['name']) ?></th><?php endforeach; ?></tr></thead><tbody>
      <tr><th>Price</th><?php foreach ($cmpPk as $p): ?><td><?= money($p['price']) ?></td><?php endforeach; ?></tr>
      <tr><th>Guests included</th><?php foreach ($cmpPk as $p): ?><td><?= (int)$p['guests_included'] ?></td><?php endforeach; ?></tr>
      <tr><th>Extra guest</th><?php foreach ($cmpPk as $p): ?><td><?= money($p['extra_guest_price']) ?></td><?php endforeach; ?></tr>
      <tr><th>Suitable for</th><?php foreach ($cmpPk as $p): ?><td><?= e($p['category'] ?: 'Any event') ?></td><?php endforeach; ?></tr>
      <tr><th>Customisable</th><?php foreach ($cmpPk as $p): ?><td><?= $p['is_customizable'] ? 'Yes' : 'No' ?></td><?php endforeach; ?></tr>
      <tr><th>Included services</th><?php foreach ($cmpPk as $p): ?><td><?php foreach ($inc[$p['id']] as $s) echo e($s['name']) . '<br>'; ?></td><?php endforeach; ?></tr>
    </tbody></table></div>
  <?php endif; ?>
</div></section>
<script>
document.getElementById('cmpForm').addEventListener('submit', function (e) {
  const ids = [...document.querySelectorAll('.cmp:checked')].map(c => c.value);
  if (ids.length < 2 || ids.length > 3) { e.preventDefault(); alert('Select 2 or 3 packages to compare.'); return; }
  document.getElementById('cmpIds').value = ids.join(',');
});
</script>
<?php include APP_PATH . '/includes/footer.php';
