<?php
// gateway.php?booking_id=123 — simulated bank gateway: loading screen, then a Confirm button.
require __DIR__ . '/config/db.php';

$bookingId = (int)($_GET['booking_id'] ?? 0);
$booking = ($bookingId && can_access_booking($bookingId)) ? load_booking($pdo, $bookingId) : null;
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

$p = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ?');
$p->execute([$bookingId]);
$payment = $p->fetch();

if (!$payment) {                      // nothing submitted yet
    header('Location: checkout.php?booking_id=' . $bookingId);
    exit;
}
if ($payment['status'] !== 'Awaiting Payment') {   // already Paid, or cash (Pending)
    header('Location: payment_complete.php?booking_id=' . $bookingId);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<meta name="booking-id" content="<?= (int)$bookingId ?>">
<title>Processing payment · Sewago</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/checkout.css">
</head>
<body>
<div class="app">
  <div class="card gateway">
    <p class="muted">Secure payment · Booking #<?= (int)$bookingId ?></p>
    <h1>Connecting to <?= h(method_label($payment['method'])) ?></h1>

    <div class="spinner" id="gw-spinner" role="img" aria-label="Loading"></div>
    <div class="bar" id="gw-bar"><span></span></div>

    <p class="gw-status" id="gw-status" role="status" aria-live="polite">Connecting securely…</p>

    <p class="gw-amount">RM <?= number_format((float)$payment['amount'], 2) ?></p>

    <p class="error" id="gw-error" role="alert" hidden></p>
    <button type="button" class="btn gold" id="gw-confirm" hidden>Submit payment</button>
    <p class="muted"><a class="link" href="checkout.php?booking_id=<?= (int)$bookingId ?>">Cancel and go back</a></p>
  </div>
</div>
<script src="assets/js/gateway.js"></script>
</body>
</html>
