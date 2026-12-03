<?php
/*
 * AjwaZeen pricing engine - PHP is the single source of truth for every price.
 *
 * Estimated cost =
 *     banquet charge  (base price + extra-hour charge + weekend surcharge)
 *   + package charge  (fixed bundle price + extra guests beyond the package allowance)
 *   + additional services (fixed / per-guest / per-unit) minus bulk discount
 *   + convenience services (fixed-price ones; quotation-based ones count as Rs. 0 until the admin quotes them)
 *
 * All rates come from the database / website_settings. JavaScript only displays what this function returns.
 */

// Cleans a posted selection array into [id => qty]
/**
 * A service category is either "single" (customer picks ONE option, e.g. a catering menu) or
 * "multiple" (every item is independent, e.g. extra equipment). Falls back to a sensible default by
 * name when the selection_mode column has not been added to the database yet.
 */
function category_is_single($c) {
    if (is_array($c) && isset($c['selection_mode'])) return $c['selection_mode'] === 'single';
    $name = is_array($c) ? (string)($c['name'] ?? $c['category_name'] ?? '') : (string)$c;
    return !in_array(strtolower($name), ['event equipment', 'equipment'], true) && $name !== '';
}

function clean_selection($raw, $maxItems = 60) {
    $out = [];
    if (!is_array($raw)) return $out;
    foreach ($raw as $id => $qty) {
        $id = (int)$id; $qty = (int)$qty;
        if ($id > 0 && $qty > 0) $out[$id] = min($qty, 5000);
        if (count($out) >= $maxItems) break;
    }
    return $out;
}

/**
 * @param array $in  banquet_id, guests, event_date (Y-m-d), start (H:i), end (H:i), package_id, services[id=>qty], convenience[id=>qty]
 * @param bool  $strict  true when saving a booking: capacity / time problems become hard errors
 */
