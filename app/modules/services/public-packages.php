<?php
$page_title = 'Packages'; $layout = 'public';
$pk = db_all('SELECT p.*, c.name AS cat FROM service_packages p LEFT JOIN event_categories c ON c.id=p.event_category_id WHERE p.is_active=1 ORDER BY p.id');
$all = array(); // service rows per package
foreach ($pk as &$p) {
    $p['services'] = db_all('SELECT s.* FROM package_services ps JOIN services s ON s.id=ps.service_id WHERE ps.package_id=? ORDER BY s.category_id, s.id', 'i', array($p['id']));
    $sel = array(); foreach ($p['services'] as $s) $sel[(int)$s['id']] = 1;
    $e = price_calculate(null, '', (int)$p['default_guests'], $sel, array(), (int)$p['id']);
    $p['est'] = $e['services_subtotal'] - $e['package_discount'];
    foreach ($p['services'] as $s) $all[$s['id']] = $s;
}
unset($p);
include APP_PATH . '/includes/header.php'; ?>
<section class="page-hero"><div class="container"><h1>Event Packages</h1><p>Ready-made combinations you can customise</p></div></section>
<div class="container py-5"><div class="row g-4">
<?php foreach ($pk as $p): ?>
 <div class="col-md-6 col-lg-4"><div class="card card-hover h-100"><div class="card-body d-flex flex-column"><span class="chip"><?= e($p['cat'] ?: 'Any event') ?></span><h4 class="font-serif"><?= e($p['name']) ?></h4><p class="text-muted small"><?= e($p['description']) ?></p>
  <ul class="small ps-3"><?php foreach ($p['services'] as $s) echo '<li>' . e($s['name']) . '</li>'; ?></ul>
  <div class="mt-auto"><div class="fs-5 fw-bold text-royal"><?= money($p['est']) ?> <small class="text-muted fs-6 fw-normal">services for <?= (int)$p['default_guests'] ?> guests</small></div>
  <div class="small text-success">Includes <?= e(rtrim(rtrim($p['discount_percent'], '0'), '.')) ?>% package discount</div><div class="small text-muted mb-2"><?= $p['customizable'] ? 'Customizable (discount applies while all package services stay selected)' : 'Fixed package' ?></div>
  <a class="btn btn-royal w-100" href="<?= e(url(is_customer() ? 'customer/booking-new?package=' . (int)$p['id'] : 'login?next=' . urlencode('customer/booking-new?package=' . (int)$p['id']))) ?>">Book with this Package</a></div></div></div></div>
<?php endforeach; ?></div>
<h3 class="font-serif mt-5 mb-3">Compare Packages</h3>
<div class="table-responsive card"><table class="table cmp-table mb-0"><thead><tr><th>Service</th><?php foreach ($pk as $p) echo '<th>' . e($p['name']) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($all as $sid => $s): ?><tr><td><?= e($s['name']) ?></td><?php foreach ($pk as $p) { $has = false; foreach ($p['services'] as $x) if ($x['id'] == $sid) $has = true; echo '<td>' . ($has ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash text-muted"></i>') . '</td>'; } ?></tr><?php endforeach; ?>
<tr class="fw-bold"><td>Estimated services price</td><?php foreach ($pk as $p) echo '<td>' . money($p['est']) . '</td>'; ?></tr></tbody></table></div>
<p class="small text-muted mt-2">Package prices are estimates of selected services only (per-guest items use the package's default guest count). The banquet charge is added when you reserve.</p></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
