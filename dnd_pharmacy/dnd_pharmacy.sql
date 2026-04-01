
-- Create Database
CREATE DATABASE IF NOT EXISTS dnd_pharmacy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dnd_pharmacy;

-- Drop existing tables (for clean install)
DROP TABLE IF EXISTS inventory_log;
DROP TABLE IF EXISTS sales_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS users;

-- =====================================================
-- 1. USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100),
    role ENUM('admin', 'cashier') DEFAULT 'cashier',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_role (role)
);

-- =====================================================
-- 2. SUPPLIERS TABLE
-- =====================================================
CREATE TABLE suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
);

-- =====================================================
-- 3. PRODUCTS TABLE
-- =====================================================
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barcode VARCHAR(50) UNIQUE,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    price DECIMAL(10, 2) NOT NULL,
    cost_price DECIMAL(10, 2),
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT DEFAULT 10,
    supplier_id INT,
    expiry_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    INDEX idx_barcode (barcode),
    INDEX idx_category (category),
    INDEX idx_quantity (quantity)
);

-- =====================================================
-- 4. SALES TABLE (FIXED payment_method)
-- =====================================================
CREATE TABLE sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    cashier_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    amount_paid DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    change_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    payment_method ENUM('cash', 'card', 'Gcash', 'check') DEFAULT 'cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cashier_id) REFERENCES users(id),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_cashier_id (cashier_id),
    INDEX idx_created_at (created_at),
    INDEX idx_payment_method (payment_method)
);

-- =====================================================
-- 5. SALES ITEMS TABLE
-- =====================================================
CREATE TABLE sales_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_sale_id (sale_id),
    INDEX idx_product_id (product_id)
);

-- =====================================================
-- 6. INVENTORY LOG TABLE
-- =====================================================
CREATE TABLE inventory_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    quantity_before INT NOT NULL,
    quantity_after INT NOT NULL,
    action ENUM('sale', 'restock', 'adjustment', 'return') NOT NULL,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_product_id (product_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- INSERT DEMO DATA
-- =====================================================

-- Users (passwords: admin123, cashier123)
INSERT INTO users (username, password, email, full_name, role) VALUES
('admin', SHA2('admin123', 256), 'admin@dndpharmacy.com', 'System Administrator', 'admin'),
('cashier1', SHA2('cashier123', 256), 'cashier1@dndpharmacy.com', 'John Doe', 'cashier'),
('cashier2', SHA2('cashier123', 256), 'cashier2@dndpharmacy.com', 'Jane Smith', 'cashier');

-- Suppliers
INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES
('Health Plus Suppliers', 'Mr. Raj Kumar', '+63 912 345 6789', 'raj@healthplus.com', '123 Health Street, Manila'),
('Pharma Solutions Inc.', 'Ms. Sarah Lim', '+63 998 765 4321', 'sarah@pharmasol.com', '456 Medical Ave, Quezon City'),
('MediCorp Supplies', 'Mr. David Tan', '+63 917 123 4567', 'david@medicorp.com', '789 Pharma Road, Makati');

-- Products (8 demo products with stock)
INSERT INTO products (barcode, name, description, category, price, cost_price, quantity, reorder_level, supplier_id, expiry_date) VALUES
('PARA001', 'Paracetamol 500mg (10 tabs)', 'Pain reliever and fever reducer', 'Analgesics', 5.99, 3.00, 150, 20, 1, '2027-12-31'),
('IBUP002', 'Ibuprofen 200mg (10 tabs)', 'Anti-inflammatory pain reliever', 'Analgesics', 7.49, 4.00, 120, 20, 1, '2027-06-30'),
('COUGH003', 'Cough Syrup 100ml', 'Natural cough suppressant with honey', 'Cough & Cold', 8.99, 4.50, 80, 15, 2, '2027-03-31'),
('VITC004', 'Vitamin C 1000mg (30 tabs)', 'Immune system support', 'Vitamins', 12.99, 6.00, 200, 30, 1, '2028-01-31'),
('BAND005', 'Bandages (Box of 20)', 'Sterile adhesive bandages', 'First Aid', 3.49, 1.50, 300, 50, 2, '2028-12-31'),
('ANTI006', 'Antiseptic Lotion 100ml', 'Wound disinfectant', 'First Aid', 6.99, 3.50, 90, 20, 1, '2027-09-30'),
('ANTAC007', 'Antacid Tablets (20 tabs)', 'Relief from indigestion and heartburn', 'Digestive', 4.99, 2.50, 110, 15, 2, '2027-11-30'),
('SLEEP008', 'Sleep Aid Capsules (30 caps)', 'Natural sleep inducer with melatonin', 'Sleep', 11.49, 5.50, 60, 10, 3, '2027-08-31');

-- =====================================================
-- SAMPLE DATA VERIFICATION QUERIES
-- =====================================================
SELECT 'Database created successfully!' as status;
SELECT COUNT(*) as total_users FROM users;
SELECT COUNT(*) as total_products FROM products;
SELECT COUNT(*) as total_suppliers FROM suppliers;
SELECT name, price, quantity FROM products LIMIT 5;