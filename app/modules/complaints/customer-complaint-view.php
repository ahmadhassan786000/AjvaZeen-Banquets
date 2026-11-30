<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$id = (int)($route_params[0] ?? 0);
$c = db_row("SELECT * FROM complaints WHERE id = ? AND user_id = ?", [$id, $user['id']]);
if (!$c) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'start_conversation') {
        $bookingId = (int)$c['booking_id'];
        $booking = $bookingId ? db_row("SELECT id, reference FROM bookings WHERE id = ? AND user_id = ?", [$bookingId, $user['id']]) : null;
        if ($bookingId && !$booking) {
            flash('danger', 'The booking linked to this complaint is no longer available.');
            redirect('customer/complaint/' . $id);
        }
        $existing = db_row("SELECT id FROM conversations WHERE user_id = ? AND booking_id <=> ? ORDER BY updated_at DESC, id DESC LIMIT 1",
            [$user['id'], $bookingId ?: null]);
        $subject = $booking ? 'Booking ' . $booking['reference'] : 'General question';
        $conversationId = get_or_create_conversation($user['id'], $bookingId, $subject);
        if (!$existing) {
            notify_admins('Complaint conversation started', $user['full_name'] . ' wants to discuss complaint ' . $c['reference'] . '.', 'admin/messages/' . $conversationId, 'info');
        }
        redirect('customer/messages/' . $conversationId);
    }
    redirect('customer/complaint/' . $id);
}
$bookingId = (int)$c['booking_id'];
$chatConversation = db_row("SELECT id FROM conversations WHERE user_id = ? AND booking_id <=> ? ORDER BY updated_at DESC, id DESC LIMIT 1",
    [$user['id'], $bookingId ?: null]);
$page_title = 'Complaint ' . $c['reference']; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Complaint ' . $c['reference'], $c['subject'], '<a class="btn btn-outline-royal" href="' . url('customer/complaints') . '">Back</a>');
?>
<div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><span class="small text-muted"><?= ucfirst($c['category']) ?> &middot; <?= ucfirst($c['priority']) ?> priority &middot; <?= fmt_datetime($c['created_at']) ?></span><?= status_badge($c['status']) ?></div><p class="mt-2 mb-0"><?= nl2br(e($c['description'])) ?></p></div></div>
<div class="card"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2 class="h5 mb-1">Talk to our support team</h2><p class="text-muted mb-0">Continue this discussion in your Messages chat.</p></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="start_conversation"><button class="btn btn-royal" type="submit"><i class="bi bi-chat-dots me-1"></i><?= $chatConversation ? 'Open conversation' : 'Start conversation' ?></button></form></div></div>
<?php include APP_PATH . '/includes/footer.php';
