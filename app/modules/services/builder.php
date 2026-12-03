<?php
require APP_PATH . '/middleware/auth.php';
$svcCats = db_all("SELECT * FROM service_categories ORDER BY sort_order");
$services = db_all("SELECT * FROM services WHERE is_active = 1 ORDER BY category_id, price");
$page_title = 'Custom Service Builder'; $layout = 'customer'; $page_scripts = ['services.js'];
include APP_PATH . '/includes/header.php';
page_head('Custom Service Builder', 'Combine services and see the estimated total instantly. Prices are validated again by the server.');
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card p-3 mb-3"><label class="form-label" for="bGuests">Expected guests (used for per-guest services such as catering)</label><input type="number" id="bGuests" class="form-control" min="1" max="5000" value="100"></div>
    <?php foreach ($svcCats as $c): $list = array_filter($services, fn($s) => (int)$s['category_id'] === (int)$c['id']); if (!$list) continue; ?>
      <?php $single = category_is_single($c); ?>
      <h2 class="h6 mt-3"><i class="bi <?= e($c['icon']) ?> text-gold"></i> <?= e($c['name']) ?><?php if ($single): ?> <span class="badge bg-light text-muted fw-normal ms-1">Choose one</span><?php endif; ?></h2>
      <?php foreach ($list as $s): ?>
        <div class="svc-row"><input class="form-check-input b-check" type="checkbox" id="b<?= $s['id'] ?>" data-id="<?= $s['id'] ?>"<?= $single ? ' data-group="' . (int)$c['id'] . '"' : '' ?>><label for="b<?= $s['id'] ?>" class="flex-grow-1 mb-0"><strong class="small"><?= e($s['name']) ?></strong><div class="small text-muted"><?= e($s['description']) ?></div></label>
          <div class="text-end small"><?= e(service_price_label($s)) ?><?php if ($s['pricing_type'] === 'per_unit'): ?><input type="number" min="1" max="500" value="1" class="form-control form-control-sm mt-1 b-qty" style="width:80px" aria-label="Quantity"><?php endif; ?></div></div>
      <?php endforeach; endforeach; ?>
  </div>
  <div class="col-lg-5"><div class="card sticky-summary"><div class="card-header">Your selection</div><div class="card-body">
    <div id="bList" class="mb-3 small"></div><div id="bCost"><p class="text-muted small mb-0">Select services to build your package.</p></div>
    <div class="d-grid gap-2 mt-3"><button class="btn btn-royal" id="bUse" type="button" disabled>Use in a reservation</button><button class="btn btn-outline-secondary btn-sm" id="bClear" type="button">Clear all</button></div></div></div></div>
</div>
<?php include APP_PATH . '/includes/footer.php';
