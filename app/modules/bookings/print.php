<?php
$cu = current_user(); $b = booking_for_user(req_int('id'), $cu['id']);
if (!$b) { http_response_code(404); exit('Booking not found.'); }
$a = booking_amounts($b);
$svc = db_all('SELECT * FROM booking_services WHERE booking_id=?', 'i', array($b['id']));
$cv = db_all("SELECT * FROM booking_convenience_services WHERE booking_id=? AND status<>'rejected'", 'i', array($b['id']));
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Booking Summary <?= e($b['booking_ref']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"></head>
<body class="p-4" style="background:#fff"><div class="container" style="max-width:800px">
<div class="d-flex justify-content-between align-items-center mb-3"><img src="<?= e(media(setting('logo_path'))) ?>" height="50" alt=""><button class="btn btn-royal no-print" data-print>Print / Save as PDF</button></div>
<h3 class="font-serif">Booking Summary — <?= e($b['booking_ref']) ?></h3><p>Status: <?= status_badge($b['status']) ?></p>
<table class="table table-sm"><tr><th>Customer</th><td><?= e($b['contact_name']) ?>, <?= e($b['contact_phone']) ?>, <?= e($b['contact_email']) ?></td></tr>
<tr><th>Banquet</th><td><?= e($b['banquet_name']) ?>, <?= e($b['banquet_address']) ?>, <?= e($b['city']) ?></td></tr>
<tr><th>Event</th><td><?= e($b['category_name']) ?> · <?= e($b['event_date']) ?> · <?= e(substr($b['start_time'], 0, 5)) ?>–<?= e(substr($b['end_time'], 0, 5)) ?> · <?= (int)$b['guests'] ?> guests</td></tr></table>
<table class="table table-sm"><thead><tr><th>Item</th><th class="text-end">Amount</th></tr></thead><tbody><tr><td>Banquet charge</td><td class="text-end"><?= money($b['banquet_charge']) ?></td></tr>
<?php foreach ($svc as $s) echo '<tr><td>' . e($s['service_name']) . '</td><td class="text-end">' . money($s['line_total']) . '</td></tr>';
if ($b['discount_total'] > 0) echo '<tr><td>Package discount</td><td class="text-end">− ' . money($b['discount_total']) . '</td></tr>';
foreach ($cv as $c) echo '<tr><td>' . e($c['service_name']) . ' (' . e($c['status']) . ')</td><td class="text-end">' . ($c['line_total'] === null ? 'Quotation pending' : money($c['line_total'])) . '</td></tr>'; ?>
<tr class="fw-bold"><td><?= $a['confirmed'] === null ? 'Estimated total' : 'Confirmed total' ?></td><td class="text-end"><?= money($a['effective']) ?></td></tr>
<tr><td>Required advance</td><td class="text-end"><?= money($a['advance']) ?></td></tr><tr><td>Verified payments</td><td class="text-end"><?= money($a['paid']) ?></td></tr><tr class="fw-bold"><td>Remaining balance</td><td class="text-end"><?= money($a['remaining']) ?></td></tr></tbody></table>
<p class="small text-muted">Cancellation policy: <?= e(setting('cancellation_policy')) ?><br>Generated on <?= date('Y-m-d H:i') ?>. Estimated amounts are subject to confirmation by <?= e(setting('site_name')) ?>.</p></div>
<script src="<?= e(asset('js/main.js')) ?>"></script></body></html>
