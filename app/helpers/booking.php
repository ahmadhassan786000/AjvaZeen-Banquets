<?php
// ---------- Booking helpers: availability, conflicts, references, status changes ----------
function generate_booking_reference() {
    do {
        $ref = 'AZ' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        $exists = db_val("SELECT COUNT(*) FROM bookings WHERE reference = ?", [$ref]);
    } while ($exists > 0);
    return $ref;
}

/**
 * Returns an error string if the slot cannot be reserved, or '' if it is free.
 * Only CONFIRMED bookings and admin-blocked dates block a slot; pending requests do not.
 */
function booking_conflict($banquet_id, $date, $start, $end, $exclude_id = 0) {
    $blocked = db_row("SELECT reason FROM banquet_availability WHERE banquet_id = ? AND blocked_date = ?", [(int)$banquet_id, $date]);
    if ($blocked) return 'This banquet is not available on the selected date' . ($blocked['reason'] ? ' (' . $blocked['reason'] . ')' : '') . '.';
    $c = db_row("SELECT reference, start_time, end_time FROM bookings
                 WHERE banquet_id = ? AND event_date = ? AND status = 'confirmed' AND id <> ?
                   AND start_time < ? AND end_time > ? LIMIT 1",
                [(int)$banquet_id, $date, (int)$exclude_id, $end . ':00', $start . ':00']);
    if ($c) return 'The banquet is already reserved from ' . substr($c['start_time'], 0, 5) . ' to ' . substr($c['end_time'], 0, 5) . ' on this date.';
    return '';
}

function booking_amount_paid($booking_id) {
    return (float)db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id = ? AND status = 'verified'", [(int)$booking_id]);
}
function booking_amount_pending($booking_id) {
    return (float)db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id = ? AND status = 'pending'", [(int)$booking_id]);
}
// The amount that is binding: confirmed amount once the admin confirmed, otherwise the estimate
function booking_payable_total($b) {
    return ($b['confirmed_amount'] !== null && $b['confirmed_amount'] !== '') ? (float)$b['confirmed_amount'] : (float)$b['total_amount'];
}
function booking_balance($b) {
    return max(0, booking_payable_total($b) - booking_amount_paid($b['id']));
}

// Customer cancellation rule: pending any time; confirmed only if enough days remain
function booking_can_cancel($b) {
    if ($b['status'] === 'pending') return true;
    if ($b['status'] === 'confirmed') {
        $days = (int)setting('cancellation_min_days', 7);
        return (strtotime($b['event_date']) - strtotime(date('Y-m-d'))) >= $days * 86400;
    }
    return false;
}

function load_booking_items($booking_id) {
    return [
        'services'    => db_all("SELECT * FROM booking_services WHERE booking_id = ? ORDER BY id", [(int)$booking_id]),
        'convenience' => db_all("SELECT * FROM booking_convenience_services WHERE booking_id = ? ORDER BY id", [(int)$booking_id]),
    ];
}

// ---- Amounts, advance and convenience requests -------------------------------------------
// Advance = the configured percentage of the amount the customer really has to pay.
function booking_advance_for($amount) {
    return (float)ceil((float)$amount * (float)setting('advance_payment_percent', 30) / 100);
}
// Convenience requests that still wait for the admin's decision (they block confirming the booking)
function booking_pending_convenience($booking_id) {
    return (int)db_val("SELECT COUNT(*) FROM booking_convenience_services WHERE booking_id = ? AND status = 'pending'", [(int)$booking_id]);
}
// Total of the convenience requests the admin has approved
function booking_approved_convenience_total($booking_id) {
    return (float)db_val("SELECT COALESCE(SUM(line_total),0) FROM booking_convenience_services WHERE booking_id = ? AND status = 'approved'", [(int)$booking_id]);
}
// Recomputes the estimate (total_amount) after convenience lines change. Rejected and cancelled lines are not counted.
// The advance follows the amount that is binding: the confirmed amount once confirmed, otherwise the estimate.
function recalc_booking_totals($booking_id) {
    $id = (int)$booking_id;
    $conv = (float)db_val("SELECT COALESCE(SUM(line_total),0) FROM booking_convenience_services WHERE booking_id = ? AND status IN ('pending','approved')", [$id]);
    $b = db_row("SELECT banquet_total, package_charge, services_total, confirmed_amount FROM bookings WHERE id = ?", [$id]);
    $total = $b['banquet_total'] + $b['package_charge'] + $b['services_total'] + $conv;
    $payable = ($b['confirmed_amount'] !== null && $b['confirmed_amount'] !== '') ? (float)$b['confirmed_amount'] : $total;
    db_exec("UPDATE bookings SET convenience_total = ?, total_amount = ?, advance_required = ? WHERE id = ?", [$conv, $total, booking_advance_for($payable), $id]);
    return $total;
}
// Loads a booking only if it belongs to the given user (or any when $user_id is null = admin)
function load_booking($id, $user_id = null) {
    $sql = "SELECT b.*, bq.name AS banquet_name, bq.city, bq.address, c.name AS category_name FROM bookings b
            JOIN banquets bq ON bq.id = b.banquet_id LEFT JOIN event_categories c ON c.id = b.category_id WHERE b.id = ?";
    $p = [(int)$id];
    if ($user_id !== null) { $sql .= " AND b.user_id = ?"; $p[] = (int)$user_id; }
    return db_row($sql, $p);
}

