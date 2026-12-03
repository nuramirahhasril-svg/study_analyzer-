-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 03:47 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `study_analyzer`
--

-- --------------------------------------------------------

--
-- Table structure for table `api_tokens`
--

CREATE TABLE `api_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_plans`
--

CREATE TABLE `study_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(120) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `plan_date` date NOT NULL,
  `plan_time` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_plans`
--

INSERT INTO `study_plans` (`id`, `user_id`, `title`, `notes`, `plan_date`, `plan_time`, `created_at`) VALUES
(2, 2, 'programming', '', '2026-12-01', '10:10:00', '2026-11-29 12:37:21'),
(3, 2, 'Japanese language', '', '2026-12-03', '11:00:00', '2026-11-29 16:22:24'),
(5, 2, 'networking', '', '2026-12-04', '20:00:00', '2026-11-29 16:34:09'),
(6, 2, 'server', 'chapter 3', '2026-12-05', '10:00:00', '2026-12-02 15:20:59');

-- --------------------------------------------------------

--
-- Table structure for table `study_preferences`
--

CREATE TABLE `study_preferences` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `daily_goal_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 120,
  `default_session_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 25,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_preferences`
--

INSERT INTO `study_preferences` (`user_id`, `daily_goal_minutes`, `default_session_minutes`, `updated_at`) VALUES
(1, 120, 25, '2026-11-26 15:47:33'),
(2, 120, 25, '2026-11-26 15:48:39');

-- --------------------------------------------------------

--
-- Table structure for table `study_recommendations`
--

CREATE TABLE `study_recommendations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `recommendation_date` date NOT NULL,
  `recommended_minutes` smallint(5) UNSIGNED NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_recommendations`
--

INSERT INTO `study_recommendations` (`id`, `user_id`, `recommendation_date`, `recommended_minutes`, `reason`, `created_at`) VALUES
(3, 1, '2026-11-26', 25, 'Start with a focused 25-minute session and build a steady routine.', '2026-11-26 15:48:08'),
(4, 2, '2026-11-26', 25, 'Start with a focused 25-minute session and build a steady routine.', '2026-11-26 15:48:45'),
(11, 2, '2026-11-27', 25, 'Your 7-day average is 7 minutes a day. Try 25 focused minutes today.', '2026-11-26 16:01:39'),
(19, 2, '2026-11-29', 0, 'You have reached your daily study goal. Take a well-earned break.', '2026-11-29 12:32:47'),
(55, 2, '2026-11-30', 0, 'You have reached your daily study goal. Take a well-earned break.', '2026-11-29 16:24:42'),
(102, 2, '2026-12-01', 25, 'Your 7-day average is 52 minutes a day. Try 25 focused minutes today.', '2026-11-30 16:06:23'),
(119, 2, '2026-12-02', 25, 'Your 7-day average is 56 minutes a day. Try 25 focused minutes today.', '2026-12-01 16:35:39'),
(134, 2, '2026-12-03', 25, 'Your 7-day average is 62 minutes a day. Try 25 focused minutes today.', '2026-12-02 16:26:15');

-- --------------------------------------------------------

--
-- Table structure for table `study_sessions`
--

CREATE TABLE `study_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `subject` varchar(100) NOT NULL,
  `planned_seconds` int(10) UNSIGNED NOT NULL,
  `elapsed_seconds` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('running','paused','completed','cancelled') NOT NULL DEFAULT 'running',
  `started_at` datetime NOT NULL,
  `running_since` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_sessions`
--

INSERT INTO `study_sessions` (`id`, `user_id`, `subject`, `planned_seconds`, `elapsed_seconds`, `status`, `started_at`, `running_since`, `ended_at`) VALUES
(1, 2, 'server', 1500, 1500, 'completed', '2026-11-26 23:49:09', NULL, '2026-11-27 00:14:09'),
(2, 2, 'database', 1800, 1800, 'completed', '2026-11-27 00:32:10', NULL, '2026-11-27 01:02:10'),
(3, 2, 'cybersecurity', 1800, 1800, 'completed', '2026-11-29 20:33:16', NULL, '2026-11-29 21:03:16'),
(4, 2, 'web development', 1500, 1500, 'completed', '2026-11-29 21:21:05', NULL, '2026-11-29 21:46:05'),
(5, 2, 'japanese language', 1500, 1500, 'completed', '2026-11-29 22:06:43', NULL, '2026-11-29 22:31:43'),
(6, 2, 'pc assembly', 1800, 1800, 'completed', '2026-11-29 22:51:36', NULL, '2026-11-29 23:21:36'),
(7, 2, 'server', 1500, 1500, 'completed', '2026-11-29 23:26:32', NULL, '2026-11-29 23:51:32'),
(8, 2, 'software development', 1500, 1500, 'completed', '2026-11-30 00:30:25', NULL, '2026-11-30 00:55:25'),
(9, 2, 'networking', 1500, 1500, 'completed', '2026-11-30 21:40:44', NULL, '2026-11-30 22:05:44'),
(10, 2, 'cybersecurity', 1800, 1800, 'completed', '2026-11-30 22:06:13', NULL, '2026-11-30 22:36:13'),
(11, 2, 'computer maintenance', 1500, 1500, 'completed', '2026-11-30 22:37:00', NULL, '2026-11-30 23:02:00'),
(12, 2, 'cybersecurity', 1800, 579, 'completed', '2026-11-30 23:15:42', NULL, '2026-11-30 23:25:21'),
(13, 2, 'software development', 600, 600, 'completed', '2026-11-30 23:35:57', NULL, '2026-11-30 23:45:57'),
(14, 2, 'web development', 1500, 1500, 'completed', '2026-11-30 23:49:29', NULL, '2026-12-01 00:14:29'),
(15, 2, 'Japanese language', 1500, 1500, 'completed', '2026-12-01 16:48:17', NULL, '2026-12-01 17:13:17'),
(16, 2, 'web development', 1800, 1800, 'completed', '2026-12-02 22:59:50', NULL, '2026-12-02 23:29:50'),
(17, 2, 'Japanese language', 1800, 1800, 'completed', '2026-12-02 23:54:55', NULL, '2026-12-03 00:25:03'),
(18, 2, 'Japanese language', 900, 900, 'completed', '2026-12-03 17:06:55', NULL, '2026-12-03 17:21:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'caetlyn', 'caetlynpheobe@gmail.com', '$2y$10$N..1mR51nAafE6AENexAcuoUvP7rGK8y8LxNexwmpEllU9lPdSAD.', '2026-11-26 15:47:28'),
(2, 'project', 'project@gmail.com', '$2y$10$1NQj0441PWqZWyYaFTa9oObextxJ1Uppvlg5E0bfSkDLjfgrNyMf.', '2026-11-26 15:48:31');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `api_tokens_hash_unique` (`token_hash`),
  ADD KEY `api_tokens_user_fk` (`user_id`);

--
-- Indexes for table `study_plans`
--
ALTER TABLE `study_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `study_plans_user_date_time` (`user_id`,`plan_date`,`plan_time`);

--
-- Indexes for table `study_preferences`
--
ALTER TABLE `study_preferences`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `study_recommendations`
--
ALTER TABLE `study_recommendations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `study_recommendations_user_date` (`user_id`,`recommendation_date`);

--
-- Indexes for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `study_sessions_user_status` (`user_id`,`status`),
  ADD KEY `study_sessions_user_ended` (`user_id`,`ended_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_tokens`
--
ALTER TABLE `api_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `study_plans`
--
ALTER TABLE `study_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `study_recommendations`
--
ALTER TABLE `study_recommendations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=150;

--
-- AUTO_INCREMENT for table `study_sessions`
--
ALTER TABLE `study_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD CONSTRAINT `api_tokens_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `study_plans`
--
ALTER TABLE `study_plans`
  ADD CONSTRAINT `study_plans_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `study_preferences`
--
ALTER TABLE `study_preferences`
  ADD CONSTRAINT `study_preferences_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `study_recommendations`
--
ALTER TABLE `study_recommendations`
  ADD CONSTRAINT `study_recommendations_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD CONSTRAINT `study_sessions_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
