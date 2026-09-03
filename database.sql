-- Pastilan (PST) POS System Database Schema
-- For small Filipino snack stalls

CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'cashier') DEFAULT 'cashier',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  price DECIMAL(10, 2) NOT NULL,
  image VARCHAR(255),
  expiry_date DATE,
  supplier VARCHAR(100),
  low_stock_threshold INT DEFAULT 5,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE sales (
  id INT PRIMARY KEY AUTO_INCREMENT,
  invoice_no VARCHAR(20) UNIQUE NOT NULL,
  cashier_id INT NOT NULL,
  customer_name VARCHAR(100) DEFAULT NULL,
  total_amount DECIMAL(10, 2) NOT NULL,
  tax DECIMAL(10, 2) DEFAULT 0,
  payment_type ENUM('cash', 'card', 'check') DEFAULT 'cash',
  payment_amount DECIMAL(10, 2) NOT NULL,
  change_amount DECIMAL(10, 2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cashier_id) REFERENCES users(id)
);

CREATE TABLE sales_items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10, 2) NOT NULL,
  subtotal DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE stock_adjustments (
  id INT PRIMARY KEY AUTO_INCREMENT,
  product_id INT NOT NULL,
  qty_change INT NOT NULL,
  reason VARCHAR(100),
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Sample Data
-- Updated admin password hash to match "admin123"
INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$VYQxHtG8LvKQ8VLvKQk7J.mVpJxYmTZKYvVYvCxYvCxYvCxYvCxYm', 'admin'),
('cashier1', '$2y$10$K8gvDVhvUAeJ4jMKNmBv6eyQHKlKwMKxKnH3.2c9W2Hv9xZ.C4rKi', 'cashier');

INSERT INTO products (name, category, quantity, price, low_stock_threshold) VALUES
('Iced Coffee', 'Coffee', 50, 45.00, 10),
('Biscuit Pack', 'Biscuit', 40, 25.00, 15),
('Candy Mix', 'Candy', 60, 20.00, 20),
('Coke 1.5L', 'Drinks', 35, 65.00, 10),
('Chip Bag', 'Junk Food', 55, 30.00, 15),
('Dish Soap', 'Dishwashing Soap', 20, 150.00, 5);
