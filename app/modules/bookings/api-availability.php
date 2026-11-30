<?php
if (!is_post()) json_out(array('error' => 'POST required'), 405);
$bid = (int)post('banquet_id'); $d = post('event_date'); $s = post('start_time'); $en = post('end_time');
$b = db_one('SELECT id, name, capacity FROM banquets WHERE id=? AND is_active=1', 'i', array($bid));
if (!$b) json_out(array('available' => false, 'message' => 'Please select an active banquet.'));
if (!v_date($d)) json_out(array('available' => false, 'message' => 'Please choose a valid date.'));
if ($d <= date('Y-m-d')) json_out(array('available' => false, 'message' => 'Please choose a future date.'));
$s = v_time($s) ? norm_time($s) : '00:00:00'; $en = v_time($en) ? norm_time($en) : '23:59:59';
if ($en <= $s) json_out(array('available' => false, 'message' => 'End time must be after start time.'));
$m = booking_slot_error($bid, $d, $s, $en);
json_out(array('available' => $m === '', 'message' => $m === '' ? 'Good news: no confirmed reservation overlaps this slot. Submit a request to reserve it — the date is held only once the team confirms.' : $m));
