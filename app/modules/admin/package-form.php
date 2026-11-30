<?php
require APP_PATH . '/middleware/admin-auth.php';
$id = (int)get('id');
$p = $id ? db_row("SELECT * FROM service_packages WHERE id = ?", [$id]) : null;
if ($id && !$p) not_found();
$cats = db_all("SELECT * FROM event_categories WHERE is_active = 1 OR id = ? ORDER BY id", [(int)($p['event_category_id'] ?? 0)]);
$services = db_all("SELECT s.id, s.name, c.name AS category FROM services s JOIN service_categories c ON c.id = s.category_id WHERE s.is_active = 1 ORDER BY c.sort_order, s.name");
$multiOk = ['Event Equipment'];   // categories where more than one service may be included
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = ['name' => post('name'), 'description' => post('description'), 'cat' => (int)post('event_category_id'), 'price' => post('price'), 'gi' => post('guests_included'), 'egp' => post('extra_guest_price')];
    $errs = clean_errors([v_text($f['name'], 'Name', 3, 120), v_text($f['description'], 'Description', 0, 2000), v_money($f['price'], 'Price'), v_int($f['gi'], 'Guests included', 1, 20000), v_money($f['egp'], 'Extra guest price')]);
    $catOf = []; foreach ($services as $sv) $catOf[(int)$sv['id']] = $sv['category'];
    $perCat = [];
    foreach (array_unique(array_map('intval', (array)($_POST['services'] ?? []))) as $sid) { $cn = $catOf[$sid] ?? null; if ($cn !== null && !in_array($cn, $multiOk, true)) $perCat[$cn] = ($perCat[$cn] ?? 0) + 1; }
    foreach ($perCat as $cn => $n) if ($n > 1) $errs[] = 'Choose only one service from "' . $cn . '" for a package (you selected ' . $n . ').';
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        $active = !empty($_POST['is_active']) ? 1 : 0; $cust = !empty($_POST['is_customizable']) ? 1 : 0; $cat = $f['cat'] ?: null;
        if ($p) db_exec("UPDATE service_packages SET name=?, description=?, event_category_id=?, price=?, guests_included=?, extra_guest_price=?, is_customizable=?, is_active=? WHERE id=?", [$f['name'], $f['description'], $cat, (float)$f['price'], (int)$f['gi'], (float)$f['egp'], $cust, $active, $id]);
        else $id = db_insert("INSERT INTO service_packages (name, description, event_category_id, price, guests_included, extra_guest_price, is_customizable, is_active) VALUES (?,?,?,?,?,?,?,?)", [$f['name'], $f['description'], $cat, (float)$f['price'], (int)$f['gi'], (float)$f['egp'], $cust, $active]);
        db_exec("DELETE FROM package_services WHERE package_id = ?", [$id]);
        foreach ((array)($_POST['services'] ?? []) as $sid) if (db_val("SELECT COUNT(*) FROM services WHERE id = ?", [(int)$sid])) db_exec("INSERT IGNORE INTO package_services (package_id, service_id, quantity) VALUES (?,?,1)", [$id, (int)$sid]);
        flash('success', 'Package saved. Existing bookings keep their original prices (snapshots).'); redirect('admin/packages');
    }
}
$selS = $p ? array_map('intval', array_column(db_all("SELECT service_id FROM package_services WHERE package_id = ?", [$p['id']]), 'service_id')) : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') $selS = array_map('intval', (array)($_POST['services'] ?? []));
$x = $p ?: ['id' => 0, 'name' => '', 'description' => '', 'event_category_id' => '', 'price' => '', 'guests_included' => 100, 'extra_guest_price' => 0, 'is_customizable' => 1, 'is_active' => 1];
$byCat = []; foreach ($services as $sv) $byCat[$sv['category']][] = $sv;
$page_title = $p ? 'Edit Package' : 'Add Package'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head($p ? 'Edit: ' . $p['name'] : 'Add Package', '', '<a class="btn btn-outline-royal" href="' . url('admin/packages') . '">Back to list</a>');
?>
<form method="post" class="needs-validation" novalidate><?= csrf_field() ?><div class="row g-4">
<div class="col-lg-7"><div class="card"><div class="card-body row g-3">
  <div class="col-12"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e(old('name', $x['name'])) ?>" required maxlength="120"></div>
  <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="2000"><?= e(old('description', $x['description'])) ?></textarea></div>
  <div class="col-md-6"><label class="form-label" for="event_category_id">Event type</label><select class="form-select" id="event_category_id" name="event_category_id"><option value="">Any</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)old('event_category_id', $x['event_category_id']) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><div class="form-text"><a href="<?= url('admin/categories?tab=event') ?>">Manage event types</a></div></div>
  <div class="col-md-6"><label class="form-label" for="price">Price (Rs.)</label><input type="number" min="0" class="form-control" id="price" name="price" value="<?= e(old('price', $x['price'])) ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="guests_included">Guests included</label><input type="number" min="1" class="form-control" id="guests_included" name="guests_included" value="<?= e(old('guests_included', $x['guests_included'])) ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="extra_guest_price">Extra guest price (Rs.)</label><input type="number" min="0" class="form-control" id="extra_guest_price" name="extra_guest_price" value="<?= e(old('extra_guest_price', $x['extra_guest_price'])) ?>" required></div>
  <div class="col-12"><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_customizable" value="1" id="cz" <?= $x['is_customizable'] ? 'checked' : '' ?>><label class="form-check-label" for="cz">Customisable</label></div>
    <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ac" <?= $x['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="ac">Active</label></div></div>
  <div class="col-12"><button class="btn btn-royal px-4" type="submit">Save package</button></div>
</div></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header">Included services</div><div class="card-body" style="max-height:560px;overflow:auto">
  <?php foreach ($byCat as $catName => $list): ?><div class="fw-semibold small text-uppercase text-muted mt-2 mb-1"><?= e($catName) ?><?php if (!in_array($catName, $multiOk, true)): ?> <span class="text-lowercase fw-normal">(choose one)</span><?php endif; ?></div>
    <?php foreach ($list as $sv): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="services[]" value="<?= $sv['id'] ?>" data-group="<?= !in_array($catName, $multiOk, true) ? e($catName) : '' ?>" id="ps<?= $sv['id'] ?>" <?= in_array((int)$sv['id'], $selS, true) ? 'checked' : '' ?>><label class="form-check-label" for="ps<?= $sv['id'] ?>"><?= e($sv['name']) ?></label></div><?php endforeach; ?>
  <?php endforeach; ?>
  <?php if (!$services): ?><p class="text-muted small mb-0">No active services yet. Add services first.</p><?php endif; ?></div></div></div>
</div></form>
<script>
/* One service per category (except multi-allowed categories): ticking one unticks the others in the same group */
document.querySelectorAll('input[name="services[]"][data-group]').forEach(function (cb) {
  cb.addEventListener('change', function () {
    var g = cb.dataset.group; if (!g || !cb.checked) return;
    document.querySelectorAll('input[name="services[]"]').forEach(function (o) { if (o !== cb && o.dataset.group === g) o.checked = false; });
  });
});
</script>
<?php include APP_PATH . '/includes/footer.php';
