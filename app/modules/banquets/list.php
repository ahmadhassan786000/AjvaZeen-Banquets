<?php
$area = $area ?? 'public';
$layout = $area === 'customer' ? 'customer' : 'public';
$page_title = 'Banquets'; $page_scripts = ['banquet-filter.js'];
$f = [
  'q' => get('q'), 'city' => get('city'), 'min_capacity' => max(0, (int)get('min_capacity')),
  'min_price' => max(0, (float)get('min_price')), 'max_price' => max(0, (float)get('max_price')),
  'category' => (int)get('category'), 'date' => get('date'), 'sort' => get('sort'), 'min_rating' => (float)get('min_rating'),
  'facilities' => array_values(array_filter((array)($_GET['facilities'] ?? []), 'is_string')),
];
if ($f['min_price'] && $f['max_price'] && $f['min_price'] > $f['max_price']) [$f['min_price'], $f['max_price']] = [$f['max_price'], $f['min_price']];
if ($f['date'] !== '' && v_date($f['date']) !== '') $f['date'] = '';
if (!in_array($f['sort'], ['', 'price_asc', 'price_desc', 'capacity_asc', 'capacity_desc', 'rating_desc'], true)) $f['sort'] = '';
if (!in_array($f['min_rating'], [0.0, 3.0, 4.0, 4.5], true)) $f['min_rating'] = 0.0;
$banquets = search_banquets($f);
$cities = db_all("SELECT DISTINCT city FROM banquets WHERE status = 'active' ORDER BY city");
$facilityNames = db_all("SELECT DISTINCT bf.facility_name FROM banquet_facilities bf JOIN banquets b ON b.id = bf.banquet_id WHERE b.status = 'active' ORDER BY bf.facility_name");
$cats = db_all("SELECT id, name FROM event_categories WHERE is_active = 1 ORDER BY id");
$maxCap = (int)db_val("SELECT COALESCE(MAX(capacity), 0) FROM banquets WHERE status = 'active'");

// ---- active filter chips (each chip links to the same page without that filter) ----
$base = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$without = function (array $keys = [], $fac = null) { $q = $_GET; foreach ($keys as $k) unset($q[$k]); if ($fac !== null && isset($q['facilities'])) $q['facilities'] = array_values(array_diff((array)$q['facilities'], [$fac])); return http_build_query($q); };
$catName = ''; foreach ($cats as $c) if ((int)$c['id'] === $f['category']) $catName = $c['name'];
$chips = [];
if ($f['q'] !== '') $chips[] = ['Search: ' . $f['q'], ['q']];
if ($f['city'] !== '') $chips[] = [$f['city'], ['city']];
if ($f['category']) $chips[] = [$catName ?: 'Event type', ['category']];
if ($f['min_capacity']) $chips[] = [$f['min_capacity'] . '+ guests', ['min_capacity']];
if ($f['min_price']) $chips[] = ['From ' . money($f['min_price']), ['min_price']];
if ($f['max_price']) $chips[] = ['Up to ' . money($f['max_price']), ['max_price']];
if ($f['min_rating']) $chips[] = [rtrim(rtrim(number_format($f['min_rating'], 1), '0'), '.') . '+ stars', ['min_rating']];
if ($f['date'] !== '') $chips[] = ['Free on ' . date('d M Y', strtotime($f['date'])), ['date']];
foreach ($f['facilities'] as $fn) $chips[] = [$fn, [], $fn];
$activeCount = count($chips) + ($f['sort'] !== '' ? 1 : 0);
$filtersOpen = get('filters_open') === '1';

include APP_PATH . '/includes/header.php';
if ($layout === 'public') page_banner('Our Banquet Halls', 'Choose from our premium venues'); else page_head('Explore Banquets', 'Search, filter and start a reservation');
?>
<?= $layout === 'public' ? '<section class="section"><div class="container">' : '' ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <p class="text-muted mb-0"><strong><?= count($banquets) ?></strong> banquet<?= count($banquets) === 1 ? '' : 's' ?> found</p>
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-outline-royal filter-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#filterBox" aria-expanded="<?= $filtersOpen ? 'true' : 'false' ?>" aria-controls="filterBox" aria-label="Toggle filters" title="Filters">
      <i class="bi bi-funnel"></i><?php if ($activeCount): ?><span class="filter-count"><?= $activeCount ?></span><?php endif; ?>
    </button>
  </div>
