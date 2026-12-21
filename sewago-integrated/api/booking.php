<?php
// api/booking.php?booking_id=123 — booking + fees as JSON (read by assets/js/order-summary.js)
require __DIR__ . '/../config/db.php';

$id = (int)($_GET['booking_id'] ?? 0);
if (!$id || !can_access_booking($id) || !($b = load_booking($pdo, $id))) {
    json_out(['error' => 'Booking not found.'], 404);
}

json_out([
    'booking' => [
        'id'         => (int)$b['id'],
        'vehicle'    => $b['vehicle'],
        'full_name'  => $b['full_name'],
        'phone'      => $b['phone'],
        'start_date' => $b['start_date'],
        'end_date'   => $b['end_date'],
        'location'   => $b['location'],
        'total'      => (float)$b['total'],
    ],
    'fees' => ['delivery' => DELIVERY_FEE, 'service' => SERVICE_FEE],
]);
