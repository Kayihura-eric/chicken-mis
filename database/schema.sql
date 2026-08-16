-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 16, 2026 at 02:18 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `chicken_mis`
--

-- --------------------------------------------------------

--
-- Table structure for table `capital`
--

CREATE TABLE `capital` (
  `id` int(11) NOT NULL,
  `initial_capital` decimal(15,2) NOT NULL,
  `current_balance` decimal(15,2) NOT NULL,
  `set_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `capital`
--

INSERT INTO `capital` (`id`, `initial_capital`, `current_balance`, `set_date`, `notes`, `user_id`, `created_at`) VALUES
(1, 5000000.00, 5000000.00, '2026-08-14', 'Starting Capital', 4, '2026-08-14 08:04:53');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `customer_name`, `phone`, `address`, `notes`, `created_at`) VALUES
(1, 'mucyo', '+250 791 376 376 343', 'Kigali, Rwanda', 'jsshshshshsgss', '2026-08-11 11:29:11'),
(2, 'king', '+250 791 376 376 343', 'Kigali, Rwanda', 'shddhdhdh hdhdh hdhdh hdhd', '2026-08-11 11:43:53'),
(3, 'Gad', '078832156', 'Kigali, Rwanda', 'hdhdh hdhdh hdhdh hdhd h', '2026-08-11 12:51:31');

-- --------------------------------------------------------

--
-- Table structure for table `daily_reports`
--

CREATE TABLE `daily_reports` (
  `id` int(11) NOT NULL,
  `report_date` date NOT NULL,
  `total_purchases` decimal(15,2) DEFAULT 0.00,
  `total_sales` decimal(15,2) DEFAULT 0.00,
  `total_expenses` decimal(15,2) DEFAULT 0.00,
  `total_payments_received` decimal(15,2) DEFAULT 0.00,
  `closing_stock` decimal(10,2) DEFAULT 0.00,
  `water_loss` decimal(10,2) DEFAULT 0.00,
  `profit_loss` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `is_edited` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `daily_reports`
--

INSERT INTO `daily_reports` (`id`, `report_date`, `total_purchases`, `total_sales`, `total_expenses`, `total_payments_received`, `closing_stock`, `water_loss`, `profit_loss`, `notes`, `is_edited`, `created_at`, `updated_at`) VALUES
(1, '2026-08-11', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '', 1, '2026-08-11 12:58:33', '2026-08-11 12:58:33');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `expense_date` date NOT NULL,
  `expense_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_method` enum('cash','mobile_money','loan') DEFAULT 'cash',
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `expense_date`, `expense_type`, `description`, `amount`, `payment_method`, `user_id`, `created_at`) VALUES
(1, '2026-08-14', 'Delivery', 'I paid bike for deliverying', 5000.00, 'mobile_money', 4, '2026-08-14 08:13:45');

-- --------------------------------------------------------

--
-- Table structure for table `farmer_suppliers`
--

CREATE TABLE `farmer_suppliers` (
  `id` int(11) NOT NULL,
  `farmer_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `expected_delivery_date` date NOT NULL,
  `expected_quantity` decimal(10,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','delivered','cancelled') DEFAULT 'pending',
  `reminder_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivered_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `farmer_suppliers`
--

INSERT INTO `farmer_suppliers` (`id`, `farmer_name`, `phone`, `expected_delivery_date`, `expected_quantity`, `notes`, `status`, `reminder_sent`, `created_at`, `delivered_at`) VALUES
(1, 'karihungu', '+250 795532174', '2026-08-11', 300.00, '', 'delivered', 0, '2026-08-11 14:38:55', '2026-08-12 05:55:43'),
(2, 'Mukunzi', '+250 791 376 376 343', '2026-08-28', 100.00, '300kg expected kgs', 'delivered', 0, '2026-08-12 05:54:21', '2026-08-12 06:05:50'),
(3, 'Mukunzi', '+250 791 376 376 343', '2026-08-25', 100.00, 'I expect about 100kgs between 25 and 27', 'pending', 0, '2026-08-13 20:09:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `date` date NOT NULL,
  `opening_stock` decimal(10,2) DEFAULT 0.00,
  `purchased_stock` decimal(10,2) DEFAULT 0.00,
  `sold_stock` decimal(10,2) DEFAULT 0.00,
  `closing_stock` decimal(10,2) DEFAULT 0.00,
  `water_loss` decimal(10,2) DEFAULT 0.00,
  `amount_lost` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `date`, `opening_stock`, `purchased_stock`, `sold_stock`, `closing_stock`, `water_loss`, `amount_lost`, `notes`, `created_at`, `updated_at`) VALUES
(1, '2026-08-14', 0.00, 0.00, 0.00, 0.00, 5.00, 15000.00, 'Kgs lost due to water loss', '2026-08-14 08:28:57', '2026-08-14 08:28:57'),
(2, '2026-08-16', 0.00, 0.00, 0.00, 0.00, 7.00, 21000.00, '7 kg lost due to water loss', '2026-08-16 09:38:10', '2026-08-16 09:38:10');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL,
  `payment_method` enum('cash','mobile_money','loan') DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `sale_id`, `customer_id`, `payment_date`, `amount_paid`, `payment_method`, `notes`, `user_id`, `created_at`) VALUES
(5, 4, 1, '2026-08-16', 300000.00, 'cash', NULL, 4, '2026-08-16 07:30:01'),
(6, 5, 3, '2026-08-16', 480000.00, 'mobile_money', NULL, 4, '2026-08-16 08:54:18'),
(7, 7, 2, '2026-08-16', 418200.00, 'cash', NULL, 4, '2026-08-16 08:59:12'),
(8, 6, 1, '2026-08-16', 70000.00, 'cash', 'paid', 4, '2026-08-16 09:37:05'),
(9, 8, 3, '2026-08-14', 332500.00, 'cash', NULL, 4, '2026-08-16 12:01:16');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `purchase_date` date NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`id`, `supplier_id`, `purchase_date`, `quantity_kg`, `price_per_kg`, `total_amount`, `notes`, `user_id`, `created_at`) VALUES
(1, 1, '2026-08-14', 100.00, 3000.00, 300000.00, 'Good to work with you', 4, '2026-08-14 08:06:32'),
(2, 1, '2026-08-16', 300.00, 3000.00, 900000.00, 'Bought on good price', 4, '2026-08-16 07:27:18');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sale_date` date NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) DEFAULT 0.00,
  `amount_remaining` decimal(15,2) DEFAULT 0.00,
  `payment_method` enum('cash','mobile_money','loan') DEFAULT 'cash',
  `payment_status` enum('paid','partial','unpaid') DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `customer_id`, `sale_date`, `quantity_kg`, `price_per_kg`, `total_amount`, `amount_paid`, `amount_remaining`, `payment_method`, `payment_status`, `notes`, `user_id`, `created_at`) VALUES
