CREATE DATABASE IF NOT EXISTS sewago CHARACTER SET utf8mb4; USE sewago;
CREATE TABLE IF NOT EXISTS vehicles (id INT AUTO_INCREMENT PRIMARY KEY, model VARCHAR(100) UNIQUE NOT NULL, type VARCHAR(40) NOT NULL, price DECIMAL(10,2) NOT NULL, transmission VARCHAR(50), capacity VARCHAR(50), fuel VARCHAR(50), image VARCHAR(255));
CREATE TABLE IF NOT EXISTS bookings (id INT AUTO_INCREMENT PRIMARY KEY, vehicle_id INT NOT NULL, full_name VARCHAR(100) NOT NULL, email VARCHAR(254) NOT NULL, phone VARCHAR(25) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, location VARCHAR(50) NOT NULL, total DECIMAL(12,2) NOT NULL, status VARCHAR(30) DEFAULT 'Pending', FOREIGN KEY(vehicle_id) REFERENCES vehicles(id));
CREATE TABLE IF NOT EXISTS payments (id INT AUTO_INCREMENT PRIMARY KEY, booking_id INT UNIQUE NOT NULL, method VARCHAR(40) NOT NULL, amount DECIMAL(12,2) NOT NULL, status VARCHAR(30) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(booking_id) REFERENCES bookings(id));
INSERT IGNORE INTO vehicles(model,type,price,transmission,capacity,fuel,image) VALUES
('Perodua Myvi','Car','90','Automatic','5-Seater','Petrol','myvi.jpeg'),
('Toyota Corolla Altis','Car','150','Automatic','5-Seater','Petrol','toyota_corolla-altis_brochure_218_720x430px.png'),
('Koenigsegg Jesko','Car','8000','Automatic','2-Seater','Petrol','jesko.jpeg'),
('Honda RS150R','Motorcycle','45','Manual','2 Pax','Petrol','rs150r.jpeg'),
('Yamaha Y15ZR','Motorcycle','50','Manual','2 Pax','Petrol','y15zr.jpeg'),
('Kawasaki Ninja 400','Motorcycle','120','Manual','2 Pax','Petrol','ninja400.jpeg'),
('Ducati Panigale V4','Motorcycle','450','Manual','2 Pax','Petrol','panigalev4.jpeg'),
('Toyota Hiace','Van','300','Automatic','12-Seater','Diesel','hiace.jpeg'),
('Toyota Alphard','Van','450','Automatic','7-Seater','Petrol','alphard.jpeg'),
('Isuzu NPR 3-Tonne','Lorry','350','Manual','3 Tonnes','Diesel','isuzunpr.jpeg'),
('Hino 500 Tipper','Lorry','650','Manual','10 Tonnes','Diesel','hino500.jpeg'),
('Kubota M7040','Tractor','400','Manual','1 Operator','Diesel','kubotam7040.jpeg'),
('Massey Ferguson 4707','Tractor','480','Manual','1 Operator','Diesel','mf4707.jpeg'),
('John Deere 6120M','Tractor','750','Automatic','1 Operator','Diesel','jd6120.jpeg'),
('Sea Ray Sundancer','Boat','1200','Automatic','8 Pax','Petrol','searay.jpeg'),
('Leopard Catamaran','Yacht','3000','Manual','10 Pax','Diesel','yatch.jpeg'),
('Robinson R44','Helicopter','6000','Manual','4-Seater','Avgas','r44.jpeg'),
('DJI Agras T40 Drone','Other','500','Remote Controlled','40 kg Payload','Electric','djit40.jpeg');
