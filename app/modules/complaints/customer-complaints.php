<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cat = post('category'); $pri = post('priority'); $subject = post('subject'); $desc = post('description'); $bk = (int)post('booking_id');
    $errs = clean_errors([v_in($cat, ['booking', 'payment', 'service', 'banquet', 'staff', 'other'], 'category'), v_in($pri, ['low', 'medium', 'high'], 'priority'), v_text($subject, 'Subject', 3, 150), v_text($desc, 'Description', 10, 3000)]);
    if ($bk && !db_val("SELECT COUNT(*) FROM bookings WHERE id = ? AND user_id = ?", [$bk, $user['id']])) $errs[] = 'Invalid booking selected.';
    if ($errs) { foreach ($errs as $er) flash('danger', $er); redirect('customer/complaints'); }
    $ref = 'CP' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $id = db_insert("INSERT INTO complaints (reference, user_id, booking_id, category, priority, subject, description) VALUES (?,?,?,?,?,?,?)", [$ref, $user['id'], $bk ?: null, $cat, $pri, $subject, $desc]);
    notify_admins('New complaint ' . $ref, $user['full_name'] . ': ' . $subject, 'admin/complaint/' . $id, $pri === 'high' ? 'danger' : 'warning');
    notify($user['id'], 'Complaint received', "We received your complaint $ref and will respond soon.", 'customer/complaint/' . $id, 'success');
    flash('success', "Complaint $ref submitted. We will respond as soon as possible.");
    redirect('customer/complaint/' . $id);
}
$mine = db_all("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC", [$user['id']]);
$bookings = db_all("SELECT id, reference FROM bookings WHERE user_id = ? ORDER BY created_at DESC", [$user['id']]);
$page_title = 'Complaints'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Complaint Management', 'Tell us about any issue and track the response');
?>
<div class="row g-4">
  <div class="col-lg-5"><div class="card"><div class="card-header">Submit a complaint</div><div class="card-body">
    <form method="post" class="needs-validation" novalidate data-once><?= csrf_field() ?>
      <div class="row g-3"><div class="col-6"><label class="form-label" for="category">Category</label><select class="form-select" id="category" name="category" required><?php foreach (['booking', 'payment', 'service', 'banquet', 'staff', 'other'] as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label" for="priority">Priority</label><select class="form-select" id="priority" name="priority" required><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></div>
        <div class="col-12"><label class="form-label" for="booking_id">Related booking (optional)</label><select class="form-select" id="booking_id" name="booking_id"><option value="">None</option><?php foreach ($bookings as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['reference']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label" for="subject">Subject</label><input class="form-control" id="subject" name="subject" required minlength="3" maxlength="150"></div>
        <div class="col-12"><label class="form-label" for="description">Describe the issue</label><textarea class="form-control" id="description" name="description" rows="5" required minlength="10" maxlength="3000"></textarea></div>
        <div class="col-12"><button class="btn btn-royal w-100" type="submit">Submit complaint</button></div></div></form></div></div></div>
  <div class="col-lg-7"><div class="card"><div class="card-header">My complaints</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Ref</th><th>Subject</th><th>Priority</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($mine as $c): ?><tr><td><?= e($c['reference']) ?></td><td><?= e($c['subject']) ?><br><small class="text-muted"><?= fmt_date($c['created_at']) ?></small></td><td><?= ucfirst($c['priority']) ?></td><td><?= status_badge($c['status']) ?></td><td><a class="btn btn-sm btn-outline-royal" href="<?= url('customer/complaint/' . $c['id']) ?>">View</a></td></tr><?php endforeach; ?>
    <?php if (!$mine): ?><tr><td colspan="5" class="text-muted p-4">No complaints submitted.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php include APP_PATH . '/includes/footer.php';
