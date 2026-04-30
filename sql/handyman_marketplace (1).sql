-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 20, 2026 at 04:04 PM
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
-- Database: `handyman_marketplace`
--

-- --------------------------------------------------------

--
-- Table structure for table `handyman_profiles`
--

CREATE TABLE `handyman_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `skills` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `rating` decimal(3,2) DEFAULT 0.00,
  `completed_jobs` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `handyman_profiles`
--

INSERT INTO `handyman_profiles` (`id`, `user_id`, `skills`, `bio`, `hourly_rate`, `rating`, `completed_jobs`) VALUES
(1, 3, 'Plumbing, Electrical, General Repairs', 'Experienced handyman with 10+ years in home repairs. Licensed and insured.', 45.00, 4.80, 156),
(2, 4, 'Cleaning, Organization, Deep Cleaning', 'Professional cleaner specializing in residential and office spaces.', 35.00, 4.90, 203),
(3, 5, 'Carpentry, Furniture Assembly, Painting', 'Skilled carpenter and painter. Quality work guaranteed.', 50.00, 4.70, 89),
(4, 7, 'plumbing', 'I am good at what i do.', 11.97, 3.00, 3),
(6, 10, 'plumbing', 'Sehr Gut', 9.97, 0.00, 0),
(7, 11, 'Electrical', 'I am an experienced electrician.', 14.00, 4.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `job_proposals`
--

CREATE TABLE `job_proposals` (
  `id` int(11) NOT NULL,
  `job_request_id` int(11) NOT NULL,
  `handyman_id` int(11) NOT NULL,
  `proposal_message` text DEFAULT NULL,
  `proposed_rate` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_proposals`
--

INSERT INTO `job_proposals` (`id`, `job_request_id`, `handyman_id`, `proposal_message`, `proposed_rate`, `status`, `created_at`) VALUES
(1, 5, 7, 'i can get the job done', 11.97, 'accepted', '2025-12-14 01:36:37'),
(2, 6, 7, 'I can change it properly', 11.97, 'accepted', '2025-12-14 02:24:26'),
(3, 7, 7, 'I can fix it', 11.97, 'accepted', '2025-12-15 00:35:09'),
(5, 9, 7, 'I am good plumber with years of experience. I can fix it', 11.97, 'pending', '2026-01-19 02:22:56'),
(6, 10, 11, 'I\'ve been fixing TVs for a while now, i can help you, it would take me roughly 6 hrs to do so, youre within budget with your offer', 14.00, 'accepted', '2026-01-20 00:58:33');

-- --------------------------------------------------------

--
-- Table structure for table `job_requests`
--

CREATE TABLE `job_requests` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `budget` decimal(10,2) DEFAULT 0.00,
  `status` enum('open','in_progress','completed','cancelled') DEFAULT 'open',
  `assigned_handyman_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_requests`
--

