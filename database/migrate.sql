-- Migration script for existing databases
-- Adds missing columns and tables

ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `sort_order` INT DEFAULT 0 AFTER `image_path`;
ALTER TABLE `banners` ADD COLUMN IF NOT EXISTS `description` TEXT DEFAULT NULL AFTER `subtitle`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `brand` VARCHAR(100) DEFAULT 'AURA' AFTER `slug`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `discount` INT DEFAULT 0 AFTER `price`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `related_products` TEXT DEFAULT NULL AFTER `is_best_seller`;

ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `theme_settings` JSON DEFAULT NULL AFTER `robots_txt`;

CREATE TABLE IF NOT EXISTS `contact_submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `status` ENUM('active', 'unsubscribed') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
