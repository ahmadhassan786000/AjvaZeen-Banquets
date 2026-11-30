<?php
require APP_PATH . '/middleware/admin-auth.php';
$n = fn($sql, $p = []) => (int)db_val($sql, $p);
$stats = [
  ['bi-buildings', 'Total Banquets', $n("SELECT COUNT(*) FROM banquets WHERE status <> 'archived'")],
  ['bi-people', 'Total Customers', $n("SELECT COUNT(*) FROM users WHERE role = 'customer'")],
  ['bi-calendar-check', 'Total Reservations', $n("SELECT COUNT(*) FROM bookings")],
  ['bi-hourglass-split', 'Pending Reservations', $n("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")],
  ['bi-patch-check', 'Confirmed Reservations', $n("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")],
  ['bi-flag', 'Completed Events', $n("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")],
  ['bi-x-circle', 'Cancelled Reservations', $n("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'")],
  ['bi-cash-stack', 'Total Revenue (verified)', money(db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'verified'"))],
  ['bi-clock-history', 'Pending Payments', $n("SELECT COUNT(*) FROM payments WHERE status = 'pending'") . ' (' . money(db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending'")) . ')'],
];
// last 6 months
$months = []; for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("-$i month"))] = ['label' => date('M Y', strtotime("-$i month")), 'bookings' => 0, 'revenue' => 0];
foreach (db_all("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) c FROM bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r) if (isset($months[$r['m']])) $months[$r['m']]['bookings'] = (int)$r['c'];
foreach (db_all("SELECT DATE_FORMAT(COALESCE(verified_at, created_at),'%Y-%m') m, SUM(amount) s FROM payments WHERE status = 'verified' AND COALESCE(verified_at, created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r) if (isset($months[$r['m']])) $months[$r['m']]['revenue'] = (float)$r['s'];
$byStatus = []; foreach (BOOKING_STATUSES as $s) $byStatus[$s] = $n("SELECT COUNT(*) FROM bookings WHERE status = ?", [$s]);
$recentB = db_all("SELECT b.id, b.reference, b.status, b.event_date, b.customer_name, bq.name AS banquet FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id ORDER BY b.created_at DESC LIMIT 6");
$recentP = db_all("SELECT p.*, b.reference FROM payments p JOIN bookings b ON b.id = p.booking_id ORDER BY p.created_at DESC LIMIT 6");
$popB = db_all("SELECT bq.name, COUNT(*) c FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.status NOT IN ('rejected','cancelled') GROUP BY bq.id ORDER BY c DESC LIMIT 5");
$popS = db_all("SELECT service_name, COUNT(*) c FROM booking_services WHERE source = 'custom' GROUP BY service_name ORDER BY c DESC LIMIT 5");
$page_title = 'Admin Dashboard'; $layout = 'admin'; $use_chart = true;
include APP_PATH . '/includes/header.php';
page_head('Dashboard', 'Live statistics from your database', '<a class="btn btn-royal" href="' . url('admin/reports') . '"><i class="bi bi-bar-chart-line"></i> Reports &amp; Analytics</a>');
?>
<div class="row g-3 mb-4"><?php foreach ($stats as $s): ?><div class="col-6 col-lg-4 col-xl-3"><div class="stat-card d-flex align-items-center gap-3"><div class="icon"><i class="bi <?= $s[0] ?>"></i></div><div><div class="num fs-4"><?= $s[2] ?></div><div class="lbl"><?= $s[1] ?></div></div></div></div><?php endforeach; ?></div>
<div class="row g-4 mb-4">
  <div class="col-lg-5"><div class="card"><div class="card-header">Booking statistics</div><div class="card-body"><div class="chart-box"><canvas id="statusChart"></canvas></div></div></div></div>
  <div class="col-lg-7"><div class="card"><div class="card-header">Monthly revenue (verified) &amp; reservations</div><div class="card-body"><div class="chart-box"><canvas id="monthChart"></canvas></div></div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-6"><div class="card"><div class="card-header d-flex justify-content-between">Recent bookings <a class="small" href="<?= url('admin/bookings') ?>">View all</a></div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
    <?php foreach ($recentB as $b): ?><tr><td><a href="<?= url('admin/booking/' . $b['id']) ?>"><?= e($b['reference']) ?></a><br><small class="text-muted"><?= e($b['customer_name']) ?></small></td><td><?= e($b['banquet']) ?><br><small class="text-muted"><?= fmt_date($b['event_date']) ?></small></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recentB): ?><tr><td class="text-muted p-3">No bookings yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header d-flex justify-content-between">Recent payments <a class="small" href="<?= url('admin/payments') ?>">View all</a></div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
    <?php foreach ($recentP as $p): ?><tr><td><?= e($p['reference']) ?><br><small class="text-muted"><?= fmt_date($p['created_at']) ?></small></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recentP): ?><tr><td class="text-muted p-3">No payments yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">Popular banquets</div><ul class="list-group list-group-flush"><?php foreach ($popB as $r): ?><li class="list-group-item d-flex justify-content-between"><?= e($r['name']) ?><span class="badge bg-light text-dark"><?= $r['c'] ?> bookings</span></li><?php endforeach; ?><?php if (!$popB): ?><li class="list-group-item text-muted">No data yet.</li><?php endif; ?></ul></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">Popular services</div><ul class="list-group list-group-flush"><?php foreach ($popS as $r): ?><li class="list-group-item d-flex justify-content-between"><?= e($r['service_name']) ?><span class="badge bg-light text-dark"><?= $r['c'] ?> times</span></li><?php endforeach; ?><?php if (!$popS): ?><li class="list-group-item text-muted">No data yet.</li><?php endif; ?></ul></div></div>
</div>
<script>
window.addEventListener('load', function () {
  const st = <?= json_encode($byStatus) ?>, mo = <?= json_encode(array_values($months)) ?>;
  new Chart(document.getElementById('statusChart'), { type: 'doughnut', data: { labels: Object.keys(st).map(s => s[0].toUpperCase() + s.slice(1)), datasets: [{ data: Object.values(st), backgroundColor: ['#f0a500', '#16a34a', '#dc2626', '#94a3b8', '#1d4ed8'] }] }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } } });
  new Chart(document.getElementById('monthChart'), { data: { labels: mo.map(m => m.label), datasets: [
    { type: 'bar', label: 'Revenue (Rs.)', data: mo.map(m => m.revenue), backgroundColor: '#3b82f6', yAxisID: 'y' },
    { type: 'line', label: 'Reservations', data: mo.map(m => m.bookings), borderColor: '#0f2a6b', backgroundColor: '#0f2a6b', yAxisID: 'y1', tension: .3 }] },
    options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, title: { display: true, text: 'Rs.' } }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } } } });
});
</script>
<?php include APP_PATH . '/includes/footer.php';
