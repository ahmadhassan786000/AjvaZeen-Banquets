<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (in_array(post('status'), ['new', 'read', 'resolved'], true)) db_exec("UPDATE contact_messages SET status = ? WHERE id = ?", [post('status'), (int)post('id')]);
    redirect('admin/contact' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}
if ((int)get('read')) db_exec("UPDATE contact_messages SET status = 'read' WHERE id = ? AND status = 'new'", [(int)get('read')]);
$st = get('status');
$where = in_array($st, ['new', 'read', 'resolved'], true) ? "WHERE status = '$st'" : '';
$rows = db_all("SELECT * FROM contact_messages $where ORDER BY FIELD(status,'new','read','resolved'), created_at DESC LIMIT 200");
$page_title = 'Contact Messages'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Contact Messages', 'Submissions from the public contact form');
?>
<div class="mb-3 d-flex gap-2"><?php foreach (['' => 'All', 'new' => 'New', 'read' => 'Read', 'resolved' => 'Resolved'] as $k => $l): ?><a class="btn btn-sm <?= $st === $k ? 'btn-royal' : 'btn-outline-royal' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="accordion" id="cm"><?php foreach ($rows as $m): $cust = db_row("SELECT id FROM users WHERE email = ? AND role = 'customer'", [$m['email']]); ?>
  <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#m<?= $m['id'] ?>"><span class="me-2"><?= status_badge($m['status']) ?></span> <strong><?= e($m['subject']) ?></strong>&nbsp;<span class="text-muted small">- <?= e($m['name']) ?> &middot; <?= fmt_datetime($m['created_at']) ?></span></button></h2>
    <div id="m<?= $m['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#cm"><div class="accordion-body"><p class="small text-muted mb-2"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt;</p><p><?= nl2br(e($m['message'])) ?></p>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><?php if ($m['status'] !== 'read'): ?><button class="btn btn-sm btn-outline-secondary" name="status" value="read">Mark read</button><?php endif; ?> <?php if ($m['status'] !== 'resolved'): ?><button class="btn btn-sm btn-success" name="status" value="resolved">Mark resolved</button><?php endif; ?></form>
      <?php if ($cust): ?><a class="btn btn-sm btn-royal" href="<?= url('admin/messages?to=' . $cust['id'] . '&subject=' . urlencode('Re: ' . $m['subject'])) ?>">Reply via internal messages</a>
      <?php else: ?><a class="btn btn-sm btn-royal" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>">Reply by email app</a><span class="small text-muted ms-2">Sender has no customer account, so internal messaging is unavailable.</span><?php endif; ?></div></div></div><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="empty-state"><i class="bi bi-envelope"></i>No messages.</div><?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
