-- Create Database (if not exists)
CREATE DATABASE IF NOT EXISTS `luxury_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `luxury_db`;

-- 1. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `site_name` VARCHAR(255) NOT NULL DEFAULT 'Rabbani Zone',
    `site_email` VARCHAR(255) NOT NULL DEFAULT 'rabbaniabdullah333@gmail.com',
    `site_phone` VARCHAR(50) NOT NULL DEFAULT '+1 (800) 123-4567',
    `site_address` TEXT DEFAULT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT '$',
    `stripe_public_key` VARCHAR(255) DEFAULT NULL,
    `stripe_secret_key` VARCHAR(255) DEFAULT NULL,
    `paypal_client_id` VARCHAR(255) DEFAULT NULL,
    `meta_title` VARCHAR(255) NOT NULL DEFAULT 'Rabbani Zone - Premium Luxury Timepieces & High Jewelry',
    `meta_description` TEXT DEFAULT NULL,
    `robots_txt` TEXT DEFAULT NULL,
    `theme_settings` JSON DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Banners Table
CREATE TABLE IF NOT EXISTS `banners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `subtitle` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `link_url` VARCHAR(255) DEFAULT '#',
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Videos Table
CREATE TABLE IF NOT EXISTS `videos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `video_path` VARCHAR(255) NOT NULL,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `image_path` VARCHAR(255) DEFAULT NULL,
    `sort_order` INT DEFAULT 0,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Products Table
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `brand` VARCHAR(100) DEFAULT 'Rabbani Zone',
    `short_description` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `discount` INT DEFAULT 0,
    `sale_price` DECIMAL(10,2) DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `gallery_images` TEXT DEFAULT NULL COMMENT 'JSON array of file paths',
    `video_path` VARCHAR(255) DEFAULT NULL,
    `stock` INT NOT NULL DEFAULT 10,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_trending` TINYINT(1) DEFAULT 0,
    `is_best_seller` TINYINT(1) DEFAULT 0,
    `related_products` TEXT DEFAULT NULL COMMENT 'JSON array of related product IDs',
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'customer') DEFAULT 'customer',
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. User Sessions Table
CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `session_id` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(50) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `login_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `address` TEXT NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `country` VARCHAR(100) NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL, -- 'COD', 'Stripe', 'PayPal', 'JazzCash', 'EasyPaisa'
    `payment_status` ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    `order_status` ENUM('pending', 'approved', 'cancelled', 'shipped', 'delivered') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Order Items Table
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT DEFAULT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `quantity` INT NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. Contact Submissions Table
CREATE TABLE IF NOT EXISTS `contact_submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `status` ENUM('active', 'unsubscribed') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 12. Analytics Traffic Table
CREATE TABLE IF NOT EXISTS `analytics_traffic` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(50) DEFAULT NULL,
    `page_viewed` VARCHAR(255) DEFAULT NULL,
    `referrer` VARCHAR(255) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `session_id` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 13. Analytics Checkout Table
CREATE TABLE IF NOT EXISTS `analytics_checkout` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_id` VARCHAR(255) NOT NULL,
    `user_id` INT DEFAULT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `stage` ENUM('opened', 'abandoned', 'completed') DEFAULT 'opened',
    `order_id` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 14. Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `user_name` VARCHAR(255) NOT NULL,
    `rating` INT DEFAULT 5,
    `comment` TEXT NOT NULL,
    `status` ENUM('pending', 'approved') DEFAULT 'approved',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 15. Contact Submissions Table
CREATE TABLE IF NOT EXISTS `contact_submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 16. Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `status` ENUM('active', 'unsubscribed') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ==========================================
-- INSERT SEED DATA
-- ==========================================

-- Default Settings
INSERT INTO `settings` (`id`, `site_name`, `site_email`, `site_phone`, `site_address`, `currency`, `meta_title`, `meta_description`, `robots_txt`) VALUES
(1, 'Rabbani Zone', 'rabbaniabdullah333@gmail.com', '03477128889', 'Islamabad, Pakistan', '$', 'Rabbani Zone - Premium Luxury Timepieces & High Jewelry', 'Discover the finest collection of luxury Swiss watches and bespoke handcrafted diamond jewelry from Rabbani Zone.', 'User-agent: *\nDisallow: /admin/\nDisallow: /api/');

