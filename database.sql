-- StockGenius - Inventory Management System
-- built for learning purposes
-- has some AI features for stock predictions

CREATE DATABASE IF NOT EXISTS inventory_system;
USE inventory_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    sku VARCHAR(50) UNIQUE NOT NULL,
    category_id INT,
    description TEXT,
    cost_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 0,
    min_stock INT DEFAULT 10,
    max_stock INT DEFAULT 500,
    unit VARCHAR(20) DEFAULT 'piece',
    location VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Stock movements table
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    type ENUM('in', 'out') NOT NULL,
    quantity INT NOT NULL,
    reference VARCHAR(100),
    notes TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Default admin (password: admin123)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Aditya Admin', 'admin');

-- Categories for an electronics/office supply store
INSERT INTO categories (name, description) VALUES
('Electronics', 'Computers, phones, and electronic accessories'),
('Furniture', 'Office and home furniture items'),
('Stationery', 'Office stationery and paper products'),
('Groceries', 'Food and grocery items'),
('Appliances', 'Home and office appliances'),
('Clothing', 'Apparel and accessories');

-- Realistic products with Indian market prices
INSERT INTO products (name, sku, category_id, cost_price, selling_price, quantity, min_stock, max_stock, location) VALUES
('Dell Inspiron 15 Laptop', 'ELEC-001', 1, 35000.00, 45000.00, 50, 10, 100, 'Shelf A1'),
('HP Laptop 15s', 'ELEC-002', 1, 32000.00, 42000.00, 35, 8, 80, 'Shelf A1'),
('Logitech Wireless Mouse', 'ELEC-003', 1, 400.00, 800.00, 200, 20, 500, 'Shelf A2'),
('Cosmic Byte Keyboard', 'ELEC-004', 1, 1200.00, 2500.00, 80, 15, 200, 'Shelf A2'),
('LG 24" Monitor', 'ELEC-005', 1, 8000.00, 12000.00, 30, 5, 60, 'Shelf A3'),
('Boat Rockerz 450', 'ELEC-006', 1, 800.00, 1500.00, 60, 10, 150, 'Shelf A4'),
('TP-Link Router', 'ELEC-007', 1, 1200.00, 2200.00, 40, 8, 100, 'Shelf A4'),
('Canon Printer MG3620', 'ELEC-008', 1, 6000.00, 9500.00, 15, 5, 40, 'Shelf A5'),
('Logitech Webcam C920', 'ELEC-009', 1, 2500.00, 4500.00, 25, 5, 50, 'Shelf A5'),
('Samsung Galaxy M34', 'ELEC-010', 1, 12000.00, 16000.00, 45, 10, 100, 'Shelf A6'),

('Office Chair - Ergonomic', 'FURN-001', 2, 5000.00, 8000.00, 30, 5, 60, 'Floor 1'),
('Wooden Desk 4x2', 'FURN-002', 2, 3500.00, 5500.00, 20, 5, 40, 'Floor 1'),
('Bookshelf 5-tier', 'FURN-003', 2, 2500.00, 4000.00, 15, 3, 30, 'Floor 2'),
('Conference Table', 'FURN-004', 2, 12000.00, 18000.00, 5, 2, 10, 'Floor 2'),
('Filing Cabinet', 'FURN-005', 2, 3000.00, 4500.00, 12, 3, 25, 'Floor 3'),

('A4 Paper Ream - JK', 'STAT-001', 3, 200.00, 350.00, 100, 15, 300, 'Rack B1'),
('Ballpoint Pens (10pk)', 'STAT-002', 3, 50.00, 120.00, 150, 20, 400, 'Rack B1'),
('Sticky Notes Pack', 'STAT-003', 3, 30.00, 80.00, 200, 25, 500, 'Rack B2'),
('File Folders (25pk)', 'STAT-004', 3, 150.00, 280.00, 80, 10, 200, 'Rack B2'),
('Marker Set (12 colors)', 'STAT-005', 3, 180.00, 350.00, 60, 10, 150, 'Rack B3'),

('Rice Basmati 5kg', 'GROC-001', 4, 250.00, 320.00, 80, 20, 200, 'Store Room'),
('Toor Dal 1kg', 'GROC-002', 4, 120.00, 160.00, 100, 25, 300, 'Store Room'),
('Sunflower Oil 1L', 'GROC-003', 4, 100.00, 140.00, 120, 30, 400, 'Store Room'),
('Sugar 1kg', 'GROC-004', 4, 40.00, 55.00, 150, 30, 500, 'Store Room'),
('Tea Powder 250g', 'GROC-005', 4, 60.00, 90.00, 90, 20, 250, 'Store Room'),

('Havells Fan 1200mm', 'APPL-001', 5, 2500.00, 3800.00, 25, 5, 50, 'Showroom'),
('Philips Mixer Grinder', 'APPL-002', 5, 1800.00, 2800.00, 20, 5, 40, 'Showroom'),
('Prestige Pressure Cooker', 'APPL-003', 5, 1200.00, 1800.00, 30, 8, 60, 'Showroom'),
('Kent RO Water Purifier', 'APPL-004', 5, 8000.00, 12000.00, 10, 3, 25, 'Showroom'),
('Blue Star AC 1.5ton', 'APPL-005', 5, 28000.00, 38000.00, 8, 2, 15, 'Showroom'),

('Men\'s Cotton Shirt', 'CLTH-001', 6, 250.00, 500.00, 100, 15, 300, 'Rack C1'),
('Women\'s Kurti', 'CLTH-002', 6, 300.00, 650.00, 80, 10, 200, 'Rack C1'),
('Denim Jeans', 'CLTH-003', 6, 400.00, 800.00, 60, 10, 150, 'Rack C2'),
('Cotton Towel Set', 'CLTH-004', 6, 150.00, 300.00, 120, 20, 300, 'Rack C3'),
('Silk Scarf', 'CLTH-005', 6, 200.00, 450.00, 40, 8, 100, 'Rack C3');

-- some stock movement history for the AI to analyze
-- (added this to make the forecast feature actually work with real-ish data)
INSERT INTO stock_movements (product_id, type, quantity, reference, notes, user_id, created_at) VALUES
(1, 'in', 20, 'PO-001', 'restocked laptops', 1, '2026-06-05 10:00:00'),
(1, 'out', 8, 'INV-001', 'sold to Rajesh Traders', 1, '2026-06-10 14:30:00'),
(1, 'in', 15, 'PO-002', 'new batch from distributor', 1, '2026-07-02 09:15:00'),
(1, 'out', 12, 'INV-002', 'sold to Sharma Electronics', 1, '2026-07-15 11:45:00'),
(1, 'out', 5, 'INV-003', 'sold to Patil Enterprises', 1, '2026-08-01 16:00:00'),
(3, 'in', 100, 'PO-003', 'mouse bulk order', 1, '2026-06-20 10:00:00'),
(3, 'out', 45, 'INV-004', 'sold to multiple customers', 1, '2026-07-05 13:20:00'),
(3, 'out', 30, 'INV-005', 'sold to Desai Coaching', 1, '2026-08-10 15:30:00'),
(11, 'in', 15, 'PO-004', 'chairs from manufacturer', 1, '2026-06-25 11:00:00'),
(11, 'out', 6, 'INV-006', 'sold to Gupta office', 1, '2026-07-20 10:30:00'),
(16, 'in', 50, 'PO-005', 'paper reams wholesale', 1, '2026-07-01 09:00:00'),
(16, 'out', 25, 'INV-007', 'sold to Joshi Medical', 1, '2026-08-05 14:15:00');
