<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
ini_set('display_errors', '0');
session_start();

// Must match the dropdowns on the contact page
const VEHICLE_TYPES = ['Car', 'Motorcycle', 'Van', 'Lorry', 'Tractor', 'Boat', 'Yacht', 'Helicopter', 'Other'];
const LOCATIONS     = ['Kuala Lumpur', 'Selangor', 'Putrajaya', 'Negeri Sembilan', 'Melaka', 'Johor'];

function db(): PDO {
    // Default XAMPP settings
    return new PDO('mysql:host=localhost;dbname=sewago;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
