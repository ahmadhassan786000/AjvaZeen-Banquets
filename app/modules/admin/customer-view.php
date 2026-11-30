<?php
require APP_PATH . '/middleware/admin-auth.php';
$id = (int)($route_params[0] ?? 0);
$u = db_row("SELECT id, full_name, email, phone, status, profile_image, created_at FROM users WHERE id = ? AND role = 'customer'", [$id]);   // password hash is never selected
if (!$u) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'toggle') {
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'customer'", [$new, $id]);
        if ($new === 'inactive') db_exec("DELETE FROM remember_tokens WHERE user_id = ?", [$id]);
        flash('success', 'Account ' . ($new === 'active' ? 'activated' : 'deactivated') . '.');
    } elseif (post('action') === 'temp_password') {
        // Practical recovery path when e-mail delivery is not configured
        $tmp = substr(bin2hex(random_bytes(6)), 0, 10) . 'A1';
        db_exec("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'customer'", [password_hash($tmp, PASSWORD_DEFAULT), $id]);
        db_exec("DELETE FROM remember_tokens WHERE user_id = ?", [$id]);
        flash('success', 'Temporary password (shown once, share it securely): ' . $tmp);
    }
    redirect('admin/customer/' . $id);
}
$bookings = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? ORDER BY b.created_at DESC", [$id]);
$payments = db_all("SELECT p.*, b.reference FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.user_id = ? ORDER BY p.created_at DESC", [$id]);
$page_title = $u['full_name']; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head($u['full_name'], 'Customer since ' . fmt_date($u['created_at']), '<a class="btn btn-outline-royal" href="' . url('admin/customers') . '">Back</a>');
?>
<div class="row g-4"><div class="col-lg-4"><div class="card p-4 text-center"><img src="<?= e(user_avatar($u)) ?>" class="avatar-lg mx-auto mb-2" alt=""><h2 class="h5"><?= e($u['full_name']) ?></h2><div class="small text-muted"><?= e($u['email']) ?><br><?= e($u['phone']) ?></div><div class="my-2"><?= status_badge($u['status']) ?></div>
  <form method="post" class="mb-2" data-confirm="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?> this account?"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><button class="btn btn-outline-<?= $u['status'] === 'active' ? 'danger' : 'success' ?> w-100"><?= $u['status'] === 'active' ? 'Deactivate account' : 'Activate account' ?></button></form>
  <form method="post" class="mb-2" data-confirm="Generate a temporary password for this customer?"><?= csrf_field() ?><input type="hidden" name="action" value="temp_password"><button class="btn btn-outline-secondary w-100">Reset password</button></form>
  <a class="btn btn-royal w-100" href="<?= url('admin/messages?to=' . $id) ?>">Send message</a></div></div>
<div class="col-lg-8"><div class="card mb-4"><div class="card-header">Bookings</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody><?php foreach ($bookings as $b): ?><tr><td><a href="<?= url('admin/booking/' . $b['id']) ?>"><?= e($b['reference']) ?></a></td><td><?= e($b['banquet_name']) ?></td><td><?= fmt_date($b['event_date']) ?></td><td><?= money(booking_payable_total($b)) ?></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach; ?><?php if (!$bookings): ?><tr><td class="text-muted p-3">No bookings.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><div class="card-header">Payment history</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody><?php foreach ($payments as $p): ?><tr><td><?= fmt_date($p['created_at']) ?></td><td><?= e($p['reference']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?><?php if (!$payments): ?><tr><td class="text-muted p-3">No payments.</td></tr><?php endif; ?></tbody></table></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php';
