-- Food Delivery App Database Schema
-- Run this SQL to create the database and tables

CREATE DATABASE IF NOT EXISTS food_delivery_db;
USE food_delivery_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255),
    role ENUM('user', 'admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50),
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Restaurants table
CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    image VARCHAR(255),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    rating DECIMAL(2,1) DEFAULT 0,
    review_count INT DEFAULT 0,
    delivery_time VARCHAR(50),
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    is_open TINYINT(1) DEFAULT 1,
    cuisines TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Foods table
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2),
    image VARCHAR(255),
    category_id INT,
    restaurant_id INT,
    rating DECIMAL(2,1) DEFAULT 0,
    review_count INT DEFAULT 0,
    is_popular TINYINT(1) DEFAULT 0,
    is_special TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE SET NULL
);

-- Add-ons table
CREATE TABLE IF NOT EXISTS add_ons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'on_the_way', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_address TEXT NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    coupon_code VARCHAR(50),
    delivery_person_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    delivered_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    food_name VARCHAR(100) NOT NULL,
    food_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    add_ons_json TEXT,
    special_instructions TEXT,
    item_total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);

-- Coupons table
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2),
    usage_limit INT,
    used_count INT DEFAULT 0,
    start_date DATE,
    end_date DATE,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_id INT,
    restaurant_id INT,
    order_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- Delivery persons table
CREATE TABLE IF NOT EXISTS delivery_persons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    image VARCHAR(255),
    rating DECIMAL(2,1) DEFAULT 0,
    is_available TINYINT(1) DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User favorites table
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, food_id)
);

-- Insert sample data
INSERT INTO categories (name, icon) VALUES 
('Burgers', 'burger'),
('Pizza', 'pizza'),
('Noodles', 'noodles'),
('Desserts', 'desserts'),
('Drinks', 'drinks'),
('Salads', 'salads');

INSERT INTO restaurants (name, address, rating, review_count, delivery_time, delivery_fee, cuisines) VALUES 
('Burger King', '123 Main St', 4.5, 256, '20-30 min', 0, 'Fast Food, American'),
('Pizza Hut', '456 Oak Ave', 4.7, 312, '25-35 min', 2.99, 'Italian, Pizza'),
('KFC', '789 Pine Rd', 4.4, 189, '15-25 min', 0, 'Fast Food, American'),
('Subway', '321 Elm St', 4.3, 145, '10-20 min', 1.99, 'Sandwiches, Healthy'),
('Starbucks', '654 Maple Dr', 4.6, 278, '10-15 min', 0, 'Coffee, Beverages');

INSERT INTO foods (name, description, price, discount_price, category_id, restaurant_id, rating, review_count, is_popular, is_special) VALUES 
('Classic Cheese Burger', 'Juicy beef patty with melted cheddar cheese, fresh lettuce, tomatoes, and our special sauce', 8.99, NULL, 1, 1, 4.8, 128, 1, 0),
('Double Bacon Burger', 'Two beef patties with crispy bacon, cheese, and all the fixings', 12.99, 10.99, 1, 1, 4.9, 95, 1, 1),
('Pepperoni Pizza', 'Classic pepperoni pizza with mozzarella cheese and tomato sauce', 14.99, NULL, 2, 2, 4.7, 156, 1, 0),
('Margherita Pizza', 'Fresh tomatoes, mozzarella, and basil on a thin crust', 12.99, NULL, 2, 2, 4.6, 89, 0, 1),
('Chicken Noodle Soup', 'Warm and comforting chicken noodle soup', 6.99, NULL, 3, 4, 4.5, 67, 0, 0),
('Chocolate Brownie', 'Rich and fudgy chocolate brownie with vanilla ice cream', 5.99, NULL, 4, 1, 4.8, 112, 1, 1),
('Caesar Salad', 'Crisp romaine lettuce with parmesan cheese and croutons', 7.99, 6.99, 6, 4, 4.4, 78, 0, 0),
('Iced Latte', 'Smooth espresso with cold milk over ice', 4.99, NULL, 5, 5, 4.7, 234, 1, 0);

INSERT INTO add_ons (food_id, name, price) VALUES 
(1, 'Extra Cheese', 1.50),
(1, 'Bacon', 2.00),
(1, 'Avocado', 1.50),
(1, 'Jalapenos', 0.75),
(2, 'Extra Patty', 3.00),
(2, 'Extra Bacon', 2.00),
(3, 'Extra Cheese', 2.00),
(3, 'Mushrooms', 1.50);

INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, start_date, end_date) VALUES 
('WELCOME10', 'percentage', 10, 15.00, 5.00, 100, '2024-01-01', '2024-12-31'),
('SAVE5', 'fixed', 5, 25.00, NULL, 50, '2024-01-01', '2024-12-31'),
('FREESHIP', 'fixed', 2.99, 20.00, NULL, NULL, '2024-01-01', '2024-12-31');

INSERT INTO delivery_persons (name, phone, rating) VALUES 
('John Smith', '+1234567890', 4.9),
('Jane Doe', '+1234567891', 4.8),
('Mike Johnson', '+1234567892', 4.7);

-- Create default admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@foodexpress.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
