-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 08, 2026 at 09:20 AM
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
-- Database: `sttherese_appointment`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_history`
--

CREATE TABLE `action_history` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action_type` varchar(255) NOT NULL,
  `target_table` varchar(255) NOT NULL,
  `target_id` int(11) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_actions`
--

CREATE TABLE `admin_actions` (
  `id` int(11) NOT NULL,
  `admin_name` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `target` varchar(255) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_actions`
--

INSERT INTO `admin_actions` (`id`, `admin_name`, `action`, `target`, `timestamp`) VALUES
(1, 'admin@example.com', 'Toggle online payment', 'ON', '2026-04-05 13:34:04'),
(2, 'admin@example.com', 'Toggle online payment', 'OFF', '2026-04-05 14:58:01'),
(3, 'admin@example.com', 'Toggle online payment', 'ON', '2026-04-05 15:13:08'),
(4, 'admin@example.com', 'Toggle online payment', 'OFF', '2026-04-05 15:14:26'),
(5, 'admin@example.com', 'Toggle online payment', 'ON', '2026-04-05 15:30:32'),
(6, 'Super Admin', 'Created user account', 'riverayal00@example.com (admin)', '2026-04-05 16:50:43'),
(7, 'Super Admin', 'Created user account', 'riverayal0011@example.com (staff)', '2026-04-05 17:05:59'),
(8, 'Super Admin', 'Reset password', 'User ID 16 (riverayal0011@example.com)', '2026-04-06 00:10:23'),
(9, 'admin@example.com', 'Toggle online payment', 'OFF', '2026-04-06 00:35:51'),
(10, 'admin@example.com', 'Toggle online payment', 'ON', '2026-04-06 00:35:54'),
(11, 'admin@example.com', 'Toggle online payment', 'OFF', '2026-04-08 04:18:40'),
(12, 'admin@example.com', 'Toggle online payment', 'ON', '2026-04-08 04:18:44');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 'Holy mass', 'join us', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'Active', '2026-04-02 19:55:27'),
(2, 'Holy mass', 'join us', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'Active', '2026-04-02 19:55:27');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `appointment_date` datetime NOT NULL,
  `assigned_slot` datetime DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled','for_payment','denied') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `survey_submitted` tinyint(1) DEFAULT 0,
  `approved` int(11) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'pending',
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `extra_info` longtext DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `requirements` longtext DEFAULT NULL,
  `payment_reference` varchar(191) DEFAULT NULL,
  `staff_review` enum('approved','denied') DEFAULT NULL,
  `file_upload` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `user_id`, `appointment_date`, `assigned_slot`, `type`, `status`, `notes`, `is_deleted`, `created_at`, `updated_at`, `survey_submitted`, `approved`, `payment_status`, `paid_amount`, `reason`, `extra_info`, `price`, `requirements`, `payment_reference`, `staff_review`, `file_upload`) VALUES
