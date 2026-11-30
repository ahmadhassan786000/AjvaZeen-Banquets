<?php
require_once APP_PATH . '/modules/weather/forecast.php';
if (!is_post()) json_out(array('error' => 'POST required'), 405);
$cu = current_user(); $bk = null; $pkg = 0;
if ((int)post('booking_id') > 0) {
    $bk = booking_for_user((int)post('booking_id'), $cu['id']);
    if (!$bk) json_out(array('error' => 'Booking not found.'), 404);
    $a = array('banquet_id' => (int)$bk['banquet_id'], 'event_date' => $bk['event_date'], 'start_time' => $bk['start_time'], 'end_time' => $bk['end_time'], 'guests' => (int)$bk['guests'], 'svc' => array(), 'conv' => array(), 'package_id' => 0);
    foreach (db_all('SELECT service_id, quantity FROM booking_services WHERE booking_id=? AND service_id IS NOT NULL', 'i', array($bk['id'])) as $r) $a['svc'][(int)$r['service_id']] = (int)$r['quantity'];
    $pkg = (int)$bk['package_id'];
} else $a = sim_parse('a', $_POST);
$b = sim_parse('b', $_POST);
$a['package_id'] = $b['package_id'] = $pkg;
$ex = $bk ? (int)$bk['id'] : 0;
function sim_eval($in, $ex) {
    $bq = db_one('SELECT * FROM banquets WHERE id=? AND is_active=1', 'i', array($in['banquet_id']));
    $p = price_calculate($bq, $in['event_date'], $in['guests'], $in['svc'], array(), $in['package_id']);
    $cap = 'Select a banquet'; $capc = 'secondary'; $avail = '—'; $availc = 'secondary'; $wx = null;
    if ($bq) {
        if ($in['guests'] > $bq['capacity']) { $cap = 'Capacity exceeded by ' . ($in['guests'] - $bq['capacity']) . ' (capacity ' . $bq['capacity'] . ')'; $capc = 'danger'; }
        elseif ($in['guests'] < $bq['min_guests']) { $cap = 'Below minimum of ' . $bq['min_guests'] . ' guests'; $capc = 'warning'; }
        else { $cap = 'Within capacity (' . ($bq['capacity'] - $in['guests']) . ' seats free of ' . $bq['capacity'] . ')'; $capc = 'success'; }
        if (v_date($in['event_date']) && v_time($in['start_time']) && v_time($in['end_time']) && norm_time($in['end_time']) > norm_time($in['start_time'])) {
            $m = booking_slot_error($bq['id'], $in['event_date'], norm_time($in['start_time']), norm_time($in['end_time']), $ex);
            $avail = $m === '' ? 'No conflict with confirmed bookings' : $m; $availc = $m === '' ? 'success' : 'danger';
            $wx = weather_forecast($bq['latitude'], $bq['longitude'], $in['event_date']);
        } else { $avail = 'Enter a valid date and times'; $availc = 'warning'; }
    }
    return array('bq' => $bq, 'p' => $p, 'cap' => $cap, 'capc' => $capc, 'avail' => $avail, 'availc' => $availc, 'wx' => $wx);
}
$A = sim_eval($a, $ex); $B = sim_eval($b, $ex);
$diff = $B['p']['total'] - $A['p']['total'];
$row = function ($l, $x, $y) { return '<tr><td class="text-muted small">' . $l . '</td><td>' . $x . '</td><td>' . $y . '</td></tr>'; };
$bd = function ($s, $c) { return '<span class="badge bg-' . $c . ' text-wrap text-start">' . e($s) . '</span>'; };
$h = '<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th></th><th>Original plan</th><th>Updated plan</th></tr></thead><tbody>';
$h .= $row('Banquet', e($A['bq'] ? $A['bq']['name'] : '—'), e($B['bq'] ? $B['bq']['name'] : '—'));
$h .= $row('Guests', (int)$a['guests'], (int)$b['guests'] . ($b['guests'] != $a['guests'] ? ' <small class="text-muted">(' . ($b['guests'] > $a['guests'] ? '+' : '') . ($b['guests'] - $a['guests']) . ')</small>' : ''));
$h .= $row('Date / time', e($a['event_date']) . ' ' . e(substr($a['start_time'], 0, 5)) . '–' . e(substr($a['end_time'], 0, 5)), e($b['event_date']) . ' ' . e(substr($b['start_time'], 0, 5)) . '–' . e(substr($b['end_time'], 0, 5)));
$h .= $row('Banquet charge', money($A['p']['banquet_charge']), money($B['p']['banquet_charge']));
$h .= $row('Services', money($A['p']['services_subtotal']), money($B['p']['services_subtotal']));
if ($A['p']['package_discount'] > 0 || $B['p']['package_discount'] > 0) $h .= $row('Package discount', '− ' . money($A['p']['package_discount']), '− ' . money($B['p']['package_discount']));
$h .= $row('<strong>Estimated cost</strong>', '<strong>' . money($A['p']['total']) . '</strong>', '<strong>' . money($B['p']['total']) . '</strong>');
$h .= '</tbody></table></div>';
$h .= '<div class="alert alert-' . ($diff > 0 ? 'warning' : ($diff < 0 ? 'success' : 'secondary')) . '"><strong>' . ($diff > 0 ? 'Additional cost: ' . money($diff) : ($diff < 0 ? 'Savings: ' . money(-$diff) : 'No change in estimated cost')) . '</strong> <small>(estimates based on current configured prices, convenience services excluded)</small></div>';
$h .= '<div class="row g-2 mb-3"><div class="col-md-6"><div class="small text-muted">Original — capacity</div>' . $bd($A['cap'], $A['capc']) . '<div class="small text-muted mt-2">Original — availability</div>' . $bd($A['avail'], $A['availc']) . '</div>'
    . '<div class="col-md-6"><div class="small text-muted">Updated — capacity</div>' . $bd($B['cap'], $B['capc']) . '<div class="small text-muted mt-2">Updated — availability</div>' . $bd($B['avail'], $B['availc']) . '</div></div>';
// service requirement changes
$an = array(); foreach ($A['p']['lines'] as $l) $an[$l['service_id']] = $l; $bn = array(); foreach ($B['p']['lines'] as $l) $bn[$l['service_id']] = $l;
$ch = array();
foreach ($bn as $id => $l) { if (!isset($an[$id])) $ch[] = '<li class="text-success">Added: ' . e($l['name']) . ' (+' . money($l['line_total']) . ')</li>'; elseif ($an[$id]['quantity'] != $l['quantity']) $ch[] = '<li>' . e($l['name']) . ': quantity ' . (int)$an[$id]['quantity'] . ' → ' . (int)$l['quantity'] . ' (' . ($l['line_total'] - $an[$id]['line_total'] >= 0 ? '+' : '−') . money(abs($l['line_total'] - $an[$id]['line_total'])) . ')</li>'; }
foreach ($an as $id => $l) if (!isset($bn[$id])) $ch[] = '<li class="text-danger">Removed: ' . e($l['name']) . ' (−' . money($l['line_total']) . ')</li>';
$h .= '<h6>Service requirement changes</h6>' . ($ch ? '<ul class="small">' . implode('', $ch) . '</ul>' : '<p class="small text-muted">No service selections changed.</p>');
$h .= '<h6>Weather for the updated date</h6>' . ($B['wx'] ? render_weather($B['wx'], $B['bq']['name']) : '<p class="small text-muted">Enter a valid banquet and date to see forecast information when available.</p>');
$can = $bk && $bk['status'] === 'pending';
json_out(array('html' => $h, 'can_apply' => $can));
