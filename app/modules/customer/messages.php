<?php
$layout = 'customer'; $page_title = 'Messages'; $cu = current_user();
$conv = db_one('SELECT * FROM conversations WHERE user_id=?', 'i', array($cu['id']));
if (!$conv) { $cid = db_insert('INSERT INTO conversations (user_id) VALUES (?)', 'i', array($cu['id'])); $conv = array('id' => $cid); }
if (is_post()) {
    $body = post('body'); $bk = (int)post('booking_id');
    if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) flash('danger', 'Message must be between 2 and 2000 characters.');
    else {
        if ($bk && !booking_for_user($bk, $cu['id'])) $bk = 0;
        db_insert("INSERT INTO messages (conversation_id, sender_id, sender_role, booking_id, body) VALUES (?,?,'customer',?,?)", 'iiis', array($conv['id'], $cu['id'], $bk ?: null, $body));
        db_exec('UPDATE conversations SET last_message_at=NOW() WHERE id=?', 'i', array($conv['id']));
        flash('success', 'Message sent.');
    }
    redirect('customer/messages');
}
db_exec("UPDATE messages SET is_read=1 WHERE conversation_id=? AND sender_role='admin'", 'i', array($conv['id']));
$msgs = db_all('SELECT m.*, k.booking_ref FROM messages m LEFT JOIN bookings k ON k.id=m.booking_id WHERE m.conversation_id=? ORDER BY m.id', 'i', array($conv['id']));
$bks = db_all('SELECT id, booking_ref FROM bookings WHERE user_id=? ORDER BY id DESC', 'i', array($cu['id']));
include APP_PATH . '/includes/header.php'; ?>
<div class="card"><div class="card-body"><h5>Conversation with AjwaZeen Support</h5>
<div class="chat-box mb-3" id="chat"><?php foreach ($msgs as $m): $me = $m['sender_role'] === 'customer'; ?><div class="chat-msg <?= $me ? 'me' : 'them' ?>"><small><?= $me ? 'You' : 'AjwaZeen Support' ?> · <?= e(substr($m['created_at'], 0, 16)) ?><?= $m['booking_ref'] ? ' · ' . e($m['booking_ref']) : '' ?></small><?= nl2br(e($m['body'])) ?></div><?php endforeach; if (!$msgs) echo '<p class="text-muted text-center mt-5">No messages yet. Ask us anything about your booking.</p>'; ?></div>
<form method="post" class="row g-2"><?= csrf_field() ?><div class="col-md-3"><select name="booking_id" class="form-select"><option value="0">General question</option><?php foreach ($bks as $b) echo '<option value="' . (int)$b['id'] . '">' . e($b['booking_ref']) . '</option>'; ?></select></div>
<div class="col-md-7"><input name="body" class="form-control" required minlength="2" maxlength="2000" placeholder="Type your message…"></div><div class="col-md-2 d-grid"><button class="btn btn-royal">Send</button></div></form></div></div>
<script>var c=document.getElementById('chat');c.scrollTop=c.scrollHeight;</script>
<?php include APP_PATH . '/includes/footer.php'; ?>
