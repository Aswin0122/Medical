-- ============================================================
-- Medical Resource Management System - Database Setup
-- Database: medical_store
-- ============================================================

CREATE DATABASE IF NOT EXISTS medical_store;
USE medical_store;

-- ============================================================
-- TABLE: users
-- Stores admin login credentials
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin user (password: admin123)
-- Using a known hash for 'admin123'
INSERT INTO users (username, password) 
SELECT 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

-- ============================================================
-- TABLE: categories
-- Stores item categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

INSERT IGNORE INTO categories (name) VALUES 
('Tablets'), ('Syringes'), ('PPE'), ('Bandages'), ('Antiseptics'), ('IV Supplies'), ('Equipment'), ('General');

-- ============================================================
-- TABLE: suppliers
-- Stores supplier information
-- ============================================================
CREATE TABLE IF NOT EXISTS suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    serial_number VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    email VARCHAR(200),
    phone VARCHAR(20)
);

INSERT IGNORE INTO suppliers (serial_number, name, email, phone) VALUES
('SUP001', 'MedSupply Co.', 'info@medsupply.com', '9876543210'),
('SUP002', 'PharmaCare', 'contact@pharmacare.com', '9876543211'),
('SUP003', 'SafeGuard Ltd.', 'support@safeguard.com', '9876543212'),
('SUP004', 'MedEquip', 'sales@medequip.com', '9876543213'),
('SUP005', 'FirstAid Plus', 'orders@firstaidplus.com', '9876543214'),
('SUP006', 'Reckitt', 'service@reckitt.com', '9876543215');

-- ============================================================
-- TABLE: items
-- Stores all medical resource inventory
-- ============================================================
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    serial_number VARCHAR(50) UNIQUE,
    name VARCHAR(200) NOT NULL,
    category_id INT,
    category_name VARCHAR(100), -- For backward compatibility and easy access
    quantity INT NOT NULL DEFAULT 0,
    initial_quantity INT DEFAULT 0,
    unit VARCHAR(50) DEFAULT 'pcs',
    expiry_date DATE,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    supplier_id INT,
    supplier_name VARCHAR(200), -- For backward compatibility
    critical_level INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
);

-- Sample data for items (updated with serial numbers and mapping)
INSERT IGNORE INTO items (serial_number, name, category_name, quantity, initial_quantity, unit, expiry_date, price, supplier_name, critical_level) VALUES
('MD7', 'Paracetamol 500mg', 'Tablets', 250, 300, 'strips', '2026-12-31', 15.50, 'MedSupply Co.', 50),
('MD5', 'Amoxicillin 250mg', 'Tablets', 80, 100, 'strips', '2025-06-30', 45.00, 'PharmaCare', 40),
('MD6', 'Surgical Gloves (M)', 'PPE', 500, 600, 'pairs', '2027-03-15', 3.50, 'SafeGuard Ltd.', 100),
('MD4', 'Disposable Syringe 5ml', 'Syringes', 8, 50, 'pcs', '2026-09-20', 2.00, 'MedEquip', 20),
('MD2', 'N95 Mask', 'PPE', 150, 200, 'pcs', '2025-01-15', 25.00, 'SafeGuard Ltd.', 30),
('MD3', 'Bandage Roll 4inch', 'Bandages', 60, 100, 'rolls', '2027-01-10', 18.00, 'FirstAid Plus', 15),
('MD1', 'Dettol Antiseptic 100ml', 'Antiseptics', 5, 20, 'bottles', '2024-11-30', 55.00, 'Reckitt', 10);

-- ============================================================
-- TABLE: sales
-- Tracks every item issued / consumed
-- ============================================================
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    quantity_sold INT NOT NULL,
    total_amount DECIMAL(10, 2) DEFAULT 0.00,
    issued_to VARCHAR(200),
    sale_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Sample sales data
INSERT IGNORE INTO sales (item_id, quantity_sold, total_amount, issued_to, sale_date) VALUES
(1, 10, 155.00, 'Ward A', '2026-03-20'),
(3, 50, 175.00, 'OT Department', '2026-03-21'),
(2, 5, 225.00, 'Emergency', '2026-03-22'),
(8, 20, 240.00, 'ICU', '2026-03-23'),
(6, 15, 270.00, 'General Ward', '2026-03-24');

