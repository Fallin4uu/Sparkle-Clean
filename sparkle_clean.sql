-- SparkleClean database. Import this file in phpMyAdmin on a new installation.
-- If you already have an older sparkle_clean database, import upgrade.sql instead.
-- Every person, price, visit and review below is a sample.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+06:00";

CREATE DATABASE IF NOT EXISTS `sparkle_clean` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sparkle_clean`;

CREATE TABLE `admins` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) DEFAULT NULL,
  `email` VARCHAR(100) NOT NULL,
  `role` ENUM('superadmin','moderator') NOT NULL DEFAULT 'moderator',
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `login_attempts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `who` VARCHAR(255) NOT NULL,
  `tried_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `who` (`who`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `clients` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `registered_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  `nid_number` VARCHAR(20) DEFAULT NULL,
  `nid_front_url` VARCHAR(255) DEFAULT NULL,
  `nid_back_url` VARCHAR(255) DEFAULT NULL,
  `nid_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `reset_hash` CHAR(64) DEFAULT NULL COMMENT 'one-time link for a new password',
  `reset_until` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `services` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `service_name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `includes` TEXT DEFAULT NULL COMMENT 'one per line',
  `look` VARCHAR(20) NOT NULL DEFAULT 'home' COMMENT 'which drawing to show',
  `base_fee` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'price for a size of 1',
  `unit_fee` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'price for each one more',
  `unit_name` VARCHAR(30) NOT NULL DEFAULT 'room',
  `hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0 COMMENT 'length for a size of 1',
  `unit_hours` DECIMAL(4,1) NOT NULL DEFAULT 0.5,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `extras` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `workers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `specialty` VARCHAR(100) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `photo_url` VARCHAR(255) DEFAULT NULL,
  `hire_date` DATE DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `appointments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `client_id` INT(11) NOT NULL,
  `service_id` INT(11) NOT NULL,
  `size` TINYINT(4) NOT NULL DEFAULT 1,
  `worker_id` INT(11) DEFAULT NULL,
  `appointment_date` DATETIME NOT NULL,
  `hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
  `total` DECIMAL(10,2) DEFAULT NULL COMMENT 'price agreed when booked',
  `address` TEXT NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('Pending','Confirmed','Completed','Cancelled') DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `service_id` (`service_id`),
  KEY `worker_id` (`worker_id`),
  KEY `appointment_date` (`appointment_date`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_worker` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `appointment_extras` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` INT(11) NOT NULL,
  `extra_id` INT(11) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL COMMENT 'as it was when booked',
  `fee` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `extra_id` (`extra_id`),
  CONSTRAINT `visit_extras_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `visit_extras_2` FOREIGN KEY (`extra_id`) REFERENCES `extras` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `reviews` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `client_id` INT(11) NOT NULL,
  `service_id` INT(11) DEFAULT NULL,
  `worker_id` INT(11) DEFAULT NULL,
  `appointment_id` INT(11) DEFAULT NULL,
  `rating` TINYINT(4) NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` TEXT DEFAULT NULL,
  `review_date` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_per_visit` (`appointment_id`),
  KEY `client_id` (`client_id`),
  KEY `service_id` (`service_id`),
  KEY `worker_id` (`worker_id`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reviews_worker` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reviews_visit` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `contact_messages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  `is_read` TINYINT(1) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Demo admin for local use: username admin, password admin123. Change it in the admin area before going online.
INSERT INTO `admins` (`id`, `username`, `password`, `full_name`, `email`, `role`) VALUES
(1, 'admin', '$2y$10$FB3Mo4gNY5ADYtHHsr34kufM4xyC7udlseFtomLvLTGtITCuYo25q', 'Administrator', 'admin@example.com', 'superadmin');

-- Demo customer for local use: demo@example.com, password demo1234. The other samples use the same password.
INSERT INTO `clients` (`id`, `full_name`, `email`, `password`, `phone_number`, `address`, `nid_number`, `nid_verified`, `registered_at`) VALUES
(1, 'Demo Customer', 'demo@example.com', '$2y$10$SzV64mP6WzwGlC0kREHU2enxPQBGvKkoCIzE4OnrkbkmTmKG67X46', '01711111111', 'House 32, Road 8A, Dhanmondi, Dhaka', '1234567890', 1, CURDATE() - INTERVAL 120 DAY + INTERVAL 10 HOUR),
(2, 'Nadia Sample', 'nadia@example.com', '$2y$10$SzV64mP6WzwGlC0kREHU2enxPQBGvKkoCIzE4OnrkbkmTmKG67X46', '01744444444', 'House 5, Road 3, Block D, Bashundhara, Dhaka', '1234567891', 1, CURDATE() - INTERVAL 90 DAY + INTERVAL 10 HOUR),
(3, 'Tanvir Sample', 'tanvir@example.com', '$2y$10$SzV64mP6WzwGlC0kREHU2enxPQBGvKkoCIzE4OnrkbkmTmKG67X46', '01755555555', 'Block C, Section 11, Mirpur, Dhaka', '1234567892', 1, CURDATE() - INTERVAL 80 DAY + INTERVAL 10 HOUR),
(4, 'Farhan Sample', 'farhan@example.com', '$2y$10$SzV64mP6WzwGlC0kREHU2enxPQBGvKkoCIzE4OnrkbkmTmKG67X46', '01766666666', 'House 71, Road 11, Banani, Dhaka', '1234567893', 0, CURDATE() - INTERVAL 2 DAY + INTERVAL 10 HOUR);

INSERT INTO `services` (`id`, `service_name`, `description`, `includes`, `look`, `base_fee`, `unit_fee`, `unit_name`, `hours`, `unit_hours`) VALUES
(1, 'Home cleaning', 'The weekly clean, or the one before guests come.', 'Floors swept and mopped\nKitchen counters, sink and stove\nBathrooms scrubbed\nDusting, and beds made\nBins emptied', 'home', 2200, 700, 'bedroom', 2, 0.5),
(2, 'Office cleaning', 'Before your team comes in, or after they leave.', 'Desks and screens wiped\nFloors vacuumed and mopped\nPantry and washrooms\nGlass doors\nBins emptied', 'office', 4000, 600, 'room', 3, 0.5),
(3, 'Carpet and sofa cleaning', 'Stains, dust and last winter, washed out.', 'Vacuumed on both sides\nStains treated by hand\nWashed and rinsed\nDried with a blower', 'sofa', 1500, 1200, 'item', 1.5, 1),
(4, 'Move-out cleaning', 'The empty flat, ready to hand back.', 'Inside every cupboard\nKitchen grease and tiles\nBathrooms, with limescale\nWindows, inside\nWalls spot-cleaned', 'move', 5500, 1500, 'bedroom', 4, 1);

INSERT INTO `extras` (`id`, `name`, `fee`) VALUES
(1, 'Inside the fridge', 400),
(2, 'Inside the oven', 500),
(3, 'All windows, inside', 800),
(4, 'Balcony', 300),
(5, 'One hour of ironing', 350);

INSERT INTO `workers` (`id`, `full_name`, `specialty`, `bio`, `hire_date`) VALUES
(1, 'Rahima Sample', 'Homes', 'Rahima starts with the kitchen, because the rest of the day feels easier after it.', '2022-03-01'),
(2, 'Kamal Sample', 'Offices', 'Kamal works before nine, so your team never has to walk around a wet floor.', '2021-08-15'),
(3, 'Shirin Sample', 'Carpets and sofas', 'Shirin can tell tea from coffee by the stain, and knows what lifts each one.', '2023-01-10'),
(4, 'Jewel Sample', 'Move-outs', 'Jewel photographs every room when it is done, so you have proof for the owner.', '2023-11-05');

INSERT INTO `appointments` (`id`, `client_id`, `service_id`, `size`, `worker_id`, `appointment_date`, `hours`, `total`, `address`, `notes`, `status`, `created_at`) VALUES
(1, 1, 1, 3, 1, CURDATE() + INTERVAL 3 DAY + INTERVAL IF(DAYOFWEEK(CURDATE() + INTERVAL 3 DAY) = 6, 24, 0) + 10 HOUR, 3.5, 4000, 'House 32, Road 8A, Dhanmondi, Dhaka', 'Please ring twice, the bell is quiet.', 'Confirmed', CURDATE() - INTERVAL 1 DAY + INTERVAL 10 HOUR),
(2, 1, 3, 2, 3, CURDATE() - INTERVAL 6 DAY + INTERVAL 14 HOUR, 2.5, 2700, 'House 32, Road 8A, Dhanmondi, Dhaka', NULL, 'Completed', CURDATE() - INTERVAL 12 DAY + INTERVAL 10 HOUR),
(3, 1, 1, 3, 1, CURDATE() - INTERVAL 34 DAY + INTERVAL 10 HOUR, 3, 3600, 'House 32, Road 8A, Dhanmondi, Dhaka', NULL, 'Completed', CURDATE() - INTERVAL 40 DAY + INTERVAL 10 HOUR),
(4, 2, 1, 2, 1, CURDATE() - INTERVAL 12 DAY + INTERVAL 10 HOUR, 2.5, 2900, 'House 5, Road 3, Block D, Bashundhara, Dhaka', NULL, 'Completed', CURDATE() - INTERVAL 15 DAY + INTERVAL 10 HOUR),
(5, 2, 4, 2, 4, CURDATE() - INTERVAL 50 DAY + INTERVAL 8 HOUR, 5, 7000, 'House 5, Road 3, Block D, Bashundhara, Dhaka', NULL, 'Completed', CURDATE() - INTERVAL 55 DAY + INTERVAL 10 HOUR),
(6, 3, 3, 1, 3, CURDATE() - INTERVAL 20 DAY + INTERVAL 12 HOUR, 1.5, 1500, 'Block C, Section 11, Mirpur, Dhaka', NULL, 'Completed', CURDATE() - INTERVAL 22 DAY + INTERVAL 10 HOUR),
(7, 3, 2, 4, 2, CURDATE() + INTERVAL 5 DAY + INTERVAL IF(DAYOFWEEK(CURDATE() + INTERVAL 5 DAY) = 6, 24, 0) + 8 HOUR, 4.5, 5800, 'Block C, Section 11, Mirpur, Dhaka', 'The pantry is on the second floor.', 'Pending', CURDATE() - INTERVAL 0 DAY + INTERVAL 10 HOUR);

INSERT INTO `appointment_extras` (`appointment_id`, `extra_id`, `name`, `fee`) VALUES
(1, 1, 'Inside the fridge', 400);

INSERT INTO `reviews` (`client_id`, `service_id`, `worker_id`, `appointment_id`, `rating`, `comment`, `review_date`) VALUES
(1, 1, 1, 3, 5, 'I came home and the kitchen tiles were a different colour. Apparently they always were.', CURDATE() - INTERVAL 33 DAY + INTERVAL 10 HOUR),
(2, 1, 1, 4, 5, 'On time, quiet, and she moved the plants back exactly where they were.', CURDATE() - INTERVAL 11 DAY + INTERVAL 10 HOUR),
(2, 4, 4, 5, 4, 'The owner returned the full deposit. One cupboard was missed, and they came back for it the next day.', CURDATE() - INTERVAL 48 DAY + INTERVAL 10 HOUR),
(3, 3, 3, 6, 5, 'The tea stain from Eid is gone. I had stopped seeing it years ago.', CURDATE() - INTERVAL 19 DAY + INTERVAL 10 HOUR);
