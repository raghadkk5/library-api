-- ============================================================
-- Library API - database export (MySQL / MariaDB)
-- Import with phpMyAdmin or:  mysql -u root -p library < library.sql
-- Create the database first:  CREATE DATABASE library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--
-- Demo accounts:
--   admin     phone 0900000001   password admin1234
--   borrower  phone 0900000002   password user1234
--
-- Merged schema: Zakia (users, orders, order_items) + Raghad (categories, books, favorites, notifications).
-- The `migrations` rows at the bottom mean `php artisan migrate` will not try
-- to create these tables again after importing this file.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`, `orders`, `books`, `personal_access_tokens`, `sessions`,
  `users`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'user',
  `location` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_phone_unique` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT 0,
  `price` decimal(8,2) NOT NULL,
  `description` text,
  `image` text,
  PRIMARY KEY (`id`),
  KEY `books_category_id_foreign` (`category_id`),
  CONSTRAINT `books_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `favorites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `book_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `favorites_user_id_book_id_unique` (`user_id`,`book_id`),
  KEY `favorites_book_id_foreign` (`book_id`),
  CONSTRAINT `favorites_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `order_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'preparing',
  `payment_status` varchar(255) NOT NULL DEFAULT 'unpaid',
  `location` varchar(255) NOT NULL,
  `payment_info` varchar(255) NOT NULL,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orders_status_index` (`status`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `book_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `return_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_book_id_foreign` (`book_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Demo data
-- ------------------------------------------------------------
INSERT INTO `users` (`id`,`name`,`phone`,`password`,`role`,`location`,`avatar`,`created_at`,`updated_at`) VALUES
(1,'Library Admin','0900000001','$2y$12$AmgkEODdcZV7Pe3cBk7bSuoSVeRcAOBnBEOwZ/BC0z69dY7bcwW7i','admin',NULL,NULL,'2026-12-26 21:00:00','2026-12-26 21:00:00'),
(2,'Test Borrower','0900000002','$2y$12$qX5qGe1Pdbg6TOzThtkO7eULokh6mbdWd9lfpXaQMnjr7o/2Y4wVO','user','Damascus, Mazzeh',NULL,'2026-12-26 21:00:00','2026-12-26 21:00:00');

INSERT INTO `categories` (`id`,`created_at`,`updated_at`,`name`) VALUES
(1,'2026-12-26 21:00:00','2026-12-26 21:00:00','Programming'),
(2,'2026-12-26 21:00:00','2026-12-26 21:00:00','History'),
(3,'2026-12-26 21:00:00','2026-12-26 21:00:00','Novels'),
(4,'2026-12-26 21:00:00','2026-12-26 21:00:00','Self-development');

INSERT INTO `books` (`id`,`created_at`,`updated_at`,`title`,`author`,`category_id`,`quantity`,`price`,`description`,`image`) VALUES
(1,'2026-12-26 21:00:00','2026-12-26 21:00:00','Clean Code','Robert C. Martin',1,10,25.00,'Sample book for testing.',NULL),
(2,'2026-12-26 21:00:00','2026-12-26 21:00:00','The Pragmatic Programmer','Andrew Hunt',1,8,30.00,'Sample book for testing.',NULL),
(3,'2026-12-26 21:00:00','2026-12-26 21:00:00','Sapiens','Yuval Noah Harari',2,11,18.50,'Sample book for testing.',NULL),
(4,'2026-12-26 21:00:00','2026-12-26 21:00:00','The Alchemist','Paulo Coelho',3,13,12.00,'Sample book for testing.',NULL),
(5,'2026-12-26 21:00:00','2026-12-26 21:00:00','Atomic Habits','James Clear',4,6,20.00,'Sample book for testing.',NULL);

INSERT INTO `orders` (`id`,`user_id`,`status`,`payment_status`,`location`,`payment_info`,`total_price`,`stock_deducted`,`created_at`,`updated_at`) VALUES
(1,2,'preparing','unpaid','Damascus, Mazzeh','Cash on delivery',85.00,0,'2026-12-26 21:00:00','2026-12-26 21:00:00'),
(2,2,'shipped','paid','Damascus, Mazzeh','Cash on delivery',18.50,1,'2026-12-26 21:00:00','2026-12-26 21:00:00'),
(3,2,'received','paid','Damascus, Mazzeh','Cash on delivery',24.00,1,'2026-12-26 21:00:00','2026-12-26 21:00:00');

INSERT INTO `order_items` (`id`,`order_id`,`book_id`,`quantity`,`unit_price`,`return_date`,`created_at`,`updated_at`) VALUES
(1,1,1,1,25.00,'2027-01-10','2026-12-26 21:00:00','2026-12-26 21:00:00'),
(2,1,2,2,30.00,'2027-01-10','2026-12-26 21:00:00','2026-12-26 21:00:00'),
(3,2,3,1,18.50,'2027-01-10','2026-12-26 21:00:00','2026-12-26 21:00:00'),
(4,3,4,2,12.00,'2027-01-10','2026-12-26 21:00:00','2026-12-26 21:00:00');

INSERT INTO `notifications` (`id`,`created_at`,`updated_at`,`user_id`,`title`,`type`,`body`,`is_read`,`order_id`) VALUES
(1,'2026-12-26 21:00:00','2026-12-26 21:00:00',1,'طلب استعارة جديد','new_order','قام Test Borrower بإنشاء طلب استعارة جديد رقم #1.',0,1),
(2,'2026-12-26 21:00:00','2026-12-26 21:00:00',1,'طلب استعارة جديد','new_order','قام Test Borrower بإنشاء طلب استعارة جديد رقم #2.',0,2),
(3,'2026-12-26 21:00:00','2026-12-26 21:00:00',1,'طلب استعارة جديد','new_order','قام Test Borrower بإنشاء طلب استعارة جديد رقم #3.',0,3);

INSERT INTO `migrations` (`migration`,`batch`) VALUES
('0001_01_01_000000_create_users_table',1),
('0001_01_01_000001_create_cache_table',1),
('0001_01_01_000002_create_jobs_table',1),
('2026_12_13_143628_create_personal_access_tokens_table',1),
('2026_12_13_151944_create_categories_table',1),
('2026_12_13_152004_create_books_table',1),
('2026_12_13_152030_create_favorites_table',1),
('2026_12_13_152046_create_notifications_table',1),
('2026_12_14_100001_create_orders_table',1),
('2026_12_14_100002_create_order_items_table',1);

SET FOREIGN_KEY_CHECKS = 1;
