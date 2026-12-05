-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 31, 2025 at 07:49 AM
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
-- Database: `job_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cover_letter` text DEFAULT NULL,
  `cv_filename` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `job_id`, `user_id`, `cover_letter`, `cv_filename`, `status`, `applied_at`) VALUES
(5, 16, 20, 'Hi I am good best', 'cv_68b01d337cc292.30617543_20.docx', '', '2025-08-28 11:10:11'),
(6, 16, 22, '', 'cv_68b259c9b57842.29047134_22.docx', 'Declined', '2025-08-29 22:09:17'),
(7, 17, 22, 'vdfbgfgdss', 'cv_68b25e9f523758.78864995_22.docx', '', '2025-08-29 22:29:55'),
(8, 18, 22, 'Hi binod is gay', 'cv_68b260bc5cc8d7.66628328_22.docx', 'Pending', '2025-08-29 22:38:56'),
(10, 18, 20, 'nnnnnn', 'cv_68b2bf01dd4947.30931713_20.docx', 'Approved', '2025-08-30 05:21:09');

-- --------------------------------------------------------

--
-- Table structure for table `interviews`
--

CREATE TABLE `interviews` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `interview_date` date NOT NULL,
  `interview_time` time NOT NULL,
  `interview_type` varchar(50) NOT NULL,
  `location` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `interviews`
--

INSERT INTO `interviews` (`id`, `application_id`, `interview_date`, `interview_time`, `interview_type`, `location`, `notes`, `status`, `created_at`) VALUES
(1, 5, '2025-08-29', '21:04:00', 'In-person', 'Come come', 'please come in formal deress', 'Scheduled', '2025-08-29 10:39:17'),
(2, 7, '2025-08-31', '09:00:00', 'In-person', 'Kathmandu', '', 'Scheduled', '2025-08-29 22:31:18');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `employer_id` int(11) DEFAULT NULL,
  `posted_by` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `salary` varchar(100) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'Open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `employer_id`, `posted_by`, `title`, `description`, `location`, `salary`, `type`, `category_id`, `posted_at`, `status`) VALUES
(16, 19, 'Rohan', 'kjhjd', 'kfafjhba', 'Kathmandu', '2000', 'Full-time', 4, '2025-08-26 07:27:53', 'Closed'),
(17, 23, 'mr Sulav Sir', 'lauda lasun kelahuney', 'per hr 5 rs pahinxa lasun ko kol nikalneyy expert chahiyoo', 'map here r aajha', '5', 'Full-time', 8, '2025-08-29 22:28:58', 'Open'),
(18, 23, 'mr Sulav Sir', 'binod ko lagi matraii ho job', 'kon heyy binod', 'pepsicola', '1', 'Part-time', 8, '2025-08-29 22:34:09', 'Closed');

-- --------------------------------------------------------

--
-- Table structure for table `job_categories`
--

CREATE TABLE `job_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_categories`
--

INSERT INTO `job_categories` (`id`, `name`) VALUES
(2, 'Accounting & Finance'),
(8, 'Customer Service'),
(4, 'Design'),
(7, 'Education'),
(5, 'Engineering'),
(6, 'Healthcare'),
(1, 'IT & Software'),
(3, 'Marketing');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `related_id`, `type`, `created_at`) VALUES
(2, 22, 'Application Approved', 'Your application for \'lauda lasun kelahuney\' at mr Sulav Sir has been approved. The employer may contact you for next steps.', 1, 7, 'application_approved', '2025-08-30 02:15:53'),
(3, 22, 'Interview Scheduled', 'You have been invited for an interview for \'lauda lasun kelahuney\' at mr Sulav Sir. \r\n                   \nDate: August 31, 2025 at 9:00 am\r\n                   \nType: In-person\r\n                   \nLocation: Kathmandu', 1, 7, 'interview_scheduled', '2025-08-30 02:16:18'),
(4, 22, 'Application Update', 'Your application for \'kjhjd\' at Rohan has been reviewed. Unfortunately, you were not selected for this position.', 1, 6, 'application_declined', '2025-08-30 02:21:35'),
(5, 20, 'Application Approved', 'Your application for \'binod ko lagi matraii ho job\' at mr Sulav Sir has been approved. The employer may contact you for next steps.', 0, 10, 'application_approved', '2025-08-30 10:25:50');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('seeker','employer','admin') NOT NULL DEFAULT 'seeker',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `user_type`, `created_at`) VALUES
(19, 'Rohan', 'rrohanbist@gmail.com', '$2y$10$OwJSqc97b5CxkkOm7QHuBeLIkQwN/P6YsnrjE4JSgBBBwoZdFjlo2', 'employer', '2025-08-22 07:40:10'),
(20, 'jiwan', 'abc@gmail.com', '$2y$10$s6mKtNhTvdjRu.CvIUp0MOGy5jpYHOduUAMu/p5ecK5dRoywJx5s.', '', '2025-08-22 07:41:09'),
(21, 'Heyhey', 'xyz@gmail.com', '$2y$10$4A.7j7FRBYOQXo08tPLfB.iCzWZtqLr0ysJNcn5soQD/lhYbhxYQi', '', '2025-08-28 12:44:42'),
(22, 'sulav', 's@gmail.com', '$2y$10$d9PdpyRVSNILzqTDLpRBCuKlwTeDJsR6WrJB0wPlgsTAO7sRe4m8G', '', '2025-08-29 22:07:42'),
(23, 'mr Sulav Sir', 'p@gmail.com', '$2y$10$m0hS0lmo7M58scbGrtf17OR5vesatMXq5e9stO6RgrIudQebzBqZy', 'employer', '2025-08-29 22:27:37'),
(24, 'admin', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2025-08-30 13:29:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_cvs`
--

CREATE TABLE `user_cvs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cv_filename` varchar(255) NOT NULL,
  `cv_original_name` varchar(255) NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_cvs`
--

INSERT INTO `user_cvs` (`id`, `user_id`, `cv_filename`, `cv_original_name`, `is_default`, `uploaded_at`) VALUES
(1, 20, 'cv_68b01d337cc292.30617543_20.docx', 'ATS classic HR resume.docx', 1, '2025-08-28 09:11:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `applicant_id` (`user_id`);

--
-- Indexes for table `interviews`
--
ALTER TABLE `interviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `job_categories`
--
ALTER TABLE `job_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_cvs`
--
ALTER TABLE `user_cvs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `interviews`
--
ALTER TABLE `interviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `job_categories`
--
ALTER TABLE `job_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_cvs`
--
ALTER TABLE `user_cvs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `interviews`
--
ALTER TABLE `interviews`
  ADD CONSTRAINT `interviews_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_cvs`
--
ALTER TABLE `user_cvs`
  ADD CONSTRAINT `user_cvs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
