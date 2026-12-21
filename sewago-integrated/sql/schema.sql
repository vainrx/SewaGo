-- sql/schema.sql — run once on your existing `sewago` database (phpMyAdmin or: mysql -u root -p sewago < sql/schema.sql)
-- `vehicles` and `bookings` are yours and are not touched.

USE sewago;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNIQUE NOT NULL,
    method VARCHAR(40) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(30) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(booking_id) REFERENCES bookings(id)
);

-- Delivery / pickup choice, kept separate so `bookings` stays unchanged.
CREATE TABLE IF NOT EXISTS booking_fulfilment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNIQUE NOT NULL,
    fulfilment ENUM('delivery','pickup') NOT NULL,
    slot VARCHAR(40) NOT NULL,
    address VARCHAR(255) NULL,
    note VARCHAR(255) NULL,
    delivery_fee DECIMAL(12,2) NOT NULL,
    service_fee DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(booking_id) REFERENCES bookings(id)
);
