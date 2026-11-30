<?php
require APP_PATH . '/middleware/auth.php';
require_once APP_PATH . '/modules/weather/weather-service.php';
$user = current_user();
$banquets = db_all("SELECT * FROM banquets WHERE status = 'active' ORDER BY name");
$myBookings = db_all("SELECT b.id, b.reference, b.banquet_id, b.event_date, b.start_time, b.end_time, bq.name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND b.event_date >= CURDATE() ORDER BY b.event_date", [$user['id']]);
$bid = (int)get('banquet_id'); $date = get('date'); $start = get('start'); $end = get('end');
if ((int)get('booking')) {
    foreach ($myBookings as $mb) if ((int)$mb['id'] === (int)get('booking')) { $bid = (int)$mb['banquet_id']; $date = $mb['event_date']; $start = substr($mb['start_time'], 0, 5); $end = substr($mb['end_time'], 0, 5); }
}
$w = null; $sel = null;
if ($bid && $date) {
    foreach ($banquets as $b) if ((int)$b['id'] === $bid) $sel = $b;
    if ($sel) $w = fetch_weather_forecast($sel, $date, $start, $end);
}
$page_title = 'Weather Alerts'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Weather Alerts', 'Forecast and risk check for your event date and banquet location');
?>
<div class="row g-4">
  <div class="col-lg-4"><form method="get" class="card p-3">
    <?php if ($myBookings): ?><label class="form-label" for="bk">My booking</label><select class="form-select mb-3" id="bk" name="booking" onchange="this.form.submit()"><option value="">Choose a booking</option><?php foreach ($myBookings as $mb): ?><option value="<?= $mb['id'] ?>" <?= (int)get('booking') === (int)$mb['id'] ? 'selected' : '' ?>><?= e($mb['reference'] . ' - ' . $mb['name'] . ' (' . $mb['event_date'] . ')') ?></option><?php endforeach; ?></select><div class="text-center small text-muted mb-2">or check manually</div><?php endif; ?>
    <label class="form-label" for="wb">Banquet</label><select class="form-select mb-3" id="wb" name="banquet_id" required><option value="">Select</option><?php foreach ($banquets as $b): ?><option value="<?= $b['id'] ?>" <?= $bid === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name'] . ' - ' . $b['city']) ?></option><?php endforeach; ?></select>
    <label class="form-label" for="wd">Event date</label><input type="date" class="form-control mb-3" id="wd" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required>
    <div class="row g-2 mb-3"><div class="col-6"><label class="form-label" for="ws">From</label><input type="time" class="form-control" id="ws" name="start" value="<?= e($start) ?>"></div><div class="col-6"><label class="form-label" for="we">To</label><input type="time" class="form-control" id="we" name="end" value="<?= e($end) ?>"></div></div>
    <button class="btn btn-royal" type="submit">Check weather</button>
  </form>
  <div class="small text-muted mt-3">Forecasts come from OpenWeather and cover about the next five days. Risk levels follow fixed rules shown with every result.</div></div>
  <div class="col-lg-8">
    <?php if (!$w): ?><div class="card"><div class="empty-state"><i class="bi bi-cloud-sun"></i>Choose a banquet and a date to see the forecast.</div></div>
    <?php elseif ($w['status'] !== 'ok'): ?>
      <div class="card p-4"><h2 class="h5"><i class="bi bi-cloud-slash text-gold"></i> Forecast not available</h2><p class="mb-0"><?= e($w['message']) ?></p></div>
    <?php else: $risk = $w['risk']['level']; ?>
      <div class="card"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3"><div><h2 class="h4 font-display mb-0"><?= e($w['location']) ?></h2><div class="text-muted small">Forecast for <?= e($w['forecast_date']) ?> (<?= e($w['scope']) ?>)</div></div>
          <span class="badge fs-6 align-self-start risk-<?= $risk ?>"><?= ucfirst($risk) ?> Risk</span></div>
        <div class="row g-3 text-center mb-3">
          <div class="col-6 col-md-3"><div class="stat-card"><div class="num"><?= $w['temp_min'] ?>&deg;-<?= $w['temp_max'] ?>&deg;C</div><div class="lbl">Temperature</div></div></div>
          <div class="col-6 col-md-3"><div class="stat-card"><div class="num"><?= $w['pop_percent'] ?>%</div><div class="lbl">Rain probability</div></div></div>
          <div class="col-6 col-md-3"><div class="stat-card"><div class="num"><?= $w['wind_kmh'] ?> km/h</div><div class="lbl">Max wind</div></div></div>
          <div class="col-6 col-md-3"><div class="stat-card"><div class="num fs-6"><?= e($w['conditions']) ?></div><div class="lbl">Conditions</div></div></div>
        </div>
        <h3 class="h6">Why this risk level</h3><ul class="small"><?php foreach ($w['risk']['reasons'] as $r) echo '<li>' . e($r) . '</li>'; ?></ul>
        <?php if ($w['suggestions']): ?><div class="alert alert-warning"><strong>Suggestions</strong><ul class="mb-0"><?php foreach ($w['suggestions'] as $s) echo '<li>' . e($s) . '</li>'; ?></ul></div><?php else: ?><div class="alert alert-success mb-0">No weather precautions needed based on the forecast.</div><?php endif; ?>
        <div class="small text-muted mt-3">Last updated: <?= e($w['updated_at']) ?> &middot; Source: OpenWeather forecast</div>
      </div></div>
    <?php endif; ?>
  </div>
</div>
<?php include APP_PATH . '/includes/footer.php';
