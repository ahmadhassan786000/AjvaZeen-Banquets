<?php
$layout = area(); $page_title = $layout === 'customer' ? 'Explore Banquets' : 'Banquets';
$q = get('q'); $city = get('city'); $guests = (int)get('guests'); $maxp = (int)get('max_price'); $date = get('date'); $type = (int)get('type'); $sort = get('sort');
$fac = isset($_GET['facility']) && is_array($_GET['facility']) ? array_filter(array_map('trim', array_map('strval', $_GET['facility']))) : array();
$where = ''; $types = ''; $params = array();
if ($q !== '') { $where .= ' AND b.name LIKE ?'; $types .= 's'; $params[] = '%' . $q . '%'; }
if ($city !== '') { $where .= ' AND b.city = ?'; $types .= 's'; $params[] = $city; }
if ($guests > 0) { $where .= ' AND b.capacity >= ?'; $types .= 'i'; $params[] = $guests; }
if ($maxp > 0) { $where .= ' AND b.base_price <= ?'; $types .= 'd'; $params[] = $maxp; }
if ($type > 0) { $where .= ' AND EXISTS (SELECT 1 FROM banquet_event_types t WHERE t.banquet_id=b.id AND t.category_id=?)'; $types .= 'i'; $params[] = $type; }
if ($date !== '' && v_date($date)) { $where .= " AND NOT EXISTS (SELECT 1 FROM bookings k WHERE k.banquet_id=b.id AND k.event_date=? AND k.status='confirmed') AND NOT EXISTS (SELECT 1 FROM banquet_availability a WHERE a.banquet_id=b.id AND a.blocked_date=?)"; $types .= 'ss'; $params[] = $date; $params[] = $date; }
foreach ($fac as $f) { $where .= ' AND EXISTS (SELECT 1 FROM banquet_facilities bf WHERE bf.banquet_id=b.id AND bf.facility=?)'; $types .= 's'; $params[] = $f; }
$orders = array('price_asc' => 'b.base_price ASC', 'price_desc' => 'b.base_price DESC', 'cap_asc' => 'b.capacity ASC', 'cap_desc' => 'b.capacity DESC');
$rows = banquet_cards_query($where, $types, $params, isset($orders[$sort]) ? $orders[$sort] : 'b.name ASC');
$cities = db_all('SELECT DISTINCT city FROM banquets WHERE is_active=1 ORDER BY city');
$allFac = db_all('SELECT DISTINCT bf.facility FROM banquet_facilities bf JOIN banquets b ON b.id=bf.banquet_id WHERE b.is_active=1 ORDER BY bf.facility');
$cats = event_categories();
include APP_PATH . '/includes/header.php';
if ($layout === 'public') echo '<section class="page-hero"><div class="container"><h1>Our Banquet Halls</h1><p>Choose from our premium venues</p></div></section><div class="container py-4">'; ?>
<div class="card mb-4"><div class="card-body"><form method="get" class="row g-2 align-items-end">
  <div class="col-md-3"><label class="form-label small mb-1">Search by name</label><input name="q" class="form-control" value="<?= e($q) ?>" placeholder="Banquet name"></div>
  <div class="col-md-2"><label class="form-label small mb-1">Location</label><select name="city" class="form-select"><option value="">All</option><?php foreach ($cities as $c): ?><option<?= selected($city, $c['city']) ?>><?= e($c['city']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label small mb-1">Min. capacity</label><input type="number" min="1" name="guests" class="form-control" value="<?= $guests ?: '' ?>"></div>
  <div class="col-md-2"><label class="form-label small mb-1">Max price (Rs.)</label><input type="number" min="0" name="max_price" class="form-control" value="<?= $maxp ?: '' ?>"></div>
  <div class="col-md-3"><label class="form-label small mb-1">Sort by</label><select name="sort" class="form-select"><option value="">Name</option><option value="price_asc"<?= selected($sort, 'price_asc') ?>>Price: low to high</option><option value="price_desc"<?= selected($sort, 'price_desc') ?>>Price: high to low</option><option value="cap_asc"<?= selected($sort, 'cap_asc') ?>>Capacity: low to high</option><option value="cap_desc"<?= selected($sort, 'cap_desc') ?>>Capacity: high to low</option></select></div>
  <div class="col-md-3"><label class="form-label small mb-1">Available on date</label><input type="date" name="date" class="form-control" value="<?= e($date) ?>"></div>
  <div class="col-md-3"><label class="form-label small mb-1">Event type</label><select name="type" class="form-select"><option value="">Any</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= selected($type, $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label small mb-1">Facilities</label><div class="d-flex flex-wrap gap-2"><?php foreach ($allFac as $f): ?><label class="chip" style="cursor:pointer"><input type="checkbox" name="facility[]" value="<?= e($f['facility']) ?>"<?= checked(in_array($f['facility'], $fac)) ?>> <?= e($f['facility']) ?></label><?php endforeach; ?></div></div>
  <div class="col-12 text-end"><a href="<?= e(url($route)) ?>" class="btn btn-light">Reset</a> <button class="btn btn-royal"><i class="bi bi-funnel"></i> Apply Filters</button></div>
</form></div></div>
<p class="text-muted"><?= count($rows) ?> banquet(s) found<?= $date && v_date($date) ? ' available on ' . e($date) . ' (no confirmed booking or blocked date)' : '' ?>.</p>
<div class="row g-4"><?php foreach ($rows as $b) echo banquet_card($b, $layout); if (!$rows) echo '<div class="col-12"><div class="alert alert-info">No banquets match your filters.</div></div>'; ?></div>
<?php if ($layout === 'public') echo '</div>'; include APP_PATH . '/includes/footer.php'; ?>
