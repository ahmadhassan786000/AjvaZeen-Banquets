<?php
$layout = 'admin'; $page_title = 'Customer Messages'; $cu = current_user();
$uid = req_int('user');
if (is_post() && $uid) {
    $u = db_one("SELECT id FROM users WHERE id=? AND role='customer'", 'i', array($uid)); $body = post('body');
    if ($u && mb_strlen($body) >= 2 && mb_strlen($body) <= 2000) {
        $conv = db_one('SELECT id FROM conversations WHERE user_id=?', 'i', array($uid)); $cid = $conv ? $conv['id'] : db_insert('INSERT INTO conversations (user_id) VALUES (?)', 'i', array($uid));
        db_insert("INSERT INTO messages (conversation_id, sender_id, sender_role, body) VALUES (?,?,'admin',?)", 'iis', array($cid, $cu['id'], $body));
        db_exec('UPDATE conversations SET last_message_at=NOW() WHERE id=?', 'i', array($cid)); flash('success', 'Reply sent.');
    } else flash('danger', 'Message must be 2-2000 characters.');
    redirect('admin/messages?user=' . $uid);
}
$convs = db_all("SELECT c.*, u.full_name, (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_role='customer' AND m.is_read=0) AS unread FROM conversations c JOIN users u ON u.id=c.user_id WHERE c.last_message_at IS NOT NULL ORDER BY unread DESC, c.last_message_at DESC");
$msgs = array(); $who = null;
if ($uid) { $who = db_one('SELECT id, full_name FROM users WHERE id=?', 'i', array($uid)); $conv = db_one('SELECT id FROM conversations WHERE user_id=?', 'i', array($uid));
  if ($conv) { db_exec("UPDATE messages SET is_read=1 WHERE conversation_id=? AND sender_role='customer'", 'i', array($conv['id'])); $msgs = db_all('SELECT m.*, k.booking_ref FROM messages m LEFT JOIN bookings k ON k.id=m.booking_id WHERE m.conversation_id=? ORDER BY m.id', 'i', array($conv['id'])); } }
include APP_PATH . '/includes/header.php'; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card"><div class="list-group list-group-flush"><?php foreach ($convs as $c) echo '<a class="list-group-item list-group-item-action d-flex justify-content-between' . ($uid == $c['user_id'] ? ' active' : '') . '" href="' . e(url('admin/messages?user=' . (int)$c['user_id'])) . '">' . e($c['full_name']) . ($c['unread'] ? '<span class="badge bg-danger">' . (int)$c['unread'] . '</span>' : '') . '</a>'; if (!$convs) echo '<div class="list-group-item text-muted">No conversations yet.</div>'; ?></div></div></div>
<div class="col-lg-8"><?php if ($who): ?><div class="card"><div class="card-body"><h5><?= e($who['full_name']) ?></h5><div class="chat-box mb-3"><?php foreach ($msgs as $m) { $me = $m['sender_role'] === 'admin'; echo '<div class="chat-msg ' . ($me ? 'me' : 'them') . '"><small>' . ($me ? 'Admin' : e($who['full_name'])) . ' · ' . e(substr($m['created_at'], 0, 16)) . ($m['booking_ref'] ? ' · ' . e($m['booking_ref']) : '') . '</small>' . nl2br(e($m['body'])) . '</div>'; } ?></div>
 <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input name="body" class="form-control" required minlength="2" maxlength="2000" placeholder="Reply…"><button class="btn btn-royal">Send</button></form></div></div><?php else: echo '<div class="alert alert-info">Select a conversation.</div>'; endif; ?></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
