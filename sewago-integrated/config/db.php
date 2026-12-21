<?php
//test
// config/db.php — shared bootstrap: session, PDO connection to `sewago`, fees, slots, booking helpers.
session_start();

const DB_HOST = 'localhost';
const DB_NAME = 'sewago';
const DB_USER = 'root';   // change for production
const DB_PASS = '';       // change for production

const DELIVERY_FEE = 30.00;   // vehicle delivery fee (RM)
const SERVICE_FEE  = 12.50;   // platform service fee (RM)
const SLOTS = ['8–10 AM', '12–2 PM', '4–6 PM'];   // time on the booking's start date

// Local testing only. Set to false in production so users can only pay for their own bookings.
const DEV_MODE = true;

// Simulated bank gateway (gateway.php + api/confirm_payment.php). Set to false once you connect a real
// payment provider: then only the provider's server-to-server callback may mark a payment as Paid.
const SIMULATE_GATEWAY = true;

const HOME_URL = '/sewago-integrated/frontend/lr1%20-%20home%20html.html';   // where "Back to Sewago" links to

function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function method_label(string $m): string {
    return [
        'tng'  => "Touch 'n Go eWallet",
        'fpx'  => 'Online banking (FPX)',
        'card' => 'Credit / debit card',
        'grab' => 'GrabPay',
        'cash' => 'Cash',
    ][$m] ?? $m;
}

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

/**
 * bookings has no user column, so ownership is tracked in the session.
 * In your booking flow, after INSERT INTO bookings, add the new id:
 *     $_SESSION['booking_ids'][] = (int)$pdo->lastInsertId();
 */
function can_access_booking(int $id): bool {
    if (DEV_MODE) return true;
    return in_array($id, $_SESSION['booking_ids'] ?? [], true)
        || $id === (int)($_SESSION['booking_id'] ?? 0);   // set by index.php when the booking is saved
}

/** Booking row plus a display name for its vehicle (works with whichever name columns `vehicles` has). */
function load_booking(PDO $pdo, int $id): ?array {
    $s = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
    $s->execute([$id]);
    $b = $s->fetch();
    if (!$b) return null;

    $v = $pdo->prepare('SELECT * FROM vehicles WHERE id = ?');
    $v->execute([$b['vehicle_id']]);
    $veh = $v->fetch() ?: [];

    if (!empty($veh['brand']) && !empty($veh['model'])) {
        $name = $veh['brand'] . ' ' . $veh['model'];
    } else {
        $name = '';
        foreach (['name', 'title', 'model', 'vehicle_name'] as $col) {
            if (!empty($veh[$col])) { $name = $veh[$col]; break; }
        }
    }
    $b['vehicle'] = $name !== '' ? $name : 'Vehicle #' . $b['vehicle_id'];
    return $b;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
