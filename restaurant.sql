-- Restaurant Management System SQL Dump
-- Database: restaurant_db

CREATE DATABASE IF NOT EXISTS `restaurant_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `restaurant_db`;

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `bills`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Owner', 'Cook', 'Order Taker', 'Attendant') NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default users
INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`) VALUES
(1, 'Tharun S (Owner)', 'tharun6378', '$2y$10$9ULDtSdLLnqfUwOMjbKWp.i4SJrOe1IVTuHY5tQtOeZyey1ZeDA9W', 'Owner'),
(2, 'Chef Suresh (Cook)', 'cook', '$2y$10$rkE3HciBYsdkflXOT3rS.OcF.Hh4U.VcEjl0xX879q6Nclx.cWOAG', 'Cook'),
(3, 'Ravi Kumar (Order Taker)', 'ordertaker', '$2y$10$rkE3HciBYsdkflXOT3rS.OcF.Hh4U.VcEjl0xX879q6Nclx.cWOAG', 'Order Taker');

-- --------------------------------------------------------
-- Table structure for `menu_items`
-- --------------------------------------------------------

CREATE TABLE `menu_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `image` VARCHAR(255) NOT NULL DEFAULT 'default_food.jpg',
  `price` DECIMAL(10,2) NOT NULL,
  `availability` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Indian Food Menu
INSERT INTO `menu_items` (`id`, `name`, `category`, `description`, `image`, `price`, `availability`) VALUES
(1, 'Idli', 'South Indian', 'Steamed soft rice cakes served with fresh coconut chutney & sambar', 'idli.png', 40.00, 1),
(2, 'Vada', 'South Indian', 'Crispy fried lentil doughnuts served with spicy sambar', 'vada.png', 35.00, 1),
(3, 'Masala Dosa', 'South Indian', 'Crispy thin rice crepe filled with spiced potato masala', 'dosa.png', 80.00, 1),
(4, 'Paneer Butter Masala', 'Main Course', 'Rich & creamy cottage cheese cubes cooked in buttery tomato gravy', 'paneer.png', 220.00, 1),
(5, 'Veg Biryani', 'Biryani', 'Aromatic basmati rice layered with fresh garden vegetables and exotic spices', 'vegbiryani.png', 180.00, 1),
(6, 'Chicken Biryani', 'Biryani', 'Royal Hyderabadi chicken dum biryani cooked with saffron and spices', 'chickenbiryani.png', 250.00, 1),
(7, 'Tea', 'Beverages', 'Hot Indian masala chai brewed with fresh ginger and cardamom', 'tea.png', 20.00, 1),
(8, 'Coffee', 'Beverages', 'Authentic frothy South Indian filter coffee in traditional style', 'coffee.png', 30.00, 1),
(9, 'Gulab Jamun', 'Desserts', 'Soft melt-in-mouth milk dumplings soaked in cardamom sugar syrup', 'gulabjamun.png', 50.00, 1);

-- --------------------------------------------------------
-- Table structure for `orders`
-- --------------------------------------------------------

CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(20) NOT NULL UNIQUE,
  `table_number` INT NOT NULL,
  `order_taker_id` INT NOT NULL,
  `status` ENUM('Pending', 'Preparing', 'Ready', 'Served', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_taker_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Sample Orders
INSERT INTO `orders` (`id`, `order_number`, `table_number`, `order_taker_id`, `status`, `total_amount`, `created_at`) VALUES
(1, 'ORD-1001', 4, 3, 'Served', 330.00, NOW() - INTERVAL 2 HOUR),
(2, 'ORD-1002', 2, 3, 'Preparing', 430.00, NOW() - INTERVAL 20 MINUTE),
(3, 'ORD-1003', 7, 3, 'Pending', 170.00, NOW() - INTERVAL 5 MINUTE);

-- --------------------------------------------------------
-- Table structure for `order_items`
-- --------------------------------------------------------

CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_item_id` INT NOT NULL,
  `item_name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `item_name`, `price`, `quantity`, `subtotal`) VALUES
-- Order 1 items
(1, 1, 6, 'Chicken Biryani', 250.00, 1, 250.00),
(2, 1, 3, 'Masala Dosa', 80.00, 1, 80.00),
-- Order 2 items
(3, 2, 4, 'Paneer Butter Masala', 220.00, 1, 220.00),
(4, 2, 5, 'Veg Biryani', 180.00, 1, 180.00),
(5, 2, 8, 'Coffee', 30.00, 1, 30.00),
-- Order 3 items
(6, 3, 1, 'Idli', 40.00, 2, 80.00),
(7, 3, 2, 'Vada', 35.00, 2, 70.00),
(8, 3, 7, 'Tea', 20.00, 1, 20.00);

-- --------------------------------------------------------
-- Table structure for `bills`
-- --------------------------------------------------------

CREATE TABLE `bills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL UNIQUE,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL,
  `payment_status` ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
  `payment_method` ENUM('Cash', 'Card', 'UPI') DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `bills` (`id`, `order_id`, `total_amount`, `tax_amount`, `grand_total`, `payment_status`, `payment_method`, `created_at`) VALUES
(1, 1, 330.00, 16.50, 346.50, 'Paid', 'UPI', NOW() - INTERVAL 1 HOUR),
(2, 2, 430.00, 21.50, 451.50, 'Unpaid', NULL, NOW() - INTERVAL 20 MINUTE),
(3, 3, 170.00, 8.50, 178.50, 'Unpaid', NULL, NOW() - INTERVAL 5 MINUTE);
