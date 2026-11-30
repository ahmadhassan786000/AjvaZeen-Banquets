<?php
require APP_PATH . '/middleware/admin-auth.php';
$id = (int)get('id');
$s = $id ? db_row("SELECT * FROM services WHERE id = ?", [$id]) : null;
if ($id && !$s) not_found();
$cats = db_all("SELECT * FROM service_categories ORDER BY sort_order, name");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = ['category_id' => (int)post('category_id'), 'name' => post('name'), 'description' => post('description'), 'details' => post('details'), 'pricing_type' => post('pricing_type'), 'price' => post('price'), 'unit' => post('unit_label')];
    $errs = clean_errors([v_text($f['name'], 'Name', 2, 120), v_text($f['description'], 'Description', 0, 2000), v_in($f['pricing_type'], ['fixed', 'per_guest', 'per_unit'], 'pricing type'), v_money($f['price'], 'Price')]);
    if (!db_val("SELECT COUNT(*) FROM service_categories WHERE id = ?", [$f['category_id']])) $errs[] = 'Select a category.';
    $img = null;
    if (!$errs && !empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) { [$ok, $r] = save_upload($_FILES['image'], 'services'); if ($ok) $img = $r; else $errs[] = $r; }
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        $active = !empty($_POST['is_active']) ? 1 : 0;
        if ($s) {
            if ($img) { delete_upload($s['image']); db_exec("UPDATE services SET image = ? WHERE id = ?", [$img, $id]); }
            db_exec("UPDATE services SET category_id=?, name=?, description=?, details=?, pricing_type=?, price=?, unit_label=?, is_active=? WHERE id=?", [$f['category_id'], $f['name'], $f['description'], $f['details'] ?: null, $f['pricing_type'], (float)$f['price'], $f['unit'] ?: null, $active, $id]);
        } else {
            db_insert("INSERT INTO services (category_id, name, description, details, image, pricing_type, price, unit_label, is_active) VALUES (?,?,?,?,?,?,?,?,?)", [$f['category_id'], $f['name'], $f['description'], $f['details'] ?: null, $img, $f['pricing_type'], (float)$f['price'], $f['unit'] ?: null, $active]);
        }
        flash('success', 'Service saved. Existing bookings keep their original prices.'); redirect('admin/services');
    }
}
$x = $s ?: ['id' => 0, 'category_id' => '', 'name' => '', 'description' => '', 'details' => '', 'pricing_type' => 'fixed', 'price' => '', 'unit_label' => '', 'image' => null, 'is_active' => 1];
$page_title = $s ? 'Edit Service' : 'Add Service'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head($s ? 'Edit: ' . $s['name'] : 'Add Service', '', '<a class="btn btn-outline-royal" href="' . url('admin/services') . '">Back to list</a>');
?>
<div class="row g-4"><div class="col-lg-8"><form method="post" enctype="multipart/form-data" class="card needs-validation" novalidate><?= csrf_field() ?><div class="card-body row g-3">
  <div class="col-md-8"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e(old('name', $x['name'])) ?>" required maxlength="120"></div>
  <div class="col-md-4"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id" required><option value="">Select</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)old('category_id', $x['category_id']) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><div class="form-text"><a href="<?= url('admin/categories') ?>">Manage categories</a></div></div>
  <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="2000"><?= e(old('description', $x['description'])) ?></textarea></div>
  <div class="col-12"><label class="form-label" for="details">Service details</label><input class="form-control" id="details" name="details" value="<?= e(old('details', $x['details'])) ?>" maxlength="255"></div>
  <div class="col-md-4"><label class="form-label" for="pricing_type">Pricing</label><select class="form-select" id="pricing_type" name="pricing_type"><?php foreach (['fixed' => 'Fixed', 'per_guest' => 'Per guest', 'per_unit' => 'Per unit (quantity)'] as $k => $l): ?><option value="<?= $k ?>" <?= old('pricing_type', $x['pricing_type']) === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label" for="price">Price (Rs.)</label><input type="number" min="0" step="1" class="form-control" id="price" name="price" value="<?= e(old('price', $x['price'])) ?>" required></div>
  <div class="col-md-4"><label class="form-label" for="unit_label">Unit label (e.g. table)</label><input class="form-control" id="unit_label" name="unit_label" value="<?= e(old('unit_label', $x['unit_label'])) ?>" maxlength="40"></div>
  <div class="col-md-8"><label class="form-label" for="image">Image (JPG, PNG, WebP)</label><input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
  <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= $x['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="is_active">Available</label></div></div>
  <div class="col-12"><button class="btn btn-royal px-4" type="submit">Save service</button></div>
</div></form></div>
<div class="col-lg-4"><div class="card"><div class="card-header">Current image</div><div class="card-body"><?php if ($x['image']): ?><img class="img-fluid rounded" src="<?= e(upload_url($x['image'])) ?>" alt=""><?php else: ?><p class="text-muted small mb-0">No image uploaded.</p><?php endif; ?></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php';
