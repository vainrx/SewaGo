<?php
// api/place_order.php — saves fulfilment + payment for a booking. Totals are always recalculated from the DB.
require __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
    json_out(['error' => 'Invalid session. Refresh the page.'], 403);
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$bookingId  = (int)($in['booking_id'] ?? 0);
$fulfilment = $in['fulfilment'] ?? '';
$payment    = $in['payment'] ?? '';
$slot       = trim($in['slot'] ?? '');
$address    = trim($in['address'] ?? '');
$note       = trim($in['note'] ?? '');

if (!$bookingId || !can_access_booking($bookingId) || !($booking = load_booking($pdo, $bookingId))) {
    json_out(['error' => 'Booking not found.'], 404);
}
if (in_array($booking['status'], ['Cancelled', 'Completed'], true)) {
    json_out(['error' => 'This booking can no longer be paid.'], 422);
}
if (!in_array($fulfilment, ['delivery', 'pickup'], true)) json_out(['error' => 'Choose delivery or pickup.'], 422);
if (!in_array($payment, ['tng', 'fpx', 'card', 'grab', 'cash'], true)) json_out(['error' => 'Choose a payment method.'], 422);
if (!in_array($slot, SLOTS, true)) json_out(['error' => 'Choose a time slot.'], 422);
if ($fulfilment === 'delivery' && $address === '') json_out(['error' => 'Enter the delivery address.'], 422);

$deliveryFee = $fulfilment === 'delivery' ? DELIVERY_FEE : 0.0;
$total       = (float)$booking['total'] + $deliveryFee + SERVICE_FEE;
$status      = $payment === 'cash' ? 'Pending' : 'Awaiting Payment';

try {
    $pdo->beginTransaction();

    $chk = $pdo->prepare('SELECT status FROM payments WHERE booking_id = ? FOR UPDATE');
    $chk->execute([$bookingId]);
    if (($chk->fetch()['status'] ?? '') === 'Paid') {
        $pdo->rollBack();
        json_out(['error' => 'This booking is already paid.'], 409);
    }

    $pdo->prepare(
        'INSERT INTO booking_fulfilment (booking_id, fulfilment, slot, address, note, delivery_fee, service_fee)
         VALUES (?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE fulfilment = VALUES(fulfilment), slot = VALUES(slot), address = VALUES(address),
                                 note = VALUES(note), delivery_fee = VALUES(delivery_fee), service_fee = VALUES(service_fee)'
    )->execute([$bookingId, $fulfilment, $slot, $address ?: null, $note ?: null, $deliveryFee, SERVICE_FEE]);

    // booking_id is UNIQUE in payments, so a retry updates the same row instead of failing.
    $pdo->prepare(
        'INSERT INTO payments (booking_id, method, amount, status) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE method = VALUES(method), amount = VALUES(amount), status = VALUES(status)'
    )->execute([$bookingId, $payment, $total, $status]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('place_order: ' . $e->getMessage());
    json_out(['error' => DEV_MODE ? 'DB error: ' . $e->getMessage() : 'Could not save your payment. Try again.'], 500);
}

// Cash goes straight to the completion page. Online methods go to the gateway page, which later
// marks the payment as Paid (see api/confirm_payment.php).
json_out([
    'booking_id' => $bookingId,
    'total'      => $total,
    'status'     => $status,
    'redirect'   => ($payment === 'cash' ? 'payment_complete.php' : 'gateway.php') . '?booking_id=' . $bookingId,
]);
