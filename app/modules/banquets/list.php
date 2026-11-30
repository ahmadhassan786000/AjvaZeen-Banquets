<?php
$area = $area ?? 'public';
$layout = $area === 'customer' ? 'customer' : 'public';
$page_title = 'Banquets';
$f = [
  'q' => get('q'), 'city' => get('city'), 'min_capacity' => (int)get('min_capacity'), 'max_price' => (float)get('max_price'),
  'category' => (int)get('category'), 'date' => get('date'), 'sort' => get('sort'),
  'facilities' => array_values(array_filter((array)($_GET['facilities'] ?? []), 'is_string')),
];
$banquets = search_banquets($f);
$cities = db_all("SELECT DISTINCT city FROM banquets WHERE status = 'active' ORDER BY city");
$facilityNames = db_all("SELECT DISTINCT bf.facility_name FROM banquet_facilities bf JOIN banquets b ON b.id = bf.banquet_id WHERE b.status = 'active' ORDER BY bf.facility_name");
$cats = db_all("SELECT id, name FROM event_categories WHERE is_active = 1 ORDER BY id");
include APP_PATH . '/includes/header.php';
if ($layout === 'public') page_banner('Our Banquet Halls', 'Choose from our premium venues'); else page_head('Explore Banquets', 'Search, filter and start a reservation');
?>
<?= $layout === 'public' ? '<section class="section"><div class="container">' : '' ?>
<div class="row g-4">
  <div class="col-lg-3">
    <form method="get" class="card p-3">
      <h2 class="h6 mb-3"><i class="bi bi-funnel"></i> Filters</h2>
      <div class="mb-2"><label class="form-label small" for="fq">Search by name</label><input class="form-control form-control-sm" id="fq" name="q" value="<?= e($f['q']) ?>" placeholder="Banquet name"></div>
      <div class="mb-2"><label class="form-label small" for="fc">Location</label><select class="form-select form-select-sm" id="fc" name="city"><option value="">All cities</option><?php foreach ($cities as $c): ?><option <?= $f['city'] === $c['city'] ? 'selected' : '' ?>><?= e($c['city']) ?></option><?php endforeach; ?></select></div>
      <div class="mb-2"><label class="form-label small" for="fcat">Event type</label><select class="form-select form-select-sm" id="fcat" name="category"><option value="">Any</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $f['category'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="mb-2"><label class="form-label small" for="fcap">Minimum capacity</label><input type="number" min="1" class="form-control form-control-sm" id="fcap" name="min_capacity" value="<?= $f['min_capacity'] ?: '' ?>" placeholder="Guests"></div>
      <div class="mb-2"><label class="form-label small" for="fpr">Maximum price (Rs.)</label><input type="number" min="0" step="1000" class="form-control form-control-sm" id="fpr" name="max_price" value="<?= $f['max_price'] ?: '' ?>"></div>
      <div class="mb-2"><label class="form-label small" for="fd">Free on date</label><input type="date" class="form-control form-control-sm" id="fd" name="date" value="<?= e($f['date']) ?>" min="<?= date('Y-m-d') ?>"></div>
      <div class="mb-2"><span class="form-label small d-block">Facilities</span>
        <?php foreach ($facilityNames as $i => $fn): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="facilities[]" value="<?= e($fn['facility_name']) ?>" id="ff<?= $i ?>" <?= in_array($fn['facility_name'], $f['facilities'], true) ? 'checked' : '' ?>><label class="form-check-label small" for="ff<?= $i ?>"><?= e($fn['facility_name']) ?></label></div><?php endforeach; ?></div>
      <div class="mb-3"><label class="form-label small" for="fs">Sort by</label><select class="form-select form-select-sm" id="fs" name="sort">
        <?php foreach ([''=>'Featured','price_asc'=>'Price: low to high','price_desc'=>'Price: high to low','capacity_asc'=>'Capacity: small to large','capacity_desc'=>'Capacity: large to small'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-royal btn-sm w-100" type="submit">Apply filters</button>
      <a class="btn btn-link btn-sm w-100" href="?">Clear</a>
    </form>
  </div>
  <div class="col-lg-9">
    <p class="text-muted"><?= count($banquets) ?> banquet<?= count($banquets) === 1 ? '' : 's' ?> found</p>
    <div class="row g-4"><?php foreach ($banquets as $b) echo render_banquet_card($b, $area); ?></div>
    <?php if (!$banquets): ?><div class="empty-state"><i class="bi bi-search"></i>No banquets match your filters. Try widening your search.</div><?php endif; ?>
  </div>
</div>
<?= $layout === 'public' ? '</div></section>' : '' ?>
<?php include APP_PATH . '/includes/footer.php';
