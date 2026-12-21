<?php
// api/confirm_payment.php — marks the payment Paid and the booking Confirmed.
require __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}
if (!SIMULATE_GATEWAY) {
    json_out(['error' => 'Payments are confirmed by the payment provider.'], 403);
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    json_out(['error' => 'Invalid session. Refresh the page.'], 403);
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$bookingId = (int)($in['booking_id'] ?? 0);
if (!$bookingId || !can_access_booking($bookingId)) {
    json_out(['error' => 'Booking not found.'], 404);
}

try {
    $pdo->beginTransaction();

    $s = $pdo->prepare('SELECT status FROM payments WHERE booking_id = ? FOR UPDATE');
    $s->execute([$bookingId]);
    $row = $s->fetch();
    if (!$row) {
        $pdo->rollBack();
        json_out(['error' => 'No payment found for this booking.'], 404);
    }

    if ($row['status'] === 'Awaiting Payment') {
        $pdo->prepare("UPDATE payments SET status = 'Paid' WHERE booking_id = ?")->execute([$bookingId]);
        $pdo->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ? AND status NOT IN ('Cancelled','Completed')")
            ->execute([$bookingId]);
    }
    // Already Paid: fine, just continue to the completion page.

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('confirm_payment: ' . $e->getMessage());
    json_out(['error' => DEV_MODE ? 'DB error: ' . $e->getMessage() : 'Could not confirm your payment. Try again.'], 500);
}

json_out(['redirect' => 'payment_complete.php?booking_id=' . $bookingId]);
