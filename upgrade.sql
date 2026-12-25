-- Run this once if you imported sparkle_clean.sql before worker ratings were added.
USE `sparkle_clean`;

CREATE TABLE IF NOT EXISTS `ratings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `worker_id` INT(11) NOT NULL,
  `client_id` INT(11) NOT NULL,
  `rating` TINYINT(4) NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_per_client` (`worker_id`, `client_id`),
  KEY `client_id` (`client_id`),
  CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- The admin login now checks this table. This sets the demo password (admin123): change it after logging in.
UPDATE `admins` SET `password` = '$2y$10$FB3Mo4gNY5ADYtHHsr34kufM4xyC7udlseFtomLvLTGtITCuYo25q' WHERE `username` = 'admin';
