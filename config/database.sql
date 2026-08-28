-- =====================================================
-- DryClean Pro Database Schema
-- Complete Setup Script
-- Run this SQL to setup the entire database
-- =====================================================

-- Create database
CREATE DATABASE IF NOT EXISTS dry_clean_db;
USE dry_clean_db;

-- =====================================================
-- DROP OLD TABLES (Optional - uncomment if starting fresh)
-- =====================================================
-- DROP TABLE IF EXISTS payments;
-- DROP TABLE IF EXISTS order_items;
-- DROP TABLE IF EXISTS orders;
-- DROP TABLE IF EXISTS blog_posts;
-- DROP TABLE IF EXISTS blog_categories;
-- DROP TABLE IF EXISTS online_customers;
-- DROP TABLE IF EXISTS customers;
-- DROP TABLE IF EXISTS services;
-- DROP TABLE IF EXISTS paystack_settings;
-- DROP TABLE IF EXISTS users;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- ONLINE CUSTOMERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS online_customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- CUSTOMERS TABLE (Walk-in Customers)
-- =====================================================
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- SERVICES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- ORDERS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    customer_user_id INT,
    user_id INT NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    due_date DATE,
    notes TEXT,
    status ENUM('received', 'washing', 'drying', 'ironing', 'ready', 'delivered') DEFAULT 'received',
    pickup_address TEXT,
    pickup_date DATE,
    pickup_time TIME,
    is_online_order TINYINT(1) DEFAULT 0,
    payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- ORDER ITEMS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    service_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- =====================================================
-- PAYMENTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    customer_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('online', 'cash', 'transfer', 'pos') DEFAULT 'transfer',
    payment_type ENUM('paystack', 'cash', 'transfer', 'pos', 'flutterwave') DEFAULT 'transfer',
    transaction_reference VARCHAR(100),
    status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    gateway_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- BLOG POSTS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(191) NOT NULL,
    slug VARCHAR(191) NOT NULL UNIQUE,
    content TEXT NOT NULL,
    image VARCHAR(191),
    author_id INT,
    status ENUM('draft', 'published') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- BLOG CATEGORIES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS blog_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- PAYSTACK SETTINGS TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS paystack_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- INSERT DEFAULT USERS
-- Password for all users: admin123
-- =====================================================

INSERT IGNORE INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@dryclean.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT IGNORE INTO users (name, email, password, role) VALUES 
('Staff User', 'staff@dryclean.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

INSERT IGNORE INTO users (name, email, password, role) VALUES 
('Demo Customer', 'customer@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT IGNORE INTO online_customers (user_id, phone, address, city) 
SELECT id, '08012345678', '123 Demo Street, Lagos', 'Lagos' FROM users WHERE email = 'customer@demo.com';

-- =====================================================
-- INSERT SAMPLE SERVICES
-- =====================================================

INSERT IGNORE INTO services (service_name, description, price) VALUES 
('Shirt', 'Regular shirt dry cleaning', 500.00),
('Trouser', 'Trouser dry cleaning', 600.00),
('Suit', 'Full suit dry cleaning', 2500.00),
('Jacket', 'Single jacket dry cleaning', 1200.00),
('Dress', 'Dress dry cleaning', 1500.00),
('Blouse', 'Blouse dry cleaning', 800.00),
('Skirt', 'Skirt dry cleaning', 700.00),
('Coat', 'Coat dry cleaning', 2000.00),
('Tie', 'Tie dry cleaning', 400.00),
('Scarf', 'Scarf dry cleaning', 350.00),
('Jeans', 'Jeans dry cleaning', 550.00),
('Sweater', 'Sweater dry cleaning', 750.00),
('Bed Sheet', 'Single bed sheet', 600.00),
('Duvet', 'Duvet dry cleaning', 2500.00),
('Curtains', 'Pair of curtains', 1500.00);

-- =====================================================
-- INSERT SAMPLE WALK-IN CUSTOMERS
-- =====================================================

INSERT IGNORE INTO customers (name, email, phone, address) VALUES 
('John Smith', 'john@example.com', '08012345678', '10 Lagos Street'),
('Mary Johnson', 'mary@example.com', '08023456789', '20 Abuja Avenue'),
('David Brown', 'david@example.com', '08034567890', '30 Port Harcourt Road'),
('Sarah Wilson', 'sarah@example.com', '08045678901', '40 Kano Street'),
('Michael Chen', 'michael@example.com', '08056789012', '50 Ibadan Lane');

-- =====================================================
-- INSERT SAMPLE BLOG DATA
-- =====================================================

INSERT IGNORE INTO blog_posts (title, slug, content, author_id, status) VALUES 
('Welcome to DryClean Pro', 'welcome-to-dryclean-pro', '<p>We are excited to offer you the best dry cleaning services in town. Our commitment to quality and customer satisfaction sets us apart.</p><p>With our new online booking system, you can now schedule pickups from the comfort of your home. Simply create an account, select your services, and we will take care of the rest.</p>', 1, 'published'),
('Tips for Caring for Your Suits', 'tips-for-caring-for-your-suits', '<p>Your suits deserve the best care. Here are some tips to keep them looking great:</p><ul><li>Hang your suits after wearing</li><li>Use a suit brush regularly</li><li>Dry clean only when necessary</li><li>Store in a breathable garment bag</li></ul>', 1, 'published'),
('Our New Express Service', 'our-new-express-service', '<p>We are proud to announce our new express service! Get your clothes cleaned and delivered within 24 hours.</p><p>Available for select items only. Contact us for more details.</p>', 1, 'published');

INSERT IGNORE INTO blog_categories (name, slug) VALUES 
('News', 'news'),
('Tips', 'tips'),
('Offers', 'offers');

INSERT IGNORE INTO paystack_settings (setting_key, setting_value) VALUES 
('paystack_public_key', 'pk_test_your_public_key_here'),
('paystack_secret_key', 'sk_test_your_secret_key_here'),
('paystack_callback_url', '/Dry_clean/customer/payment/callback.php');

-- =====================================================
-- INSERT SAMPLE ORDERS
-- =====================================================

INSERT IGNORE INTO orders (customer_id, user_id, total_price, due_date, notes, status, payment_status) VALUES 
(1, 2, 3600.00, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Handle with care', 'ready', 'paid'),
(2, 2, 2500.00, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '', 'washing', 'unpaid'),
(3, 2, 4100.00, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Urgent order', 'received', 'unpaid');

INSERT IGNORE INTO order_items (order_id, service_id, quantity, price) VALUES 
(1, 3, 1, 2500.00),
(1, 1, 2, 500.00),
(2, 4, 1, 1200.00),
(2, 5, 1, 1500.00),
(3, 3, 1, 2500.00),
(3, 2, 2, 600.00),
(3, 6, 1, 800.00);

INSERT IGNORE INTO payments (order_id, amount, payment_method, payment_type, status) VALUES 
(1, 3600.00, 'cash', 'cash', 'success');

-- =====================================================
-- SETUP COMPLETE
-- =====================================================

SELECT '========================================' AS '';
SELECT 'Database setup completed successfully!' AS status;
SELECT '========================================' AS '';
SELECT '' AS '';
SELECT 'DEFAULT LOGIN CREDENTIALS:' AS info;
SELECT '' AS '';
SELECT 'ADMIN:   admin@dryclean.com / admin123' AS admin;
SELECT 'STAFF:    staff@dryclean.com / admin123' AS staff;
SELECT 'CUSTOMER: customer@demo.com / admin123' AS customer;
SELECT '' AS '';
SELECT 'All passwords are: admin123' AS note;