</div>
<div class="collapse<?= $filtersOpen ? ' show' : '' ?> mb-4" id="filterBox">
  <form method="get" class="card p-3 p-lg-4 filter-card" id="filterForm" action="<?= e($base) ?>">
    <input type="hidden" name="filters_open" id="filtersOpen" value="<?= $filtersOpen ? '1' : '0' ?>">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h6 mb-0"><i class="bi bi-funnel me-1"></i>Filters</h2>
      <?php if ($activeCount): ?><a class="small" href="<?= e($base) ?>">Clear all</a><?php endif; ?>
    </div>
    <div class="row g-3 align-items-end">
      <div class="col-12 col-md-6 col-xl-3"><label class="form-label small" for="fq">Search</label>
        <div class="input-group input-group-sm"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" id="fq" name="q" value="<?= e($f['q']) ?>" placeholder="Name or address" maxlength="80"></div></div>
      <div class="col-12 col-md-6 col-xl-2"><label class="form-label small" for="fc">Location</label><select class="form-select form-select-sm" id="fc" name="city"><option value="">All cities</option><?php foreach ($cities as $c): ?><option <?= $f['city'] === $c['city'] ? 'selected' : '' ?>><?= e($c['city']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-md-6 col-xl-2"><label class="form-label small" for="fcat">Event type</label><select class="form-select form-select-sm" id="fcat" name="category"><option value="">Any event type</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $f['category'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-md-6 col-xl-2"><label class="form-label small" for="fd">Free on date</label><input type="date" class="form-control form-control-sm" id="fd" name="date" value="<?= e($f['date']) ?>" min="<?= date('Y-m-d') ?>"></div>
      <div class="col-12 col-md-6 col-xl-3"><label class="form-label small" for="fcap">Guests (at least)</label><input type="number" min="1" max="<?= max($maxCap, 5000) ?>" class="form-control form-control-sm" id="fcap" name="min_capacity" value="<?= $f['min_capacity'] ?: '' ?>" placeholder="e.g. 250"></div>
      <div class="col-12 col-md-6 col-xl-3"><span class="form-label small d-block">Price per event (Rs.)</span>
        <div class="row g-2"><div class="col-6"><input type="number" min="0" step="1000" class="form-control form-control-sm" name="min_price" value="<?= $f['min_price'] ? (int)$f['min_price'] : '' ?>" placeholder="Min" aria-label="Minimum price"></div>
        <div class="col-6"><input type="number" min="0" step="1000" class="form-control form-control-sm" name="max_price" value="<?= $f['max_price'] ? (int)$f['max_price'] : '' ?>" placeholder="Max" aria-label="Maximum price"></div></div></div>
      <div class="col-12 col-md-6 col-xl-2"><label class="form-label small" for="frt">Rating</label><select class="form-select form-select-sm" id="frt" name="min_rating"><?php foreach (['0' => 'Any rating', '3' => '3 stars & up', '4' => '4 stars & up', '4.5' => '4.5 stars & up'] as $k => $l): ?><option value="<?= $k ?>" <?= (float)$k === $f['min_rating'] ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="col-12 col-md-6 col-xl-2"><label class="form-label small" for="fs">Sort by</label><select class="form-select form-select-sm" id="fs" name="sort"><?php foreach ([''=>'Featured','price_asc'=>'Price: low to high','price_desc'=>'Price: high to low','capacity_asc'=>'Capacity: small to large','capacity_desc'=>'Capacity: large to small','rating_desc'=>'Top rated'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <?php if ($facilityNames): ?><div class="col-12 col-xl-5"><span class="form-label small d-block">Facilities</span>
        <div class="facility-list facility-list-horizontal" id="facList">
        <?php foreach ($facilityNames as $i => $fn): $checked = in_array($fn['facility_name'], $f['facilities'], true); ?><div class="form-check <?= ($i >= 6 && !$checked) ? 'fac-extra d-none' : '' ?>"><input class="form-check-input" type="checkbox" name="facilities[]" value="<?= e($fn['facility_name']) ?>" id="ff<?= $i ?>" <?= $checked ? 'checked' : '' ?>><label class="form-check-label small" for="ff<?= $i ?>"><?= e($fn['facility_name']) ?></label></div><?php endforeach; ?>
        </div>
        <?php if (count($facilityNames) > 6): ?><button type="button" class="btn btn-link btn-sm p-0 mt-1" id="facMore">Show more</button><?php endif; ?></div><?php endif; ?>
      <div class="col-12 d-flex justify-content-end gap-2">
        <button class="btn btn-royal btn-sm" type="submit" id="applyBtn">Apply filters</button>
      </div>
    </div>
  </form>
</div>
<div id="results">
  <?php if ($chips): ?><div class="filter-chips mb-3">
    <?php foreach ($chips as $ch): $qs = $without($ch[1], $ch[2] ?? null); ?><a class="chip" href="<?= e($base . ($qs ? '?' . $qs : '')) ?>" title="Remove this filter"><?= e($ch[0]) ?> <i class="bi bi-x-lg"></i></a><?php endforeach; ?>
    <a class="chip chip-clear" href="<?= e($base) ?>">Clear all</a></div><?php endif; ?>
  <div class="row g-4"><?php foreach ($banquets as $b) echo render_banquet_card($b, $area); ?></div>
  <?php if (!$banquets): ?><div class="empty-state"><i class="bi bi-search"></i>No banquets match your filters.<?php if ($chips): ?><div class="mt-3"><a class="btn btn-outline-royal btn-sm" href="<?= e($base) ?>">Clear all filters</a></div><?php endif; ?></div><?php endif; ?>
</div>
<?= $layout === 'public' ? '</div></section>' : '' ?>
<?php include APP_PATH . '/includes/footer.php';