(10306, 10, '2026-04-28 17:00:00', '0000-00-00 00:00:00', 'Wedding', 'denied', NULL, 0, '2026-04-02 20:23:14', '2026-04-05 13:34:46', 0, 0, 'Incomplete', 0.00, 'gdgdt', '{\"groom_name\":\"Juan Dela Cruz\",\"bride_name\":\"Glaysa Rivera\"} | edited', 15000.00, '[\"uploads\\/requirements\\/69ced032616d8.png\"]', 'OR-20260402-10306', '', NULL),
(10307, 10, '2026-06-13 08:00:00', '0000-00-00 00:00:00', 'Pre-Cana Seminar', '', NULL, 0, '2026-04-02 20:35:35', '2026-04-05 13:57:23', 0, 1, 'pending', 0.00, '', '{\"groom_name\":\"Juan Dela Cruz\",\"bride_name\":\"Glaysa Rivera\"}', 500.00, '[\"uploads\\/requirements\\/69ced31731260.jfif\"]', 'OR-20260402-10307', 'approved', NULL),
(10308, 10, '2026-05-24 00:00:00', '0000-00-00 00:00:00', 'Baptism', 'denied', NULL, 0, '2026-04-02 20:51:47', '2026-04-05 13:34:46', 0, 0, 'Incomplete', 0.00, '', '{\"baptism_type\":\"Regular\",\"child_name\":\"Jessa Gonzales\",\"godparent\":\"Taguik Jessica\"}', 500.00, '[\"uploads\\/requirements\\/69ced6e398cda.png\"]', 'OR-20260402-10308', '', NULL),
(10309, 10, '2026-04-26 00:00:00', '0000-00-00 00:00:00', 'Baptism', '', NULL, 0, '2026-04-04 04:04:14', '2026-04-06 01:25:54', 1, 1, '0', 0.00, '', '{\"baptism_type\":\"Regular\",\"child_name\":\"Jessa Gonzales\",\"godparent\":\"Taguik Jessica\"}', 500.00, '[\"uploads\\/requirements\\/69d08dbe2a819.png\"]', 'OR-20260404-10309', '', NULL),
(10310, 10, '2026-04-29 12:00:00', '0000-00-00 00:00:00', 'Blessing', '', NULL, 0, '2026-04-05 12:57:03', '2026-04-06 01:25:56', 0, 1, '0', 0.00, '', '{\"blessing_type\":\"house\",\"location\":\"st fatima\",\"contact_number\":\"09627063218\"}', 1000.00, '[\"uploads\\/requirements\\/69d25c1f2bae1.png\"]', NULL, '', NULL),
(10311, 10, '2026-04-30 04:00:00', '0000-00-00 00:00:00', 'Blessing', '', NULL, 0, '2026-04-05 13:27:41', '2026-04-06 01:25:50', 0, 1, '0', 0.00, '', '{\"blessing_type\":\"house\",\"location\":\"st fatima\",\"contact_number\":\"09627063218\"}', 1000.00, '[\"uploads\\/requirements\\/69d2634db2502.png\"]', NULL, '', NULL),
(10312, 10, '2026-04-30 04:00:00', '0000-00-00 00:00:00', 'Blessing', '', NULL, 0, '2026-04-05 13:27:48', '2026-04-06 00:23:09', 1, 1, 'pending', 0.00, '', '{\"blessing_type\":\"house\",\"location\":\"st fatima\",\"contact_number\":\"09627063218\"}', 1000.00, '[\"uploads\\/requirements\\/69d26354550c3.png\"]', NULL, 'approved', NULL),
(10313, 10, '2026-04-29 02:30:00', NULL, 'Wedding', 'pending', NULL, 0, '2026-04-08 05:25:16', '2026-04-08 05:25:16', 0, NULL, 'pending', 0.00, '', '{\"groom_name\":\"Juan Dela Cruz\",\"bride_name\":\"Glaysa Rivera\"}', 15000.00, '[\"uploads\\/requirements\\/69d5e6bc58daf.jpg\"]', NULL, NULL, NULL),
(10314, 10, '2026-04-22 01:00:00', NULL, 'Wedding', 'pending', NULL, 0, '2026-04-08 05:31:00', '2026-04-08 05:31:00', 0, NULL, 'pending', 0.00, '', '{\"groom_name\":\"Juan Dela Cruz\",\"bride_name\":\"Glaysa Rivera\"}', 15000.00, '[\"uploads\\/requirements\\/69d5e8145cb62.jpg\"]', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointment_history`
--

CREATE TABLE `appointment_history` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `action_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_history`
--

INSERT INTO `appointment_history` (`id`, `appointment_id`, `user_id`, `action`, `action_date`) VALUES
(50, 10306, 10, 'CREATED new appointment - Type: Wedding, Scheduled: 2026-04-29 1:00 PM:00', '2026-04-02 20:23:14'),
(51, 10307, 10, 'CREATED new appointment - Type: Pre-Cana Seminar, Scheduled: 2026-06-13 8:00 AM:00', '2026-04-02 20:35:35'),
(52, 10308, 10, 'CREATED new appointment - Type: Baptism, Scheduled: 2026-05-24', '2026-04-02 20:51:47'),
(53, 10307, 10, 'Cancelled by user', '2026-04-03 16:30:31'),
(56, 10308, 10, 'Cancelled by user', '2026-04-04 03:57:12'),
(57, 10309, 10, 'CREATED new appointment - Type: Baptism, Scheduled: 2026-04-26', '2026-04-04 04:04:14'),
(58, 10310, 10, 'CREATED new appointment - Type: Blessing, Scheduled: 2026-04-29 12:00 PM:00', '2026-04-05 12:57:03'),
(59, 10311, 10, 'CREATED new appointment - Type: Blessing, Scheduled: 2026-04-30 4:00 PM:00', '2026-04-05 13:27:41'),
(60, 10312, 10, 'CREATED new appointment - Type: Blessing, Scheduled: 2026-04-30 4:00 PM:00', '2026-04-05 13:27:48'),
(61, 10309, 10, 'Cancelled by user', '2026-04-05 13:52:24'),
(62, 10307, 10, 'Cancelled by user', '2026-04-05 13:52:33'),
(63, 10311, 10, 'Payment accepted by staff', '2026-04-06 01:25:50'),
(64, 10309, 10, 'Payment accepted by staff', '2026-04-06 01:25:54'),
(65, 10310, 10, 'Payment accepted by staff', '2026-04-06 01:25:56'),
(66, 10313, 10, 'CREATED new appointment - Type: Wedding, Scheduled: 2026-04-29 2:30 PM:00', '2026-04-08 05:25:16'),
(67, 10314, 10, 'CREATED new appointment - Type: Wedding, Scheduled: 2026-04-22 1:00 PM:00', '2026-04-08 05:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `available_slots`
--

CREATE TABLE `available_slots` (
  `id` int(11) NOT NULL,
  `slot_datetime` datetime NOT NULL,
  `capacity` int(11) DEFAULT 1,
  `is_booked` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chats`
--

CREATE TABLE `chats` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chats`
--

INSERT INTO `chats` (`id`, `sender_id`, `receiver_id`, `message`, `created_at`, `is_read`) VALUES
(0, 10, 2, 'ggcgfcf', '2026-04-05 16:32:23', 1),
(0, 10, 2, 'f4ggr', '2026-04-05 16:43:58', 1),
(0, 2, 10, 'rtetere545tegfdgg', '2026-04-05 17:44:43', 1),
(0, 10, 2, 'rtevtetv', '2026-04-07 12:11:38', 1),
(0, 2, 10, 'vjhfhgfh', '2026-04-08 05:43:50', 1),
(0, 10, 2, 'gg', '2026-04-08 05:52:19', 1),
(0, 10, 2, 'tutjfjyfy', '2026-04-08 05:56:46', 1),
(0, 10, 2, 'y5y54y54', '2026-04-08 05:57:09', 1),
(0, 10, 2, 'utgiyi', '2026-04-08 06:08:44', 1),
(0, 10, 2, 'hihiiiii', '2026-04-08 06:08:58', 1),
(0, 10, 2, 'ghkgk', '2026-04-08 06:40:37', 1),
(0, 10, 2, 'hihihihihihihi', '2026-04-08 06:46:04', 1),
(0, 10, 2, 'hihihihihihihi', '2026-04-08 06:47:00', 1),
(0, 10, 2, 'huhuhuhuhu', '2026-04-08 06:47:08', 1),
(0, 10, 2, 'kjgkjgu', '2026-04-08 06:47:26', 1),
(0, 10, 2, 'bjhgjgyu', '2026-04-08 06:48:12', 1),
(0, 10, 2, 'jjoj', '2026-04-08 06:48:19', 1),
(0, 2, 10, 'chgff', '2026-04-08 07:06:23', 1),
(0, 2, 10, 'hello', '2026-04-08 07:06:41', 1),
(0, 10, 2, 'xvvbfb', '2026-04-08 07:11:49', 1),
(0, 2, 10, 'fhhjftjht', '2026-04-08 07:12:10', 1),
(0, 10, 2, '3tehr', '2026-04-08 07:12:20', 1),
(0, 2, 10, 'bdfnfn', '2026-04-08 07:12:42', 1),
(0, 2, 10, 'vmghmgh', '2026-04-08 07:12:55', 1),
(0, 10, 2, 'fuyruy', '2026-04-08 07:14:33', 1),
(0, 10, 2, 'gugututg', '2026-04-08 07:14:51', 1),
(0, 2, 10, 'yiyityiury', '2026-04-08 07:15:25', 1),
(0, 10, 2, 'ykygk', '2026-04-08 07:16:45', 1);

-- --------------------------------------------------------

--
-- Table structure for table `custom_slots`
--

CREATE TABLE `custom_slots` (
  `id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `baptism_type` varchar(50) DEFAULT NULL,
  `slot_date` date NOT NULL,
  `slot_time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fixed_schedules`
--

CREATE TABLE `fixed_schedules` (
  `id` int(11) NOT NULL,
  `service_type` varchar(50) DEFAULT NULL,
  `day_of_week` varchar(10) DEFAULT NULL,
  `time_slot` time DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_history`
--

CREATE TABLE `login_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `receiver_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `staff_id`, `message`, `is_read`, `created_at`, `status`) VALUES
(13, 10, 0, 'Payment Reminders — Reservation Deposit\n\nService: Wedding\nAppointment #: 10306\nScheduled: 2026-04-29 1:00 PM:00\n\nTotal Fee: ₱15,000.00\nDownpayment (50%): ₱7,500.00\n\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\n\nFor payment arrangements or questions, please contact the parish office.\nThank you and God bless.', 1, '2026-04-02 20:23:14', 0),
(14, 10, 0, 'Payment Reminders — Reservation Deposit\n\nService: Pre-Cana Seminar\nAppointment #: 10307\nScheduled: 2026-06-13 8:00 AM:00\n\nTotal Fee: ₱500.00\nDownpayment (50%): ₱250.00\n\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\n\nFor payment arrangements or questions, please contact the parish office.\nThank you and God bless.', 1, '2026-04-02 20:35:35', 0),
(15, 10, 0, 'Payment Reminders — Reservation Deposit\n\nService: Baptism\nAppointment #: 10308\nScheduled: 2026-05-24\n\nTotal Fee: ₱500.00\nDownpayment (50%): ₱250.00\n\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\n\nFor payment arrangements or questions, please contact the parish office.\nThank you and God bless.', 1, '2026-04-02 20:51:47', 0),
(16, 0, 0, 'Appointment #10307 cancelled by user User. Type: Pre-Cana Seminar, Scheduled: June 13, 2026, 8:00 AM, Fee: ₱500.00. Any payments made will be forfeited.', 0, '2026-04-03 16:30:31', 0),
(17, 0, 0, 'Appointment #10308 cancelled by user User. Type: Baptism, Scheduled: May 24, 2026, 12:00 AM, Fee: ₱500.00. Any payments made will be forfeited.', 0, '2026-04-04 03:57:12', 0),
(18, 10, 0, 'Payment Reminders — Reservation Deposit\n\nService: Baptism\nAppointment #: 10309\nScheduled: 2026-04-26\n\nTotal Fee: ₱500.00\nDownpayment (50%): ₱250.00\n\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\n\nFor payment arrangements or questions, please contact the parish office.\nThank you and God bless.', 1, '2026-04-04 04:04:14', 0),
(19, 10, 0, 'Payment Reminders — Reservation Deposit\r\n\r\nService: Blessing\r\nAppointment #: 10310\r\nScheduled: 2026-04-29 12:00 PM:00\r\n\r\nTotal Fee: ₱1,000.00\r\nDownpayment (50%): ₱500.00\r\n\r\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\r\n\r\nFor payment arrangements or questions, please contact the parish office.\r\nThank you and God bless.', 1, '2026-04-05 12:57:03', 0),
(20, 10, 0, 'Payment Reminders — Reservation Deposit\r\n\r\nService: Blessing\r\nAppointment #: 10311\r\nScheduled: 2026-04-30 4:00 PM:00\r\n\r\nTotal Fee: ₱1,000.00\r\nDownpayment (50%): ₱500.00\r\n\r\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\r\n\r\nFor payment arrangements or questions, please contact the parish office.\r\nThank you and God bless.', 1, '2026-04-05 13:27:41', 0),
(21, 10, 0, 'Payment Reminders — Reservation Deposit\r\n\r\nService: Blessing\r\nAppointment #: 10312\r\nScheduled: 2026-04-30 4:00 PM:00\r\n\r\nTotal Fee: ₱1,000.00\r\nDownpayment (50%): ₱500.00\r\n\r\nPlease pay the 50% downpayment within 48 hours from receipt of this notice to confirm your booking. Failure to pay within 48 hours will result in cancellation of your reservation.\r\n\r\nFor payment arrangements or questions, please contact the parish office.\r\nThank you and God bless.', 1, '2026-04-05 13:27:48', 0),
(22, 0, 0, 'Appointment #10309 cancelled by user User. Type: Baptism, Scheduled: April 26, 2026, 12:00 AM, Fee: ₱500.00. Any payments made will be forfeited.', 0, '2026-04-05 13:52:24', 0),
(23, 0, 0, 'Appointment #10307 cancelled by user User. Type: Pre-Cana Seminar, Scheduled: June 13, 2026, 8:00 AM, Fee: ₱500.00. Any payments made will be forfeited.', 0, '2026-04-05 13:52:33', 0),
(24, 10, 2, 'Your payment for appointment #10311 has been accepted.', 1, '2026-04-06 01:25:50', 0),
(25, 10, 2, 'Your payment for appointment #10309 has been accepted.', 1, '2026-04-06 01:25:54', 0),
(26, 10, 2, 'Your payment for appointment #10310 has been accepted.', 1, '2026-04-06 01:25:56', 0);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `duration` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_availability`
--

CREATE TABLE `service_availability` (
  `id` int(11) NOT NULL,
  `available_date` date NOT NULL,
  `service_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_overrides`
--

CREATE TABLE `service_overrides` (
  `id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `baptism_type` varchar(50) DEFAULT NULL,
  `day_name` varchar(20) NOT NULL,
  `time_slot` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_schedules`
--

CREATE TABLE `service_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `baptism_type` varchar(50) DEFAULT NULL,
  `day_name` varchar(20) NOT NULL,
  `time_slot` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_schedules`
--

INSERT INTO `service_schedules` (`id`, `service_type`, `baptism_type`, `day_name`, `time_slot`, `created_at`, `updated_at`) VALUES
(1, 'Wedding', NULL, 'MONDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(2, 'Wedding', NULL, 'MONDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(3, 'Wedding', NULL, 'MONDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(4, 'Wedding', NULL, 'MONDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(5, 'Wedding', NULL, 'MONDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(6, 'Wedding', NULL, 'TUESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(7, 'Wedding', NULL, 'TUESDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(8, 'Wedding', NULL, 'TUESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(9, 'Wedding', NULL, 'TUESDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(10, 'Wedding', NULL, 'TUESDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(11, 'Wedding', NULL, 'WEDNESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(12, 'Wedding', NULL, 'WEDNESDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(13, 'Wedding', NULL, 'WEDNESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(14, 'Wedding', NULL, 'WEDNESDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(15, 'Wedding', NULL, 'WEDNESDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(16, 'Wedding', NULL, 'THURSDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(17, 'Wedding', NULL, 'THURSDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(18, 'Wedding', NULL, 'THURSDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(19, 'Wedding', NULL, 'THURSDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(20, 'Wedding', NULL, 'THURSDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(21, 'Wedding', NULL, 'FRIDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(22, 'Wedding', NULL, 'FRIDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(23, 'Wedding', NULL, 'FRIDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(24, 'Wedding', NULL, 'FRIDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(25, 'Wedding', NULL, 'FRIDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(26, 'Wedding', NULL, 'SATURDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(27, 'Wedding', NULL, 'SATURDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(28, 'Wedding', NULL, 'SATURDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(29, 'Wedding', NULL, 'SATURDAY', '14:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(30, 'Wedding', NULL, 'SATURDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(31, 'Funeral', NULL, 'MONDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(32, 'Funeral', NULL, 'MONDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(33, 'Funeral', NULL, 'MONDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(34, 'Funeral', NULL, 'MONDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(35, 'Funeral', NULL, 'MONDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(36, 'Funeral', NULL, 'MONDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(37, 'Funeral', NULL, 'TUESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(38, 'Funeral', NULL, 'TUESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(39, 'Funeral', NULL, 'TUESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(40, 'Funeral', NULL, 'TUESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(41, 'Funeral', NULL, 'TUESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(42, 'Funeral', NULL, 'TUESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(43, 'Funeral', NULL, 'WEDNESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(44, 'Funeral', NULL, 'WEDNESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(45, 'Funeral', NULL, 'WEDNESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(46, 'Funeral', NULL, 'WEDNESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(47, 'Funeral', NULL, 'WEDNESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(48, 'Funeral', NULL, 'WEDNESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(49, 'Funeral', NULL, 'THURSDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(50, 'Funeral', NULL, 'THURSDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(51, 'Funeral', NULL, 'THURSDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(52, 'Funeral', NULL, 'THURSDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(53, 'Funeral', NULL, 'THURSDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(54, 'Funeral', NULL, 'THURSDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(55, 'Funeral', NULL, 'FRIDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(56, 'Funeral', NULL, 'FRIDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(57, 'Funeral', NULL, 'FRIDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(58, 'Funeral', NULL, 'FRIDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(59, 'Funeral', NULL, 'FRIDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(60, 'Funeral', NULL, 'FRIDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(61, 'Funeral', NULL, 'SATURDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(62, 'Funeral', NULL, 'SATURDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(63, 'Funeral', NULL, 'SATURDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(64, 'Funeral', NULL, 'SATURDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(65, 'Funeral', NULL, 'SATURDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(66, 'Funeral', NULL, 'SATURDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(67, 'Funeral', NULL, 'SUNDAY', '12:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(68, 'Funeral', NULL, 'SUNDAY', '12:45:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(69, 'Funeral', NULL, 'SUNDAY', '13:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(70, 'Blessing', NULL, 'MONDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(71, 'Blessing', NULL, 'MONDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(72, 'Blessing', NULL, 'MONDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(73, 'Blessing', NULL, 'MONDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(74, 'Blessing', NULL, 'MONDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(75, 'Blessing', NULL, 'MONDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(76, 'Blessing', NULL, 'MONDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(77, 'Blessing', NULL, 'TUESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(78, 'Blessing', NULL, 'TUESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(79, 'Blessing', NULL, 'TUESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(80, 'Blessing', NULL, 'TUESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(81, 'Blessing', NULL, 'TUESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(82, 'Blessing', NULL, 'TUESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(83, 'Blessing', NULL, 'TUESDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(84, 'Blessing', NULL, 'WEDNESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(85, 'Blessing', NULL, 'WEDNESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(86, 'Blessing', NULL, 'WEDNESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(87, 'Blessing', NULL, 'WEDNESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(88, 'Blessing', NULL, 'WEDNESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(89, 'Blessing', NULL, 'WEDNESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(90, 'Blessing', NULL, 'WEDNESDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(91, 'Blessing', NULL, 'THURSDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(92, 'Blessing', NULL, 'THURSDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(93, 'Blessing', NULL, 'THURSDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(94, 'Blessing', NULL, 'THURSDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(95, 'Blessing', NULL, 'THURSDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(96, 'Blessing', NULL, 'THURSDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(97, 'Blessing', NULL, 'THURSDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(98, 'Blessing', NULL, 'FRIDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(99, 'Blessing', NULL, 'FRIDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(100, 'Blessing', NULL, 'FRIDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(101, 'Blessing', NULL, 'FRIDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(102, 'Blessing', NULL, 'FRIDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(103, 'Blessing', NULL, 'FRIDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(104, 'Blessing', NULL, 'FRIDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(105, 'Blessing', NULL, 'SATURDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(106, 'Blessing', NULL, 'SATURDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(107, 'Blessing', NULL, 'SATURDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(108, 'Blessing', NULL, 'SATURDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(109, 'Blessing', NULL, 'SATURDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(110, 'Blessing', NULL, 'SATURDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(111, 'Blessing', NULL, 'SATURDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(112, 'Blessing', NULL, 'SUNDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(113, 'Blessing', NULL, 'SUNDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(114, 'Blessing', NULL, 'SUNDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(115, 'Blessing', NULL, 'SUNDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(116, 'Blessing', NULL, 'SUNDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(117, 'Blessing', NULL, 'SUNDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(118, 'Blessing', NULL, 'SUNDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(119, 'Pre-Cana Seminar', NULL, 'SATURDAY', '07:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(120, 'Pre-Cana Seminar', NULL, 'SATURDAY', '08:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(121, 'Pre-Cana Seminar', NULL, 'SATURDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(122, 'Pre-Cana Seminar', NULL, 'SATURDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(123, 'Pre-Cana Seminar', NULL, 'SATURDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(124, 'Pre-Cana Seminar', NULL, 'SATURDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(125, 'Pre-Cana Seminar', NULL, 'SATURDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(126, 'Pre-Cana Seminar', NULL, 'SATURDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(127, 'Pre-Cana Seminar', NULL, 'SATURDAY', '16:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(128, 'Pre-Cana Seminar', NULL, 'SATURDAY', '17:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(129, 'Baptism', 'Regular', 'SUNDAY', '08:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(130, 'Baptism', 'Regular', 'SUNDAY', '09:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(131, 'Baptism', 'Regular', 'SUNDAY', '10:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(132, 'Baptism', 'Regular', 'SUNDAY', '11:30:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(133, 'Baptism', 'Special', 'MONDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(134, 'Baptism', 'Special', 'MONDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(135, 'Baptism', 'Special', 'MONDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(136, 'Baptism', 'Special', 'MONDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(137, 'Baptism', 'Special', 'MONDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(138, 'Baptism', 'Special', 'MONDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(139, 'Baptism', 'Special', 'TUESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(140, 'Baptism', 'Special', 'TUESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(141, 'Baptism', 'Special', 'TUESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(142, 'Baptism', 'Special', 'TUESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(143, 'Baptism', 'Special', 'TUESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(144, 'Baptism', 'Special', 'TUESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(145, 'Baptism', 'Special', 'WEDNESDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(146, 'Baptism', 'Special', 'WEDNESDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(147, 'Baptism', 'Special', 'WEDNESDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(148, 'Baptism', 'Special', 'WEDNESDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(149, 'Baptism', 'Special', 'WEDNESDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(150, 'Baptism', 'Special', 'WEDNESDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(151, 'Baptism', 'Special', 'THURSDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(152, 'Baptism', 'Special', 'THURSDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(153, 'Baptism', 'Special', 'THURSDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(154, 'Baptism', 'Special', 'THURSDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(155, 'Baptism', 'Special', 'THURSDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(156, 'Baptism', 'Special', 'THURSDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(157, 'Baptism', 'Special', 'FRIDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(158, 'Baptism', 'Special', 'FRIDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(159, 'Baptism', 'Special', 'FRIDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(160, 'Baptism', 'Special', 'FRIDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(161, 'Baptism', 'Special', 'FRIDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(162, 'Baptism', 'Special', 'FRIDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(163, 'Baptism', 'Special', 'SATURDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(164, 'Baptism', 'Special', 'SATURDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(165, 'Baptism', 'Special', 'SATURDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(166, 'Baptism', 'Special', 'SATURDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(167, 'Baptism', 'Special', 'SATURDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(168, 'Baptism', 'Special', 'SATURDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(169, 'Baptism', 'Special', 'SUNDAY', '09:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(170, 'Baptism', 'Special', 'SUNDAY', '10:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(171, 'Baptism', 'Special', 'SUNDAY', '11:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(172, 'Baptism', 'Special', 'SUNDAY', '13:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(173, 'Baptism', 'Special', 'SUNDAY', '14:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15'),
(174, 'Baptism', 'Special', 'SUNDAY', '15:00:00', '2026-03-30 05:28:15', '2026-03-30 05:28:15');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `skey` varchar(50) NOT NULL,
  `svalue` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('online_payment_enabled', '1'),
('payment_enabled', 'ON');

-- --------------------------------------------------------

--
-- Table structure for table `slot_services`
--

CREATE TABLE `slot_services` (
  `id` int(11) NOT NULL,
  `slot_id` int(11) NOT NULL,
  `service_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `slot_trash`
--

CREATE TABLE `slot_trash` (
  `id` int(11) NOT NULL,
  `slot_datetime` datetime DEFAULT NULL,
  `is_booked` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `surveys`
--

CREATE TABLE `surveys` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `nps` tinyint(4) NOT NULL,
  `helpful` enum('yes','no') DEFAULT 'no',
  `reasons` text DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `service_type` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `surveys`
--

INSERT INTO `surveys` (`id`, `appointment_id`, `user_id`, `rating`, `nps`, `helpful`, `reasons`, `comments`, `created_at`, `service_type`) VALUES
(18, 10309, 10, 3, 0, 'no', '[\"\"]', 'gergre', '2026-04-05 17:12:59', 'Baptism'),
(19, 10312, 10, 2, 0, 'yes', '[\"\"]', 'fhfht', '2026-04-06 00:23:09', 'Blessing'),
(20, 10309, 10, 3, 0, 'yes', '[\"\"]', '', '2026-04-06 02:36:50', 'Baptism');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) DEFAULT 'online',
  `status` varchar(50) DEFAULT 'completed',
  `reference` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `appointment_id`, `user_id`, `amount`, `method`, `status`, `reference`, `created_at`) VALUES
(1, 10309, 10, 250.00, 'GCash', 'completed', 'ssdfdfwe', '2026-04-05 14:21:14'),
(2, 10310, 10, 500.00, 'GCash', 'completed', 'sq32242', '2026-04-06 01:24:27'),
(3, 10311, 10, 500.00, 'Bank - BPI', 'completed', 'dwfff', '2026-04-06 01:25:24');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `birthday` date DEFAULT NULL,
  `contact` varchar(20) NOT NULL,
  `birthdate` date NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','staff','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `birthday`, `contact`, `birthdate`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Super Admin', NULL, '09000000000', '1980-01-01', 'admin@example.com', '$2y$10$uFycGniEYGk5.zALBxt3W.Hzk4tlb5aLlsFUFNTm/PkyyR5l1YzFi', 'admin', '2026-03-29 09:27:50'),
(2, 'Staff Member', NULL, '09000000001', '1985-05-15', 'staff@example.com', '$2y$10$uFycGniEYGk5.zALBxt3W.Hzk4tlb5aLlsFUFNTm/PkyyR5l1YzFi', 'staff', '2026-03-29 09:27:50'),
(3, 'Regular User', NULL, '09000000002', '1990-10-20', 'user@example.com', '$2y$10$97WXZl.aFRIBNaHWsG51XOZtxgqIlQ8DMVZSSrclolLe5rc56bpmC', 'user', '2026-03-29 09:27:50'),
(10, 'Stella Grace Rivera', NULL, '09627063218', '1999-10-12', 'stella@example.com', '$2y$10$kr0u6y/9apoo2cKtX63uIO/nzs1W3WTj0wQvIPuK8X4p8n1Tm9AEu', 'user', '2026-03-29 10:42:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_history`
--
ALTER TABLE `action_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `appointment_history`
--
ALTER TABLE `appointment_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `appointment_history_ibfk_2` (`user_id`);

--
-- Indexes for table `available_slots`
--
ALTER TABLE `available_slots`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `custom_slots`
--
ALTER TABLE `custom_slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_type` (`service_type`);

--
-- Indexes for table `fixed_schedules`
--
ALTER TABLE `fixed_schedules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_availability`
--
ALTER TABLE `service_availability`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `available_date` (`available_date`,`service_type`);

--
-- Indexes for table `service_overrides`
--
ALTER TABLE `service_overrides`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_type` (`service_type`);

--
-- Indexes for table `service_schedules`
--
ALTER TABLE `service_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_schedule` (`service_type`,`baptism_type`,`day_name`,`time_slot`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`skey`),
  ADD UNIQUE KEY `skey` (`skey`);

--
-- Indexes for table `slot_services`
--
ALTER TABLE `slot_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `slot_id` (`slot_id`);

--
-- Indexes for table `slot_trash`
--
ALTER TABLE `slot_trash`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `surveys`
--
ALTER TABLE `surveys`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `admin_actions`
--
ALTER TABLE `admin_actions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10315;

--
-- AUTO_INCREMENT for table `appointment_history`
--
ALTER TABLE `appointment_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `available_slots`
--
ALTER TABLE `available_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_slots`
--
ALTER TABLE `custom_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_availability`
--
ALTER TABLE `service_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `service_overrides`
--
ALTER TABLE `service_overrides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_schedules`
--
ALTER TABLE `service_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `slot_services`
--
ALTER TABLE `slot_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `slot_trash`
--
ALTER TABLE `slot_trash`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `surveys`
--
ALTER TABLE `surveys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `appointment_history`
--
ALTER TABLE `appointment_history`
  ADD CONSTRAINT `appointment_history_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_appointment_trans` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appt_trans_unique_99` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