function calc_estimate(array $in, $strict = false) {
    $res = ['ok' => false, 'errors' => [], 'warnings' => [], 'lines' => [], 'convenience_lines' => []];
    $servicesOnly = !empty($in['services_only']);   // used by the Custom Service Builder (no banquet needed)
    if ($servicesOnly) {
        $banquet = ['id' => 0, 'name' => '(services only)', 'capacity' => 100000, 'min_guests' => 0, 'base_price' => 0, 'extra_hour_charge' => 0];
    } else {
        $banquet = db_row("SELECT * FROM banquets WHERE id = ? AND status = 'active'", [(int)($in['banquet_id'] ?? 0)]);
    }
    if (!$banquet) { $res['errors'][] = 'Please select an available banquet.'; return $res; }

    $guests = (int)($in['guests'] ?? 0);
    if ($guests < 1) $res['errors'][] = 'Enter the number of guests.';
    $minG = (int)$banquet['min_guests'];
    $res['capacity'] = (int)$banquet['capacity'];
    $res['capacity_ok'] = $guests <= $res['capacity'];
    $res['capacity_over'] = max(0, $guests - $res['capacity']);
    $res['capacity_free'] = max(0, $res['capacity'] - $guests);
    if (!$res['capacity_ok']) {
        $m = "Guest count exceeds the banquet capacity of {$res['capacity']} by {$res['capacity_over']} guests.";
        if ($strict) $res['errors'][] = $m; else $res['warnings'][] = $m;
    }
    if ($guests > 0 && $guests < $minG) {
        $m = "This banquet requires at least $minG guests.";
        if ($strict) $res['errors'][] = $m; else $res['warnings'][] = $m;
    }

    // Hours and date
    $date = (string)($in['event_date'] ?? ''); $start = (string)($in['start'] ?? ''); $end = (string)($in['end'] ?? '');
    $hours = 0; $dateOk = (v_date($date) === '');
    if (!$servicesOnly) {
        if (v_time($start) === '' && v_time($end) === '') {
            $hours = (strtotime("1970-01-01 $end") - strtotime("1970-01-01 $start")) / 3600;
            if ($hours <= 0) { $res['errors'][] = 'End time must be after start time.'; $hours = 0; }
        } else {
            $res['errors'][] = 'Enter a valid start and end time.';
        }
        if (!$dateOk) $res['errors'][] = 'Enter a valid event date.';
        elseif ($strict && $date < date('Y-m-d')) $res['errors'][] = 'Event date cannot be in the past.';
    }

    $includedHours = (float)setting('included_hours', 5);
    $extraHours = $hours > 0 ? (int)ceil(max(0, $hours - $includedHours)) : 0;
    $extraHourCharge = $extraHours * (float)$banquet['extra_hour_charge'];
    $weekendPct = (float)setting('weekend_surcharge_percent', 10);
    $isWeekend = $dateOk && in_array((int)date('N', strtotime($date)), [6, 7], true);
    $weekendSurcharge = $isWeekend ? round($banquet['base_price'] * $weekendPct / 100) : 0;
    $banquetCharge = (float)$banquet['base_price'];
    $banquetTotal = $banquetCharge + $extraHourCharge + $weekendSurcharge;

    // Package
    $package = null; $packageCharge = 0; $includedIds = [];
    $pid = (int)($in['package_id'] ?? 0);
    if ($pid > 0) {
        $package = db_row("SELECT * FROM service_packages WHERE id = ? AND is_active = 1", [$pid]);
        if ($package) {
            $extraGuests = max(0, $guests - (int)$package['guests_included']);
            $packageCharge = (float)$package['price'] + $extraGuests * (float)$package['extra_guest_price'];
            foreach (db_all("SELECT s.*, ps.quantity FROM package_services ps JOIN services s ON s.id = ps.service_id WHERE ps.package_id = ?", [$pid]) as $ps) {
                $includedIds[] = (int)$ps['id'];
                $res['lines'][] = ['service_id' => (int)$ps['id'], 'name' => $ps['name'], 'category' => '', 'qty' => 1, 'unit_price' => 0, 'line_total' => 0, 'source' => 'package', 'pricing_type' => $ps['pricing_type']];
            }
        } else { $res['errors'][] = 'Selected package is not available.'; }
    }

    // Additional services
    $subtotal = 0; $customCount = 0;
    foreach (clean_selection($in['services'] ?? []) as $sid => $qty) {
        if (in_array($sid, $includedIds, true)) continue;          // already inside the package
        $s = db_row("SELECT s.*, c.name AS category_name FROM services s JOIN service_categories c ON c.id = s.category_id WHERE s.id = ? AND s.is_active = 1", [$sid]);
        if (!$s) continue;
        $q = $s['pricing_type'] === 'per_guest' ? max(1, $guests) : ($s['pricing_type'] === 'per_unit' ? $qty : 1);
        $line = (float)$s['price'] * $q;
        $subtotal += $line; $customCount++;
        $res['lines'][] = ['service_id' => $sid, 'name' => $s['name'], 'category' => $s['category_name'], 'qty' => $q, 'unit_price' => (float)$s['price'], 'line_total' => $line, 'source' => 'custom', 'pricing_type' => $s['pricing_type']];
    }
    // "Choose one" categories: only one option may be selected (a package that already includes one counts as that choice)
    $perCat = [];
    foreach (db_all("SELECT s.id AS sid, c.* FROM services s JOIN service_categories c ON c.id = s.category_id WHERE s.id IN (" . implode(',', array_map('intval', array_merge($includedIds, array_keys(clean_selection($in['services'] ?? []))) ?: [0])) . ")") as $r) {
        if (!category_is_single($r)) continue;
        $isInc = in_array((int)$r['sid'], $includedIds, true);
        $perCat[$r['id']]['name'] = $r['name'];
        $perCat[$r['id']]['inc'] = ($perCat[$r['id']]['inc'] ?? 0) + ($isInc ? 1 : 0);
        $perCat[$r['id']]['sel'] = ($perCat[$r['id']]['sel'] ?? 0) + ($isInc ? 0 : 1);
    }
    foreach ($perCat as $pc) if (min(1, $pc['inc']) + $pc['sel'] > 1) $res['errors'][] = 'Please choose only one option in ' . $pc['name'] . '.';

    $discPct = ($customCount >= (int)setting('bulk_discount_min_services', 4)) ? (float)setting('bulk_discount_percent', 5) : 0;
    $discount = round($subtotal * $discPct / 100);
    $servicesTotal = $subtotal - $discount;

    // Convenience services
    $convTotal = 0; $quotes = 0;
    foreach (clean_selection($in['convenience'] ?? []) as $cid => $qty) {
        $c = db_row("SELECT * FROM convenience_services WHERE id = ? AND is_active = 1", [$cid]);
        if (!$c) continue;
        if ($c['pricing_type'] === 'quotation') {
            $quotes++;
            $res['convenience_lines'][] = ['convenience_id' => $cid, 'name' => $c['name'], 'qty' => $qty, 'unit_price' => 0, 'line_total' => 0, 'quotation' => true];
        } else {
            $line = (float)$c['price'] * $qty; $convTotal += $line;
            $res['convenience_lines'][] = ['convenience_id' => $cid, 'name' => $c['name'], 'qty' => $qty, 'unit_price' => (float)$c['price'], 'line_total' => $line, 'quotation' => false];
        }
    }

    $total = $banquetTotal + $packageCharge + $servicesTotal + $convTotal;
    $advancePct = (float)setting('advance_payment_percent', 30);
    $res += [
        'banquet' => ['id' => (int)$banquet['id'], 'name' => $banquet['name']], 'event_date' => $date,
        'guests' => $guests, 'hours' => $hours, 'included_hours' => $includedHours, 'extra_hours' => $extraHours,
        'banquet_charge' => $banquetCharge, 'extra_hour_charge' => $extraHourCharge, 'is_weekend' => $isWeekend,
        'weekend_surcharge' => $weekendSurcharge, 'banquet_total' => $banquetTotal,
        'package' => $package ? ['id' => (int)$package['id'], 'name' => $package['name']] : null, 'package_charge' => $packageCharge,
        'services_subtotal' => $subtotal, 'discount_percent' => $discPct, 'discount_amount' => $discount, 'services_total' => $servicesTotal,
        'convenience_total' => $convTotal, 'quotations_pending' => $quotes,
        'total' => $total, 'advance_percent' => $advancePct, 'advance_required' => (float)ceil($total * $advancePct / 100),
    ];
    $res['ok'] = empty($res['errors']);
    return $res;
}

// Compact form of an estimate for JSON responses
function estimate_public($r) {
    return $r;
}