// ---------- Messaging helpers ----------
function get_or_create_conversation($user_id, $booking_id, $subject) {
    $c = db_row("SELECT id FROM conversations WHERE user_id = ? AND booking_id <=> ? ORDER BY updated_at DESC, id DESC LIMIT 1", [(int)$user_id, $booking_id ? (int)$booking_id : null]);
    if ($c) {
        db_exec("UPDATE conversations SET status = 'open' WHERE id = ?", [(int)$c['id']]);
        return (int)$c['id'];
    }
    return db_insert("INSERT INTO conversations (user_id, booking_id, subject) VALUES (?,?,?)", [(int)$user_id, $booking_id ?: null, mb_substr($subject, 0, 150)]);
}
function send_message($conversation_id, $sender_id, $role, $body) {
    $id = db_insert("INSERT INTO messages (conversation_id, sender_id, sender_role, body) VALUES (?,?,?,?)", [(int)$conversation_id, (int)$sender_id, $role, $body]);
    db_exec("UPDATE conversations SET updated_at = NOW() WHERE id = ?", [(int)$conversation_id]);
    return $id;
}

// Payments open only after the admin has confirmed the booking (a pending request has no agreed amount yet).
// A completed booking can still settle its remaining balance.
function booking_accepts_payment($b) {
    return in_array($b['status'], ['confirmed', 'completed'], true) && booking_balance($b) > 0;
}

// ---------- Automatic completion ----------
/**
 * A confirmed booking becomes "completed" by itself once its end time has passed (e.g. 10:00-11:33 -> completed at 11:33).
 * XAMPP has no scheduler, so this runs at the start of every normal page request (one small indexed query)
 * and is skipped for the API polls (chat / notification bell). The customer gets a notification asking for a review.
 * Safe to call repeatedly: the UPDATE only touches rows that are still "confirmed".
 */
function auto_complete_bookings() {
    try {
        $due = db_all("SELECT id, reference, user_id FROM bookings
                       WHERE status = 'confirmed' AND event_date <= ? AND CONCAT(event_date, ' ', end_time) <= ?",
                      [date('Y-m-d'), date('Y-m-d H:i:s')]);
        foreach ($due as $b) {
            if (db_exec("UPDATE bookings SET status = 'completed' WHERE id = ? AND status = 'confirmed'", [(int)$b['id']]) === 1) {
                notify($b['user_id'], 'Event completed', 'Your event ' . $b['reference'] . ' is completed. Please share your feedback!',
                       'customer/feedback?booking=' . (int)$b['id'], 'success');
            }
        }
    } catch (Throwable $e) {
        error_log('auto_complete_bookings: ' . $e->getMessage());
    }
}

/**
 * A booking that is still "pending" when its event start time arrives is rejected automatically with a reason,
 * so requests never stay open after the event time. It does exactly what the admin's "Reject" does:
 * status + reason, its convenience requests are cancelled, and a refund request is opened if (unexpectedly) money
 * had been verified. The customer is notified and can book another date; admins get an information notice.
 * Runs together with auto_complete_bookings() on normal page loads; the UPDATE only touches rows that are still "pending".
 */
function auto_reject_expired_pending() {
    try {
        $due = db_all("SELECT id, reference, user_id, customer_name FROM bookings
                       WHERE status = 'pending' AND event_date <= ? AND CONCAT(event_date, ' ', start_time) <= ?",
                      [date('Y-m-d'), date('Y-m-d H:i:s')]);
        foreach ($due as $b) {
            $id = (int)$b['id'];
            $reason = 'Not confirmed before the event start time (rejected automatically).';
            if (db_exec("UPDATE bookings SET status = 'rejected', cancellation_reason = ? WHERE id = ? AND status = 'pending'", [$reason, $id]) === 1) {
                booking_cancel_cleanup($id);
                refund_open_for_booking($id);
                notify($b['user_id'], 'Booking not confirmed',
                       'Your booking ' . $b['reference'] . ' was not confirmed before the event time, so it was rejected automatically. You can make a new reservation for another date.',
                       'customer/booking/' . $id, 'warning');
                notify_admins('Pending booking expired', $b['reference'] . ' (' . $b['customer_name'] . ') was rejected automatically because it was not confirmed before the event time.', 'admin/booking/' . $id, 'info');
            }
        }
    } catch (Throwable $e) {
        error_log('auto_reject_expired_pending: ' . $e->getMessage());
    }
}

