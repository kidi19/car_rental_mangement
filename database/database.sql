
-- Database: `car_rental_db`

CREATE DATABASE IF NOT EXISTS car_rental_db;
USE car_rental_db;

-- Table structure for table `users`
CREATE TABLE `users` (
  `user_id` INT(11) NOT NULL AUTO_INCREMENT,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `role` ENUM('customer', 'merchant', 'admin') NOT NULL DEFAULT 'customer',
  `status` ENUM('active', 'inactive', 'pending_approval', 'blocked') NOT NULL DEFAULT 'active',
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `merchants`
CREATE TABLE `merchants` (
  `merchant_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `company_name` VARCHAR(255) DEFAULT NULL,
  `company_address` TEXT DEFAULT NULL,
  `license_number` VARCHAR(255) DEFAULT NULL,
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`merchant_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Table structure for table `cars`
CREATE TABLE `cars` (
  `car_id` INT(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` INT(11) NOT NULL,
  `brand` VARCHAR(255) NOT NULL,
  `model` VARCHAR(255) NOT NULL,
  `year` INT(11) NOT NULL,
  `color` VARCHAR(50) DEFAULT NULL,
  `mileage` INT(11) DEFAULT NULL,
  `fuel_type` ENUM('petrol', 'diesel', 'electric', 'hybrid') DEFAULT NULL,
  `seating_capacity` INT(11) DEFAULT NULL,
  `rental_price_per_day` DECIMAL(10, 2) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `availability_status` ENUM('available', 'rented', 'maintenance', 'deactivated') NOT NULL DEFAULT 'available',
  `car_image` VARCHAR(255) DEFAULT NULL,
  `listing_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `admin_approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`car_id`),
  FOREIGN KEY (`merchant_id`) REFERENCES `merchants`(`merchant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `bookings`
CREATE TABLE `bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
  `car_id` INT(11) NOT NULL,
  `customer_id` INT(11) NOT NULL,
  `merchant_id` INT(11) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_cost` DECIMAL(10, 2) NOT NULL,
  `booking_status` ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
  `payment_status` ENUM('pending', 'paid', 'refunded') NOT NULL DEFAULT 'pending',
  `booking_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `pickup_location` VARCHAR(255) DEFAULT NULL,
  `return_location` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`car_id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`merchant_id`) REFERENCES `merchants`(`merchant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `payments`
CREATE TABLE `payments` (
  `payment_id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `payment_method` VARCHAR(255) DEFAULT NULL,
  `transaction_id` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`payment_id`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `reviews`
CREATE TABLE `reviews` (
  `review_id` INT(11) NOT NULL AUTO_INCREMENT,
  `car_id` INT(11) NOT NULL,
  `customer_id` INT(11) NOT NULL,
  `rating` INT(11) NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` TEXT DEFAULT NULL,
  `review_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`car_id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users 
(fullname, email, password, phone_number, address, role, status)
VALUES
-- ADMIN
(
  'System Admin',
  'admin@carrental.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  '0911111111',
  'Head Office',
  'admin',
  'active'
),

-- CUSTOMER
(
  'John Customer',
  'customer@carrental.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  '0922222222',
  'Addis Ababa',
  'customer',
  'active'
),

-- MERCHANT USER
(
  'Mike Merchant',
  'merchant@carrental.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  '0933333333',
  'Bole, Addis Ababa',
  'merchant',
  'active'
);

