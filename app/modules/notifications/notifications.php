<?php
$isAdminRoute = str_starts_with($ROUTE_NAME ?? '', 'admin');
require APP_PATH . '/middleware/' . ($isAdminRoute ? 'admin-auth.php' : 'auth.php');
$user = current_user(); $layout = $isAdminRoute ? 'admin' : 'customer';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'read_all') db_exec("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$user['id']]);
    if (post('action') === 'clear') db_exec("DELETE FROM notifications WHERE user_id = ? AND is_read = 1", [$user['id']]);
    redirect($layout . '/notifications');
}
if ((int)get('open')) {   // open + mark read, then go to link
    $n = db_row("SELECT * FROM notifications WHERE id = ? AND user_id = ?", [(int)get('open'), $user['id']]);
    if ($n) { db_exec("UPDATE notifications SET is_read = 1 WHERE id = ?", [$n['id']]); if ($n['link']) redirect($n['link']); }
}
$page = max(1, (int)get('page', 1)); $per = 20;
$total = (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ?", [$user['id']]);
$items = db_all("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per), [$user['id']]);
$page_title = 'Notifications';
include APP_PATH . '/includes/header.php';
page_head('Notifications', 'Booking, payment, message and complaint updates',
  '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="action" value="read_all"><button class="btn btn-outline-royal btn-sm">Mark all read</button></form> <form method="post" class="d-inline" data-confirm="Delete all read notifications?">' . csrf_field() . '<input type="hidden" name="action" value="clear"><button class="btn btn-outline-secondary btn-sm">Clear read</button></form>');
?>
<div class="card"><div class="list-group list-group-flush">
  <?php foreach ($items as $n): $icon = ['success' => 'bi-check-circle text-success', 'warning' => 'bi-exclamation-triangle text-warning', 'danger' => 'bi-x-octagon text-danger', 'info' => 'bi-info-circle text-primary'][$n['type']]; ?>
    <a class="list-group-item list-group-item-action d-flex gap-3 <?= $n['is_read'] ? '' : 'bg-lavender' ?>" href="?open=<?= $n['id'] ?>"><i class="bi <?= $icon ?> fs-4"></i><div class="flex-grow-1"><strong><?= e($n['title']) ?></strong><div class="small"><?= e($n['message']) ?></div><small class="text-muted"><?= fmt_datetime($n['created_at']) ?></small></div><?= $n['is_read'] ? '' : '<span class="badge bg-warning text-dark align-self-start">New</span>' ?></a>
  <?php endforeach; ?>
  <?php if (!$items): ?><div class="empty-state"><i class="bi bi-bell"></i>No notifications yet.</div><?php endif; ?>
</div></div>
<?= pagination_html($total, $per, $page) ?>
<?php include APP_PATH . '/includes/footer.php';