INSERT INTO `job_requests` (`id`, `customer_id`, `title`, `description`, `category`, `location`, `budget`, `status`, `assigned_handyman_id`, `created_at`) VALUES
(1, 1, 'Fix Leaking Kitchen Sink', 'My kitchen sink has been leaking for 2 days. Need urgent repair.', 'Plumbing', 'Downtown Area', 100.00, 'open', NULL, '2025-12-13 21:39:14'),
(2, 1, 'Deep Clean 3-Bedroom Apartment', 'Need a thorough cleaning before guests arrive this weekend.', 'Cleaning', 'North District', 150.00, 'open', NULL, '2025-12-13 21:39:14'),
(3, 2, 'Assemble IKEA Furniture', 'Bought a wardrobe and desk that need assembly. All parts included.', 'Carpentry', 'West Side', 80.00, 'open', NULL, '2025-12-13 21:39:14'),
(4, 2, 'Paint Living Room', 'Want to repaint my living room walls. About 300 sq ft.', 'Painting', 'East District', 250.00, 'open', NULL, '2025-12-13 21:39:14'),
(5, 6, 'Change pipes', 'i need the pipes in my kitchen changed', 'Plumbing', 'Pembroke, Malta', 200.00, 'completed', 7, '2025-12-13 22:06:05'),
(6, 6, 'Change Tires', 'I need someone to change my tires', 'Other', 'Pembroke malta', 200.00, 'completed', 7, '2025-12-14 02:23:13'),
(7, 6, 'Fix Phone', 'I need my iphone screen replaced', 'Electrical', 'Pembroke malta', 100.00, 'completed', 7, '2025-12-15 00:32:29'),
(9, 6, 'Fix Kitchen pipes', 'My sink is leaking', 'Plumbing', 'pembroke, Malta', 100.00, 'open', NULL, '2026-01-19 02:21:50'),
(10, 12, 'Fix TV', 'My TV just stopped working after a power outage', 'Electrical', 'Pembroke, Malta', 100.01, 'completed', 11, '2026-01-20 00:56:27');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `handyman_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `review` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `job_id`, `handyman_id`, `customer_id`, `rating`, `review`, `created_at`) VALUES
(1, 7, 7, 6, 4, '', '2026-01-19 00:53:37'),
(2, 6, 7, 6, 2, '', '2026-01-19 00:59:27'),
(3, 10, 11, 12, 4, 'He was fast and snappy', '2026-01-20 02:00:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('customer','handyman') NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `user_type`, `profile_image`, `created_at`) VALUES
(1, 'Alice Customer', 'alice@customer.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, '2025-12-13 21:39:14'),
(2, 'Bob Customer', 'bob@customer.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', NULL, '2025-12-13 21:39:14'),
(3, 'John Smith', 'john@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman', NULL, '2025-12-13 21:39:14'),
(4, 'Sarah Johnson', 'sarah@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman', NULL, '2025-12-13 21:39:14'),
(5, 'Mike Wilson', 'mike@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman', NULL, '2025-12-13 21:39:14'),
(6, 'Kate Anderson', 'kate@gmail.com', '$2y$10$5NNAqyZ6a/NpHoL.OwuemeHVuV0zJeOOazbN2ot40.rfR8GsjV/A.', 'customer', NULL, '2025-12-13 21:52:59'),
(7, 'Kevin Onyia', 'kevin@gmail.com', '$2y$10$9rDx1rCgmUD4.A9a.QLRqe4.QCePWrCeiYo/DEOoZW8Jefuz915Ky', 'handyman', NULL, '2025-12-13 22:04:43'),
(10, 'Jake Peterson', 'jake@gmail.com', '$2y$10$iNO3QA62yGFp.KHnWAh7HeIOC1LVr0GyARO/ll1CrEVT4EUzpxhe.', 'handyman', NULL, '2026-01-18 00:58:40'),
(11, 'Victor Okafor', 'victor@gmail.com', '$2y$10$MwRjkfhASQS6gdHfYIiQ5uOuqYSvonRdnwEadRCzxi.bAqkN8H9cO', 'handyman', NULL, '2026-01-20 00:52:50'),
(12, 'Joseph Adams', 'joseph@gmail.com', '$2y$10$/Q48MnxCsCrSAs1/5nh/zeDsFfJvp/DH2BYcpyG6CON2DgtEkSYhm', 'customer', NULL, '2026-01-20 00:54:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `handyman_profiles`
--
ALTER TABLE `handyman_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `job_proposals`
--
ALTER TABLE `job_proposals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_request_id` (`job_request_id`),
  ADD KEY `handyman_id` (`handyman_id`);

--
-- Indexes for table `job_requests`
--
ALTER TABLE `job_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `assigned_handyman_id` (`assigned_handyman_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_job_rating` (`job_id`),
  ADD KEY `idx_handyman_ratings` (`handyman_id`),
  ADD KEY `idx_customer_ratings` (`customer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `handyman_profiles`
--
ALTER TABLE `handyman_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `job_proposals`
--
ALTER TABLE `job_proposals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `job_requests`
--
ALTER TABLE `job_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `handyman_profiles`
--
ALTER TABLE `handyman_profiles`
  ADD CONSTRAINT `handyman_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_proposals`
--
ALTER TABLE `job_proposals`
  ADD CONSTRAINT `job_proposals_ibfk_1` FOREIGN KEY (`job_request_id`) REFERENCES `job_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_proposals_ibfk_2` FOREIGN KEY (`handyman_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_requests`
--
ALTER TABLE `job_requests`
  ADD CONSTRAINT `job_requests_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_requests_ibfk_2` FOREIGN KEY (`assigned_handyman_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`handyman_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
