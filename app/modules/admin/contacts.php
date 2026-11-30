<?php
$layout = 'admin'; $page_title = 'Contact Messages';
if (is_post()) { $m = array('read' => 'read', 'resolve' => 'resolved', 'new' => 'new'); if (isset($m[post('action')])) db_exec('UPDATE contact_messages SET status=? WHERE id=?', 'si', array($m[post('action')], (int)post('id'))); redirect('admin/contacts'); }
$rows = db_all("SELECT c.*, (SELECT id FROM users u WHERE u.email=c.email AND u.role='customer' LIMIT 1) AS uid FROM contact_messages c ORDER BY (c.status='new') DESC, c.id DESC LIMIT 200");
include APP_PATH . '/includes/header.php'; ?>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>From</th><th>Subject / Message</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?><br><small><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></small></td><td style="max-width:420px"><strong><?= e($r['subject']) ?></strong><br><?= nl2br(e($r['message'])) ?></td><td><?= e(substr($r['created_at'], 0, 16)) ?></td><td><?= status_badge($r['status']) ?></td>
<td><form method="post" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="action" value="read" class="btn btn-sm btn-outline-secondary">Read</button><button name="action" value="resolve" class="btn btn-sm btn-success">Resolved</button><?php if ($r['uid']) echo '<a class="btn btn-sm btn-outline-royal" href="' . e(url('admin/messages?user=' . (int)$r['uid'])) . '">Reply in app</a>'; ?></form></td></tr><?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="text-center text-muted py-4">No messages.</td></tr>'; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
