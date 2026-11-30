<?php
require_once __DIR__ . '/forecast.php';
$layout = 'customer'; $page_title = 'Weather Alerts'; $cu = current_user();
$mine = db_all("SELECT k.id, k.booking_ref, k.event_date, k.banquet_id, b.name FROM bookings k JOIN banquets b ON b.id=k.banquet_id WHERE k.user_id=? AND k.status IN ('pending','confirmed') AND k.event_date >= CURDATE() ORDER BY k.event_date", 'i', array($cu['id']));
$bid = req_int('banquet_id'); $date = get('date'); $bk = req_int('booking');
if ($bk) foreach ($mine as $m) if ($m['id'] == $bk) { $bid = (int)$m['banquet_id']; $date = $m['event_date']; }
$banquets = db_all('SELECT id, name, city FROM banquets WHERE is_active=1 ORDER BY name');
$res = null; $bn = '';
if ($bid && $date) {
    $b = db_one('SELECT * FROM banquets WHERE id=? AND is_active=1', 'i', array($bid));
    if ($b) { $bn = $b['name'] . ', ' . $b['city']; $res = weather_forecast($b['latitude'], $b['longitude'], $date); }
}
include APP_PATH . '/includes/header.php'; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card"><div class="card-body"><h5>Check Weather</h5>
  <?php if ($mine): ?><form method="get" class="mb-3"><label class="form-label small">My upcoming booking</label><div class="input-group"><select name="booking" class="form-select"><?php foreach ($mine as $m) echo '<option value="' . (int)$m['id'] . '"' . selected($bk, $m['id']) . '>' . e($m['booking_ref'] . ' — ' . $m['event_date']) . '</option>'; ?></select><button class="btn btn-royal">Go</button></div></form><div class="text-center text-muted small mb-2">or</div><?php endif; ?>
  <form method="get"><div class="mb-2"><label class="form-label small">Banquet</label><select name="banquet_id" class="form-select" required><option value="">Select</option><?php foreach ($banquets as $b) echo '<option value="' . (int)$b['id'] . '"' . selected($bid, $b['id']) . '>' . e($b['name'] . ' — ' . $b['city']) . '</option>'; ?></select></div>
  <div class="mb-3"><label class="form-label small">Event date</label><input type="date" name="date" class="form-control" required value="<?= e($date) ?>"></div><button class="btn btn-outline-royal w-100">Check Forecast</button></form></div></div></div>
 <div class="col-lg-8"><?php if ($res) echo render_weather($res, $bn); else echo '<div class="card"><div class="card-body text-muted"><i class="bi bi-cloud-sun fs-1"></i><p class="mb-0">Select a booking or a banquet and date to see the forecast and risk assessment. Forecasts are available only for about the next 5 days.</p></div></div>'; ?></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
