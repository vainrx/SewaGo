<?php
// payment_complete.php?booking_id=123 — full order summary / receipt, read entirely from the database.
require __DIR__ . '/config/db.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

$bookingId = (int)($_GET['booking_id'] ?? 0);
$booking = ($bookingId && can_access_booking($bookingId)) ? load_booking($pdo, $bookingId) : null;
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

$p = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ?');
$p->execute([$bookingId]);
$payment = $p->fetch();
if (!$payment) {
    header('Location: checkout.php?booking_id=' . $bookingId);
    exit;
}
if ($payment['status'] === 'Awaiting Payment') {
    header('Location: gateway.php?booking_id=' . $bookingId);
    exit;
}

$f = $pdo->prepare('SELECT * FROM booking_fulfilment WHERE booking_id = ?');
$f->execute([$bookingId]);
$ful = $f->fetch() ?: [];

$paid     = $payment['status'] === 'Paid';
$delivery = ($ful['fulfilment'] ?? '') === 'delivery';
$isCash   = $payment['method'] === 'cash';
$day      = fn($d) => date('j M Y', strtotime($d));
$rm       = fn($n) => 'RM ' . number_format((float)$n, 2);

// Transaction id: built from the payment row (no extra column needed).
// With a real gateway, store and show the provider's transaction id instead.
$txnId = $isCash
    ? 'Not applicable (cash)'
    : 'SWG-' . date('Ymd', strtotime($payment['created_at'])) . '-' . str_pad((string)$payment['id'], 6, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $paid ? 'Payment complete' : 'Booking received' ?> · Sewago</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/checkout.css">
</head>
<body>
<div class="app">

  <div class="card done">
    <svg class="tick" aria-hidden="true" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#d4af37" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l3 3 5-6"/></svg>
    <h1><?= $paid ? 'Payment complete' : 'Booking received' ?></h1>
    <p class="muted">
      <?= $paid
          ? 'Thank you, ' . h($booking['full_name']) . '. Your booking is confirmed.'
          : 'Thank you, ' . h($booking['full_name']) . '. ' . ($delivery ? 'Please pay our driver in cash on delivery.' : 'Please pay in cash at pickup.') ?>
    </p>
  </div>

  <h2>Order summary</h2>

  <div class="card review">
    <h3>Booking</h3>
    <p><span>Booking no.</span><span>#<?= (int)$booking['id'] ?></span></p>
    <p><span>Vehicle</span><span><?= h($booking['vehicle']) ?></span></p>
    <p><span>Start date</span><span><?= h($day($booking['start_date'])) ?></span></p>
    <p><span>End date</span><span><?= h($day($booking['end_date'])) ?></span></p>
    <p><span>Booking status</span><span><?= h($booking['status']) ?></span></p>
  </div>

  <div class="card review">
    <h3>Customer</h3>
    <p><span>Name</span><span><?= h($booking['full_name']) ?></span></p>
    <p><span>Email</span><span><?= h($booking['email']) ?></span></p>
    <p><span>Phone</span><span><?= h($booking['phone']) ?></span></p>
  </div>

  <?php if ($ful): ?>
  <div class="card review">
    <h3><?= $delivery ? 'Delivery' : 'Pickup' ?></h3>
    <p><span>Method</span><span><?= $delivery ? 'Delivery' : 'Pickup' ?></span></p>
    <p><span><?= $delivery ? 'Deliver to' : 'Pickup at' ?></span><span><?= h($delivery ? $ful['address'] : $booking['location']) ?></span></p>
    <p><span>Time</span><span><?= h($ful['slot']) ?> on <?= h($day($booking['start_date'])) ?></span></p>
    <?php if ($delivery && !empty($ful['note'])): ?>
    <p><span>Driver note</span><span><?= h($ful['note']) ?></span></p>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="card review">
    <h3>Payment</h3>
    <p><span>Payment method</span><span><?= h($isCash ? ($delivery ? 'Cash on delivery' : 'Pay at pickup') : method_label($payment['method'])) ?></span></p>
    <p><span>Payment status</span><span><?= h($payment['status']) ?></span></p>
    <p><span>Transaction ID</span><span><?= h($txnId) ?></span></p>
    <p><span>Date</span><span><?= h(date('j M Y, g:i A', strtotime($payment['created_at']))) ?></span></p>
  </div>

  <div class="card review">
    <h3>Charges</h3>
    <p><span>Rental total</span><span><?= $rm($booking['total']) ?></span></p>
    <?php if ($ful): ?>
    <p><span><?= $delivery ? 'Delivery fee' : 'Pickup' ?></span><span><?= $delivery ? $rm($ful['delivery_fee']) : 'Free' ?></span></p>
    <p><span>Service fee</span><span><?= $rm($ful['service_fee']) ?></span></p>
    <?php endif; ?>
    <p class="os-row os-total"><span><?= $paid ? 'Total paid' : 'Total to pay' ?></span><span><?= $rm($payment['amount']) ?></span></p>
  </div>

  <div class="actions">
    <a class="btn ghost btn-link" href="javascript:window.print()">Print</a>
    <a class="btn gold btn-link" href="<?= h(HOME_URL) ?>">Back to Sewago</a>
  </div>
</div>
</body>
</html>
