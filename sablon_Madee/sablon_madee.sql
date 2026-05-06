-- ============================================================
-- sablon_madee.sql
-- Database Lengkap untuk MADE U DESAIN - Sistem Sablon
-- Import via phpMyAdmin atau jalankan: mysql -u root -p < sablon_madee.sql
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Buat & Pilih Database
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `sablon_madee`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `sablon_madee`;

-- ------------------------------------------------------------
-- Tabel: users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','kasir') DEFAULT 'kasir',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: categories
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: customers
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL,
  `phone`      VARCHAR(20),
  `address`    TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: designs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `designs`;
CREATE TABLE `designs` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(150) NOT NULL,
  `description` TEXT,
  `image_path`  VARCHAR(255),
  `extra_price` DECIMAL(12,2) DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: products
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT,
  `name`        VARCHAR(150) NOT NULL,
  `price`       DECIMAL(12,2) NOT NULL DEFAULT 0,
  `stock`       INT NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: stock_logs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `stock_logs`;
CREATE TABLE `stock_logs` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `type`       ENUM('in','out') NOT NULL,
  `qty`        INT NOT NULL,
  `note`       VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: transactions
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `transaction_items`;
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
  `user_id`        INT,
  `customer_id`    INT,
  `total`          DECIMAL(14,2) NOT NULL DEFAULT 0,
  `payment_method` ENUM('cash','transfer') DEFAULT 'cash',
  `status`         ENUM('paid','pending','cancel') DEFAULT 'paid',
  `note`           TEXT,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)     ON DELETE SET NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: transaction_items
-- ------------------------------------------------------------
CREATE TABLE `transaction_items` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` INT NOT NULL,
  `product_id`     INT,
  `design_id`      INT,
  `size`           VARCHAR(10) DEFAULT 'M',
  `qty`            INT NOT NULL DEFAULT 1,
  `price`          DECIMAL(12,2) NOT NULL DEFAULT 0,
  `subtotal`       DECIMAL(14,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (`transaction_id`) REFERENCES `transactions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`)     REFERENCES `products`(`id`)     ON DELETE SET NULL,
  FOREIGN KEY (`design_id`)      REFERENCES `designs`(`id`)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Admin user (password: admin123)
-- Hash ini dibuat dengan PHP: password_hash('admin123', PASSWORD_DEFAULT)
-- Jika tidak bisa login, jalankan setup.php untuk membuat ulang hash
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES
(1, 'Administrator', 'admin@madee.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- CATATAN: Hash di atas adalah placeholder. 
-- WAJIB jalankan setup.php setelah import agar password di-hash ulang dengan benar!

-- Kategori
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Kaos',   'Produk kaos sablon'),
(2, 'Hoodie', 'Produk hoodie & sweater'),
(3, 'Polo',   'Produk polo shirt'),
(4, 'Topi',   'Produk topi & aksesoris');

-- Customer default
INSERT INTO `customers` (`id`, `name`, `phone`, `address`) VALUES
(1, 'Walk-in Customer', '', 'Tanpa alamat');

-- Produk awal
INSERT INTO `products` (`id`, `category_id`, `name`, `price`, `stock`) VALUES
(1, 1, 'Kaos Polos Cotton Combed 30s', 45000, 50),
(2, 1, 'Kaos Distro Premium',          75000, 30),
(3, 2, 'Hoodie Fleece Tebal',          150000, 20),
(4, 3, 'Polo Shirt Pique',             85000, 25),
(5, 4, 'Topi Baseball',                55000, 40);

-- ============================================================
-- SELESAI
-- Setelah import, jalankan: http://localhost/sablon_madee/setup.php
-- untuk memastikan password admin di-hash ulang dengan benar.
-- Login: admin@madee.com / admin123
-- ============================================================
