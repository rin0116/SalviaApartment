-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 12:40 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `salviaapartment`
--

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `booking_rules` text DEFAULT NULL,
  `opening_time` time NOT NULL DEFAULT '08:00:00',
  `closing_time` time NOT NULL DEFAULT '22:00:00',
  `slot_duration_minutes` int(11) NOT NULL DEFAULT 60,
  `max_duration_minutes` int(11) NOT NULL DEFAULT 240,
  `capacity` int(11) DEFAULT NULL,
  `cancellation_hours` int(11) NOT NULL DEFAULT 24,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`id`, `name`, `description`, `booking_rules`, `opening_time`, `closing_time`, `slot_duration_minutes`, `max_duration_minutes`, `capacity`, `cancellation_hours`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Multipurpose Hall', 'Air-conditioned hall for private events, meetings and community activities.', 'Keep noise at a reasonable level. Leave the hall clean and return furniture to its original arrangement. No smoking. Cancel at least 48 hours before the booking.', '08:00:00', '22:00:00', 60, 240, 120, 48, 1, '2026-12-08 10:49:35', NULL),
(4, 'Badminton Court', 'Indoor badminton court available for hourly reservations.', 'Non-marking sports shoes only. Bring your own rackets and shuttlecocks. Leave the court tidy. Cancel at least 24 hours before the booking.', '08:00:00', '23:00:00', 60, 120, 12, 24, 1, '2026-12-08 10:49:35', NULL),
(5, 'BBQ Area', 'Outdoor barbecue area for family and resident gatherings.', 'Clean the grill and dispose of ash and rubbish after use. Keep noise low after 10:00 PM. Cancel at least 48 hours before the booking.', '10:00:00', '22:00:00', 60, 180, 20, 48, 1, '2026-12-08 10:49:35', '2026-12-08 11:21:39');

-- --------------------------------------------------------

--
-- Table structure for table `facility_bookings`
--

