-- Gharsahayogi Database (schema + seed) - phpMyAdmin ready
-- Default credentials:
--   Admin: admin@gharsahayogi.local / password
--   Users: rahul@example.com / password
--          anita@example.com / password
--          sanjay@example.com / password

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `gharsahayogi`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gharsahayogi`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `admin_logs`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `providers`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- users
-- =========================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- categories
-- =========================================================
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`category_name`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- providers
-- =========================================================
CREATE TABLE `providers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `address` TEXT DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `price_range` VARCHAR(100) DEFAULT NULL,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `availability_status` ENUM('available','busy','unavailable') NOT NULL DEFAULT 'available',
  `approval_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `average_rating` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_providers_category` (`category_id`),
  KEY `idx_providers_email` (`email`),
  KEY `idx_providers_approval` (`approval_status`),
  CONSTRAINT `fk_providers_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- services
-- =========================================================
CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `service_title` VARCHAR(150) NOT NULL,
  `service_description` TEXT DEFAULT NULL,
  `base_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `service_status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_services_category` (`category_id`),
  KEY `idx_services_provider` (`provider_id`),
  KEY `idx_services_status` (`service_status`),
  CONSTRAINT `fk_services_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_services_provider`
    FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- bookings
-- =========================================================
CREATE TABLE `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` TIME NOT NULL,
  `service_address` TEXT NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `booking_status` ENUM('pending','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bookings_user` (`user_id`),
  KEY `idx_bookings_provider` (`provider_id`),
  KEY `idx_bookings_service` (`service_id`),
  KEY `idx_bookings_status` (`booking_status`),
  KEY `idx_bookings_date` (`booking_date`),
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_provider`
    FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_service`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- reviews (one per booking)
-- =========================================================
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `provider_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `review_text` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_booking` (`booking_id`),
  KEY `idx_reviews_provider` (`provider_id`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_provider`
    FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- activity_logs
-- =========================================================
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`),
  KEY `idx_activity_action` (`action_type`),
  KEY `idx_activity_created_at` (`created_at`),
  CONSTRAINT `fk_activity_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- admin_logs
-- =========================================================
CREATE TABLE `admin_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_logs_admin` (`admin_id`),
  KEY `idx_admin_logs_action` (`action_type`),
  CONSTRAINT `fk_admin_logs_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- contact_messages
-- =========================================================
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_email` (`email`),
  KEY `idx_contact_created_at` (`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- notifications
-- =========================================================
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_is_read` (`is_read`),
  CONSTRAINT `fk_notifications_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- Seed data
-- Hash below is bcrypt for plaintext "password"
-- =========================================================
INSERT INTO `users` (`full_name`,`email`,`phone`,`password_hash`,`address`,`role`,`status`) VALUES
('System Admin','admin@gharsahayogi.local','9800000000','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Kathmandu, Nepal','admin','active'),
('Rahul Sharma','rahul@example.com','9811111111','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Lalitpur, Nepal','user','active'),
('Anita Karki','anita@example.com','9822222222','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Bhaktapur, Nepal','user','active'),
('Sanjay Thapa','sanjay@example.com','9833333333','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Pokhara, Nepal','user','active');

INSERT INTO `categories` (`category_name`,`description`,`icon`) VALUES
('Cleaning','Home and office cleaning services.','cleaning.png'),
('Plumbing','All types of plumbing works.','plumbing.png'),
('Electrical','Electrical installation and repair.','electrical.png'),
('Gardening','Garden maintenance and landscaping.','gardening.png'),
('Painting','Interior and exterior painting.','painting.png'),
('Appliance Repair','Repair of home appliances.','appliance.png'),
('Pest Control','Safe pest control services.','pest-control.png'),
('Car Washing','On-site car washing services.','car-wash.png'),
('Home Shifting','Packers and movers.','shifting.png'),
('Laundry','Pickup and drop laundry services.','laundry.png');

INSERT INTO `providers`
(`full_name`,`email`,`phone`,`category_id`,`experience_years`,`address`,`description`,`price_range`,`availability_status`,`approval_status`,`average_rating`)
VALUES
('CleanPro Services','contact@cleanpro.com','9801234567',1,5,'Kathmandu, Nepal','Professional home and office cleaning team.','Rs. 1500 - Rs. 5000','available','approved',4.50),
('QuickFix Plumbing','support@quickfix.com','9802345678',2,7,'Lalitpur, Nepal','Licensed plumbers for all types of plumbing jobs.','Rs. 1000 - Rs. 4000','available','approved',4.20),
('SafeSpark Electricians','info@safespark.com','9803456789',3,4,'Bhaktapur, Nepal','Certified electricians for home and office.','Rs. 1200 - Rs. 4500','busy','approved',4.00),
('GreenTouch Gardening','hello@greentouch.com','9804567890',4,3,'Pokhara, Nepal','Garden design and maintenance experts.','Rs. 800 - Rs. 3000','available','pending',0.00);

INSERT INTO `services`
(`category_id`,`provider_id`,`service_title`,`service_description`,`base_price`,`service_status`)
VALUES
(1,1,'Basic Home Cleaning','General cleaning of 2BHK home including floor, dusting, and bathrooms.',2000.00,'active'),
(1,1,'Deep Home Cleaning','Intensive cleaning including kitchen degreasing and bathroom descaling.',4000.00,'active'),
(2,2,'Leakage Repair','Fixing pipe and tap leakages in kitchen and bathroom.',1500.00,'active'),
(3,3,'Electrical Wiring Check','Inspection and basic repair of home electrical wiring.',2500.00,'active'),
(4,4,'Garden Maintenance','Monthly garden maintenance and trimming.',1800.00,'active');

INSERT INTO `bookings`
(`user_id`,`provider_id`,`service_id`,`booking_date`,`booking_time`,`service_address`,`notes`,`total_amount`,`booking_status`,`payment_status`)
VALUES
(2,1,1,'2026-03-20','10:00:00','Lalitpur, Nepal','Please focus more on kitchen area.',2200.00,'completed','paid'),
(3,2,3,'2026-03-22','14:30:00','Bhaktapur, Nepal','There is a major leakage in bathroom.',1700.00,'confirmed','unpaid'),
(4,3,4,'2026-03-25','09:00:00','Pokhara, Nepal','Need safety inspection for old wiring.',2600.00,'pending','unpaid');

INSERT INTO `reviews`
(`booking_id`,`user_id`,`provider_id`,`rating`,`review_text`)
VALUES
(1,2,1,5,'Excellent cleaning service. Very professional and on time.');

INSERT INTO `activity_logs` (`user_id`,`action_type`,`description`,`ip_address`) VALUES
(2,'signup','User Rahul Sharma registered an account.','127.0.0.1'),
(2,'login','User Rahul Sharma logged in.','127.0.0.1'),
(2,'booking_create','User Rahul Sharma created booking #1.','127.0.0.1');

INSERT INTO `admin_logs` (`admin_id`,`action_type`,`description`) VALUES
(1,'provider_approval','Admin approved provider CleanPro Services.'),
(1,'provider_approval','Admin approved provider QuickFix Plumbing.');

INSERT INTO `notifications` (`user_id`,`title`,`message`,`is_read`) VALUES
(2,'Booking Confirmed','Your booking #1 has been confirmed and scheduled for 2026-03-20 at 10:00 AM.',0),
(3,'Booking Received','Your booking #2 has been received and is pending confirmation.',0);