-- Default Users (Admin & Customer)
-- Admin Password is 'admin123' (hashed using PASSWORD_DEFAULT)
-- Customer Password is 'customer123'
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin@luxury.com', '$2y$10$U9vU6q33o1e93t6y08rY0OgY00m6W/T2s9hU.uIeYvC9h6c4dF5oW', 'admin', 'active'),
(2, 'Eleanor Vance', 'customer@luxury.com', '$2y$10$tM4T39B8Vsp6r.3vJbJgQen/gU2dZg7b4Ww0eN.qjG1vE8m/h6c1O', 'customer', 'active'),
(3, 'Rabbani Abdullah', 'rabbaniabdullah333@gmail.com', '$2y$10$9a0LVi1AuzSdWDtnNxpgHezqGaTz/D7iv461YHuImkfckTsU8ZyXO', 'admin', 'active');

-- Default Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image_path`, `sort_order`, `status`) VALUES
(1, 'Timepieces', 'timepieces', 'Masterpieces of horology representing Swiss engineering precision and luxury design.', 'uploads/categories/cat_timepieces.jpg', 1, 'active'),
(2, 'High Jewelry', 'high-jewelry', 'Exquisite necklaces, bracelets, and rings handcrafted with rare gems and gold.', 'uploads/categories/cat_jewelry.jpg', 2, 'active'),
(3, 'Leather Goods', 'leather-goods', 'Bespoke Italian leather luggage, wallets, and premium carryalls.', 'uploads/categories/cat_leather.jpg', 3, 'active');

-- Default Products
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `image_path`, `gallery_images`, `stock`, `is_featured`, `is_trending`, `is_best_seller`, `status`) VALUES
(1, 1, 'Chronograph Black Gold Special', 'chronograph-black-gold-special', 'DLC coated self-winding Swiss movements.', '<p>Standard DLC titanium case watch assembled by masters.</p>', 12500.00, 11800.00, 'uploads/products/watch1.jpg', '[]', 5, 1, 1, 0, 'active'),
(2, 1, 'Imperial Gold Tourbillon', 'imperial-gold-tourbillon', 'Skeletonized mechanical luxury watch.', '<p>Dual sapphire crystal tourbillon showing dynamic mechanics.</p>', 45000.00, NULL, 'uploads/products/watch2.jpg', '[]', 2, 1, 0, 1, 'active'),
(3, 2, 'Diamond Eternity Band', 'diamond-eternity-band', 'Continuous brilliant-cut VVS1 diamond ring.', '<p>Polished 5.2 carat diamond eternity setting.</p>', 8900.00, 8500.00, 'uploads/products/ring1.jpg', '[]', 10, 0, 1, 1, 'active'),
(4, 2, 'Gold Cascade Earrings', 'gold-cascade-earrings', '18k yellow gold woven chandelier earrings.', '<p>Features teardrop diamonds that sway with movement.</p>', 6200.00, NULL, 'uploads/products/earrings1.jpg', '[]', 4, 1, 0, 0, 'active'),
(5, 3, 'Savoy Duffle Bag', 'savoy-duffle-bag', 'Fine full-grain Italian travel duffle bag.', '<p>Calfskin leather travel duffle featuring gold zippers.</p>', 3200.00, 2900.00, 'uploads/products/bag1.jpg', '[]', 8, 0, 0, 1, 'active'),
(6, 1, 'Vanguard GMT Master', 'vanguard-gmt-master', 'Dual-timezone self-winding watch with ceramic bezel.', '<p>A classic traveler watch with precision mechanical caliber complications.</p>', 14200.00, NULL, 'uploads/products/watch3.jpg', '[]', 6, 1, 1, 0, 'active'),
(7, 1, 'Monarch Skeleton Automatic', 'monarch-skeleton-automatic', 'Exquisite skeletonized dial showcasing mechanics in motion.', '<p>Observe mechanical gear meshes and springs under crystal glass casing.</p>', 22500.00, NULL, 'uploads/products/watch4.jpg', '[]', 3, 0, 1, 1, 'active'),
(8, 1, 'Royal Oak Diamond Edition', 'royal-oak-diamond-edition', 'Full diamond-encrusted bezel with mechanical movement.', '<p>Certified brilliant-cut diamonds paved into solid platinum links.</p>', 55000.00, 49900.00, 'uploads/products/watch5.jpg', '[]', 2, 1, 0, 1, 'active'),
(9, 1, 'Heritage Dress Classic', 'heritage-dress-classic', 'Slim rose gold case timepiece on alligator leather strap.', '<p>Elegant slim timepiece for black tie events and minimalist preferences.</p>', 9500.00, NULL, 'uploads/products/watch6.jpg', '[]', 12, 0, 0, 0, 'active'),
(10, 1, 'Aero-Sport Titanium Chrono', 'aero-sport-titanium-chrono', 'Lightweight brushed titanium chronograph case.', '<p>Dynamic tachymeter dial built to withstand extreme pressure environments.</p>', 11000.00, NULL, 'uploads/products/watch7.jpg', '[]', 5, 1, 1, 0, 'active'),
(11, 2, 'Classic Gold Cufflinks', 'classic-gold-cufflinks', 'Polished 18k gold custom cufflinks featuring center diamonds.', '<p>A subtle statement of class. Custom gold structure set with baguette stones.</p>', 1200.00, NULL, 'uploads/products/cufflinks1.jpg', '[]', 15, 0, 0, 0, 'active'),
(12, 2, 'Emerald Halo Ring', 'emerald-halo-ring', 'Exquisite Colombian emerald surrounded by a diamond halo.', '<p>A deep green emerald highlighted by circular round brilliant gems.</p>', 18500.00, NULL, 'uploads/products/ring2.jpg', '[]', 3, 1, 1, 0, 'active'),
(13, 2, 'Sapphire Drop Necklace', 'sapphire-drop-necklace', 'Rare blue sapphire drop pendant on solid platinum chain.', '<p>Certified natural sapphire drops presenting spectacular blue fire refraction.</p>', 24000.00, NULL, 'uploads/products/necklace1.jpg', '[]', 2, 0, 1, 1, 'active'),
(14, 2, 'Gold Woven Cuff Bracelet', 'gold-woven-cuff-bracelet', 'Thick woven band of solid 18k yellow gold.', '<p>Fine gold wire woven by custom Italian jewelers into a cuff bracelet.</p>', 7800.00, NULL, 'uploads/products/bracelet1.jpg', '[]', 7, 0, 0, 0, 'active'),
(15, 2, 'Platinum Tennis Bracelet', 'platinum-tennis-bracelet', 'Classic single row of brilliant diamonds in platinum.', '<p>Meticulously aligned brilliant cut diamonds totaling 7 carats weight.</p>', 15500.00, 14900.00, 'uploads/products/bracelet2.jpg', '[]', 4, 1, 0, 1, 'active'),
(16, 2, 'Ruby Solitaire Pendant', 'ruby-solitaire-pendant', 'Oval ruby solitaire set in micro-pave diamond bail.', '<p>Rich red natural ruby drop dangling from white gold link chain.</p>', 5400.00, NULL, 'uploads/products/pendant1.jpg', '[]', 9, 0, 0, 0, 'active'),
(17, 3, 'Savoy Leather Briefcase', 'savoy-leather-briefcase', 'Sleek professional lock briefcase in black calfskin.', '<p>Solid brass hardware lock briefcase with compartments for device assets.</p>', 2800.00, NULL, 'uploads/products/briefcase1.jpg', '[]', 6, 0, 0, 1, 'active'),
(18, 3, 'Luxury Calfskin Wallet', 'luxury-calfskin-wallet', 'Thin bi-fold wallet featuring custom gold corners.', '<p>Tanned full grain leather cards wallet presenting premium edge lacquer.</p>', 450.00, NULL, 'uploads/products/wallet1.jpg', '[]', 20, 0, 0, 0, 'active'),
(19, 3, 'Bespoke Gold Buckle Belt', 'bespoke-gold-buckle-belt', 'Full grain leather belt with handcrafted solid gold buckle.', '<p>Polished solid gold belt lock buckled into black Italian leather straps.</p>', 650.00, NULL, 'uploads/products/belt1.jpg', '[]', 15, 0, 0, 0, 'active'),
(20, 3, 'Italian Suede Weekend Bag', 'italian-suede-weekend-bag', 'Rich tan suede carry-all travel weekend bag.', '<p>Supple suede leather duffle bag with gold-plated zipper alignments.</p>', 3500.00, NULL, 'uploads/products/bag2.jpg', '[]', 8, 0, 0, 1, 'active'),
(21, 3, 'Alligator Passport Sleeve', 'alligator-passport-sleeve', 'Handmade glazed alligator passport wallet.', '<p>Sleek exotic skin card and passport protector sleeve.</p>', 550.00, NULL, 'uploads/products/passport1.jpg', '[]', 11, 0, 0, 0, 'active'),
(22, 1, 'Cosmopolitan Chronograph', 'cosmopolitan-chronograph', 'Custom mechanical calendar timepiece.', '<p>Displays month, date, and moon phase parameters with high accuracy.</p>', 16800.00, NULL, 'uploads/products/watch8.jpg', '[]', 3, 1, 0, 0, 'active'),
(23, 2, 'Diamond Stud Earrings', 'diamond-stud-earrings', 'Solitaire VVS1 diamond studs claw-set in white gold.', '<p>Simple brilliant solitaire diamonds claw-set in 18k white gold.</p>', 4200.00, NULL, 'uploads/products/earrings2.jpg', '[]', 14, 0, 1, 0, 'active'),
(24, 3, 'Exotic Leather Handbag', 'exotic-leather-handbag', 'Rare texture custom handbag with gold hardware details.', '<p>Bespoke structure bag with internal compartments lined in premium suede.</p>', 8500.00, 7900.00, 'uploads/products/handbag1.jpg', '[]', 2, 1, 0, 1, 'active'),
(25, 1, 'Grand Master Perpetual Calendar', 'grand-master-perpetual-calendar', 'Perpetual calendar mechanical tourbillon masterpiece.', '<p>Our finest mechanical creation. Platinum casing housing tourbillon complications.</p>', 75000.00, NULL, 'uploads/products/watch9.jpg', '[]', 1, 1, 1, 1, 'active');

-- Default Banners
INSERT INTO `banners` (`id`, `title`, `subtitle`, `image_path`, `link_url`, `status`, `sort_order`) VALUES
(1, 'Timeless Luxury Reimagined', 'Discover our exclusive range of Swiss watches and custom 18k gold jewelry.', 'uploads/banners/banner1.jpg', 'shop.php', 'active', 1),
(2, 'The Art of Jewelry', 'Bespoke diamond pieces handcrafted to last for generations.', 'uploads/banners/banner2.jpg', 'shop.php?category=high-jewelry', 'active', 2);

-- Default Videos
INSERT INTO `videos` (`id`, `title`, `video_path`, `status`, `sort_order`) VALUES
(1, 'AURA Brand Showcase', 'uploads/videos/promo.mp4', 'active', 1);

-- Default Reviews
INSERT INTO `reviews` (`id`, `product_id`, `user_name`, `rating`, `comment`) VALUES
(1, 1, 'Julianne M.', 5, 'An absolute masterpiece. The contrast of the matte black case with the gold detailing is even more stunning in person.'),
(2, 3, 'Victor K.', 5, 'Bought this for my wife for our anniversary. The sparkle is incredible, and the setting feels highly secure. Exceptional service.'),
(3, 5, 'Alexander S.', 4, 'Top-tier leather quality. The gold-plated zippers slide smoothly. Perfect for weekend getaways.');
