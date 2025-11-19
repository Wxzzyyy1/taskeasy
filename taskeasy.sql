-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 11, 2025 at 09:04 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `taskeasy`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `CreateTaskReminderNotifications` ()   BEGIN
    -- แจ้งเตือนงานที่ใกล้ครบกำหนด
    INSERT INTO notifications (user_id, task_id, title, message, type)
    SELECT 
        t.user_id, 
        t.id, 
        CONCAT('งาน "', t.title, '" ใกล้ครบกำหนด'),
        CONCAT('งาน "', t.title, '" จะครบกำหนดในวันที่ ', t.deadline),
        'task_due_soon'
    FROM 
        tasks t
    WHERE 
        t.status != 'completed' 
        AND t.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `task_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('task_reminder','task_due_soon','task_completed','system') NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `task_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 4, 13, 'งานใหม่ถูกสร้าง', 'งาน \"1313\" ถูกเพิ่มเรียบร้อยแล้ว', 'system', 0, '2025-02-18 14:11:11'),
(2, 4, 14, 'งานใหม่ถูกสร้าง', 'งาน \"ๅๅ-\" ถูกเพิ่มเรียบร้อยแล้ว', 'system', 0, '2025-02-18 14:13:47'),
(3, 1, 15, 'งานใหม่ถูกสร้าง', 'งาน \"31\" ถูกเพิ่มเรียบร้อยแล้ว', 'system', 0, '2025-02-18 15:24:44');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `deadline` date NOT NULL,
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
  `category` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `user_id`, `title`, `description`, `start_date`, `deadline`, `priority`, `status`, `category`, `created_at`, `updated_at`) VALUES
(5, 1, '31344', '31', '2025-02-17', '2025-02-18', 'medium', 'completed', '31', '2025-02-18 11:11:41', '2025-02-18 17:21:27'),
(6, 1, '31', '31', '2025-02-25', '2025-02-26', 'high', 'completed', '', '2025-02-18 11:12:55', '2025-02-18 12:20:31'),
(7, 1, '1313', '3131', '2025-02-02', '2025-02-23', 'medium', 'completed', '', '2025-02-18 12:18:36', '2025-02-18 16:43:18'),
(8, 1, '-ๅ', '-ๅ', '2222-02-22', '2222-02-22', 'medium', 'pending', '', '2025-02-18 12:22:14', '2025-02-18 12:22:14'),
(9, 1, '13', '13131', '2025-02-17', '2025-02-18', 'medium', 'pending', '', '2025-02-18 12:45:53', '2025-02-18 12:45:53'),
(10, 1, '41', '41', '2025-02-16', '2025-02-18', 'medium', 'pending', '', '2025-02-18 12:46:06', '2025-02-18 12:46:06'),
(11, 1, '15', '14', '2025-02-17', '2025-02-18', 'medium', 'pending', '', '2025-02-18 12:46:29', '2025-02-18 12:46:29'),
(12, 1, '13', '1313', '2025-02-16', '2025-02-18', 'medium', 'pending', '42', '2025-02-18 12:46:50', '2025-02-18 12:46:50'),
(13, 4, 'ภๅ/', '/ๅภ', '2025-02-16', '2025-02-18', 'low', 'completed', '', '2025-02-18 14:11:11', '2025-02-18 14:31:43'),
(14, 4, 'ๅๅ------', 'ๅ-ๅ-ๅ', '2025-02-16', '2025-02-18', 'medium', 'pending', '', '2025-02-18 14:13:47', '2025-02-18 14:40:12'),
(15, 1, '31', '31', '2025-01-28', '2025-02-14', 'low', 'pending', '', '2025-02-18 15:24:44', '2025-02-18 15:24:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `fullname`, `phone`, `avatar`) VALUES
(1, 'w', '', '$2y$10$Hl/uXpmA0ZLXw7WUbQpmmutIXEwj3pYLJVKTfMbJbVGATxZlLzcz6', 'w', '0', NULL),
(2, 'ww', '', '$2y$10$6x6.iwuhNCVw65Q4llBzluQWf3v9z2LkpS1YYKVZCNbuZWMfNzX1e', 'ww', 'ww', NULL),
(3, 'www', '', '$2y$10$ezeKU/7Tzl6hIKmxefs7buxOtrI2vevb5DgwU53TO2iDshNFBQ3jm', 'www', 'www', NULL),
(4, 'a', 'aa@a.com', '$2y$10$EAA.c7l89iwhbvJs57duNO34yHLcpeFIAh1MTlPq.FrW5MweaN2ue', 'aa', '0610517059', NULL),
(5, 'asfsa', 'safdas@saf.acom', '$2y$10$vhG94WnUxW4ZWLSNrbaGduqIO2Skb43tJlVxvoaHqb55rPeh0KE1.', 'w', '13', NULL),
(6, 'e', 'e@e.e', '$2y$10$eaf.HKFddHGMzzQjwqwuX.7b0Y6widWkC548DR.gaAKgPwr6YdiDS', '1', '1', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` int(11) NOT NULL,
  `notify_time` enum('15 นาที','1 ชั่วโมง','1 วัน') DEFAULT '15 นาที',
  `email_notification` tinyint(1) DEFAULT 1,
  `language` enum('ไทย','English') DEFAULT 'ไทย',
  `theme` enum('โหมดสว่าง','โหมดมืด') DEFAULT 'โหมดสว่าง',
  `font_size` enum('ขนาดปกติ','ขนาดใหญ่') DEFAULT 'ขนาดปกติ'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `notify_time`, `email_notification`, `language`, `theme`, `font_size`) VALUES
(4, '15 นาที', 1, 'ไทย', '', 'ขนาดปกติ');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `daily_task_reminder_event` ON SCHEDULE EVERY 1 DAY STARTS '2025-02-18 20:51:40' ON COMPLETION NOT PRESERVE ENABLE DO CALL CreateTaskReminderNotifications()$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
