<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$id = (int)($route_params[0] ?? 0);
$c = db_row("SELECT c.*, u.full_name, u.email, u.phone FROM complaints c JOIN users u ON u.id = c.user_id WHERE c.id = ?", [$id]);
if (!$c) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if ($action === 'status' && in_array(post('status'), COMPLAINT_STATUSES, true)) {
        db_exec("UPDATE complaints SET status = ? WHERE id = ?", [post('status'), $id]);
        notify($c['user_id'], 'Complaint status updated', $c['reference'] . ' is now ' . str_replace('_', ' ', post('status')) . '.', 'customer/complaint/' . $id, post('status') === 'resolved' ? 'success' : 'info');
        flash('success', 'Status updated.');
    }
    redirect('admin/complaint/' . $id);
}
$bookingId = (int)$c['booking_id'];
$chatConversation = db_row("SELECT id FROM conversations WHERE user_id = ? AND booking_id <=> ? ORDER BY updated_at DESC, id DESC LIMIT 1",
    [(int)$c['user_id'], $bookingId ?: null]);
$chatUrl = $chatConversation
    ? 'admin/messages/' . (int)$chatConversation['id']
    : 'admin/messages?to=' . (int)$c['user_id'] . ($bookingId ? '&booking=' . $bookingId : '');
$page_title = 'Complaint ' . $c['reference']; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Complaint ' . $c['reference'], $c['subject'], '<a class="btn btn-outline-royal" href="' . url('admin/complaints') . '">Back</a>');
?>
<div class="row g-4"><div class="col-lg-8">
  <div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><span class="small text-muted"><?= ucfirst($c['category']) ?> &middot; <?= fmt_datetime($c['created_at']) ?></span><?= status_badge($c['status']) ?></div><p class="mt-2 mb-0"><?= nl2br(e($c['description'])) ?></p></div></div>
  <div class="card"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2 class="h5 mb-1">Customer conversation</h2><p class="text-muted mb-0">Continue chatting with the customer in Messages.</p></div><a class="btn btn-royal" href="<?= e(url($chatUrl)) ?>"><i class="bi bi-chat-dots me-1"></i><?= $chatConversation ? 'Open conversation' : 'Start conversation' ?></a></div></div></div>
<div class="col-lg-4"><div class="card mb-3"><div class="card-header">Customer</div><div class="card-body small"><strong><?= e($c['full_name']) ?></strong><br><?= e($c['email']) ?><br><?= e($c['phone']) ?><br><a href="<?= url('admin/customer/' . $c['user_id']) ?>">View customer</a><?php if ($c['booking_id']): ?> &middot; <a href="<?= url('admin/booking/' . $c['booking_id']) ?>">View booking</a><?php endif; ?></div></div>
  <div class="card"><div class="card-header">Update status</div><div class="card-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><select class="form-select mb-2" name="status"><?php foreach (COMPLAINT_STATUSES as $s): ?><option value="<?= $s ?>" <?= $c['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select><button class="btn btn-royal w-100">Save status</button></form></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php';
