-- ========================================================
-- PANGKALAN DATA AZZSTORE
-- Digunakan untuk Sistem Log Masuk, Pendaftaran, Profil & Pesanan
-- ========================================================

-- 1. Cipta Database baru jika belum ada
CREATE DATABASE IF NOT EXISTS `azzstore_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `azzstore_db`;

-- 2. Cipta Jadual 'users' untuk simpan data akaun pengguna
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(25) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `pin` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('member', 'admin') DEFAULT 'member',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Cipta Jadual 'orders' untuk simpan rekod pesanan (Cek Pesanan & Sejarah Transaksi)
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT(11) NULL,
    `customer_name` VARCHAR(100) NOT NULL,
    `customer_phone` VARCHAR(25) NOT NULL,
    `customer_email` VARCHAR(100) NULL,
    `service_name` VARCHAR(150) NOT NULL,
    `service_category` VARCHAR(50) DEFAULT 'General',
    `user_game_id` VARCHAR(100) NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_method` VARCHAR(50) DEFAULT 'Online Banking / E-Wallet',
    `status` ENUM('pending', 'processing', 'completed', 'success', 'refund', 'cancelled', 'cancel') DEFAULT 'pending',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_order_id` (`order_id`),
    INDEX `idx_phone` (`customer_phone`),
    INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Cipta Jadual 'service_packages' untuk pakej harga Starlight & Joki Rank
CREATE TABLE IF NOT EXISTS `service_packages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `page_slug` VARCHAR(50) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `display_title` VARCHAR(150) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `original_price` DECIMAL(10,2) NULL DEFAULT NULL,
    `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_page_slug` (`page_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Cipta Jadual 'flash_sales' untuk produk Flash Sale di Laman Utama
CREATE TABLE IF NOT EXISTS `flash_sales` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(180) NOT NULL,
    `price_now` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `price_was` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `stock_left` INT(11) NOT NULL DEFAULT 10,
    `progress_pct` INT(11) NOT NULL DEFAULT 75,
    `image_url` VARCHAR(500) NOT NULL,
    `target_url` VARCHAR(255) NOT NULL DEFAULT '#',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Cipta Jadual 'catalog_services' untuk Katalog Produk & Trending di Laman Utama
CREATE TABLE IF NOT EXISTS `catalog_services` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `subtitle` VARCHAR(150) NOT NULL DEFAULT 'Mobile Legends',
    `category` VARCHAR(50) NOT NULL DEFAULT 'mlbb',
    `image_url` VARCHAR(500) NOT NULL,
    `target_url` VARCHAR(255) NOT NULL DEFAULT '#',
    `is_trending` TINYINT(1) NOT NULL DEFAULT 0,
    `trending_region` VARCHAR(100) NULL DEFAULT NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_trending` (`is_trending`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Cipta Jadual 'password_resets' untuk pautan tetapan semula kata laluan melalui emel
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_token_hash` (`token_hash`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
