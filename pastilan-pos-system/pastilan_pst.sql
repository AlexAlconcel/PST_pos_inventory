-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Updated with CREATE DATABASE and USE statement
--

CREATE DATABASE IF NOT EXISTS `pastilan_pst`;
USE `pastilan_pst`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
 /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
 /*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
 /*!40101 SET NAMES utf8mb4 */;

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `low_stock_threshold` int(11) DEFAULT 5,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `quantity`, `price`, `expiry_date`, `supplier`, `low_stock_threshold`, `created_at`, `updated_at`) VALUES
(1, 'Iced Coffee', 'Coffee', 50, 45.00, NULL, NULL, 10, '2025-11-30 02:07:37', '2025-11-30 02:07:37'),
(2, 'Biscuit Pack', 'Biscuit', 40, 25.00, NULL, NULL, 15, '2025-11-30 02:07:37', '2025-11-30 02:07:37'),
(3, 'Candy Mix', 'Candy', 60, 20.00, NULL, NULL, 20, '2025-11-30 02:07:37', '2025-11-30 02:07:37'),
(4, 'Coke 1.5L', 'Drinks', 35, 65.00, NULL, NULL, 10, '2025-11-30 02:07:37', '2025-11-30 02:07:37'),
(5, 'Chip Bag', 'Junk Food', 55, 30.00, NULL, NULL, 15, '2025-11-30 02:07:37', '2025-11-30 02:07:37'),
(6, 'Dish Soap', 'Dishwashing Soap', 1, 150.00, NULL, NULL, 5, '2025-11-30 02:07:37', '2025-11-30 03:10:37'),
(7, 'asd', 'Drinks', 123, 123.00, '0000-00-00', '', 5, '2025-11-30 02:47:44', '2025-11-30 02:47:44'),
(8, 'asdasd', 'Coffee', 123, 123.00, '0000-00-00', '', 5, '2025-11-30 13:33:17', '2025-11-30 13:33:17');

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `invoice_no` varchar(20) NOT NULL,
  `cashier_id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_type` enum('cash','card','check') DEFAULT 'cash',
  `payment_amount` decimal(10,2) NOT NULL,
  `change_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `invoice_no`, `cashier_id`, `customer_name`, `total_amount`, `payment_type`, `payment_amount`, `change_amount`, `created_at`) VALUES
(1, 'INV-001', 1, NULL, 120.00, 'cash', 120.00, 0.00, '2025-11-25 21:46:55'),
(2, 'INV-002', 2, NULL, 85.00, 'cash', 100.00, 15.00, '2025-11-27 21:46:55'),
(3, 'INV-003', 1, NULL, 65.00, 'card', 65.00, 0.00, '2025-11-29 21:46:55');

--
-- Table structure for table `sales_items`
--

CREATE TABLE `sales_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_items`
--

INSERT INTO `sales_items` (`id`, `sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 2, 45.00, 90.00),
(2, 1, 2, 1, 25.00, 25.00),
(3, 1, 3, 1, 20.00, 20.00),
(4, 2, 4, 1, 65.00, 65.00),
(5, 2, 5, 1, 30.00, 30.00),
(6, 3, 1, 1, 45.00, 45.00),
(7, 3, 3, 1, 20.00, 20.00);

--
-- Table structure for table `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty_change` int(11) NOT NULL,
  `reason` varchar(100) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_adjustments`
--

INSERT INTO `stock_adjustments` (`id`, `product_id`, `qty_change`, `reason`, `user_id`, `created_at`) VALUES
(1, 6, -19, 'Restock', 3, '2025-11-30 03:10:37');

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','cashier') DEFAULT 'cashier',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$VYQxHtG8LvKQ8VLvKQk7J.mVpJxYmTZKYvVYvCxYvCxYvCxYvCxYm', 'admin', '2025-11-30 02:07:37'),
(2, 'cashier1', '$2y$10$K8gvDVhvUAeJ4jMKNmBv6eyQHKlKwMKxKnH3.2c9W2Hv9xZ.C4rKi', 'cashier', '2025-11-30 02:07:37'),
(3, 'admin11', '$2y$10$BC67FbrOBODR0KZ9yVvpbOE7FFgAq5CLyHKA4/eykdBnNcEV0tsTy', 'admin', '2025-11-30 02:07:59');

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `cashier_id` (`cashier_id`);

--
-- Indexes for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for tables
--

ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `sales_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

ALTER TABLE `stock_adjustments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints
--

ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`);

ALTER TABLE `sales_items`
  ADD CONSTRAINT `sales_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `sales_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

ALTER TABLE `stock_adjustments`
  ADD CONSTRAINT `stock_adjustments_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_adjustments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
 /*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
 /*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
