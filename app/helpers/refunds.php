<?php
// ---------- Cancellation clean-up and refunds ----------
const REFUND_STATUS_LABELS = [
    'awaiting_details' => 'Waiting for bank details',
    'requested'        => 'Refund requested',
    'refunded'         => 'Refunded',
    'rejected'         => 'Refund declined',
];

function booking_is_closed($status) { return in_array($status, ['cancelled', 'rejected'], true); }

// When a booking is cancelled/rejected its convenience requests are cancelled too
// (nothing is left waiting for admin approval).
function booking_cancel_cleanup($booking_id) {
    return db_exec("UPDATE booking_convenience_services SET status = 'cancelled', admin_note = COALESCE(admin_note, 'Booking cancelled') WHERE booking_id = ? AND status IN ('pending','approved')", [(int)$booking_id]);
}

function refund_for_booking($booking_id) {
    return db_row("SELECT * FROM refunds WHERE booking_id = ?", [(int)$booking_id]);
}

function refund_badge($status) {
    $cls = ['awaiting_details' => 'warning text-dark', 'requested' => 'info text-dark', 'refunded' => 'success', 'rejected' => 'danger'][$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . ' status-badge">' . e(REFUND_STATUS_LABELS[$status] ?? ucfirst($status)) . '</span>';
}

// Opens a refund request for a cancelled/rejected booking that has verified payments.
// Returns the refund row (existing or new) or null when nothing was paid.
function refund_open_for_booking($booking_id, $by_customer = false) {
    $b = db_row("SELECT id, user_id, reference, status, customer_name FROM bookings WHERE id = ?", [(int)$booking_id]);
    if (!$b || !booking_is_closed($b['status'])) return null;
    $paid = booking_amount_paid($b['id']);
    if ($paid <= 0) return null;
    $existing = refund_for_booking($b['id']);
    if ($existing) return $existing;
    $n = db_exec("INSERT IGNORE INTO refunds (booking_id, user_id, status) VALUES (?,?, 'awaiting_details')", [$b['id'], $b['user_id']]);
    if ($n > 0) {
        notify($b['user_id'], 'Refund available', 'Booking ' . $b['reference'] . ' is ' . $b['status'] . '. You paid ' . money($paid) . '. Open Payments and submit your bank details so we can return your money.', 'customer/payments?booking=' . $b['id'], 'warning');
        if ($by_customer) notify_admins('Refund due', $b['reference'] . ' was cancelled by ' . $b['customer_name'] . '; ' . money($paid) . ' was paid.', 'admin/payments?booking=' . $b['id'], 'warning');
    }
    return refund_for_booking($b['id']);
}
