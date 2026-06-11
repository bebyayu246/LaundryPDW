CREATE DATABASE IF NOT EXISTS laundry_db;
USE laundry_db;

-- 1. Services Table
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS services;

CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('kiloan', 'satuan') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    unit VARCHAR(10) NOT NULL, -- 'kg' or 'pcs'
    description TEXT,
    image_url VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed initial services
INSERT INTO services (name, category, price, unit, description) VALUES
('Cuci Kering Setrika', 'kiloan', 7000.00, 'kg', 'Paket cuci bersih, dikeringkan, dan disetrika rapi.'),
('Cuci Kering Lipat', 'kiloan', 5000.00, 'kg', 'Paket cuci bersih, dikeringkan, dan dilipat rapi tanpa setrika.'),
('Setrika Saja', 'kiloan', 4000.00, 'kg', 'Hanya jasa setrika pakaian kiloan agar rapi.'),
('Cuci Karpet', 'satuan', 15000.00, 'pcs', 'Pembersihan karpet secara menyeluruh per meter atau per lembar.'),
('Setrika Satuan Jas', 'satuan', 20000.00, 'pcs', 'Setrika khusus pakaian jas formal agar licin dan bertekstur bagus.'),
('Cuci Bed Cover', 'satuan', 25000.00, 'pcs', 'Jasa cuci bed cover ukuran sedang hingga besar.'),
('Cuci Sepatu Premium', 'satuan', 35000.00, 'pcs', 'Pembersihan mendalam sepatu kesayangan Anda luar dan dalam.');

-- 2. Orders Table
CREATE TABLE orders (
    id VARCHAR(12) PRIMARY KEY, -- LND-2026-XXXX
    customer_name VARCHAR(100) NOT NULL,
    customer_whatsapp VARCHAR(20) NOT NULL,
    perfume VARCHAR(50) DEFAULT 'Standard',
    speed ENUM('regular', 'express') NOT NULL DEFAULT 'regular',
    estimated_total DECIMAL(10,2) NOT NULL,
    real_weight DECIMAL(10,2) DEFAULT NULL,
    real_total DECIMAL(10,2) DEFAULT NULL,
    payment_receipt VARCHAR(255) DEFAULT NULL,
    payment_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    status ENUM('Antrean', 'Sedang Dicuci', 'Dijemur', 'Selesai & Siap Diambil', 'Sudah Diambil') NOT NULL DEFAULT 'Antrean',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Order Items Table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(12) NOT NULL,
    service_id INT NOT NULL,
    qty DECIMAL(10,2) NOT NULL, -- Weight in kg or quantity in pcs
    price_at_order DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- 4. Reviews Table
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(12) NOT NULL UNIQUE,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);
