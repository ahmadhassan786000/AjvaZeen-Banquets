<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$b = load_booking((int)($route_params[0] ?? 0), $user['id']);
if (!$b) not_found();
$items = load_booking_items($b['id']); $paid = booking_amount_paid($b['id']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><title>Booking <?= e($b['reference']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{font-family:Arial,sans-serif;color:#1d1b3a}h1,h2{color:#4b1d8f}.logo{height:48px}@media print{.no-print{display:none}}</style></head><body class="p-4">
<div class="container" style="max-width:820px">
  <div class="d-flex justify-content-between align-items-center mb-3"><img class="logo" src="<?= e(asset('images/logo/logo.svg')) ?>" alt="logo">
    <div class="no-print"><button class="btn btn-primary btn-sm" onclick="window.print()">Print / Save as PDF</button></div></div>
  <h1 class="h3">Booking Summary - <?= e($b['reference']) ?></h1>
  <p class="text-muted">Status: <strong><?= ucfirst($b['status']) ?></strong> &middot; Generated <?= date('d M Y, g:i A') ?></p>
  <table class="table table-sm"><tr><th width="30%">Customer</th><td><?= e($b['customer_name']) ?>, <?= e($b['customer_phone']) ?>, <?= e($b['customer_email']) ?></td></tr>
  <tr><th>Banquet</th><td><?= e($b['banquet_name']) ?>, <?= e($b['address'] . ', ' . $b['city']) ?></td></tr>
  <tr><th>Event</th><td><?= e($b['category_name']) ?> &middot; <?= (int)$b['guests'] ?> guests</td></tr>
  <tr><th>Date &amp; time</th><td><?= fmt_date($b['event_date']) ?>, <?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></td></tr></table>
  <h2 class="h5">Services</h2>
  <table class="table table-sm"><thead><tr><th>Item</th><th>Qty</th><th class="text-end">Amount</th></tr></thead><tbody>
    <tr><td>Banquet charges</td><td>1</td><td class="text-end"><?= money($b['banquet_total']) ?></td></tr>
    <?php if ($b['package_name']): ?><tr><td>Package: <?= e($b['package_name']) ?></td><td>1</td><td class="text-end"><?= money($b['package_charge']) ?></td></tr><?php endif; ?>
    <?php foreach ($items['services'] as $s): if ($s['source'] === 'package') continue; ?><tr><td><?= e($s['service_name']) ?></td><td><?= (int)$s['quantity'] ?></td><td class="text-end"><?= money($s['line_total']) ?></td></tr><?php endforeach; ?>
    <?php if ($b['discount_amount'] > 0): ?><tr><td>Discount</td><td></td><td class="text-end">- <?= money($b['discount_amount']) ?></td></tr><?php endif; ?>
    <?php foreach ($items['convenience'] as $c): ?><tr><td><?= e($c['service_name']) ?> (<?= e($c['status']) ?>)</td><td><?= (int)$c['quantity'] ?></td><td class="text-end"><?= ($c['is_quotation'] && $c['line_total'] == 0) ? 'Quotation pending' : money($c['line_total']) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot>
    <tr><th colspan="2">Estimated total</th><th class="text-end"><?= money($b['total_amount']) ?></th></tr>
    <?php if ($b['confirmed_amount'] !== null): ?><tr><th colspan="2">Confirmed amount</th><th class="text-end"><?= money($b['confirmed_amount']) ?></th></tr><?php endif; ?>
    <tr><td colspan="2">Advance required</td><td class="text-end"><?= money($b['advance_required']) ?></td></tr>
    <tr><td colspan="2">Verified payments</td><td class="text-end"><?= money($paid) ?></td></tr>
    <tr><th colspan="2">Remaining balance</th><th class="text-end"><?= money(booking_balance($b)) ?></th></tr></tfoot></table>
  <p class="small text-muted">Estimated amounts become binding only after the booking is confirmed. Cancellation policy: <?= e(setting('cancellation_policy')) ?></p>
</div></body></html>
