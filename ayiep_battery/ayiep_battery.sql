
CREATE DATABASE ayiep_battery;
USE ayiep_battery;

CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    user_type ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE batteries (
    battery_id INT PRIMARY KEY AUTO_INCREMENT,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(100) NOT NULL,
    size VARCHAR(50) NOT NULL, -- contoh: NS40, N70, 55D23
    type VARCHAR(50) DEFAULT 'Dry Cell',
    warranty VARCHAR(50),
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE locations (
    location_id INT PRIMARY KEY AUTO_INCREMENT,
    state VARCHAR(50) NOT NULL,
    area VARCHAR(100) NOT NULL,
    service_fee DECIMAL(10,2) DEFAULT 15.00,
    is_active BOOLEAN DEFAULT TRUE
);


CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_no VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    battery_id INT,
    location_id INT,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    vehicle_model VARCHAR(100),
    vehicle_plate VARCHAR(20),
    payment_method ENUM('cod') DEFAULT 'cod',
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    booking_status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    total_amount DECIMAL(10,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (battery_id) REFERENCES batteries(battery_id),
    FOREIGN KEY (location_id) REFERENCES locations(location_id)
);



CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `is_read` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    booking_id INT UNIQUE,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

INSERT INTO locations (state, area, service_fee) VALUES
-- Kuala Lumpur areas
('Kuala Lumpur', 'Kuala Lumpur (City Center)', 15.00),
('Kuala Lumpur', 'Cheras', 15.00),
('Kuala Lumpur', 'Setapak', 15.00),
('Kuala Lumpur', 'Bangsar', 15.00),
('Kuala Lumpur', 'Kepong', 15.00),
('Kuala Lumpur', 'Wangsa Maju', 15.00),
('Kuala Lumpur', 'Sentul', 15.00),
('Kuala Lumpur', 'Bukit Bintang', 15.00),
('Kuala Lumpur', 'Damansara', 15.00),
('Kuala Lumpur', 'Segambut', 15.00),

-- Selangor areas (near KL)
('Selangor', 'Ampang', 20.00),
('Selangor', 'Gombak', 20.00),
('Selangor', 'Petaling Jaya', 20.00),
('Selangor', 'Subang Jaya', 20.00),
('Selangor', 'Shah Alam', 25.00),
('Selangor', 'Bangi', 25.00),
('Selangor', 'Kajang', 25.00),
('Selangor', 'Seri Kembangan', 20.00),
('Selangor', 'Puchong', 20.00),
('Selangor', 'Sunway', 20.00);

INSERT INTO batteries (brand, model, size, type, warranty, price, stock) VALUES
-- Yuasa (Japan brand)
('Yuasa', 'Yuasa NS40', 'NS40', 'Dry Cell', '12 months', 320.00, 10),
('Yuasa', 'Yuasa NS60', 'NS60', 'Dry Cell', '12 months', 380.00, 8),
('Yuasa', 'Yuasa N70', 'N70', 'Dry Cell', '12 months', 480.00, 5),
('Yuasa', 'Yuasa 55D23', '55D23', 'Dry Cell', '12 months', 420.00, 7),

-- Century (Popular in Malaysia)
('Century', 'Century NS40', 'NS40', 'Dry Cell', '12 months', 300.00, 15),
('Century', 'Century NS60', 'NS60', 'Dry Cell', '12 months', 360.00, 10),
('Century', 'Century N70', 'N70', 'Dry Cell', '12 months', 460.00, 7),
('Century', 'Century 55D23', '55D23', 'Dry Cell', '12 months', 400.00, 8),

-- Hitachi (Japan brand)
('Hitachi', 'Hitachi NS40', 'NS40', 'Dry Cell', '12 months', 330.00, 7),
('Hitachi', 'Hitachi NS60', 'NS60', 'Dry Cell', '12 months', 390.00, 5),
('Hitachi', 'Hitachi N70', 'N70', 'Dry Cell', '12 months', 490.00, 3),

-- Amaron (Popular maintenance free)
('Amaron', 'Amaron NS40', 'NS40', 'Dry Cell', '24 months', 380.00, 10),
('Amaron', 'Amaron NS60', 'NS60', 'Dry Cell', '24 months', 440.00, 7),
('Amaron', 'Amaron N70', 'N70', 'Dry Cell', '24 months', 540.00, 4),

-- Varta (German brand)
('Varta', 'Varta NS40', 'NS40', 'Dry Cell', '12 months', 350.00, 6),
('Varta', 'Varta NS60', 'NS60', 'Dry Cell', '12 months', 410.00, 4),
('Varta', 'Varta N70', 'N70', 'Dry Cell', '12 months', 510.00, 3);

INSERT INTO users (full_name, email, password, user_type) VALUES 
('Admin Ayiep', 'arelif569@gmail.com', 'ayiep23', 'admin');

INSERT INTO users (full_name, email, password, phone, address, user_type) VALUES 
('Shaqinah', 'caqinh@gmail.com', 'customer123', '0182248703', 'No 123, Jalan SS2, Petaling Jaya', 'customer');


INSERT INTO `notifications` (`id`, `user_id`, `message`, `booking_id`, `is_read`, `created_at`) VALUES
(1, 1, 'Selamat datang ke Ayiep Battery!', NULL, 1, '2026-03-26 09:37:07'),
(2, 1, 'Booking #BK001 telah diterima. Menunggu pengesahan admin.', NULL, 1, '2026-03-26 09:37:07'),
(3, 1, 'Booking #BK001 telah DISAHKAN! Teknisi akan datang jam 2pm.', NULL, 1, '2026-03-26 09:37:07'),
(4, 1, 'Terima kasih kerana menggunakan servis kami. Jangan lupa rating ya!', NULL, 1, '2026-03-26 09:37:07'),
(6, 2, 'Booking anda telah diterima. Menunggu pengesahan admin.', NULL, 0, '2026-03-26 09:44:45'),
(7, 2, 'Booking anda telah DISAHKAN! Teknisi akan datang.', NULL, 0, '2026-03-26 09:44:45'),
(8, 2, 'Terima kasih kerana menggunakan servis kami!', NULL, 0, '2026-03-26 09:44:45'),
(9, 2, 'Tempahan anda #AYIEP202603261666 telah diterima. Sila tunggu pengesahan.', 8, 0, '2026-03-26 09:50:35'),
(10, 1, 'Tempahan baru #AYIEP202603261666 dari Shaqinah', 8, 1, '2026-03-26 09:50:35'),
(11, 2, 'Tempahan #AYIEP202603269432 telah confirmed', 5, 0, '2026-03-26 09:52:32'),
(12, 2, 'Tempahan #AYIEP202603269432 telah completed', 5, 0, '2026-03-26 09:54:53');

SHOW TABLES;
DESCRIBE users;
DESCRIBE batteries;
DESCRIBE locations;
DESCRIBE bookings;

SELECT 'Database ayiep_battery berjaya dibuat!' AS MESSAGE;
SELECT 'Admin login: arelif569@gmail.com / ayiep23' AS INFO;
SELECT 'Total batteries (Dry Cell):' AS INFO, COUNT(*) AS TOTAL FROM batteries;
SELECT 'Total locations (KL/Selangor):' AS INFO, COUNT(*) AS TOTAL FROM locations;