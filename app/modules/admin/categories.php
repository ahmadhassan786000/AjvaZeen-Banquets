<?php
require APP_PATH . '/middleware/admin-auth.php';
$tab = get('tab') === 'event' ? 'event' : 'service';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action'); $cid = (int)post('id'); $name = post('name');
    if ($action === 'save_service_cat') {
        $tab = 'service'; $icon = auto_icon($name, 'bi-stars'); $mode = post('selection_mode') === 'multiple' ? 'multiple' : 'single';
        if (v_text($name, 'Category name', 2, 80) !== '') flash('danger', 'Enter a category name (2-80 characters).');
        else {
            try {
                if ($cid) { db_exec("UPDATE service_categories SET name = ?, icon = ?, sort_order = ?, selection_mode = ? WHERE id = ?", [$name, $icon, (int)post('sort_order'), $mode, $cid]); flash('success', 'Category updated.'); }
                else { db_insert("INSERT INTO service_categories (name, icon, sort_order, selection_mode) VALUES (?,?,?,?)", [$name, $icon, (int)db_val("SELECT COALESCE(MAX(sort_order),0)+1 FROM service_categories"), $mode]); flash('success', 'Category added.'); }
            } catch (mysqli_sql_exception $e) { flash('danger', 'A category with that name already exists.'); }
        }
    } elseif ($action === 'delete_service_cat') {
        $tab = 'service';
        if (db_val("SELECT COUNT(*) FROM services WHERE category_id = ?", [$cid]) > 0) flash('warning', 'This category still has services. Move or delete them first.');
        else { db_exec("DELETE FROM service_categories WHERE id = ?", [$cid]); flash('success', 'Category deleted.'); }
    } elseif ($action === 'save_event_cat') {
        $tab = 'event';
        if (v_text($name, 'Category name', 2, 80) !== '') flash('danger', 'Enter a category name (2-80 characters).');
        else {
            try {
                if ($cid) { db_exec("UPDATE event_categories SET name = ?, is_active = ? WHERE id = ?", [$name, !empty($_POST['is_active']) ? 1 : 0, $cid]); flash('success', 'Event category updated.'); }
                else { db_insert("INSERT INTO event_categories (name, is_active) VALUES (?, 1)", [$name]); flash('success', 'Event category added.'); }
            } catch (mysqli_sql_exception $e) { flash('danger', 'An event category with that name already exists.'); }
        }
    } elseif ($action === 'toggle_event_cat') {
        $tab = 'event'; db_exec("UPDATE event_categories SET is_active = 1 - is_active WHERE id = ?", [$cid]); flash('success', 'Status updated.');
    } elseif ($action === 'delete_event_cat') {
        $tab = 'event';
        $used = db_val("SELECT COUNT(*) FROM banquet_categories WHERE category_id = ?", [$cid]) + db_val("SELECT COUNT(*) FROM service_packages WHERE event_category_id = ?", [$cid]) + db_val("SELECT COUNT(*) FROM bookings WHERE category_id = ?", [$cid]);
        if ($used > 0) { db_exec("UPDATE event_categories SET is_active = 0 WHERE id = ?", [$cid]); flash('warning', 'This event category is in use, so it was deactivated instead of deleted.'); }
        else { db_exec("DELETE FROM event_categories WHERE id = ?", [$cid]); flash('success', 'Event category deleted.'); }
    }
    redirect('admin/categories?tab=' . $tab);
}
$sCats = db_all("SELECT c.*, (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id) AS n FROM service_categories c ORDER BY c.sort_order, c.name");
$eCats = db_all("SELECT c.*, (SELECT COUNT(*) FROM banquet_categories bc WHERE bc.category_id = c.id) AS nb, (SELECT COUNT(*) FROM service_packages p WHERE p.event_category_id = c.id) AS np FROM event_categories c ORDER BY c.id");
$page_title = 'Category Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Category Management', 'Service categories and event types, managed separately',
    '<button class="btn btn-royal" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="add"><i class="bi bi-plus-lg"></i> Add ' . ($tab === 'event' ? 'event type' : 'service category') . '</button>');
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'service' ? 'active' : '' ?>" href="<?= url('admin/categories?tab=service') ?>">Service categories <span class="badge bg-light text-dark"><?= count($sCats) ?></span></a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'event' ? 'active' : '' ?>" href="<?= url('admin/categories?tab=event') ?>">Event types <span class="badge bg-light text-dark"><?= count($eCats) ?></span></a></li>
</ul>
<?php if ($tab === 'service'): ?>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Icon</th><th>Name</th><th>Services</th><th>Customer can pick</th><th>Order</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($sCats as $c): ?><tr><td><?= $c['id'] ?></td><td><i class="bi <?= e($c['icon'] ?: 'bi-stars') ?> fs-5 text-gold"></i> </td><td><strong><?= e($c['name']) ?></strong></td><td><?= (int)$c['n'] ?></td><td><?= category_is_single($c) ? '<span class="badge bg-light text-dark">Only one</span>' : '<span class="badge bg-light text-dark">Several</span>' ?></td><td><?= (int)$c['sort_order'] ?></td>
    <td class="text-nowrap"><button class="btn btn-sm btn-primary" title="Edit" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="edit" data-id="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-sort="<?= (int)$c['sort_order'] ?>" data-mode-sel="<?= category_is_single($c) ? 'single' : 'multiple' ?>"><i class="bi bi-pencil"></i></button>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_service_cat"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this category? Categories that still have services cannot be deleted."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$sCats): ?><tr><td colspan="7" class="text-muted p-4">No service categories yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php else: ?>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Event type</th><th>Banquets</th><th>Packages</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($eCats as $c): ?><tr><td><?= $c['id'] ?></td><td><strong><?= e($c['name']) ?></strong></td><td><?= (int)$c['nb'] ?></td><td><?= (int)$c['np'] ?></td><td><?= status_badge($c['is_active'] ? 'active' : 'inactive') ?></td>
    <td class="text-nowrap"><button class="btn btn-sm btn-primary" title="Edit" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="edit" data-id="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-active="<?= (int)$c['is_active'] ?>"><i class="bi bi-pencil"></i></button>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_event_cat"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-<?= $c['is_active'] ? 'on' : 'off' ?>"></i></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_event_cat"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this event type? If it is in use it will only be deactivated."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$eCats): ?><tr><td colspan="6" class="text-muted p-4">No event types yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; ?>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $tab === 'event' ? 'save_event_cat' : 'save_service_cat' ?>"><input type="hidden" name="id" id="catId" value="0">
  <div class="modal-header"><h5 class="modal-title" id="catTitle">Add category</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label" for="catName">Name</label><input class="form-control" id="catName" name="name" required minlength="2" maxlength="80"></div>
    <?php if ($tab === 'service'): ?>
    <div class="col-12"><label class="form-label" for="catMode">Customer can pick</label><select class="form-select" id="catMode" name="selection_mode"><option value="single">Only one option (e.g. one catering menu)</option><option value="multiple">Several options (every item is independent)</option></select></div>
    <div class="col-12"><label class="form-label" for="catSort">Display order</label><input type="number" class="form-control" id="catSort" name="sort_order" value="0"></div>
    <?php else: ?>
    <div class="col-12" id="catActiveWrap"><div class="form-check"><input class="form-check-input" type="checkbox" id="catActive" name="is_active" value="1" checked><label class="form-check-label" for="catActive">Active</label></div></div>
    <?php endif; ?>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-royal">Save</button></div>
</form></div></div>
<script>
(function () {
  var m = document.getElementById('catModal'), $ = function (i) { return document.getElementById(i); };
  m.addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget, edit = b && b.dataset.mode === 'edit';
    $('catTitle').textContent = edit ? 'Edit category' : 'Add category';
    $('catId').value = edit ? b.dataset.id : 0; $('catName').value = edit ? b.dataset.name : '';
    if ($('catSort')) { $('catSort').value = edit ? b.dataset.sort : 0; }
    if ($('catMode')) { $('catMode').value = edit ? b.dataset.modeSel : 'single'; }
    if ($('catActive')) { $('catActive').checked = edit ? b.dataset.active === '1' : true; $('catActiveWrap').hidden = !edit; }
  });
})();
</script>
<?php include APP_PATH . '/includes/footer.php';
