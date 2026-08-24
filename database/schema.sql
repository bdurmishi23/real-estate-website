-- Belvoir Realty database schema
-- Import with: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS `real_estate` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `real_estate`;

DROP TABLE IF EXISTS `saved_properties`;
DROP TABLE IF EXISTS `user_transactions`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `properties`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `user_id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('buyer','seller') NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `bio` text,
  `profile_pic` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `properties` (
  `property_id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(12,2) unsigned NOT NULL,
  `property_type` enum('Apartment','Villa','Land') NOT NULL,
  `transaction_type` enum('Sale','Rent') NOT NULL DEFAULT 'Sale',
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `zip_code` varchar(20) NOT NULL,
  `main_image` varchar(255) DEFAULT NULL,
  `bedrooms` tinyint unsigned DEFAULT '0',
  `bathrooms` tinyint unsigned DEFAULT '0',
  `sq_ft` int unsigned DEFAULT '0',
  `user_id` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('active','sold','rented') DEFAULT 'active',
  PRIMARY KEY (`property_id`),
  KEY `idx_property_type` (`property_type`),
  KEY `idx_transaction_type` (`transaction_type`),
  KEY `idx_city` (`city`),
  KEY `idx_state` (`state`),
  KEY `idx_price` (`price`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `properties_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `reviews` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `seller_id` int unsigned NOT NULL,
  `buyer_id` int unsigned NOT NULL,
  `rating` int DEFAULT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_reviews_seller` (`seller_id`),
  KEY `fk_reviews_buyer` (`buyer_id`),
  CONSTRAINT `fk_reviews_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_chk_1` CHECK ((`rating` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `saved_properties` (
  `saved_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `property_id` int unsigned NOT NULL,
  `saved_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text,
  PRIMARY KEY (`saved_id`),
  UNIQUE KEY `user_id` (`user_id`,`property_id`),
  KEY `fk_saved_properties_property` (`property_id`),
  CONSTRAINT `fk_saved_properties_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE,
  CONSTRAINT `saved_properties_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `user_transactions` (
  `transaction_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `buyer_name` varchar(150) DEFAULT NULL,
  `property_id` int unsigned NOT NULL,
  `transaction_type` enum('purchase','rental') NOT NULL,
  `transaction_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('completed','pending') DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `buyer_confirmed` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`transaction_id`),
  KEY `user_id` (`user_id`),
  KEY `fk_property` (`property_id`),
  CONSTRAINT `fk_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE,
  CONSTRAINT `user_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_transaction_buyer` CHECK (`user_id` IS NOT NULL OR `buyer_name` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
