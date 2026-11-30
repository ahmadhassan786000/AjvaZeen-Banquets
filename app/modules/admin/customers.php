<?php
require APP_PATH . '/middleware/admin-auth.php';
$q = get('q'); $st = get('status');
$where = ["u.role = 'customer'"]; $params = [];
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (in_array($st, ['active', 'inactive'], true)) { $where[] = 'u.status = ?'; $params[] = $st; }
$page = max(1, (int)get('page', 1)); $per = 25;
$total = (int)db_val("SELECT COUNT(*) FROM users u WHERE " . implode(' AND ', $where), $params);
$rows = db_all("SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS bookings FROM users u WHERE " . implode(' AND ', $where) . " ORDER BY u.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$page_title = 'Customer Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Customer Management', 'Registered customers');
?>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, email or phone"></div><div class="col-md-3"><select class="form-select" name="status"><option value="">All</option><option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div><div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Bookings</th><th>Joined</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $u): ?><tr><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= (int)$u['bookings'] ?></td><td><?= fmt_date($u['created_at']) ?></td><td><?= status_badge($u['status']) ?></td><td><a class="btn btn-sm btn-outline-royal" href="<?= url('admin/customer/' . $u['id']) ?>">View</a></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="text-muted p-4">No customers found.</td></tr><?php endif; ?></tbody></table></div></div>
<?= pagination_html($total, $per, $page, $_GET) ?>
<?php include APP_PATH . '/includes/footer.php';
