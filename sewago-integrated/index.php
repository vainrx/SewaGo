<?php
require __DIR__ . '/config.php';

$fields = ['customer_name', 'email', 'phone', 'vehicle_model', 'vehicle_type', 'start_date', 'end_date', 'location'];
$data = [];
foreach ($fields as $f) {
    $data[$f] = is_string($_POST[$f] ?? null) ? trim($_POST[$f]) : '';
}
$errors = [];

function validDate(string $v): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // 1. Receive
    $phone = str_replace([' ', '-'], '', $data['phone']);
    $today = date('Y-m-d');

    // 2. Validate
    if (!preg_match('/^.{2,100}$/u', $data['customer_name']))  $errors['customer_name'] = 'Enter your full name (2 to 100 characters).';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) $errors['email'] = 'Enter a valid email address.';
    if (!preg_match('/^\+?[0-9]{9,15}$/', $phone))             $errors['phone'] = 'Enter a phone number with 9 to 15 digits.';
    if (!preg_match('/^.{2,100}$/u', $data['vehicle_model']))  $errors['vehicle_model'] = 'Enter the vehicle model.';
    if (!in_array($data['vehicle_type'], VEHICLE_TYPES, true)) $errors['vehicle_type'] = 'Choose a vehicle type.';
    if (!in_array($data['location'], LOCATIONS, true))         $errors['location'] = 'Choose a location.';
    if (!validDate($data['start_date']))                       $errors['start_date'] = 'Choose a start date.';
    elseif ($data['start_date'] < $today)                      $errors['start_date'] = 'Start date cannot be in the past.';
    if (!validDate($data['end_date']))                         $errors['end_date'] = 'Choose an end date.';
    elseif ($data['end_date'] <= $data['start_date'])          $errors['end_date'] = 'End date must be after the start date.';

    // The vehicle must exist in the catalogue (bookings link to vehicles by id)
    $vehicleId = null;
    $price = 0.0;
    if (!isset($errors['vehicle_model']) && !isset($errors['vehicle_type'])) {
        $q = db()->prepare('SELECT id, model, type, price FROM vehicles WHERE model = ?');
        $q->execute([$data['vehicle_model']]);
        $car = $q->fetch();
        if (!$car) $errors['vehicle_model'] = 'Please choose a vehicle from our catalogue.';
        elseif ($car['type'] !== $data['vehicle_type']) $errors['vehicle_type'] = $car['model'] . ' is a ' . $car['type'] . '. Please change the vehicle type.';
        else { $vehicleId = $car['id']; $price = (float) $car['price']; }
    }

    if (!$errors) {
        try {
            // 3. Save to MySQL  4. Unique booking ID
            $pdo = db();
            // Rental total = price per day x number of days
            $days  = (new DateTime($data['start_date']))->diff(new DateTime($data['end_date']))->days;
            $total = $price * max(1, $days);
            $pdo->prepare('INSERT INTO bookings
                (vehicle_id, full_name, email, phone, start_date, end_date, location, total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$vehicleId, $data['customer_name'], $data['email'], $phone,
                           $data['start_date'], $data['end_date'], $data['location'], $total]);
            // Unique booking ID built from the auto-increment id (shown as SG-000042)
            $_SESSION['booking_id'] = (int) $pdo->lastInsertId();
            header('Location: summary.php');
            exit;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $errors['form'] = 'We could not save your booking. Please try again.';
        }
    }
}

function input(string $name, string $label, string $type = 'text', string $extra = ''): void {
    global $data, $errors;
    $min = $type === 'date' ? ' min="' . date('Y-m-d') . '"' : '';
    echo '<div class="row"><label for="' . $name . '">' . $label . '</label>';
    echo '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . e($data[$name]) . '"' . $min . ' ' . $extra . ' required>';
    error($name);
    echo '</div>';
}

function select(string $name, string $label, array $options): void {
    global $data;
    echo '<div class="row"><label for="' . $name . '">' . $label . '</label><select id="' . $name . '" name="' . $name . '">';
    foreach ($options as $o) {
        echo '<option' . ($data[$name] === $o ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    echo '</select>';
    error($name);
    echo '</div>';
}

function error(string $name): void {
    global $errors;
    if (isset($errors[$name])) echo '<small class="error">' . e($errors[$name]) . '</small>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Book a Vehicle | SewaGo</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
  <main class="card">
    <h2>Book a Vehicle</h2>
    <?php error('form'); ?>
    <form method="post">
      <?php
        input('customer_name', 'Full Name:');
        input('email', 'Email Address:', 'email');
        input('phone', 'Phone Number:', 'tel');
        input('vehicle_model', 'Vehicle Model:', 'text', 'list="vehicles"');
        select('vehicle_type', 'Vehicle Type:', VEHICLE_TYPES);
        input('start_date', 'Start Date', 'date');
        input('end_date', 'End Date', 'date');
        select('location', 'Location:', LOCATIONS);
      ?>
      <button type="submit">Book Now</button>
      <datalist id="vehicles">
        <?php foreach (db()->query('SELECT model FROM vehicles ORDER BY model') as $v): ?>
          <option value="<?= e($v['model']) ?>">
        <?php endforeach; ?>
      </datalist>
    </form>
  </main>
</body>
</html>
