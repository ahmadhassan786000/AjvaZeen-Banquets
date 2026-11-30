<?php
require APP_PATH . '/middleware/admin-auth.php';
$from = get('from', date('Y-01-01')); $to = get('to', date('Y-m-d'));
if (v_date($from) !== '') $from = date('Y-01-01');
if (v_date($to) !== '') $to = date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$p = [$from, $to];

$q = [
 'monthly' => ["SELECT DATE_FORMAT(b.created_at,'%Y-%m') AS month, COUNT(*) AS reservations, SUM(b.status='confirmed') AS confirmed, SUM(b.status='completed') AS completed, SUM(b.status='cancelled') AS cancelled, SUM(b.status='rejected') AS rejected
               FROM bookings b WHERE DATE(b.created_at) BETWEEN ? AND ? GROUP BY month ORDER BY month", $p],
 'revenue' => ["SELECT DATE_FORMAT(COALESCE(verified_at, created_at),'%Y-%m') AS month, COUNT(*) AS payments, SUM(amount) AS revenue FROM payments
               WHERE status = 'verified' AND DATE(COALESCE(verified_at, created_at)) BETWEEN ? AND ? GROUP BY month ORDER BY month", $p],
 'banquets' => ["SELECT bq.name AS banquet, COUNT(b.id) AS reservations, SUM(b.status IN ('confirmed','completed')) AS successful, COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN COALESCE(b.confirmed_amount,b.total_amount) END),0) AS booked_value
               FROM banquets bq LEFT JOIN bookings b ON b.banquet_id = bq.id AND DATE(b.created_at) BETWEEN ? AND ? GROUP BY bq.id ORDER BY reservations DESC", $p],
 'services' => ["SELECT bs.service_name AS service, COUNT(*) AS times_booked, SUM(bs.line_total) AS value FROM booking_services bs JOIN bookings b ON b.id = bs.booking_id
               WHERE b.status NOT IN ('rejected','cancelled') AND DATE(b.created_at) BETWEEN ? AND ? GROUP BY bs.service_name ORDER BY times_booked DESC LIMIT 15", $p],
 'customers' => ["SELECT u.full_name AS customer, u.email, COUNT(b.id) AS reservations, COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN COALESCE(b.confirmed_amount,b.total_amount) END),0) AS booked_value
               FROM users u JOIN bookings b ON b.user_id = u.id AND DATE(b.created_at) BETWEEN ? AND ? WHERE u.role = 'customer' GROUP BY u.id ORDER BY reservations DESC LIMIT 20", $p],
 'bookings' => ["SELECT b.reference, b.customer_name, bq.name AS banquet, b.event_date, b.guests, b.status, b.total_amount, b.confirmed_amount,
               COALESCE((SELECT SUM(amount) FROM payments x WHERE x.booking_id = b.id AND x.status='verified'),0) AS paid FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE DATE(b.created_at) BETWEEN ? AND ? ORDER BY b.created_at", $p],
];
$exp = get('export');
if (isset($q[$exp])) {
    $rows = db_all($q[$exp][0], $q[$exp][1]);
    if (!$rows) $rows = [];
    csv_download("ajvazeen-$exp-$from-to-$to.csv", $rows ? array_keys($rows[0]) : ['no data'], array_map('array_values', $rows));
}
$data = []; foreach ($q as $k => $v) $data[$k] = db_all($v[0], $v[1]);
$sum = db_row("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='confirmed') confirmed, SUM(status='completed') completed, SUM(status='cancelled') cancelled FROM bookings WHERE DATE(created_at) BETWEEN ? AND ?", $p);
$rev = (float)db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified' AND DATE(COALESCE(verified_at, created_at)) BETWEEN ? AND ?", $p);
$pendPay = db_row("SELECT COUNT(*) c, COALESCE(SUM(amount),0) s FROM payments WHERE status = 'pending'");
$page_title = 'Reports & Analytics'; $layout = 'admin'; $use_chart = true;
include APP_PATH . '/includes/header.php';
page_head('Reports & Analytics', 'Based on actual database records', '<a class="btn btn-outline-royal no-print me-2" href="' . url('admin/dashboard') . '"><i class="bi bi-arrow-left"></i> Back to dashboard</a><button class="btn btn-outline-royal no-print" onclick="window.print()"><i class="bi bi-printer"></i> Print report</button>');
$ex = function ($k) use ($from, $to) { return '<a class="btn btn-sm btn-outline-secondary no-print" href="?from=' . e($from) . '&to=' . e($to) . '&export=' . $k . '"><i class="bi bi-filetype-csv"></i> CSV</a>'; };
?>
<form class="card card-body mb-4 no-print"><div class="row g-2 align-items-end"><div class="col-md-3"><label class="form-label small" for="from">From</label><input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>"></div><div class="col-md-3"><label class="form-label small" for="to">To</label><input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>"></div><div class="col-md-2"><button class="btn btn-royal w-100">Apply</button></div></div></form>
<p class="text-muted">Period: <strong><?= fmt_date($from) ?></strong> to <strong><?= fmt_date($to) ?></strong> (reservations by the date they were submitted; revenue by verification date)</p>
<div class="row g-3 mb-4"><?php foreach ([['Total reservations', (int)$sum['total']], ['Pending', (int)$sum['pending']], ['Confirmed', (int)$sum['confirmed']], ['Completed events', (int)$sum['completed']], ['Cancelled', (int)$sum['cancelled']], ['Revenue (verified)', money($rev)], ['Pending payments', (int)$pendPay['c'] . ' (' . money($pendPay['s']) . ')']] as $s): ?>
  <div class="col-6 col-lg-3 col-xl"><div class="stat-card"><div class="num fs-5"><?= $s[1] ?></div><div class="lbl"><?= $s[0] ?></div></div></div><?php endforeach; ?></div>
<div class="row g-4 mb-4"><div class="col-lg-6"><div class="card"><div class="card-header">Monthly reservations</div><div class="card-body"><div class="chart-box"><canvas id="c1"></canvas></div></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">Monthly revenue (verified)</div><div class="card-body"><div class="chart-box"><canvas id="c2"></canvas></div></div></div></div></div>

<?php
$tables = [
  'monthly' => ['Monthly bookings', ['month' => 'Month', 'reservations' => 'Reservations', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'rejected' => 'Rejected']],
  'revenue' => ['Revenue by month', ['month' => 'Month', 'payments' => 'Payments', 'revenue' => 'Revenue']],
  'banquets' => ['Banquet performance', ['banquet' => 'Banquet', 'reservations' => 'Reservations', 'successful' => 'Confirmed / completed', 'booked_value' => 'Booked value']],
  'services' => ['Popular services', ['service' => 'Service', 'times_booked' => 'Times booked', 'value' => 'Value']],
  'customers' => ['Customer activity', ['customer' => 'Customer', 'email' => 'Email', 'reservations' => 'Reservations', 'booked_value' => 'Booked value']],
];
foreach ($tables as $key => [$title, $cols]): ?>
<div class="card mb-4"><div class="card-header d-flex justify-content-between align-items-center"><?= $title ?> <?= $ex($key) ?></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><?php foreach ($cols as $l): ?><th><?= $l ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($data[$key] as $r): ?><tr><?php foreach ($cols as $c => $l): $v = $r[$c]; $isMoney = in_array($c, ['revenue', 'booked_value', 'value'], true); ?><td><?= $isMoney ? money($v) : e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (!$data[$key]): ?><tr><td colspan="<?= count($cols) ?>" class="text-muted p-3">No data for this period.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endforeach; ?>
<div class="text-end mb-4"><?= $ex('bookings') ?> <span class="small text-muted">Full reservation list export</span></div>
<script>
window.addEventListener('load', function () {
  const m = <?= json_encode($data['monthly']) ?>, r = <?= json_encode($data['revenue']) ?>;
  new Chart(document.getElementById('c1'), { type: 'bar', data: { labels: m.map(x => x.month), datasets: [{ label: 'Reservations', data: m.map(x => +x.reservations), backgroundColor: '#3b82f6' }, { label: 'Confirmed', data: m.map(x => +x.confirmed), backgroundColor: '#0f2a6b' }] }, options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  new Chart(document.getElementById('c2'), { type: 'line', data: { labels: r.map(x => x.month), datasets: [{ label: 'Revenue (Rs.)', data: r.map(x => +x.revenue), borderColor: '#1d4ed8', backgroundColor: 'rgba(29,78,216,.15)', fill: true, tension: .3 }] }, options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } } });
});
</script>
<?php include APP_PATH . '/includes/footer.php';