CREATE TABLE `facility_bookings` (
  `id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `guests` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `decision_remarks` text DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `facility_bookings`
--

INSERT INTO `facility_bookings` (`id`, `facility_id`, `user_id`, `booking_date`, `start_time`, `end_time`, `status`, `notes`, `guests`, `approved_by`, `decision_remarks`, `decided_by`, `decided_at`, `cancellation_reason`, `cancelled_by`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(41, 4, 5, '2026-12-09', '08:00:00', '10:00:00', 'Approved', NULL, 2, 6, NULL, 6, '2026-12-08 11:16:01', NULL, NULL, NULL, '2026-12-08 11:15:07', '2026-12-08 11:16:01');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_requests`
--

CREATE TABLE `maintenance_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `house_unit` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `priority` varchar(10) NOT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_requests`
--

INSERT INTO `maintenance_requests` (`request_id`, `user_id`, `house_unit`, `description`, `priority`, `assigned_staff_id`, `status`, `created_at`, `updated_at`, `image_path`) VALUES
(1, 5, 'A101', 'Lif Rosak', 'Medium', NULL, 'DONE', '2024-06-27 19:55:37', NULL, NULL),
(2, 5, 'A101', 's', 'Low', NULL, 'Pending', '2024-06-27 21:15:31', NULL, 'uploads/logo.png'),
(3, 5, 'A101', 'paip bocor', 'Medium', NULL, 'DONE', '2024-07-16 05:28:37', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_status_history`
--

CREATE TABLE `maintenance_status_history` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `event_type` varchar(20) NOT NULL DEFAULT 'status',
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_status_history`
--

INSERT INTO `maintenance_status_history` (`id`, `request_id`, `event_type`, `from_status`, `to_status`, `remarks`, `changed_by`, `created_at`) VALUES
(1, 1, 'status', NULL, 'Completed', 'Existing request imported', NULL, '2024-06-27 19:55:37'),
(2, 2, 'status', NULL, 'Pending', 'Existing request imported', NULL, '2024-06-27 21:15:31'),
(3, 3, 'status', NULL, 'Completed', 'Existing request imported', NULL, '2024-07-16 05:28:37');

-- --------------------------------------------------------

--
-- Table structure for table `news_notices`
--

CREATE TABLE `news_notices` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `news_notices`
--

INSERT INTO `news_notices` (`id`, `title`, `content`, `created_at`) VALUES
(5, 'Gotong Royong on Saturday, 20th July 2024 (8:00 AM - 12:00 PM)', 'Dear Residents,\r\nWe are pleased to announce a Gotong Royong community clean-up event to help keep our apartment compound clean and beautiful. This event will be a great opportunity for all residents to come together, foster community spirit, and contribute to the cleanliness and upkeep of our living environment.', '2024-07-05 20:25:44');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `dedupe_key` varchar(191) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `related_type`, `related_id`, `type`, `title`, `message`, `link`, `dedupe_key`, `is_read`, `read_at`, `created_at`) VALUES
(2, 5, 'facility_booking', 41, 'facility_booking_approved', 'Facility reservation approved', 'Your reservation for Badminton Court on Wed, Dec 9, 2026 from 8:00 AM to 10:00 AM has been approved.', 'my_facility_bookings.php#reservation-41', 'facility_booking:41:Approved:user:5', 1, '2026-12-08 11:16:26', '2026-12-08 11:16:01');

-- --------------------------------------------------------

--
-- Table structure for table `owner_payments`
--

CREATE TABLE `owner_payments` (
  `payment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parking_spaces`
--

CREATE TABLE `parking_spaces` (
  `parking_space_id` int(11) NOT NULL,
  `floor` varchar(20) NOT NULL,
  `is_booked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking_spaces`
--

INSERT INTO `parking_spaces` (`parking_space_id`, `floor`, `is_booked`) VALUES
(1, 'BLOCK A', 1),
(2, 'BLOCK A', 0),
(3, 'BLOCK A', 0),
(4, 'BLOCK A', 0),
(5, 'BLOCK A', 1),
(6, 'BLOCK A', 0),
(7, 'BLOCK A', 0),
(8, 'BLOCK B', 0),
(9, 'BLOCK B', 0),
(10, 'BLOCK B', 0),
(11, 'BLOCK B', 0),
(12, 'BLOCK B', 0),
(13, 'BLOCK B', 0),
(14, 'BLOCK B', 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `status` enum('Pending','Paid','Rejected') DEFAULT 'Pending',
  `receipt` varchar(255) DEFAULT NULL,
  `payment_month` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `user_id`, `amount_paid`, `payment_date`, `status`, `receipt`, `payment_month`) VALUES
(36, 8, 200.00, '2024-07-16', 'Paid', 'uploads/receipts/duitnow_qr_code.jpg', '2024-07'),
(38, 5, 200.00, '2024-07-17', 'Paid', 'uploads/receipts/duitnow_qr_code.jpg', '2024-07'),
(39, 5, 200.00, '2025-10-10', 'Pending', NULL, '2025-09'),
(46, 5, 200.00, '2026-12-08', 'Pending', NULL, '2026-07'),
(49, 5, 200.00, '2026-12-08', 'Pending', NULL, '2026-08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `house_unit` varchar(50) NOT NULL,
  `fee_amount` decimal(10,2) DEFAULT 200.00,
  `user_type` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `password`, `house_unit`, `fee_amount`, `user_type`) VALUES
(5, 'john_doe', 'John Doee', 'john@example.com', '$2y$10$W1zd8uhiVOXxCJ4K83oI2eGTXoPLbbAI5w3Uxa6KlQQg5sA6UDTiW', 'A101', 200.00, 'owner'),
(6, 'Yasmin', 'Yasmin Natasya', 'yasmin@gmail.com', '$2y$10$YEUa424Kv3hasGxoYe9UEekPALAc5Vze0otfafR7iBnF96M0Tr9QW', '', 200.00, 'admin'),
(7, 'Maswadi', 'Maswadi Bin Salim', 'maswadi@gmail.com', '$2y$10$4aaOQZF0B/k5RJlMBD3JpugXOlC/mP1dRucneaOsUfFbWEXJJVlU2', 'B331', 200.00, 'owner'),
(8, 'Razin', 'Muhammad Razin Wa\'ie', 'razin.gnote3@gmail.com', '$2y$10$w5tL/oISgEQtlgAuxq6/GuHFo4ySRygc/ULdvvhvTMHAaNO8OG6cK', 'C123', 200.00, 'owner'),
(10, 'IKWAN', 'Nur Ikwan Shah', 'ikhshah2@gmail.com', '$2y$10$YckTQvq7ZG8wmJLhi.poFeHTVcw6mCgA5ivucBeoGiM0mEQMc9uLa', 'C333', 200.00, 'owner'),
(11, 'Tanush', 'Tanush Selvaraj', 'tanush1405nush@gmail.com', '$2y$10$.Q0mn6.o4IsgmRSJ8qKJsOSsXGuMSxOWNBHeu4hDWz7bnj15RwMgO', 'A122', 200.00, 'owner'),
(12, 'Ruzaini', 'Ruzaini Azmaan', 'ruzai@gmail.com', '$2y$10$SnXIPzgHQTZOc0OvHiLV1eZQKygKIvq/V7gikMXasNAdkZ4tkTYAa', '', 0.00, 'staff'),
(15, 'Cristiano', 'Cristiano Ronaldo', 'ronald@gmail.com', '$2y$10$kxMDi9JMJXtqwltlwD6yRe.8DgRpLlBkCULL15aPQAqQTRe0aycYq', 'D333', 200.00, 'owner'),
(30, 'Syed ', 'Syed Daniel', 'syedaniel@gmail.com', '$2y$10$Dpt0GAEvPaqy9F6SELEih.dfRCJPhMxk4NZN4NjZqhMVIbA/KGsjO', '', 200.00, 'staff');

-- --------------------------------------------------------

--
-- Table structure for table `visitor_bookings`
--

CREATE TABLE `visitor_bookings` (
  `id` int(11) NOT NULL,
  `visitor_name` varchar(255) NOT NULL,
  `car_plate` varchar(50) NOT NULL,
  `car_model` varchar(50) NOT NULL,
  `car_color` varchar(50) NOT NULL,
  `booking_date` datetime NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `parking_space_id` int(11) NOT NULL,
  `owner_full_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `visitor_bookings`
--

INSERT INTO `visitor_bookings` (`id`, `visitor_name`, `car_plate`, `car_model`, `car_color`, `booking_date`, `start_date`, `end_date`, `user_id`, `parking_space_id`, `owner_full_name`) VALUES
(3, 'Ruzaini', 'WA9176M', '', '', '2024-07-14 02:31:00', '2024-07-14 02:31:00', '2024-07-15 02:31:00', 5, 1, 'John Doee'),
(5, 'Ruzaini', 'WA9176M', '', '', '2024-07-17 19:45:39', '2024-07-20 01:39:00', '2024-07-21 01:39:00', 5, 1, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_facilities_name` (`name`),
  ADD KEY `idx_facilities_active` (`is_active`,`name`);

--
-- Indexes for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fb_facility_datetime` (`facility_id`,`booking_date`,`start_time`,`end_time`),
  ADD KEY `idx_fb_user_status` (`user_id`,`status`),
  ADD KEY `fk_fb_approved_by` (`approved_by`),
  ADD KEY `fk_fb_decided_by` (`decided_by`),
  ADD KEY `fk_fb_cancelled_by` (`cancelled_by`),
  ADD KEY `idx_fb_availability` (`facility_id`,`booking_date`,`status`,`start_time`,`end_time`);

--
-- Indexes for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_mr_assigned_staff` (`assigned_staff_id`);

--
-- Indexes for table `maintenance_status_history`
--
ALTER TABLE `maintenance_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msh_request_created` (`request_id`,`created_at`),
  ADD KEY `idx_msh_event_type` (`event_type`),
  ADD KEY `fk_msh_changed_by` (`changed_by`);

--
-- Indexes for table `news_notices`
--
ALTER TABLE `news_notices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_notifications_dedupe` (`dedupe_key`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`),
  ADD KEY `idx_notifications_related` (`related_type`,`related_id`);

--
-- Indexes for table `owner_payments`
--
ALTER TABLE `owner_payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `parking_spaces`
--
ALTER TABLE `parking_spaces`
  ADD PRIMARY KEY (`parking_space_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `visitor_bookings`
--
ALTER TABLE `visitor_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `maintenance_status_history`
--
ALTER TABLE `maintenance_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `news_notices`
--
ALTER TABLE `news_notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `owner_payments`
--
ALTER TABLE `owner_payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parking_spaces`
--
ALTER TABLE `parking_spaces`
  MODIFY `parking_space_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `visitor_bookings`
--
ALTER TABLE `visitor_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  ADD CONSTRAINT `fk_fb_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fb_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fb_decided_by` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fb_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fb_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD CONSTRAINT `fk_mr_assigned_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `maintenance_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `maintenance_status_history`
--
ALTER TABLE `maintenance_status_history`
  ADD CONSTRAINT `fk_msh_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msh_request` FOREIGN KEY (`request_id`) REFERENCES `maintenance_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `owner_payments`
--
ALTER TABLE `owner_payments`
  ADD CONSTRAINT `owner_payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `visitor_bookings`
--
ALTER TABLE `visitor_bookings`
  ADD CONSTRAINT `visitor_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
