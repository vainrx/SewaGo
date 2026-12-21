# Sewago – Vehicle Rental (Feature 3 - Payment Method and Booking Confirmation)

## Requirements
- XAMPP (PHP 8.1+ and MySQL)

## Setup
1. Copy the project folder into `xampp/htdocs/sewago`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. In phpMyAdmin, use your existing `sewago` database (with `vehicles` and `bookings`).
4. Run `sql/schema.sql` to create the `payments` and `booking_fulfilment` tables.
5. Check `config/db.php`: DB_USER = root, DB_PASS = (empty) for XAMPP.
6. Open: http://localhost/sewago/checkout.php?booking_id=1 or any booking ID that exists in the booking table.
7. To connect and integrate with the previous feature (Feature 2 - Booking Form), start by opening: http://localhost/sewago-integrated/index.php

## Back-end structure
- config/db.php – DB connection, fees, session, helper functions
- api/booking.php – GET booking + fees (JSON)
- api/place_order.php – POST: saves fulfilment + payment, recalculates total on the server
- api/confirm_payment.php – POST: marks payment Paid (simulated gateway)
- checkout.php / gateway.php / payment_complete.php – pages

## Flow
checkout.php → place_order.php → (cash) payment_complete.php
                               → (online) gateway.php → confirm_payment.php → payment_complete.php

## Settings
- DEV_MODE = true for local testing only
- SIMULATE_GATEWAY = true uses the fake bank page (only for simulation)

## Security
Prepared statements (PDO), CSRF tokens, server-side price calculation, input whitelists, input validation, state guarding.
