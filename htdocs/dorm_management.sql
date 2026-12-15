-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 02:26 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dorm_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `month` varchar(7) NOT NULL,
  `room_price` decimal(10,2) NOT NULL,
  `water_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `electric_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'รอชำระ',
  `slip_image` varchar(255) DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `booking_date` timestamp NULL DEFAULT current_timestamp(),
  `proposed_start_date` date DEFAULT NULL,
  `proposed_end_date` date DEFAULT NULL,
  `lease_start_date` date DEFAULT NULL,
  `lease_end_date` date DEFAULT NULL,
  `status` varchar(30) DEFAULT 'รออนุมัติ'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `room_id`, `booking_date`, `proposed_start_date`, `proposed_end_date`, `lease_start_date`, `lease_end_date`, `status`) VALUES
(1, 1, 4, '2026-11-23 04:45:22', NULL, NULL, NULL, NULL, 'อนุมัติแล้ว'),
(2, 5, 5, '2026-11-24 15:58:49', '2026-12-10', '2027-01-30', '2026-12-10', '2027-01-30', 'อนุมัติแล้ว');

-- --------------------------------------------------------

--
-- Table structure for table `meter_records`
--

CREATE TABLE `meter_records` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `month` varchar(7) NOT NULL,
  `water_previous` decimal(10,2) NOT NULL,
  `water_current` decimal(10,2) NOT NULL,
  `electric_previous` decimal(10,2) NOT NULL,
  `electric_current` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `meter_records`
--

INSERT INTO `meter_records` (`id`, `room_id`, `month`, `water_previous`, `water_current`, `electric_previous`, `electric_current`, `created_at`) VALUES
(1, 1, '2026-06', 0.10, 0.95, 0.10, 1.00, '2026-11-19 06:41:27'),
(3, 1, '2026-12', 0.12, 0.50, 2.00, 111.00, '2026-11-19 07:07:12'),
(6, 1, '2026-10', 1.00, 12.00, 1.00, 12.00, '2026-11-19 08:13:33'),
(8, 1, '2026-05', 12.00, 20.96, 12.00, 1221.00, '2026-11-19 09:04:30');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `detail` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'รอดำเนินการ',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `user_id`, `subject`, `detail`, `status`, `admin_note`, `created_at`) VALUES
(1, 1, 'ประตูพัง', 'ประตุพังควย', 'กำลังดำเนินการ', '', '2026-11-18 13:13:42'),
(3, 3, 'ำกเะำ', 'ด่ด่', 'กำลังดำเนินการ', 'เทสๆๆ', '2026-11-18 14:34:21'),
(5, 3, 'เทสสสส', 'เท ส', 'ดำเนินการแล้ว', '', '2026-11-19 08:50:32');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `room_number` varchar(20) NOT NULL,
  `room_type` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'ว่าง',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_number`, `room_type`, `price`, `status`, `created_at`) VALUES
(1, '102', 'VVIP', 200.00, 'ว่าง', '2026-11-18 12:55:52'),
(4, '1212', 'VVIP', 15000.00, 'ไม่ว่าง', '2026-11-19 07:12:39'),
(5, '1202', 'ธรรมดา', 8000.00, 'ไม่ว่าง', '2026-11-24 15:55:29'),
(6, '1211', 'ธรรมด', 12000.00, 'ว่าง', '2026-11-24 16:11:07');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(150) NOT NULL,
  `role` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `room_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `role`, `created_at`, `room_id`) VALUES
(1, 'tan', '$2y$12$Rmmno/2YjdX.NCkSA8K/1.LNLSzXfHmS7I4fK6YEkMKZfwNu3disu', 'แทน', 'tenant', '2026-11-18 12:26:28', 4),
(2, 'admin', '$2y$12$Syn/0OzTsjEu19csFJROvuQqCXCqLGORa0qyhrYzfenlXVkeTsedS', 'ผู้ดูแลระบบ', 'admin', '2026-11-18 12:52:14', NULL),
(3, 'test1', '$2y$12$6NsOsdcV2lSMK3VVqQTWfObyTBB/nGYaWeW3NCS/DpHgEIOAjzj1q', 'ทดสอบบ00', 'tenant', '2026-11-18 13:41:20', 1),
(5, 'เทส', '$2y$12$mjD8CjANl4DvXfz03uJ1v.EWAEDXQDJdqFh5ku/9dK27HC3LLxgSi', 'เทสส77', 'tenant', '2026-11-24 15:57:37', 5);

-- --------------------------------------------------------

--
-- Table structure for table `utility_rates`
--

CREATE TABLE `utility_rates` (
  `id` int(11) NOT NULL,
  `water_rate` decimal(10,2) NOT NULL,
  `electric_rate` decimal(10,2) NOT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_id` (`room_id`,`month`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `meter_records`
--
ALTER TABLE `meter_records`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_number` (`room_number`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `utility_rates`
--
ALTER TABLE `utility_rates`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `meter_records`
--
ALTER TABLE `meter_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `utility_rates`
--
ALTER TABLE `utility_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
