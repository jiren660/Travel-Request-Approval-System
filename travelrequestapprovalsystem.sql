-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2025 at 08:09 AM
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
-- Database: `travelrequestapprovalsystem`
--

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `created_at`) VALUES
(11, 'CS Computer Science', '2025-11-29 11:59:19'),
(12, 'IT Information Technology', '2025-11-29 11:59:19'),
(13, 'ACT Associate in Computer Technology', '2025-11-29 11:59:19');

-- --------------------------------------------------------

--
-- Table structure for table `expense_types`
--

CREATE TABLE `expense_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_types`
--

INSERT INTO `expense_types` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Transportation', 'Bus, flight, or ride-share fares for official trips', '2025-11-29 11:54:57'),
(2, 'Meals', 'Meals during official trips', '2025-11-29 11:54:57'),
(3, 'Lodging', 'Hotels, dorm accommodations, or hostels', '2025-11-29 11:54:57'),
(4, 'Per diem', 'Daily allowance', '2025-11-29 11:54:57'),
(5, 'Miscellaneous', 'Other minor approved expenses for trips', '2025-11-29 11:54:57'),
(6, 'Registration Fees', 'Conference or seminar registration', '2025-11-29 15:53:44'),
(7, 'Supplies', 'Academic materials, lab kits, or other necessary supplies', '2025-11-29 15:53:44');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `link` varchar(512) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 2, 'Your travel request has been approved!', 'viewrequest.php?id=2', 1, '2025-11-29 15:31:45'),
(2, 2, 'Your travel request has been approved!', 'viewrequest.php?id=3', 0, '2025-12-09 19:10:51'),
(3, 2, 'Your travel request has been approved!', 'viewrequest.php?id=4', 0, '2025-12-09 19:11:12'),
(4, 2, 'Your travel request has been approved!', 'viewrequest.php?id=6', 0, '2025-12-09 19:37:13'),
(5, 2, 'Your travel request has been rejected.', 'viewrequest.php?id=5', 0, '2025-12-09 19:37:17'),
(6, 2, 'Your travel request has been approved!', 'viewrequest.php?id=8', 0, '2025-12-09 19:45:02'),
(7, 2, 'Your travel request has been rejected.', 'viewrequest.php?id=7', 0, '2025-12-09 19:45:15'),
(8, 2, 'Your travel request has been approved!', 'viewrequest.php?id=10', 0, '2025-12-09 19:50:51'),
(9, 2, 'Your travel request has been rejected.', 'viewrequest.php?id=9', 0, '2025-12-09 19:51:24'),
(10, 2, 'Your travel request has been approved!', 'viewrequest.php?id=11', 0, '2025-12-09 20:23:53'),
(11, 2, 'Your travel request has been approved!', 'viewrequest.php?id=11', 0, '2025-12-09 20:25:39'),
(12, 2, 'Your travel request has been rejected.', 'viewrequest.php?id=13', 0, '2025-12-09 20:31:26'),
(13, 2, 'Your travel request has been approved!', 'viewrequest.php?id=12', 0, '2025-12-09 20:31:41'),
(14, 2, 'Your travel request was automatically cancelled because the travel date has already passed.', 'viewrequest.php?id=16', 0, '2025-12-11 20:56:57'),
(15, 2, 'Your travel request has been approved!', 'viewrequest.php?id=15', 0, '2025-12-11 20:59:38'),
(16, 2, 'Your travel request has been rejected.', 'viewrequest.php?id=14', 0, '2025-12-11 21:00:28'),
(18, 1, 'New travel request submitted by kim.', 'admin/viewrequest.php?id=20', 0, '2025-12-12 11:01:49'),
(19, 1, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=21', 0, '2025-12-12 11:20:50'),
(30, 1, 'New travel request submitted by user.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 10:46:32'),
(31, 8, 'New travel request submitted by user.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 10:46:32'),
(32, 9, 'Your travel request has been approved!', 'viewrequest.php?id=34', 0, '2025-12-18 12:43:42'),
(33, 2, 'Your travel request has been approved!', 'viewrequest.php?id=21', 0, '2025-12-18 12:46:12'),
(34, 2, 'Your travel request has been approved!', 'viewrequest.php?id=21', 0, '2025-12-18 12:47:45'),
(35, 2, 'Your travel request has been approved!', 'viewrequest.php?id=21', 0, '2025-12-18 12:49:19'),
(36, 2, 'Your travel request has been approved!', 'viewrequest.php?id=21', 0, '2025-12-18 12:50:01'),
(37, 1, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 12:50:40'),
(38, 8, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 12:50:40'),
(39, 1, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 12:50:50'),
(40, 8, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=0', 0, '2025-12-18 12:50:50'),
(41, 2, 'Your travel request has been approved!', 'viewrequest.php?id=35', 0, '2025-12-18 12:53:10'),
(42, 1, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=37', 0, '2025-12-18 14:39:48'),
(43, 8, 'New travel request submitted by kim.', '/normaltravel/travel/admin/viewrequest.php?id=37', 0, '2025-12-18 14:39:48');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 2, '5e27ff423ee57975e6fef852103c1329b645e323e4e3b385040281ef145fda7d', '2025-12-13 09:29:46', '2025-12-13 15:29:46'),
(2, 2, '002fb2ad784f604789e2e0c99a494d6cca7cfe7dcacb679c444ff76eefbec200', '2025-12-13 09:31:16', '2025-12-13 15:31:16'),
(3, 2, 'f2ebeaba100e3ba49812d19ed4c592b64d0afdf25968f52b3b0152435a5f8d74', '2025-12-13 09:33:44', '2025-12-13 15:33:44'),
(4, 2, '753155fe49b4b10c2ce99579e0f1ad9640568b2476f2dec2b31ff2d9f9629551', '2025-12-13 09:34:45', '2025-12-13 15:34:45'),
(5, 2, 'e2d224bbba89c804a72ac45c11d4971d2230f86b478cf7dd456afeae5a91f769', '2025-12-13 09:34:54', '2025-12-13 15:34:54');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `created_at`) VALUES
(1, 'admin', '2025-11-29 11:54:57'),
(2, 'user', '2025-11-29 11:54:57');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Seminar', 'Attendance to external seminar', '2025-11-29 11:54:57'),
(2, 'Conference', 'External conference attendance', '2025-11-29 11:54:57'),
(3, 'Field Inspection', 'On-site inspection or survey', '2025-11-29 11:54:57'),
(4, 'Travel for Purchase', 'Travel for procurement or purchase', '2025-11-29 11:54:57'),
(5, 'Hackathon/Competitions', 'Participation in academic or programming competitions', '2025-11-29 15:55:55'),
(6, 'Research Trip', 'Travel related to faculty/student research projects', '2025-11-29 15:55:55'),
(7, 'Community Outreach', 'College-organized outreach or extension activities', '2025-11-29 15:55:55');

-- --------------------------------------------------------

--
-- Table structure for table `travel_expense`
--

CREATE TABLE `travel_expense` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `expense_type_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `travel_expense`
--

INSERT INTO `travel_expense` (`id`, `request_id`, `expense_type_id`, `amount`, `note`, `created_at`) VALUES
(1, 1, 2, 990.00, NULL, '2025-11-29 15:12:53'),
(2, 1, 4, 89.00, NULL, '2025-11-29 15:12:53'),
(3, 1, 1, 1010.00, NULL, '2025-11-29 15:12:53'),
(4, 1, 5, 899.00, NULL, '2025-11-29 15:12:53'),
(5, 2, 4, 990.00, NULL, '2025-11-29 15:23:57'),
(9, 3, 5, 900.00, NULL, '2025-11-29 16:37:30'),
(10, 3, 2, 122.00, NULL, '2025-11-29 16:37:30'),
(11, 4, 2, 900.00, NULL, '2025-12-09 19:10:15'),
(12, 5, 2, 222.00, NULL, '2025-12-09 19:36:39'),
(13, 5, 2, 3252.00, NULL, '2025-12-09 19:36:39'),
(14, 5, 3, 626.00, NULL, '2025-12-09 19:36:39'),
(15, 6, 7, 9.00, NULL, '2025-12-09 19:36:57'),
(16, 6, 2, 73.00, NULL, '2025-12-09 19:36:57'),
(17, 7, 5, 900000.00, NULL, '2025-12-09 19:43:04'),
(18, 8, 6, 889.00, NULL, '2025-12-09 19:43:19'),
(19, 8, 5, 32.00, NULL, '2025-12-09 19:43:19'),
(20, 9, 3, 88.00, NULL, '2025-12-09 19:50:17'),
(21, 9, 3, 888.00, NULL, '2025-12-09 19:50:17'),
(22, 9, 2, 777.00, NULL, '2025-12-09 19:50:17'),
(23, 10, 3, 8888.00, NULL, '2025-12-09 19:50:36'),
(24, 10, 2, 99.00, NULL, '2025-12-09 19:50:36'),
(25, 10, 6, 787.00, NULL, '2025-12-09 19:50:36'),
(26, 11, 5, 88.00, NULL, '2025-12-09 20:14:24'),
(27, 12, 3, 90.00, NULL, '2025-12-09 20:30:56'),
(28, 12, 5, 788.00, NULL, '2025-12-09 20:30:56'),
(29, 13, 2, 26.00, NULL, '2025-12-09 20:31:14'),
(30, 13, 3, 2626.00, NULL, '2025-12-09 20:31:14'),
(31, 14, 2, 3.00, NULL, '2025-12-09 20:39:52'),
(32, 15, 3, 8.00, NULL, '2025-12-09 20:40:11'),
(33, 16, 2, 90.00, NULL, '2025-12-09 20:40:35'),
(34, 16, 4, 76.00, NULL, '2025-12-09 20:40:35'),
(35, 17, 2, 335.00, NULL, '2025-12-12 09:52:30'),
(36, 19, 2, 9.00, NULL, '2025-12-12 10:56:26'),
(37, 20, 3, 6.00, NULL, '2025-12-12 11:01:49'),
(38, 21, 3, 68.00, NULL, '2025-12-12 11:20:50'),
(40, 34, 2, 99.00, NULL, '2025-12-18 10:46:32'),
(41, 35, 3, 47.00, NULL, '2025-12-18 12:50:50'),
(42, 36, 3, 4.00, NULL, '2025-12-18 14:37:08'),
(43, 37, 2, 57.00, NULL, '2025-12-18 14:39:48');

-- --------------------------------------------------------

--
-- Table structure for table `travel_request`
--

CREATE TABLE `travel_request` (
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `destination` varchar(255) NOT NULL,
  `purpose` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `approved_budget` decimal(12,2) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `handled_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `handled_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `travel_request`
--

INSERT INTO `travel_request` (`request_id`, `user_id`, `subject_id`, `destination`, `purpose`, `start_date`, `end_date`, `total_cost`, `approved_budget`, `remarks`, `status`, `handled_by`, `created_at`, `handled_at`, `updated_at`) VALUES
(1, 2, 2, 'sample', 'SAMPLE', '2025-11-30', '2025-12-03', 2988.00, NULL, 'sasd', 'cancelled', NULL, '2025-11-29 15:12:53', NULL, '2025-12-11 20:56:47'),
(2, 2, 3, 'sample', 'huhu', '2025-12-05', '2025-12-10', 990.00, 990.00, '', 'approved', 1, '2025-11-29 15:23:57', '2025-11-29 15:31:45', '2025-12-11 20:56:47'),
(3, 2, 5, 'Manila Zoo', 'Hack', '2025-11-30', '2025-12-02', 1022.00, 0.00, 'sshah', 'approved', 1, '2025-11-29 16:06:59', '2025-12-09 19:10:51', '2025-12-11 20:56:47'),
(4, 2, 7, 'Manila Zoo', 'hheehheheh', '2025-12-19', '2025-12-27', 900.00, 0.00, 'hdiaai', 'approved', 1, '2025-12-09 19:10:15', '2025-12-09 19:11:12', '2025-12-11 20:56:47'),
(5, 2, 2, 'Boracay', 'shauha', '2025-12-19', '2025-12-20', 4100.00, NULL, '', 'rejected', 1, '2025-12-09 19:36:39', '2025-12-09 19:37:17', '2025-12-11 20:56:47'),
(6, 2, 3, 'aagaga', 'agagahahah', '2025-12-19', '2025-12-27', 82.00, 88.00, 'goooooooo', 'approved', 1, '2025-12-09 19:36:57', '2025-12-09 19:37:13', '2025-12-11 20:56:47'),
(7, 2, 3, 'aihiaheiae', 'aghdgahdgahd', '2025-12-26', '2026-01-09', 900000.00, NULL, '', 'rejected', 1, '2025-12-09 19:43:04', '2025-12-09 19:45:15', '2025-12-11 20:56:47'),
(8, 2, 7, 'assaga', 'hah', '2025-12-20', '2025-12-25', 921.00, 0.00, '', 'approved', 1, '2025-12-09 19:43:19', '2025-12-09 19:45:02', '2025-12-11 20:56:47'),
(9, 2, 3, 'Lonita Park', 'hhgf', '2025-12-27', '2025-12-30', 1753.00, NULL, '', 'rejected', 1, '2025-12-09 19:50:17', '2025-12-09 19:51:24', '2025-12-11 20:56:47'),
(10, 2, 3, 'tfytfyt', 'hfh', '2025-12-18', '2025-12-19', 9774.00, 8888.00, '88', 'approved', 1, '2025-12-09 19:50:36', '2025-12-09 19:50:51', '2025-12-11 20:56:47'),
(11, 2, 3, 'uuu', 'gggggggg', '2025-12-19', '2025-12-25', 88.00, 900.00, 'tryryryry', 'approved', 1, '2025-12-09 20:14:24', '2025-12-09 20:25:39', '2025-12-11 20:56:47'),
(12, 2, 3, 'last please', 'huhu', '2025-12-26', '2026-01-08', 878.00, 878.00, 'no', 'approved', 1, '2025-12-09 20:30:56', '2025-12-09 20:31:41', '2025-12-11 20:56:47'),
(13, 2, 3, 'comeeeeeeeeeeee', 'aaaaaaaa', '2025-12-26', '2025-12-27', 2652.00, NULL, '', 'rejected', 1, '2025-12-09 20:31:14', '2025-12-09 20:31:26', '2025-12-11 20:56:47'),
(14, 2, 2, 'last na', 'ssfa', '2026-01-02', '2026-01-15', 3.00, NULL, 'sorry', 'rejected', 1, '2025-12-09 20:39:52', '2025-12-11 21:00:28', '2025-12-11 21:00:28'),
(15, 2, 6, 'ehshe', 'sh433y3', '2025-12-16', '2025-12-19', 8.00, 0.00, 'huh', 'approved', 1, '2025-12-09 20:40:11', '2025-12-11 20:59:38', '2025-12-11 20:59:38'),
(16, 2, 3, 'dg', '43', '2025-12-09', '2025-12-09', 166.00, NULL, 'Request automatically cancelled because the travel date has already passed.', 'cancelled', 1, '2025-12-09 20:40:35', NULL, '2025-12-11 20:56:57'),
(17, 2, 7, 'hhi', 'heu', '2025-12-27', '2026-01-03', 335.00, NULL, NULL, 'pending', NULL, '2025-12-12 09:52:30', NULL, '2025-12-12 09:52:30'),
(19, 2, 5, 'Sample', 'ahaah', '2025-12-20', '2025-12-26', 9.00, NULL, NULL, 'pending', NULL, '2025-12-12 10:56:26', NULL, '2025-12-12 10:56:26'),
(20, 2, 3, 'agag', 'gagaga', '2025-12-18', '2025-12-25', 6.00, NULL, NULL, 'pending', NULL, '2025-12-12 11:01:49', NULL, '2025-12-12 11:01:49'),
(21, 2, 5, 'hhuuuhuhu', 'uhuh', '2025-12-22', '2025-12-31', 68.00, 0.00, '', 'approved', 1, '2025-12-12 11:20:50', '2025-12-18 12:50:01', '2025-12-18 12:50:01'),
(34, 9, 7, 'dag', 'ga', '2026-01-02', '2026-01-17', 99.00, 99.00, 'sige', 'approved', 1, '2025-12-18 10:46:32', '2025-12-18 12:43:42', '2025-12-18 12:43:42'),
(35, 2, 2, 'agga', '7q6t7q', '2025-12-27', '2026-01-02', 47.00, 0.00, '', 'approved', 1, '2025-12-18 12:50:50', '2025-12-18 12:53:10', '2025-12-18 12:53:10'),
(36, 2, 5, 'ah', 'hahah', '2025-12-27', '2025-12-27', 4.00, NULL, NULL, 'pending', NULL, '2025-12-18 14:37:08', NULL, '2025-12-18 14:37:08'),
(37, 2, 2, 'ag', 'ah', '2025-12-19', '2025-12-20', 57.00, NULL, NULL, 'pending', NULL, '2025-12-18 14:39:48', NULL, '2025-12-18 14:39:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `department_id` int(10) UNSIGNED DEFAULT NULL,
  `role_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `middle_name`, `last_name`, `email`, `username`, `password`, `department_id`, `role_id`, `created_at`) VALUES
(1, 'System', '', 'Admin', 'admin@gmail.com', 'Administrator', '$2y$10$KkWUwmOSxen8W5pp1aWjEerF2e/XbbdLa0k4TwIgjiCCVqOaRIGCi', 11, 1, '2025-11-29 15:30:05'),
(2, 'Kim', '', 'Natividad', 'kimnatividad.com@gmail.com', 'kim', '$2y$10$ljzRrWgq47xbdmcigrg4KeAzudQ2KkDFaauvq0YBBZRvXfvMZXURW', 11, 2, '2025-11-29 12:40:43'),
(8, 'Admin', NULL, '2', 'admin@2gmail.com', 'admin2', '$2y$10$EG3t7ftydwU7ceaYxmHLR.GnR1gsZziV/xkyMda22pxpH008qlF2a', NULL, 1, '2025-12-18 10:13:16'),
(9, 'Test', 'Test', 'TTest', 'jocavo7446@roastic.com', 'user', '$2y$10$ErKonnRw/oaFV5rCqo9iHuCJEJtzl/vHVjC.DQHb1lCi1Jeq8wJPm', 11, 2, '2025-12-18 10:16:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `uq_departments_name` (`name`);

--
-- Indexes for table `expense_types`
--
ALTER TABLE `expense_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_is_read` (`is_read`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `travel_expense`
--
ALTER TABLE `travel_expense`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_te_request` (`request_id`),
  ADD KEY `idx_te_expensetype` (`expense_type_id`);

--
-- Indexes for table `travel_request`
--
ALTER TABLE `travel_request`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `fk_tr_req_subject` (`subject_id`),
  ADD KEY `fk_tr_req_handled_by` (`handled_by`),
  ADD KEY `idx_tr_user` (`user_id`),
  ADD KEY `idx_tr_status` (`status`),
  ADD KEY `idx_tr_dates` (`start_date`,`end_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `fk_users_department` (`department_id`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `expense_types`
--
ALTER TABLE `expense_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `travel_expense`
--
ALTER TABLE `travel_expense`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `travel_request`
--
ALTER TABLE `travel_request`
  MODIFY `request_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `travel_expense`
--
ALTER TABLE `travel_expense`
  ADD CONSTRAINT `fk_te_expense_type` FOREIGN KEY (`expense_type_id`) REFERENCES `expense_types` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_te_request` FOREIGN KEY (`request_id`) REFERENCES `travel_request` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `travel_request`
--
ALTER TABLE `travel_request`
  ADD CONSTRAINT `fk_tr_req_handled_by` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tr_req_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tr_req_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
