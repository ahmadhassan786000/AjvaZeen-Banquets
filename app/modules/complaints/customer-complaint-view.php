<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$id = (int)($route_params[0] ?? 0);
$c = db_row("SELECT * FROM complaints WHERE id = ? AND user_id = ?", [$id, $user['id']]);
if (!$c) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'reply' && $c['status'] !== 'closed' && v_text(post('body'), 'Reply', 1, 3000) === '') {
        db_insert("INSERT INTO complaint_replies (complaint_id, user_id, sender_role, body) VALUES (?,?, 'customer', ?)", [$id, $user['id'], post('body')]);
        if ($c['status'] === 'resolved') db_exec("UPDATE complaints SET status = 'open' WHERE id = ?", [$id]);
        notify_admins('Complaint reply', $c['reference'] . ': customer replied', 'admin/complaint/' . $id, 'info');
    }
    redirect('customer/complaint/' . $id);
}
$replies = db_all("SELECT r.*, u.full_name FROM complaint_replies r JOIN users u ON u.id = r.user_id WHERE r.complaint_id = ? ORDER BY r.id", [$id]);
$page_title = 'Complaint ' . $c['reference']; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Complaint ' . $c['reference'], $c['subject'], '<a class="btn btn-outline-royal" href="' . url('customer/complaints') . '">Back</a>');
?>
<div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><span class="small text-muted"><?= ucfirst($c['category']) ?> &middot; <?= ucfirst($c['priority']) ?> priority &middot; <?= fmt_datetime($c['created_at']) ?></span><?= status_badge($c['status']) ?></div><p class="mt-2 mb-0"><?= nl2br(e($c['description'])) ?></p></div></div>
<div class="card"><div class="card-header">Conversation</div><div class="card-body"><?php foreach ($replies as $r): ?><div class="chat-bubble <?= $r['sender_role'] === 'customer' ? 'me' : 'them' ?>"><?= e($r['body']) ?><small><?= $r['sender_role'] === 'admin' ? 'Support &middot; ' : '' ?><?= fmt_datetime($r['created_at']) ?></small></div><?php endforeach; ?>
  <?php if (!$replies): ?><p class="text-muted mb-0">No replies yet. Our team will respond soon.</p><?php endif; ?></div>
  <?php if ($c['status'] !== 'closed'): ?><div class="card-footer"><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><input class="form-control" name="body" placeholder="Add a reply" required maxlength="3000" aria-label="Reply"><button class="btn btn-royal"><i class="bi bi-send"></i></button></form></div><?php endif; ?></div>
<?php include APP_PATH . '/includes/footer.php';