(4, 1, '2026-08-16', 100.00, 3500.00, 350000.00, 300000.00, 50000.00, 'cash', 'partial', 'Others will be paid in coming hours', 4, '2026-08-16 07:30:01'),
(5, 3, '2026-08-16', 150.00, 3200.00, 480000.00, 480000.00, 0.00, 'mobile_money', 'paid', 'All paid', 4, '2026-08-16 08:54:18'),
(6, 1, '2026-08-16', 20.00, 3500.00, 70000.00, 70000.00, 0.00, 'loan', 'paid', 'On loan', 4, '2026-08-16 08:56:59'),
(7, 2, '2026-08-16', 23.00, 3400.00, 78200.00, 78200.00, 0.00, 'cash', 'paid', 'All paid', 4, '2026-08-16 08:59:12'),
(8, 3, '2026-08-14', 95.00, 3500.00, 332500.00, 332500.00, 0.00, 'cash', 'paid', 'All paid', 4, '2026-08-16 12:01:16');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_phone`, `address`, `notes`, `created_at`) VALUES
(1, 'Eric', '0795532174', 'KG 123 St', 'This is a supplier from kagugu', '2026-08-11 10:56:02'),
(2, 'manzi', '07889912192', 'Kigali, Rwanda', 'manzi is good supplier he is kind', '2026-08-11 11:03:29'),
(3, 'mukunzi', '07889912192', 'Kigali, Rwanda', 'hfhfhf fhfh hfhfh fhhf', '2026-08-12 06:08:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `created_at`) VALUES
(4, 'admin', '$2y$10$kj3UZg/xKLdB458IV8t8oudCrF6nM69Wnl9DAZDR57kcvxuUUeh4G', 'Bob', 'admin@example.com', '2026-08-11 09:27:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `capital`
--
ALTER TABLE `capital`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer_phone` (`phone`);

--
-- Indexes for table `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_date` (`report_date`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_expense_date` (`expense_date`);

--
-- Indexes for table `farmer_suppliers`
--
ALTER TABLE `farmer_suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_farmer_delivery` (`expected_delivery_date`,`status`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_payment_date` (`payment_date`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_purchase_date` (`purchase_date`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_sale_date` (`sale_date`),
  ADD KEY `idx_sales_status` (`payment_status`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supplier_name` (`supplier_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `capital`
--
ALTER TABLE `capital`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `daily_reports`
--
ALTER TABLE `daily_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `farmer_suppliers`
--
ALTER TABLE `farmer_suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `capital`
--
ALTER TABLE `capital`
  ADD CONSTRAINT `capital_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
