<?php
require __DIR__ . '/config/db.php';

$bookingId = (int)($_GET['booking_id'] ?? 0);
$booking = ($bookingId && can_access_booking($bookingId)) ? load_booking($pdo, $bookingId) : null;
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}
// Already paid: show the receipt instead of the checkout form.
$ps = $pdo->prepare('SELECT status FROM payments WHERE booking_id = ?');
$ps->execute([$bookingId]);
if (($ps->fetch()['status'] ?? '') === 'Paid') {
    header('Location: payment_complete.php?booking_id=' . $bookingId);
    exit;
}
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= $e(csrf_token()) ?>">
<meta name="booking-id" content="<?= (int)$booking['id'] ?>">
<title>Checkout · Sewago</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/checkout.css">
</head>
<body>
<div class="app">

  <header class="top">
    <a class="back" href="javascript:history.back()" aria-label="Back">&#8592;</a>
    <div>
      <h1>Checkout</h1>
      <p class="muted">Sewago · Booking #<?= (int)$booking['id'] ?></p>
    </div>
  </header>

  <ol class="progress" aria-label="Checkout steps">
    <li data-dot class="active">Collection Method</li>
    <li data-dot>Booking Summary</li>
    <li data-dot>Payment</li>
    <li data-dot>Review</li>
  </ol>

  <form id="checkout-form" novalidate>

    <!-- STEP 1: DELIVERY OR PICKUP -->
    <section class="step" data-step="1" aria-labelledby="s2">
      <h2 id="s2">Delivery or pickup</h2>

      <div class="choice-grid two">
        <label class="choice">
          <input type="radio" name="fulfilment" value="delivery" checked>
          <span><b>Delivery</b><small>We bring it to you</small></span>
        </label>
        <label class="choice">
          <input type="radio" name="fulfilment" value="pickup">
          <span><b>Pickup</b><small>Collect at our location</small></span>
        </label>
      </div>

      <div class="card" data-panel="delivery">
        <p class="muted">Contact: <?= $e($booking['full_name']) ?> · <?= $e($booking['phone']) ?></p>
        <label for="address">Delivery address</label>
        <input id="address" name="address" type="text" autocomplete="street-address" maxlength="255">
        <label for="note">Note to driver (optional)</label>
        <input id="note" name="note" type="text" maxlength="255" placeholder="Gate code, landmark, parking spot">
      </div>

      <div class="card" data-panel="pickup" hidden>
        <p><b>Pickup location</b></p>
        <p class="muted"><?= $e($booking['location']) ?></p>
      </div>

      <h3 data-slot-title>Delivery time on <?= $e(date('j M Y', strtotime($booking['start_date']))) ?></h3>
      <div class="choice-grid three">
        <?php foreach (SLOTS as $i => $s): ?>
        <label class="choice small">
          <input type="radio" name="slot" value="<?= $e($s) ?>" <?= $i === 0 ? 'checked' : '' ?>>
          <span><b><?= $e($s) ?></b></span>
        </label>
        <?php endforeach; ?>
      </div>

      <p class="error" role="alert" hidden></p>
      <div class="actions">
        <button type="button" class="btn gold" data-next>Continue</button>
      </div>
    </section>

        <!-- STEP 2: BOOKING SUMMARY (rendered by assets/js/order-summary.js from api/booking.php) -->
    <section class="step active" data-step="2" aria-labelledby="s1">
      <h2 id="s1">Booking summary</h2>
      <div class="card" data-order-summary="full" aria-live="polite">Loading your booking…</div>
      
      <div class="actions">
        <button type="button" class="btn ghost" data-prev>Back</button>
        <button type="button" class="btn gold" data-next>Continue</button>
      </div>
    </section>

    <!-- STEP 3: PAYMENT METHOD -->
    <section class="step" data-step="3" aria-labelledby="s3">
      <h2 id="s3">Payment method</h2>

      <div class="choice-grid one">
        <label class="choice row">
          <input type="radio" name="payment" value="tng" checked>
          <i class="badge">TnG</i><span><b>Touch 'n Go eWallet</b><small>Pay in the app</small></span>
        </label>
        <label class="choice row">
          <input type="radio" name="payment" value="fpx">
          <i class="badge">FPX</i><span><b>Online banking (FPX)</b><small>Pay from your bank account</small></span>
        </label>
        <label class="choice row">
          <input type="radio" name="payment" value="card">
          <i class="badge">Card</i><span><b>Credit / debit card</b><small>Visa, Mastercard · entered on the secure gateway</small></span>
        </label>
        <label class="choice row">
          <input type="radio" name="payment" value="grab">
          <i class="badge">Grab</i><span><b>GrabPay</b><small>Pay with your Grab wallet</small></span>
        </label>
        <label class="choice row">
          <input type="radio" name="payment" value="cash">
          <i class="badge">RM</i><span><b data-cash-name>Cash on delivery</b><small data-cash-sub>Pay our driver on arrival</small></span>
        </label>
      </div>

      <div class="actions">
        <button type="button" class="btn ghost" data-prev>Back</button>
        <button type="button" class="btn gold" data-next>Review</button>
      </div>
    </section>

    <!-- STEP 4: REVIEW AND PAY -->
    <section class="step" data-step="4" aria-labelledby="s4">
      <h2 id="s4">Review and pay</h2>

      <div class="card review" data-review></div>
      <div class="card" data-order-summary="totals"></div>

      <p class="error" role="alert" hidden></p>
      <div class="actions">
        <button type="button" class="btn ghost" data-prev>Back</button>
        <button type="submit" class="btn gold" id="pay-btn">Pay</button>
      </div>
      <p class="muted center">By continuing, you agree to the Sewago Terms and Refund Policy.</p>
    </section>

    <!-- DONE -->
    <section class="step" data-step="done" aria-live="polite">
      <div class="card done">
        <h2>Payment submitted</h2>
        <p class="muted" data-done-text></p>
      </div>
    </section>

  </form>
</div>

<script src="assets/js/order-summary.js"></script>
<script src="assets/js/checkout.js"></script>
</body>
</html>
