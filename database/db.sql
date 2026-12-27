-- Mariden Resort Database Backup
-- Database: `pool_db`
-- Generated at: 2026-12-10 10:45:09

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for `bookings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `guests` int(11) DEFAULT 1,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `calendar`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `calendar`;
CREATE TABLE `calendar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `availability` enum('Available','Reserved','Maintenance') DEFAULT 'Available',
  PRIMARY KEY (`id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `calendar_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `messages`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `status` varchar(50) DEFAULT 'Unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'Pending',
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `rooms`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(150) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `rate` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Available','Reserved','Maintenance') DEFAULT 'Available',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `rooms`
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('1', 'Standard Room', 'Room', '1500.00', 'Double bed, AC, private bath, pool view', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('2', 'Twin A-Frame', 'Room', '2500.00', 'Double + sofa bed, private porch, AC', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('3', 'Family Suite', 'Room', '4000.00', 'Standalone cottage, double and bunk beds', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('4', 'Small Cottage', 'Cottage', '500.00', '10-15 guests, cozy poolside retreat', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('5', 'Medium Cottage', 'Cottage', '1000.00', '20-30 guests, birthdays and small groups', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('6', 'Large Cottage', 'Cottage', '1500.00', '50-60 guests, family reunions and events', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('7', 'Cottage Day Use', 'Cottage', '500.00', 'Cozy cottage for a peaceful day-use retreat', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('8', 'Package A', 'Event', '4000.00', '20-30 guests: cottage, videoke and entrance', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('9', 'Package B', 'Event', '5000.00', '50-60 guests: large cottage, videoke and entrance', 'Available');
INSERT INTO `rooms` (`id`, `room_name`, `category`, `rate`, `description`, `status`) VALUES ('10', 'Package C', 'Event', '10000.00', 'Whole resort: all cottages, videoke and entrance', 'Available');

-- --------------------------------------------------------
-- Table structure for `staff`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `staff_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','guest','staff') DEFAULT 'guest',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES ('1', 'Flor', 'florsulapas@gmail.com', 'Flor123', 'admin', '2026-12-10 10:56:08');
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES ('2', 'Marivic', 'marivicbalgoma@gmail.com', 'marivic123', 'guest', '2026-12-10 10:57:01');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
