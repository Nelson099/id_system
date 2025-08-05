-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 28, 2025 at 04:41 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `first_name`, `last_name`, `email`, `password`) VALUES
(1, 'SIMON', 'KADILI', 'simon@gmail.com', '$2y$10$b2Bgc6FQjnt8tNRXIaBvaOyqn37iuFyJ2q5wA1uGR/qVhnrPkp9ye');

-- --------------------------------------------------------

--
-- Table structure for table `bursar`
--

CREATE TABLE `bursar` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `bursar`
--

INSERT INTO `bursar` (`id`, `first_name`, `last_name`, `email`, `password`, `created_at`) VALUES
(8, 'ISAACK', 'FIDELIS', 'isaack@gmail.com', '$2y$10$tHy1GLfjIvfoYg36Eswgo.7S.CfdV.TJzUX3tpQgvqURQCXvNjisK', '2025-06-23 07:19:42');

-- --------------------------------------------------------

--
-- Table structure for table `hod`
--

CREATE TABLE `hod` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `department` varchar(100) NOT NULL,
  `school` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `hod`
--

INSERT INTO `hod` (`id`, `email`, `password`, `first_name`, `last_name`, `created_at`, `department`, `school`) VALUES
(28, 'nelson@gmail.com', '$2y$10$CeWrYQtUdkV/jkSOWLxLgesQfxBTdVRqeydBFIDrdjE3rUpIwo2va', 'NELSON', 'GADSON', '2025-06-25 11:41:26', 'Computer Systems and Mathematics', 'SERBI');

-- --------------------------------------------------------

--
-- Table structure for table `loss_reports`
--

CREATE TABLE `loss_reports` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `gepg_receipt` varchar(255) NOT NULL,
  `police_report` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `printing_unit_verified_by` int(11) DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `id_generated` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `loss_reports`
--

INSERT INTO `loss_reports` (`id`, `student_id`, `gepg_receipt`, `police_report`, `status`, `created_at`, `updated_at`, `printing_unit_verified_by`, `rejection_reason`, `id_generated`) VALUES
(43, 184, 'gepg_184_1751120327.pdf', 'police_184_1751120327.pdf', 'rejected', '2025-06-28 14:18:47', '2025-06-28 14:19:49', NULL, NULL, 0),
(44, 184, 'gepg_184_1751120786.pdf', 'police_184_1751120786.pdf', 'approved', '2025-06-28 14:26:26', '2025-06-28 14:27:27', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `bursar_verified` tinyint(1) DEFAULT 0,
  `bursar_verified_by` int(11) DEFAULT NULL,
  `bursar_verified_at` timestamp NULL DEFAULT NULL,
  `admin_verified` tinyint(1) DEFAULT 0,
  `admin_verified_by` int(11) DEFAULT NULL,
  `admin_verified_at` timestamp NULL DEFAULT NULL,
  `verification_status` enum('pending','bursar_verified','bursar_rejected','admin_approved','admin_rejected') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `hod_approval_status` enum('pending','approved','disapproved') DEFAULT 'pending',
  `hod_approved_by` varchar(255) DEFAULT NULL,
  `hod_approved_at` datetime DEFAULT NULL,
  `status` enum('verified','not_verified','pending') DEFAULT 'pending',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_printed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `student_id`, `file_path`, `uploaded_at`, `bursar_verified`, `bursar_verified_by`, `bursar_verified_at`, `admin_verified`, `admin_verified_by`, `admin_verified_at`, `verification_status`, `rejection_reason`, `hod_approval_status`, `hod_approved_by`, `hod_approved_at`, `status`, `updated_at`, `is_printed`) VALUES
(106, 184, 'Uploads/receipts/1751118178_184.pdf', '2025-06-28 13:42:58', 1, 8, '2025-06-28 13:46:16', 0, NULL, NULL, 'bursar_verified', '', 'pending', NULL, NULL, 'pending', '2025-06-28 13:46:16', 0);

-- --------------------------------------------------------

--
-- Table structure for table `printing_unit`
--

