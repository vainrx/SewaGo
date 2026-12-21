<?php
require __DIR__ . '/config.php';

// 5. Retrieve the booking. The ID stays in the session so others cannot view it.
if (empty($_SESSION['booking_id'])) {
    header('Location: index.php');
    exit;
}
$stmt = db()->prepare('SELECT CONCAT("SG-", LPAD(b.id, 6, "0")) AS booking_id, b.full_name AS customer_name, b.email, b.phone,
        v.model AS vehicle_model, v.type AS vehicle_type, b.start_date, b.end_date, b.location, CONCAT("RM ", FORMAT(b.total, 2)) AS total
    FROM bookings b JOIN vehicles v ON v.id = b.vehicle_id
    WHERE b.id = ?');
$stmt->execute([$_SESSION['booking_id']]);
$b = $stmt->fetch();
if (!$b) {
    header('Location: index.php');
    exit;
}


$rows = [
    'Booking ID:'    => 'booking_id',
    'Full Name:'     => 'customer_name',
    'Email Address:' => 'email',
    'Phone Number:'  => 'phone',
    'Vehicle Model:' => 'vehicle_model',
    'Vehicle Type:'  => 'vehicle_type',
    'Start Date:'    => 'start_date',
    'End Date:'      => 'end_date',
    'Location:'      => 'location',
    'Rental Total:' => 'total',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Booking Summary | SewaGo</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
  <main class="summary">
    <h1>Booking Summary</h1>
    <?php foreach ($rows as $label => $key): ?>
      <div class="row">
        <label for="<?= e(rtrim($label, ':')) ?>"><?= $label ?></label>
        <input id="<?= e(rtrim($label, ':')) ?>" value="<?= e($b[$key]) ?>" readonly>
      </div>
    <?php endforeach; ?>
    <p>Thank you for choosing SewaGo! We are thrilled to have you as our valued customer. Your booking has been successfully confirmed, and we can't wait to provide you with an exceptional vehicle rental experience. Please continue with the payment gateway to finalise the transaction.</p>

    <form action="checkout.php" method="get">
      <input type="hidden" name="booking_id" value="<?= (int) $_SESSION['booking_id'] ?>">
      <button type="submit">Proceed to Payment</button>
    </form>
  </main>
</body>
</html>
