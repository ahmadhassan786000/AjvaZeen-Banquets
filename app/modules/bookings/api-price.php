<?php
if (!is_post()) json_out(array('error' => 'POST required'), 405);
$bq = (int)post('banquet_id') > 0 ? db_one('SELECT * FROM banquets WHERE id=? AND is_active=1', 'i', array((int)post('banquet_id'))) : null;
$guests = (int)post('guests');
$svc = parse_selection($_POST, 'svc', 'qty'); $conv = parse_selection($_POST, 'conv', 'cqty');
$p = price_calculate($bq, post('event_date'), $guests, $svc, $conv, (int)post('package_id'));
$warn = '';
if ($bq && $guests > (int)$bq['capacity']) $warn = 'Capacity exceeded: ' . $guests . ' guests exceeds the capacity of ' . (int)$bq['capacity'] . ' by ' . ($guests - (int)$bq['capacity']) . '.';
elseif ($bq && $guests > 0 && $guests < (int)$bq['min_guests']) $warn = 'This banquet requires at least ' . (int)$bq['min_guests'] . ' guests.';
json_out(array('html' => render_price_breakdown($p, $bq), 'total' => $p['total'], 'advance' => $p['advance'], 'warning' => $warn));