CREATE TABLE `printing_unit` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- Dumping data for table `printing_unit`
--

INSERT INTO `printing_unit` (`id`, `email`, `password`, `first_name`, `last_name`, `role`) VALUES
(6, 'john@gmail.com', '$2y$10$aBeQLXH/SCwVRVBnv1R5V.v78.GlyBC4sT.zh3W5bTh0lg9MRpOr.', 'JOHN', 'JAPHET', 'printing unit');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `second_name` char(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `sex` varchar(10) NOT NULL,
  `school` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `course` varchar(150) NOT NULL,
  `year` int(11) NOT NULL,
  `profile_picture` varchar(255) NOT NULL,
  `signature` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `hod_approval_status` enum('pending','approved','disapproved') DEFAULT 'pending',
  `hod_approved_by` varchar(255) DEFAULT NULL,
  `hod_approved_at` datetime DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp(),
  `registration_date` date DEFAULT NULL,
  `printed_at` datetime DEFAULT NULL,
  `printed_status` enum('pending','printed') DEFAULT 'pending',
  `is_printed` tinyint(1) DEFAULT 0,
  `reg_no` varchar(50) NOT NULL,
  `payment_status` varchar(20) DEFAULT NULL,
  `gepg_receipt` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`id`, `first_name`, `second_name`, `last_name`, `email`, `phone`, `sex`, `school`, `department`, `course`, `year`, `profile_picture`, `signature`, `password`, `created_at`, `hod_approval_status`, `hod_approved_by`, `hod_approved_at`, `last_updated`, `registration_date`, `printed_at`, `printed_status`, `is_printed`, `reg_no`, `payment_status`, `gepg_receipt`, `updated_at`) VALUES
(184, 'NELSON', 'GADSON', 'KILIBWA', 'nelsongadson099@gmail.com', '0748118428', 'Male', 'SERBI', 'Computer Systems and Mathematics', 'Bachelor of Science in Information Systems Management', 1, 'uploads/profile_685ff13003f44.jpg', 'uploads/signature_685ff12ff3b3d.png', '$2y$10$yCHuBbokKotKVQlgGyaRsu4Ru2rNAS/scvq81.wKeYD1d0HwKpin6', '2025-06-28 13:42:08', 'approved', 'nelson@gmail.com', '2025-06-28 16:47:31', '2025-06-28 13:42:08', '2025-06-28', NULL, 'pending', 0, '29973/T.2022', NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `bursar`
--
ALTER TABLE `bursar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `hod`
--
ALTER TABLE `hod`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `loss_reports`
--
ALTER TABLE `loss_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `fk_printing_unit_verified_by` (`printing_unit_verified_by`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bursar_verified_by` (`bursar_verified_by`),
  ADD KEY `admin_verified_by` (`admin_verified_by`),
  ADD KEY `payments_ibfk_1` (`student_id`);

--
-- Indexes for table `printing_unit`
--
ALTER TABLE `printing_unit`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reg_no` (`reg_no`),
  ADD UNIQUE KEY `unique_reg_no` (`reg_no`),
  ADD KEY `idx_student_school` (`school`),
  ADD KEY `idx_student_department` (`department`),
  ADD KEY `idx_student_course` (`course`),
  ADD KEY `idx_student_email` (`email`),
  ADD KEY `idx_student_approval_printed` (`hod_approval_status`,`is_printed`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bursar`
--
ALTER TABLE `bursar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `hod`
--
ALTER TABLE `hod`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `loss_reports`
--
ALTER TABLE `loss_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT for table `printing_unit`
--
ALTER TABLE `printing_unit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=185;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `loss_reports`
--
ALTER TABLE `loss_reports`
  ADD CONSTRAINT `fk_printing_unit_verified_by` FOREIGN KEY (`printing_unit_verified_by`) REFERENCES `printing_unit` (`id`),
  ADD CONSTRAINT `loss_reports_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`bursar_verified_by`) REFERENCES `bursar` (`id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`admin_verified_by`) REFERENCES `hod` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
