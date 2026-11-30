<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$cid = (int)($route_params[1] ?? 0);
$tab = $cid || get('tab') !== 'contact' ? 'customer' : 'contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // replies are sent with AJAX (api/chat-send)
    csrf_check();
    $action = post('action'); $body = post('body');
    if ($action === 'contact_status') {
        $status = post('status');
        if (in_array($status, ['new', 'read', 'resolved'], true)) {
            db_exec("UPDATE contact_messages SET status = ? WHERE id = ?", [$status, (int)post('id')]);
        }
        redirect('admin/messages?tab=contact' . (get('status') ? '&status=' . urlencode(get('status')) : ''));
    }
    if ($action === 'toggle') {
        db_exec("UPDATE conversations SET status = IF(status = 'open','closed','open') WHERE id = ?", [(int)post('conversation_id')]);
        redirect('admin/messages/' . (int)post('conversation_id'));
    }
    if ($action === 'new') {
        $u = db_row("SELECT id FROM users WHERE id = ? AND role = 'customer'", [(int)post('user_id')]);
        $bookingId = (int)post('booking_id');
        $booking = $bookingId && $u ? db_row("SELECT id, reference FROM bookings WHERE id = ? AND user_id = ?", [$bookingId, $u['id']]) : null;
        $errs = clean_errors([v_text($body, 'Message', 2, 3000)]);
        if ($bookingId && !$booking) $errs[] = 'Choose a valid booking for this customer.';
        if ($u && !$errs) {
            $subject = $booking ? 'Booking ' . $booking['reference'] : 'General question';
            $c = get_or_create_conversation($u['id'], $bookingId, $subject);
            send_message($c, $admin['id'], 'admin', $body);
            notify($u['id'], 'New message from support', $subject, 'customer/messages/' . $c, 'info');
            redirect('admin/messages/' . $c);
        }
        foreach ($errs as $er) flash('danger', $er);
        redirect('admin/messages');
    }
}
$contactStatus = get('status');
if ($tab === 'contact' && (int)get('read')) {
    db_exec("UPDATE contact_messages SET status = 'read' WHERE id = ? AND status = 'new'", [(int)get('read')]);
}
$contactWhere = in_array($contactStatus, ['new', 'read', 'resolved'], true) ? "WHERE status = '$contactStatus'" : '';
$contactRows = $tab === 'contact'
    ? db_all("SELECT * FROM contact_messages $contactWhere ORDER BY FIELD(status,'new','read','resolved'), created_at DESC LIMIT 200")
    : [];
$msgs = []; $info = null;
if ($cid && $tab === 'customer') {
    $info = chat_conv_info($cid, 'admin', $admin['id']);
    if (!$info) not_found();
    db_exec("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_role = 'customer'", [$cid]);
    $msgs = array_map('chat_msg', db_all("SELECT * FROM messages WHERE conversation_id = ? ORDER BY id", [$cid]));
}
$newTo = (int)get('to'); $newUser = $newTo ? db_row("SELECT id, full_name FROM users WHERE id = ? AND role = 'customer'", [$newTo]) : null;
$newBookingId = (int)get('booking');
$newBooking = $newBookingId && $newUser ? db_row("SELECT id, reference FROM bookings WHERE id = ? AND user_id = ?", [$newBookingId, $newUser['id']]) : null;
$chatCfg = ['role' => 'admin', 'base' => 'admin/messages', 'convId' => $cid, 'conv' => $info, 'convs' => chat_conversations('admin', $admin['id']), 'msgs' => $msgs, 'peerIcon' => 'bi-person'];
$chatNewBtn = ''; $chatBlank = 'Select a conversation to reply.';
$page_title = 'Messages'; $layout = 'admin'; $page_scripts = $tab === 'customer' ? ['chat.js'] : [];
include APP_PATH . '/includes/header.php';
page_head('Messages', $tab === 'customer' ? 'Booking questions and change requests' : 'Messages submitted through the public contact form');
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'customer' ? 'active' : '' ?>" href="<?= url('admin/messages?tab=customer') ?>">Customer messages <span class="badge bg-light text-dark"><?= (int)db_val("SELECT COUNT(*) FROM messages WHERE sender_role = 'customer' AND is_read = 0") ?></span></a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'contact' ? 'active' : '' ?>" href="<?= url('admin/messages?tab=contact') ?>">Contact messages <span class="badge bg-light text-dark"><?= (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'") ?></span></a></li>
</ul>
<?php if ($tab === 'customer'): ?>
<?php include APP_PATH . '/includes/chat-ui.php'; ?>
<?php if ($newUser): ?>
<div class="modal fade" id="newMsgModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content needs-validation" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="new"><input type="hidden" name="user_id" value="<?= $newUser['id'] ?>"><input type="hidden" name="booking_id" value="<?= $newBooking ? (int)$newBooking['id'] : 0 ?>">
  <div class="modal-header"><h5 class="modal-title">New message to <?= e($newUser['full_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label" for="nmBody">Message</label><textarea class="form-control" id="nmBody" name="body" rows="4" required minlength="2" maxlength="3000"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-royal" type="submit">Send</button></div>
</form></div></div>
<script>window.addEventListener('load', function () { var m = document.getElementById('newMsgModal'); if (m && window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show(); });</script>
<?php endif; ?>
<?php else: ?>
<div class="mb-3 d-flex gap-2"><?php foreach (['' => 'All', 'new' => 'New', 'read' => 'Read', 'resolved' => 'Resolved'] as $k => $l): ?><a class="btn btn-sm <?= $contactStatus === $k ? 'btn-royal' : 'btn-outline-royal' ?>" href="<?= url('admin/messages?tab=contact&status=' . $k) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="accordion" id="cm"><?php foreach ($contactRows as $m): $cust = db_row("SELECT id FROM users WHERE email = ? AND role = 'customer'", [$m['email']]); ?>
  <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#m<?= $m['id'] ?>"><span class="me-2"><?= status_badge($m['status']) ?></span> <strong><?= e($m['subject']) ?></strong>&nbsp;<span class="text-muted small">- <?= e($m['name']) ?> &middot; <?= fmt_datetime($m['created_at']) ?></span></button></h2>
    <div id="m<?= $m['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#cm"><div class="accordion-body"><p class="small text-muted mb-2"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt;</p><p><?= nl2br(e($m['message'])) ?></p>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="contact_status"><input type="hidden" name="id" value="<?= $m['id'] ?>"><?php if ($m['status'] !== 'read'): ?><button class="btn btn-sm btn-outline-secondary" name="status" value="read">Mark read</button><?php endif; ?> <?php if ($m['status'] !== 'resolved'): ?><button class="btn btn-sm btn-success" name="status" value="resolved">Mark resolved</button><?php endif; ?></form>
      <?php if ($cust): ?><a class="btn btn-sm btn-royal" href="<?= url('admin/messages?to=' . $cust['id']) ?>">Reply via internal messages</a>
      <?php else: ?><a class="btn btn-sm btn-royal" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>">Reply by email app</a><span class="small text-muted ms-2">Sender has no customer account, so internal messaging is unavailable.</span><?php endif; ?></div></div></div><?php endforeach; ?></div>
<?php if (!$contactRows): ?><div class="empty-state"><i class="bi bi-envelope"></i>No messages.</div><?php endif; ?>
<?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
