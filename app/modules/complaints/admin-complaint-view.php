<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$id = (int)($route_params[0] ?? 0);
$c = db_row("SELECT c.*, u.full_name, u.email, u.phone FROM complaints c JOIN users u ON u.id = c.user_id WHERE c.id = ?", [$id]);
if (!$c) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if ($action === 'reply' && v_text(post('body'), 'Reply', 1, 3000) === '') {
        db_insert("INSERT INTO complaint_replies (complaint_id, user_id, sender_role, body) VALUES (?,?, 'admin', ?)", [$id, $admin['id'], post('body')]);
        if ($c['status'] === 'open') db_exec("UPDATE complaints SET status = 'in_progress' WHERE id = ?", [$id]);
        notify($c['user_id'], 'Reply to your complaint', $c['reference'] . ': ' . mb_strimwidth(post('body'), 0, 90, '...'), 'customer/complaint/' . $id, 'info');
        flash('success', 'Reply sent.');
    } elseif ($action === 'status' && in_array(post('status'), COMPLAINT_STATUSES, true)) {
        db_exec("UPDATE complaints SET status = ? WHERE id = ?", [post('status'), $id]);
        notify($c['user_id'], 'Complaint status updated', $c['reference'] . ' is now ' . str_replace('_', ' ', post('status')) . '.', 'customer/complaint/' . $id, post('status') === 'resolved' ? 'success' : 'info');
        flash('success', 'Status updated.');
    }
    redirect('admin/complaint/' . $id);
}
$replies = db_all("SELECT r.*, u.full_name FROM complaint_replies r JOIN users u ON u.id = r.user_id WHERE r.complaint_id = ? ORDER BY r.id", [$id]);
$page_title = 'Complaint ' . $c['reference']; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Complaint ' . $c['reference'], $c['subject'], '<a class="btn btn-outline-royal" href="' . url('admin/complaints') . '">Back</a>');
?>
<div class="row g-4"><div class="col-lg-8">
  <div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><span class="small text-muted"><?= ucfirst($c['category']) ?> &middot; <?= ucfirst($c['priority']) ?> priority &middot; <?= fmt_datetime($c['created_at']) ?></span><?= status_badge($c['status']) ?></div><p class="mt-2 mb-0"><?= nl2br(e($c['description'])) ?></p></div></div>
  <div class="card"><div class="card-header">Conversation</div><div class="card-body"><?php foreach ($replies as $r): ?><div class="chat-bubble <?= $r['sender_role'] === 'admin' ? 'me' : 'them' ?>"><?= e($r['body']) ?><small><?= e($r['full_name']) ?> &middot; <?= fmt_datetime($r['created_at']) ?></small></div><?php endforeach; ?>
    <?php if (!$replies): ?><p class="text-muted mb-0">No replies yet.</p><?php endif; ?></div>
    <div class="card-footer"><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><input class="form-control" name="body" placeholder="Reply to customer" required maxlength="3000" aria-label="Reply"><button class="btn btn-royal"><i class="bi bi-send"></i></button></form></div></div></div>
<div class="col-lg-4"><div class="card mb-3"><div class="card-header">Customer</div><div class="card-body small"><strong><?= e($c['full_name']) ?></strong><br><?= e($c['email']) ?><br><?= e($c['phone']) ?><br><a href="<?= url('admin/customer/' . $c['user_id']) ?>">View customer</a><?php if ($c['booking_id']): ?> &middot; <a href="<?= url('admin/booking/' . $c['booking_id']) ?>">View booking</a><?php endif; ?></div></div>
  <div class="card"><div class="card-header">Update status</div><div class="card-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><select class="form-select mb-2" name="status"><?php foreach (COMPLAINT_STATUSES as $s): ?><option value="<?= $s ?>" <?= $c['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select><button class="btn btn-royal w-100">Save status</button></form></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php';
