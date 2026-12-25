-- For a sparkle_clean database made before December 2026. Your customers, visits and reviews stay as they are,
-- and running this twice does no harm. Made for MariaDB, the database in XAMPP.
SET NAMES utf8mb4;
USE `sparkle_clean`;

ALTER TABLE `clients`
  ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `reset_hash` CHAR(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reset_until` DATETIME DEFAULT NULL;

ALTER TABLE `services`
  ADD COLUMN IF NOT EXISTS `includes` TEXT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `look` VARCHAR(20) NOT NULL DEFAULT 'home',
  ADD COLUMN IF NOT EXISTS `unit_fee` DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `unit_name` VARCHAR(30) NOT NULL DEFAULT 'room',
  ADD COLUMN IF NOT EXISTS `hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
  ADD COLUMN IF NOT EXISTS `unit_hours` DECIMAL(4,1) NOT NULL DEFAULT 0.5,
  ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE `appointments`
  ADD COLUMN IF NOT EXISTS `size` TINYINT(4) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `worker_id` INT(11) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
  ADD COLUMN IF NOT EXISTS `total` DECIMAL(10,2) DEFAULT NULL,
  ADD CONSTRAINT `appointments_worker` FOREIGN KEY IF NOT EXISTS (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL;

ALTER TABLE `reviews`
  ADD COLUMN IF NOT EXISTS `worker_id` INT(11) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `appointment_id` INT(11) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `one_per_visit` (`appointment_id`),
  ADD CONSTRAINT `reviews_worker` FOREIGN KEY IF NOT EXISTS (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reviews_visit` FOREIGN KEY IF NOT EXISTS (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `who` VARCHAR(255) NOT NULL,
  `tried_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `who` (`who`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `extras` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `appointment_extras` (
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

-- Ratings of cleaners used to be kept on their own. They are copied to the reviews, once.
CREATE TABLE IF NOT EXISTS `ratings` (`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, `worker_id` INT(11) NOT NULL, `client_id` INT(11) NOT NULL, `rating` TINYINT(4) NOT NULL, `comment` TEXT DEFAULT NULL, `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `reviews` (`client_id`, `worker_id`, `rating`, `comment`, `review_date`)
  SELECT r.client_id, r.worker_id, r.rating, r.comment, r.created_at FROM `ratings` r
  WHERE NOT EXISTS (SELECT 1 FROM `reviews` v WHERE v.client_id = r.client_id AND v.worker_id = r.worker_id AND v.review_date = r.created_at);

-- The sample services get the new texts and prices in taka. Services you added or renamed are left alone:
-- set their price per room and length in the admin area.
UPDATE `services` SET `service_name` = 'Home cleaning', `description` = 'The weekly clean, or the one before guests come.', `includes` = 'Floors swept and mopped\nKitchen counters, sink and stove\nBathrooms scrubbed\nDusting, and beds made\nBins emptied', `look` = 'home', `base_fee` = 2200, `unit_fee` = 700, `unit_name` = 'bedroom', `hours` = 2, `unit_hours` = 0.5 WHERE `service_name` = 'Residential Cleaning';
UPDATE `services` SET `service_name` = 'Office cleaning', `description` = 'Before your team comes in, or after they leave.', `includes` = 'Desks and screens wiped\nFloors vacuumed and mopped\nPantry and washrooms\nGlass doors\nBins emptied', `look` = 'office', `base_fee` = 4000, `unit_fee` = 600, `unit_name` = 'room', `hours` = 3, `unit_hours` = 0.5 WHERE `service_name` = 'Commercial Cleaning';
UPDATE `services` SET `service_name` = 'Carpet and sofa cleaning', `description` = 'Stains, dust and last winter, washed out.', `includes` = 'Vacuumed on both sides\nStains treated by hand\nWashed and rinsed\nDried with a blower', `look` = 'sofa', `base_fee` = 1500, `unit_fee` = 1200, `unit_name` = 'item', `hours` = 1.5, `unit_hours` = 1 WHERE `service_name` = 'Carpet & Upholstery';
UPDATE `services` SET `service_name` = 'Move-out cleaning', `description` = 'The empty flat, ready to hand back.', `includes` = 'Inside every cupboard\nKitchen grease and tiles\nBathrooms, with limescale\nWindows, inside\nWalls spot-cleaned', `look` = 'move', `base_fee` = 5500, `unit_fee` = 1500, `unit_name` = 'bedroom', `hours` = 4, `unit_hours` = 1 WHERE `service_name` = 'Move-Out Cleaning';

INSERT INTO `extras` (`id`, `name`, `fee`) SELECT * FROM (
  SELECT 1 AS id, 'Inside the fridge' AS name, 400 AS fee UNION ALL
  SELECT 2 AS id, 'Inside the oven' AS name, 500 AS fee UNION ALL
  SELECT 3 AS id, 'All windows, inside' AS name, 800 AS fee UNION ALL
  SELECT 4 AS id, 'Balcony' AS name, 300 AS fee UNION ALL
  SELECT 5 AS id, 'One hour of ironing' AS name, 350 AS fee
) AS samples WHERE NOT EXISTS (SELECT 1 FROM `extras`);

-- The first version came with an admin password that could not be used. Only that one is replaced, with admin123.
UPDATE `admins` SET `password` = '$2y$10$FB3Mo4gNY5ADYtHHsr34kufM4xyC7udlseFtomLvLTGtITCuYo25q'
  WHERE `password` = '$2y$10$eI8.4w.yN.1c0o5XbJ3W7e.KzG4y.v.gG5.zF8B.qY7.uG2.oQ2iK';
