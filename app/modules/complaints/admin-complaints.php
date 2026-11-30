<?php
require APP_PATH . '/middleware/admin-auth.php';
$st = get('status'); $pr = get('priority'); $q = get('q');
$where = ['1=1']; $params = [];
if (in_array($st, COMPLAINT_STATUSES, true)) { $where[] = 'c.status = ?'; $params[] = $st; }
if (in_array($pr, ['low', 'medium', 'high'], true)) { $where[] = 'c.priority = ?'; $params[] = $pr; }
if ($q !== '') { $where[] = '(c.reference LIKE ? OR c.subject LIKE ? OR u.full_name LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
$rows = db_all("SELECT c.*, u.full_name FROM complaints c JOIN users u ON u.id = c.user_id WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(c.status,'open','in_progress','resolved','closed'), FIELD(c.priority,'high','medium','low'), c.created_at DESC LIMIT 200", $params);
$page_title = 'Complaint Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Complaint Management', 'Review, respond to and resolve customer complaints');
?>
<form class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search reference, subject or customer"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (COMPLAINT_STATUSES as $s): ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="priority"><option value="">All priorities</option><?php foreach (['high', 'medium', 'low'] as $s): ?><option value="<?= $s ?>" <?= $pr === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Ref</th><th>Customer</th><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $c): ?><tr><td><?= e($c['reference']) ?></td><td><?= e($c['full_name']) ?></td><td><?= e($c['subject']) ?></td><td><?= ucfirst($c['category']) ?></td><td><?= ucfirst($c['priority']) ?></td><td><?= status_badge($c['status']) ?></td><td><?= fmt_date($c['created_at']) ?></td><td><a class="btn btn-sm btn-outline-royal" href="<?= url('admin/complaint/' . $c['id']) ?>">Open</a></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="text-muted p-4">No complaints found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php';
