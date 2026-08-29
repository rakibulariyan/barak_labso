-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 29, 2026 at 02:39 PM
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
-- Database: `barak_labso`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `log_name` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event` varchar(255) DEFAULT NULL,
  `causer_type` varchar(255) DEFAULT NULL,
  `causer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attribute_changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attribute_changes`)),
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `log_name`, `description`, `subject_type`, `subject_id`, `event`, `causer_type`, `causer_id`, `attribute_changes`, `properties`, `created_at`, `updated_at`) VALUES
(5, 'default', 'Lab Configurations updated', NULL, NULL, NULL, 'App\\Models\\User', 9, '[]', '{\"old\":{\"site_title\":\"Suraksha Medical & Diagnostics Centre\"},\"new\":{\"site_title\":\"SMDC Lab\"}}', '2026-08-22 12:16:33', '2026-08-22 12:16:33'),
(6, 'default', 'Lab Configurations updated', NULL, NULL, NULL, 'App\\Models\\User', 9, '[]', '{\"old\":{\"print_font_size\":\"11\"},\"new\":{\"print_font_size\":\"15\"}}', '2026-08-22 12:18:21', '2026-08-22 12:18:21'),
(7, 'default', 'Lab Configurations updated', NULL, NULL, NULL, 'App\\Models\\User', 9, '[]', '{\"old\":{\"print_font_size\":\"15\",\"print_line_height\":\"1.4\"},\"new\":{\"print_font_size\":\"20\",\"print_line_height\":\"2.0\"}}', '2026-08-22 12:19:17', '2026-08-22 12:19:17'),
(11, 'lab_orders', 'Lab Order BLS/26/08/00015 details & test selection updated', 'App\\Models\\LabOrder', 41, NULL, 'App\\Models\\User', 9, '[]', '{\"old\":{\"registered_at\":\"22-Aug-2026 11:25 AM\",\"sample_collected_at\":null,\"total_amount\":\"15480.00\",\"net_amount\":\"15480.00\"},\"new\":{\"registered_at\":\"22-Aug-2026 11:25 AM\",\"sample_collected_at\":null,\"total_amount\":15480,\"net_amount\":15480},\"tests_added\":[],\"tests_removed\":[]}', '2026-08-26 01:14:24', '2026-08-26 01:14:24'),
(28, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00004. Reason: Patient requested cancellation', 'App\\Models\\LabOrder', 30, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00004\",\"patient_id\":\"BLS730403206\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Patient requested cancellation\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:16:30\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:46:30', '2026-08-26 11:46:30'),
(29, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00011. Reason: Registered by mistake', 'App\\Models\\LabOrder', 37, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00011\",\"patient_id\":\"BLS686219312\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:16:59\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:46:59', '2026-08-26 11:46:59'),
(30, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00010. Reason: Registered by mistake', 'App\\Models\\LabOrder', 36, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00010\",\"patient_id\":\"BLS835011627\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:17:13\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:47:13', '2026-08-26 11:47:13'),
(31, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00009. Reason: Registered by mistake', 'App\\Models\\LabOrder', 35, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00009\",\"patient_id\":\"BLS586564348\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:17:50\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:47:51', '2026-08-26 11:47:51'),
(32, 'lab_orders', 'Cancelled test(s): Complete Blood Count, PBS Exam: /RBC Morphology, PBS for MP, Electrolytes Panel, Lipid Profile, Liver Function Test (LFT), Pancreatic Function, Renal Function Test (RFT), Culture & Sensitivity, KLB, Oral Swab C/S, Thorat Swab C/S, Dengue Test, HbSAg, HCV, HIV 1 & 2, Free T3, Free T4, Thyroid Profile (TSH, T3 & T4), USG OF WHOLE ABDOMEN, USG OF SOFT TISSUE, CHEST AP VIEW, X RAY ELBOE/WRIST/ANKLE/FOOT/WRIST ETC AP/LAT VIEW for Lab Order BLS/26/08/00015. Reason: Registered by mistake', 'App\\Models\\LabOrder', 41, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00015\",\"patient_id\":\"BLS883222508\",\"patient_name\":\"Rakibul Miya\",\"cancelled_tests\":[\"Complete Blood Count\",\"PBS Exam: \\/RBC Morphology\",\"PBS for MP\",\"Electrolytes Panel\",\"Lipid Profile\",\"Liver Function Test (LFT)\",\"Pancreatic Function\",\"Renal Function Test (RFT)\",\"Culture & Sensitivity\",\"KLB\",\"Oral Swab C\\/S\",\"Thorat Swab C\\/S\",\"Dengue Test\",\"HbSAg\",\"HCV\",\"HIV 1 & 2\",\"Free T3\",\"Free T4\",\"Thyroid Profile (TSH, T3 & T4)\",\"USG OF WHOLE ABDOMEN\",\"USG OF SOFT TISSUE\",\"CHEST AP VIEW\",\"X RAY ELBOE\\/WRIST\\/ANKLE\\/FOOT\\/WRIST ETC AP\\/LAT VIEW\"],\"cancelled_test_codes\":[\"CBC\",\"PBSEX-728\",\"PBSFO-558\",\"ELECT-104\",\"LIPID-748\",\"LFT\",\"PANCR-506\",\"RENAL-716\",\"CULTU-513\",\"KLB-528\",\"ORALS-881\",\"THORA-278\",\"DENGU-465\",\"HBSAG-802\",\"HCV-405\",\"HIV12-553\",\"FREET-796\",\"FREET-378\",\"THYRO-782\",\"USGOF-352\",\"USGOF-814\",\"CHEST-894\",\"XRAYE-889\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:18:49\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:48:49', '2026-08-26 11:48:49'),
(33, 'default', 'Lab Configurations updated', NULL, NULL, NULL, 'App\\Models\\User', 9, '[]', '{\"old\":{\"site_title\":\"SMDC Lab\",\"lab_name\":\"Suraksha Medical & Diagnostics Centre\",\"lab_phone\":\"60035 76094\",\"lab_email\":\"suraksha@gmail.com\"},\"new\":{\"site_title\":\"Barak PathLab\",\"lab_name\":\"Barak Pathology Lab\",\"lab_phone\":\"8638851516\",\"lab_email\":\"therakibulx@gmail.com\"}}', '2026-08-26 11:55:21', '2026-08-26 11:55:21'),
(34, 'lab_orders', 'Cancelled test(s): Complete Blood Count for Lab Order BLS/26/08/00014. Reason: Registered by mistake', 'App\\Models\\LabOrder', 40, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00014\",\"patient_id\":\"BLS883222508\",\"patient_name\":\"Rakibul Miya\",\"cancelled_tests\":[\"Complete Blood Count\"],\"cancelled_test_codes\":[\"CBC\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:28:37\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:58:37', '2026-08-26 11:58:37'),
(35, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00012. Reason: Registered by mistake', 'App\\Models\\LabOrder', 38, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00012\",\"patient_id\":\"BLS525107874\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:28:50\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:58:50', '2026-08-26 11:58:50'),
(36, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00008. Reason: Registered by mistake', 'App\\Models\\LabOrder', 34, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00008\",\"patient_id\":\"BLS360783213\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:29:06\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:59:06', '2026-08-26 11:59:06'),
(37, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00006. Reason: Registered by mistake', 'App\\Models\\LabOrder', 32, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00006\",\"patient_id\":\"BLS243208522\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:29:24\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:59:24', '2026-08-26 11:59:24'),
(38, 'lab_orders', 'Cancelled test(s): Liver Function Test (LFT) for Lab Order BLS/26/08/00007. Reason: Registered by mistake', 'App\\Models\\LabOrder', 33, NULL, 'App\\Models\\User', 9, '[]', '{\"order_number\":\"BLS\\/26\\/08\\/00007\",\"patient_id\":\"BLS754809694\",\"patient_name\":\"Rakibul Islam\",\"cancelled_tests\":[\"Liver Function Test (LFT)\"],\"cancelled_test_codes\":[\"LFT\"],\"cancellation_reason\":\"Registered by mistake\",\"cancellation_details\":null,\"is_all_cancelled\":true,\"cancelled_at\":\"2026-08-26 17:29:36\",\"cancelled_by\":\"System Administrator\"}', '2026-08-26 11:59:36', '2026-08-26 11:59:36'),
(39, 'employee', 'Administrator reset password for employee Rocky Bhai (ID: E0001)', 'App\\Models\\Employee', 5, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0001\",\"mode\":\"manual\"}', '2026-08-28 11:54:26', '2026-08-28 11:54:26'),
(40, 'auth', 'User E0001 logged in successfully.', 'App\\Models\\User', 16, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"E0001\",\"ip\":\"127.0.0.1\"}', '2026-08-28 11:55:13', '2026-08-28 11:55:13'),
(41, 'attendance', 'Employee Rocky Bhai (E0001) checked in at 18:14:47', 'App\\Models\\Attendance', 3, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"E0001\",\"check_in\":\"18:14:47\",\"status\":\"Late\",\"distance_meters\":0.04}', '2026-08-28 12:44:47', '2026-08-28 12:44:47'),
(42, 'leave_policy', 'Assigned leave policy \'Standard Employee Policy 2026\' to employee System Administrator', 'App\\Models\\LeavePolicy', 1, NULL, NULL, NULL, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"policy_name\":\"Standard Employee Policy 2026\",\"effective_from\":\"2026-01-01\"}', '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(43, 'leave_balance', 'Adjusted leave balance by 2 days for employee System Administrator', 'App\\Models\\LeaveBalance', 17, NULL, NULL, NULL, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"adjustment\":2,\"reason\":\"Annual performance bonus leave award\",\"new_remaining\":14}', '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(44, 'leave_policy', 'Assigned leave policy \'Standard Employee Policy 2026\' to employee Rocky Bhai', 'App\\Models\\LeavePolicy', 1, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0001\",\"policy_name\":\"Standard Employee Policy 2026\",\"effective_from\":\"2026-08-28\"}', '2026-08-28 12:58:54', '2026-08-28 12:58:54'),
(45, 'leave_request', 'Submitted leave request for 1 days', 'App\\Models\\LeaveApplication', 3, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"E0001\",\"leave_type_id\":\"1\",\"total_days\":1}', '2026-08-28 13:09:03', '2026-08-28 13:09:03'),
(46, 'leave_request', 'Approved leave request for employee Rocky Bhai', 'App\\Models\\LeaveApplication', 3, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0001\",\"leave_type\":\"Casual Leave\",\"days\":\"1.0\"}', '2026-08-28 13:11:07', '2026-08-28 13:11:07'),
(47, 'id_card', 'Issued ID Card \'BPL-ID-2026-000001\' (v1) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 1, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000001\",\"version\":1,\"is_replacement\":false}', '2026-08-28 13:29:42', '2026-08-28 13:29:42'),
(48, 'id_card', 'Issued ID Card \'BPL-ID-2026-000002\' (v2) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 2, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000002\",\"version\":2,\"is_replacement\":true}', '2026-08-28 13:29:42', '2026-08-28 13:29:42'),
(49, 'id_card', 'Regenerated QR verification token for ID Card BPL-ID-2026-000002', 'App\\Models\\EmployeeIdCard', 2, NULL, 'App\\Models\\User', 9, '[]', '{\"card_number\":\"BPL-ID-2026-000002\",\"employee_id\":\"EMP-2026-000001\"}', '2026-08-28 13:29:42', '2026-08-28 13:29:42'),
(50, 'id_card', 'Issued ID Card \'BPL-ID-2026-000003\' (v3) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 3, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000003\",\"version\":3,\"is_replacement\":true}', '2026-08-28 13:39:03', '2026-08-28 13:39:03'),
(51, 'id_card', 'Issued ID Card \'BPL-ID-2026-000004\' (v4) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 4, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000004\",\"version\":4,\"is_replacement\":true}', '2026-08-28 13:39:03', '2026-08-28 13:39:03'),
(52, 'id_card', 'Regenerated QR verification token for ID Card BPL-ID-2026-000004', 'App\\Models\\EmployeeIdCard', 4, NULL, 'App\\Models\\User', 9, '[]', '{\"card_number\":\"BPL-ID-2026-000004\",\"employee_id\":\"EMP-2026-000001\"}', '2026-08-28 13:39:03', '2026-08-28 13:39:03'),
(53, 'id_card', 'Issued ID Card \'BPL-ID-2026-000005\' (v5) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 5, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000005\",\"version\":5,\"is_replacement\":true}', '2026-08-28 13:51:07', '2026-08-28 13:51:07'),
(54, 'id_card', 'Issued ID Card \'BPL-ID-2026-000006\' (v6) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 6, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000006\",\"version\":6,\"is_replacement\":true}', '2026-08-28 13:51:07', '2026-08-28 13:51:07'),
(55, 'id_card', 'Regenerated QR verification token for ID Card BPL-ID-2026-000006', 'App\\Models\\EmployeeIdCard', 6, NULL, 'App\\Models\\User', 9, '[]', '{\"card_number\":\"BPL-ID-2026-000006\",\"employee_id\":\"EMP-2026-000001\"}', '2026-08-28 13:51:07', '2026-08-28 13:51:07'),
(56, 'id_card', 'Issued ID Card \'BPL-ID-2026-000007\' (v1) for employee Rocky Bhai', 'App\\Models\\EmployeeIdCard', 7, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0001\",\"card_number\":\"BPL-ID-2026-000007\",\"version\":1,\"is_replacement\":false}', '2026-08-28 13:55:02', '2026-08-28 13:55:02'),
(57, 'id_card', 'Issued ID Card \'BPL-ID-2026-000008\' (v7) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 8, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000008\",\"version\":7,\"is_replacement\":true}', '2026-08-28 13:59:07', '2026-08-28 13:59:07'),
(58, 'id_card', 'Issued ID Card \'BPL-ID-2026-000009\' (v8) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 9, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000009\",\"version\":8,\"is_replacement\":true}', '2026-08-28 13:59:07', '2026-08-28 13:59:07'),
(59, 'id_card', 'Regenerated QR verification token for ID Card BPL-ID-2026-000009', 'App\\Models\\EmployeeIdCard', 9, NULL, 'App\\Models\\User', 9, '[]', '{\"card_number\":\"BPL-ID-2026-000009\",\"employee_id\":\"EMP-2026-000001\"}', '2026-08-28 13:59:07', '2026-08-28 13:59:07'),
(60, 'id_card', 'Issued ID Card \'BPL-ID-2026-000010\' (v9) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 10, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000010\",\"version\":9,\"is_replacement\":true}', '2026-08-28 14:02:23', '2026-08-28 14:02:23'),
(61, 'id_card', 'Issued ID Card \'BPL-ID-2026-000011\' (v10) for employee System Administrator', 'App\\Models\\EmployeeIdCard', 11, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"card_number\":\"BPL-ID-2026-000011\",\"version\":10,\"is_replacement\":true}', '2026-08-28 14:02:23', '2026-08-28 14:02:23'),
(62, 'id_card', 'Regenerated QR verification token for ID Card BPL-ID-2026-000011', 'App\\Models\\EmployeeIdCard', 11, NULL, 'App\\Models\\User', 9, '[]', '{\"card_number\":\"BPL-ID-2026-000011\",\"employee_id\":\"EMP-2026-000001\"}', '2026-08-28 14:02:23', '2026-08-28 14:02:23'),
(63, 'id_card', 'Issued ID Card \'BPL-ID-2026-000012\' (v1) for employee Rakibul Islam', 'App\\Models\\EmployeeIdCard', 12, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0002\",\"card_number\":\"BPL-ID-2026-000012\",\"version\":1,\"is_replacement\":false}', '2026-08-28 14:02:24', '2026-08-28 14:02:24'),
(64, 'auth', 'User EMP-2026-000001 logged in successfully.', 'App\\Models\\User', 9, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"EMP-2026-000001\",\"ip\":\"127.0.0.1\"}', '2026-08-29 06:45:47', '2026-08-29 06:45:47'),
(65, 'employee', 'Administrator reset password for employee Rocky Bhai (ID: E0001)', 'App\\Models\\Employee', 5, NULL, 'App\\Models\\User', 9, '[]', '{\"employee_id\":\"E0001\",\"mode\":\"manual\"}', '2026-08-29 06:47:45', '2026-08-29 06:47:45'),
(66, 'auth', 'User E0001 logged in successfully.', 'App\\Models\\User', 16, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"E0001\",\"ip\":\"127.0.0.1\"}', '2026-08-29 06:48:58', '2026-08-29 06:48:58'),
(67, 'auth', 'User E0001 logged in successfully.', 'App\\Models\\User', 16, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"E0001\",\"ip\":\"127.0.0.1\"}', '2026-08-29 07:07:58', '2026-08-29 07:07:58'),
(68, 'employee', 'Administrator deleted employee System Administrator', 'App\\Models\\Employee', 1, NULL, 'App\\Models\\User', 16, '[]', '{\"employee_id\":\"EMP-2026-000001\"}', '2026-08-29 07:08:31', '2026-08-29 07:08:31');

-- --------------------------------------------------------

--
-- Table structure for table `attendances`
--

CREATE TABLE `attendances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `status_id` bigint(20) UNSIGNED NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_in_latitude` decimal(10,7) DEFAULT NULL,
  `check_in_longitude` decimal(10,7) DEFAULT NULL,
  `check_in_accuracy` decimal(8,2) DEFAULT NULL,
  `check_in_ip` varchar(45) DEFAULT NULL,
  `check_in_user_agent` text DEFAULT NULL,
  `check_in_distance_meters` decimal(10,2) DEFAULT NULL,
  `check_in_is_within_radius` tinyint(1) DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `check_out_latitude` decimal(10,7) DEFAULT NULL,
  `check_out_longitude` decimal(10,7) DEFAULT NULL,
  `check_out_accuracy` decimal(8,2) DEFAULT NULL,
  `check_out_ip` varchar(45) DEFAULT NULL,
  `check_out_user_agent` text DEFAULT NULL,
  `check_out_distance_meters` decimal(10,2) DEFAULT NULL,
  `check_out_is_within_radius` tinyint(1) DEFAULT NULL,
  `work_minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `source` enum('employee','admin','system') NOT NULL DEFAULT 'employee',
  `remarks` varchar(255) DEFAULT NULL,
  `correction_reason` text DEFAULT NULL,
  `corrected_by` bigint(20) UNSIGNED DEFAULT NULL,
  `corrected_at` timestamp NULL DEFAULT NULL,
  `marked_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendances`
--

INSERT INTO `attendances` (`id`, `employee_id`, `date`, `status_id`, `check_in`, `check_in_latitude`, `check_in_longitude`, `check_in_accuracy`, `check_in_ip`, `check_in_user_agent`, `check_in_distance_meters`, `check_in_is_within_radius`, `check_out`, `check_out_latitude`, `check_out_longitude`, `check_out_accuracy`, `check_out_ip`, `check_out_user_agent`, `check_out_distance_meters`, `check_out_is_within_radius`, `work_minutes`, `source`, `remarks`, `correction_reason`, `corrected_by`, `corrected_at`, `marked_by`, `created_at`, `updated_at`) VALUES
(2, 1, '2026-08-28', 1, '09:32:00', 24.8170000, 92.7970000, 15.00, NULL, NULL, 0.00, 1, '18:04:00', 24.8170000, 92.7970000, 12.00, NULL, NULL, 0.00, 1, 512, 'employee', NULL, NULL, NULL, NULL, 9, '2026-08-28 12:35:27', '2026-08-28 12:35:27'),
(3, 5, '2026-08-28', 6, '18:14:47', 26.2730933, 91.0422328, 149.00, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0', 0.04, 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 'employee', NULL, NULL, NULL, NULL, 16, '2026-08-28 12:44:47', '2026-08-28 12:44:47');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_corrections`
--

CREATE TABLE `attendance_corrections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `attendance_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `old_status_id` bigint(20) UNSIGNED DEFAULT NULL,
  `new_status_id` bigint(20) UNSIGNED DEFAULT NULL,
  `old_check_in` time DEFAULT NULL,
  `new_check_in` time DEFAULT NULL,
  `old_check_out` time DEFAULT NULL,
  `new_check_out` time DEFAULT NULL,
  `old_work_minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `new_work_minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `reason` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_corrections`
--

INSERT INTO `attendance_corrections` (`id`, `attendance_id`, `employee_id`, `date`, `changed_by`, `old_status_id`, `new_status_id`, `old_check_in`, `new_check_in`, `old_check_out`, `new_check_out`, `old_work_minutes`, `new_work_minutes`, `reason`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '2026-08-28', 9, 1, 1, '09:32:00', '09:30:00', '18:04:00', '18:04:00', 512, 514, 'Adjusted to actual card swipe timestamp upon manager approval', '2026-08-28 12:35:27', '2026-08-28 12:35:27');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_statuses`
--

CREATE TABLE `attendance_statuses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL,
  `color` varchar(20) DEFAULT NULL,
  `counts_as_present` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_statuses`
--

INSERT INTO `attendance_statuses` (`id`, `name`, `code`, `color`, `counts_as_present`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Present', 'P', 'success', 1, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(2, 'Absent', 'A', 'danger', 0, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(3, 'Half Day', 'H', 'warning', 1, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'On Leave', 'OL', 'primary', 0, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(5, 'Weekly Off', 'WO', 'secondary', 0, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(6, 'Late', 'LT', 'warning', 1, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(7, 'Half Day', 'HD', 'info', 1, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(8, 'Leave', 'L', 'primary', 0, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(9, 'Holiday', 'HO', 'secondary', 0, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(10, 'Missing Checkout', 'MC', 'dark', 1, 1, '2026-08-28 12:24:52', '2026-08-28 12:24:52');

-- --------------------------------------------------------

--
-- Table structure for table `collection_centres`
--

CREATE TABLE `collection_centres` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `collection_centres`
--

INSERT INTO `collection_centres` (`id`, `name`, `contact_person`, `mobile`, `email`, `address`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Barak Pathology Lab — Main Centre', NULL, NULL, NULL, NULL, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Silchar Collection Centre', NULL, NULL, NULL, NULL, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Karimganj Collection Centre', NULL, NULL, NULL, NULL, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'Suraksha Medical & Diagnostics Centre', NULL, NULL, NULL, NULL, 1, '2026-08-21 06:58:39', '2026-08-21 06:58:39'),
(5, 'New Life HealthCare & Diagnostics Centre', NULL, NULL, NULL, NULL, 1, '2026-08-22 02:49:08', '2026-08-22 02:49:08');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'Laboratory', 'LAB', 'Clinical testing and analysis', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Administration', 'ADMIN', 'Business management & HR', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'Billing', 'BILL', 'Cash management & invoicing', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(5, 'Reception', 'RECP', 'Patient welcoming and registrations', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `designations`
--

CREATE TABLE `designations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `designations`
--

INSERT INTO `designations` (`id`, `name`, `department_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Laboratory Technician', 2, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Pathologist', 2, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Receptionist', 5, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'Administrator', 3, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `document_sequences`
--

CREATE TABLE `document_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL,
  `prefix` varchar(255) NOT NULL,
  `year` year(4) NOT NULL,
  `last_value` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_sequences`
--

INSERT INTO `document_sequences` (`id`, `type`, `prefix`, `year`, `last_value`, `created_at`, `updated_at`) VALUES
(1, 'partner', 'REF', '2026', 1, '2026-08-17 15:53:37', '2026-08-17 15:53:37'),
(2, 'invoice', 'INV', '2026', 13, '2026-08-17 15:54:45', '2026-08-22 05:55:11'),
(4, 'expense', 'EXP', '2026', 1, '2026-08-20 08:51:27', '2026-08-20 08:51:27');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `designation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reporting_manager_id` bigint(20) UNSIGNED DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `pincode` varchar(255) DEFAULT NULL,
  `emergency_contact_name` varchar(255) DEFAULT NULL,
  `emergency_contact_mobile` varchar(255) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern') NOT NULL DEFAULT 'full_time',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `user_id`, `department_id`, `designation_id`, `reporting_manager_id`, `full_name`, `photo`, `gender`, `dob`, `mobile`, `address`, `city`, `state`, `pincode`, `emergency_contact_name`, `emergency_contact_mobile`, `joining_date`, `employment_type`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 9, 3, 4, NULL, 'System Administrator', NULL, 'male', '1990-01-01', '9999999999', 'Lab HQ, Clinic Street', 'Delhi', 'Delhi', '110001', NULL, NULL, '2026-01-01', 'full_time', '2026-08-17 15:17:53', '2026-08-29 07:08:31', '2026-08-29 07:08:31'),
(5, 16, 3, 4, NULL, 'Rocky Bhai', 'photos/vj56fDjMN56EusvZQsQfOQ2ZT8F5aFt36pNbMX2p.png', 'male', '1999-03-31', '7663827314', 'Barpeta', 'Barpeta', 'Assam', '78109', 'ABCD', '99999999', '2026-08-28', 'full_time', '2026-08-28 11:14:01', '2026-08-29 06:49:49', NULL),
(6, 17, 3, 4, NULL, 'Rakibul Islam', NULL, 'male', '1999-03-31', '8638851516', 'Barpeta', 'Barpeta', 'Assam', '781309', NULL, NULL, '2026-08-28', 'full_time', '2026-08-28 11:17:52', '2026-08-28 11:17:52', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_documents`
--

CREATE TABLE `employee_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_id_cards`
--

CREATE TABLE `employee_id_cards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `card_number` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('active','expired','replaced','revoked') NOT NULL DEFAULT 'active',
  `verification_token` varchar(64) NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `replaced_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_id_cards`
--

INSERT INTO `employee_id_cards` (`id`, `employee_id`, `card_number`, `issue_date`, `expiry_date`, `version`, `status`, `verification_token`, `created_by`, `replaced_at`, `revoked_at`, `remarks`, `created_at`, `updated_at`) VALUES
(1, 1, 'BPL-ID-2026-000001', '2026-08-28', '2029-08-28', 1, 'replaced', '1KoPUDEKn6YgLGNqSmm32pZgZJTj9tVYe128b059eefcf09b', 9, '2026-08-28 13:29:42', NULL, NULL, '2026-08-28 13:29:42', '2026-08-28 13:29:42'),
(2, 1, 'BPL-ID-2026-000002', '2026-08-28', '2029-08-28', 2, 'replaced', 'mW2ncUGbl9upZAbNI7CoL9i6TpNibVfkfb9af10a356ab334', 9, '2026-08-28 13:39:03', NULL, NULL, '2026-08-28 13:29:42', '2026-08-28 13:39:03'),
(3, 1, 'BPL-ID-2026-000003', '2026-08-28', '2029-08-28', 3, 'replaced', 'M90zJGgEcfDm17ERWqxSAK3fIkTbpUNJaddacfa6b3c9d581', 9, '2026-08-28 13:39:03', NULL, NULL, '2026-08-28 13:39:03', '2026-08-28 13:39:03'),
(4, 1, 'BPL-ID-2026-000004', '2026-08-28', '2029-08-28', 4, 'replaced', '6OKGVQv298o1nWdssCGM8ErK2SuTubuk3ab32e89f86c40db', 9, '2026-08-28 13:51:07', NULL, NULL, '2026-08-28 13:39:03', '2026-08-28 13:51:07'),
(5, 1, 'BPL-ID-2026-000005', '2026-08-28', '2029-08-28', 5, 'replaced', 'I4mcAL8vGagVtrg1G8vuzDM8yWR59ZUGecb98e872c6a7e2e', 9, '2026-08-28 13:51:07', NULL, NULL, '2026-08-28 13:51:07', '2026-08-28 13:51:07'),
(6, 1, 'BPL-ID-2026-000006', '2026-08-28', '2029-08-28', 6, 'replaced', 'zkGaeeD7iqjYKjzjoAnqdYD2nnZBxHwkeec2775ad83dc23b', 9, '2026-08-28 13:59:07', NULL, NULL, '2026-08-28 13:51:07', '2026-08-28 13:59:07'),
(7, 5, 'BPL-ID-2026-000007', '2026-08-28', '2029-08-27', 1, 'active', 'Ql9BnqTd2IWPJfcOenDl9h4L3Zbcu4Yc479adb21787f9374', 9, NULL, NULL, NULL, '2026-08-28 13:55:02', '2026-08-28 13:55:02'),
(8, 1, 'BPL-ID-2026-000008', '2026-08-28', '2029-08-28', 7, 'replaced', 'MgCWojumbNJVu00Nt7qk8JHl7YjNd4JWb522319accc72ea3', 9, '2026-08-28 13:59:07', NULL, NULL, '2026-08-28 13:59:07', '2026-08-28 13:59:07'),
(9, 1, 'BPL-ID-2026-000009', '2026-08-28', '2029-08-28', 8, 'replaced', 'ysIcFnnIjPG5qphJDpj3Qu39Cs60v1p15e8b45b786e859f8', 9, '2026-08-28 14:02:23', NULL, NULL, '2026-08-28 13:59:07', '2026-08-28 14:02:23'),
(10, 1, 'BPL-ID-2026-000010', '2026-08-28', '2029-08-28', 9, 'replaced', 'JhlvQmsjzuho3zRp2TSo5VjZkt5C5QS0263d8b5e17376734', 9, '2026-08-28 14:02:23', NULL, NULL, '2026-08-28 14:02:23', '2026-08-28 14:02:23'),
(11, 1, 'BPL-ID-2026-000011', '2026-08-28', '2029-08-28', 10, 'active', 'nuk2Chs8NOUi7LafUsAMD182lFmSQPHCf021828466bc89b9', 9, NULL, NULL, NULL, '2026-08-28 14:02:23', '2026-08-28 14:02:23'),
(12, 6, 'BPL-ID-2026-000012', '2026-08-28', '2029-08-27', 1, 'active', 'OYBIRpwPoLxiXwIu8m8FpWEgC6PTdEr8dd08e50dff3797ba', 9, NULL, NULL, NULL, '2026-08-28 14:02:24', '2026-08-28 14:02:24');

-- --------------------------------------------------------

--
-- Table structure for table `employee_leave_policies`
--

CREATE TABLE `employee_leave_policies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `leave_policy_id` bigint(20) UNSIGNED NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_leave_policies`
--

INSERT INTO `employee_leave_policies` (`id`, `employee_id`, `leave_policy_id`, `effective_from`, `effective_to`, `is_current`, `assigned_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-01-01', NULL, 1, 9, '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(2, 5, 1, '2026-08-28', NULL, 1, 9, '2026-08-28 12:58:53', '2026-08-28 12:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `employee_sequences`
--

CREATE TABLE `employee_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prefix` varchar(10) NOT NULL DEFAULT 'E',
  `last_value` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `expense_number` varchar(255) NOT NULL,
  `expense_category_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `expense_date` date NOT NULL,
  `payee` varchar(255) NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'cash',
  `reference_number` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `expense_number`, `expense_category_id`, `amount`, `expense_date`, `payee`, `payment_method`, `reference_number`, `description`, `attachment`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'EXP-2026-000001', 1, 500.00, '2026-08-20', 'Manik', 'cash', NULL, NULL, NULL, 9, '2026-08-20 08:51:27', '2026-08-20 08:51:27');

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `code`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Reagents and Supplies', 'REAG', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Clinic Rent', 'RENT', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Utilities (Electricity/Water)', 'UTIL', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'Software Licences', 'SOFT', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(5, 'Office Expense', 'OFFI', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `incentive_rules`
--

CREATE TABLE `incentive_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `partner_id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED DEFAULT NULL,
  `incentive_type` enum('flat','percentage') NOT NULL,
  `incentive_value` decimal(10,2) NOT NULL,
  `valid_from` date NOT NULL,
  `valid_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_batches`
--

CREATE TABLE `inventory_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `batch_number` varchar(255) NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity` int(11) NOT NULL,
  `cost` decimal(10,2) NOT NULL,
  `supplier_id` bigint(20) UNSIGNED DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `storage_location` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_categories`
--

CREATE TABLE `inventory_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_categories`
--

INSERT INTO `inventory_categories` (`id`, `name`, `code`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Reagents', 'REAG', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Test Kits', 'KITS', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Consumables (Syringes, tubes)', 'CONS', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'PPE Items', 'PPE', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_items`
--

CREATE TABLE `inventory_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `item_code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `inventory_category_id` bigint(20) UNSIGNED NOT NULL,
  `unit` varchar(255) NOT NULL,
  `minimum_stock` int(11) NOT NULL DEFAULT 0,
  `maximum_stock` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_number` varchar(255) NOT NULL,
  `lab_order_id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` bigint(20) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('pending','partial','paid') NOT NULL DEFAULT 'pending',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `lab_copy_path` varchar(255) DEFAULT NULL,
  `patient_copy_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_number`, `lab_order_id`, `patient_id`, `subtotal`, `discount_amount`, `tax_amount`, `total`, `payment_status`, `amount_paid`, `amount_due`, `lab_copy_path`, `patient_copy_path`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'INV-2026-000001', 1, 1, 950.00, 0.00, 0.00, 950.00, 'partial', 500.00, 450.00, NULL, NULL, 9, '2026-08-17 15:54:45', '2026-08-17 15:54:45'),
(7, 'INV-2026-000002', 30, 23, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:46:30'),
(8, 'INV-2026-000003', 31, 24, 950.00, 0.00, 0.00, 950.00, 'paid', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(9, 'INV-2026-000004', 32, 25, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:59:24'),
(10, 'INV-2026-000005', 33, 26, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:59:36'),
(11, 'INV-2026-000006', 34, 27, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:59:06'),
(12, 'INV-2026-000007', 35, 28, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:47:51'),
(13, 'INV-2026-000008', 36, 29, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:47:13'),
(14, 'INV-2026-000009', 37, 30, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:46:59'),
(15, 'INV-2026-000010', 38, 31, 0.00, 0.00, 0.00, 0.00, 'partial', 950.00, 0.00, NULL, NULL, 9, '2026-08-20 08:47:03', '2026-08-26 11:58:50'),
(16, 'INV-2026-000011', 39, 32, 600.00, 0.00, 0.00, 600.00, 'paid', 600.00, 0.00, NULL, NULL, 9, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(17, 'INV-2026-000012', 40, 33, 0.00, 0.00, 0.00, 0.00, 'partial', 600.00, 0.00, NULL, NULL, 9, '2026-08-22 02:56:15', '2026-08-26 11:58:37'),
(18, 'INV-2026-000013', 41, 33, 0.00, 0.00, 0.00, 0.00, 'pending', 0.00, 0.00, NULL, NULL, 9, '2026-08-22 05:55:11', '2026-08-26 12:02:19');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `test_id`, `description`, `amount`, `created_at`, `updated_at`) VALUES
(1, 1, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-17 15:54:45', '2026-08-17 15:54:45'),
(2, 7, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(3, 8, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(4, 9, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(5, 10, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(6, 11, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(7, 12, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(8, 13, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(9, 14, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(10, 15, 75, 'Liver Function Test (LFT)', 950.00, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(11, 16, 56, 'Blood Sugar- Random (RBS)', 50.00, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(12, 16, 62, 'Creatinine', 200.00, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(13, 16, 176, 'TSH', 350.00, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(14, 17, 14, 'Complete Blood Count (CBC)', 600.00, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(15, 18, 14, 'Complete Blood Count (CBC)', 600.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(16, 18, 39, 'PBS Exam: /RBC Morphology', 350.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(17, 18, 40, 'PBS for MP', 400.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(18, 18, 65, 'Electrolytes Panel', 900.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(19, 18, 74, 'Lipid Profile', 700.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(20, 18, 75, 'Liver Function Test (LFT)', 1200.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(21, 18, 84, 'Pancreatic Function', 1100.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(22, 18, 86, 'Renal Function Test (RFT)', 1450.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(23, 18, 139, 'Culture & Sensitivity', 450.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(24, 18, 143, 'KLB', 400.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(25, 18, 145, 'Oral Swab C/S', 450.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(26, 18, 151, 'Thorat Swab C/S', 450.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(27, 18, 154, 'Dengue Test', 1300.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(28, 18, 156, 'HbSAg', 400.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(29, 18, 157, 'HCV', 480.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(30, 18, 158, 'HIV 1 & 2', 350.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(31, 18, 170, 'Free T3', 600.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(32, 18, 171, 'Free T4', 600.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(33, 18, 175, 'Thyroid Profile (TSH, T3 & T4)', 750.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(34, 18, 177, 'USG OF WHOLE ABDOMEN', 1000.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(35, 18, 183, 'USG OF SOFT TISSUE', 800.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(36, 18, 185, 'CHEST AP VIEW', 300.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(37, 18, 187, 'X RAY ELBOE/WRIST/ANKLE/FOOT/WRIST ETC AP/LAT VIEW', 450.00, '2026-08-22 05:55:11', '2026-08-22 05:55:11');

-- --------------------------------------------------------

--
-- Table structure for table `in_app_notifications`
--

CREATE TABLE `in_app_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `action_url` varchar(255) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `in_app_notifications`
--

INSERT INTO `in_app_notifications` (`id`, `user_id`, `title`, `message`, `action_url`, `read_at`, `created_at`, `updated_at`) VALUES
(1, 12, 'Results Submitted', 'Lab order BLS/26/08/00013 has been submitted for verification.', 'http://127.0.0.1:8000/reports/verification?order_id=39', NULL, '2026-08-21 07:41:34', '2026-08-21 07:41:34'),
(2, 10, 'Report Released', 'Pathology report version 1 for order BLS/26/08/00013 is ready for printing.', 'http://127.0.0.1:8000/reports', NULL, '2026-08-21 07:41:48', '2026-08-21 07:41:48'),
(7, 16, 'Leave Request Approved', 'Your request for Casual Leave (1.0 days from 30-Aug-2026) has been approved.', 'http://127.0.0.1:8000/portal/leave', NULL, '2026-08-28 13:11:07', '2026-08-28 13:11:07');

-- --------------------------------------------------------

--
-- Table structure for table `lab_orders`
--

CREATE TABLE `lab_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(255) NOT NULL,
  `patient_id` bigint(20) UNSIGNED NOT NULL,
  `referral_partner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `secondary_referral_partner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `collection_centre_id` bigint(20) UNSIGNED DEFAULT NULL,
  `registered_at` timestamp NULL DEFAULT NULL,
  `sample_collected_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','sample_collected','processing','resulted','verified','released','cancelled') NOT NULL DEFAULT 'pending',
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('flat','percentage') DEFAULT NULL,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_orders`
--

INSERT INTO `lab_orders` (`id`, `order_number`, `patient_id`, `referral_partner_id`, `secondary_referral_partner_id`, `collection_centre_id`, `registered_at`, `sample_collected_at`, `status`, `total_amount`, `discount_amount`, `discount_type`, `net_amount`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'BLS/26/08/00001', 1, 1, NULL, 1, '2026-08-17 15:54:45', NULL, 'released', 950.00, 0.00, 'percentage', 950.00, NULL, 9, '2026-08-17 15:54:45', '2026-08-17 16:21:32'),
(30, 'BLS/26/08/00004', 23, 1, NULL, 3, '2026-08-19 01:28:29', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:46:30'),
(31, 'BLS/26/08/00005', 24, 1, NULL, 3, '2026-08-19 01:28:29', NULL, 'cancelled', 950.00, 0.00, 'percentage', 950.00, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:30:34'),
(32, 'BLS/26/08/00006', 25, 1, NULL, 3, '2026-08-19 01:28:29', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:59:24'),
(33, 'BLS/26/08/00007', 26, 1, NULL, 3, '2026-08-19 01:28:29', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:29', '2026-08-26 11:59:36'),
(34, 'BLS/26/08/00008', 27, 1, NULL, 3, '2026-08-19 01:28:30', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:59:06'),
(35, 'BLS/26/08/00009', 28, 1, NULL, 3, '2026-08-19 01:28:30', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:47:50'),
(36, 'BLS/26/08/00010', 29, 1, NULL, 3, '2026-08-19 01:28:30', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:47:13'),
(37, 'BLS/26/08/00011', 30, 1, NULL, 3, '2026-08-19 01:28:30', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-19 01:28:30', '2026-08-26 11:46:59'),
(38, 'BLS/26/08/00012', 31, 1, NULL, 1, '2026-08-20 08:47:03', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-20 08:47:03', '2026-08-26 11:58:50'),
(39, 'BLS/26/08/00013', 32, 16, NULL, 4, '2026-08-21 07:02:39', NULL, 'released', 600.00, 0.00, 'percentage', 600.00, NULL, 9, '2026-08-21 07:02:39', '2026-08-21 07:41:48'),
(40, 'BLS/26/08/00014', 33, 1, NULL, 5, '2026-08-22 02:56:15', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-22 02:56:15', '2026-08-26 11:58:37'),
(41, 'BLS/26/08/00015', 33, 1, NULL, 5, '2026-08-22 05:55:00', NULL, 'cancelled', 0.00, 0.00, 'percentage', 0.00, NULL, 9, '2026-08-22 05:55:11', '2026-08-26 11:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `leave_type_id` bigint(20) UNSIGNED NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `total_days` decimal(4,1) NOT NULL,
  `reason` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `admin_remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_applications`
--

INSERT INTO `leave_applications` (`id`, `employee_id`, `leave_type_id`, `from_date`, `to_date`, `total_days`, `reason`, `attachment`, `status`, `reviewed_by`, `reviewed_at`, `admin_remarks`, `created_at`, `updated_at`) VALUES
(3, 5, 1, '2026-08-30', '2026-08-30', 1.0, 'personal', NULL, 'approved', 9, '2026-08-28 13:11:07', 'done', '2026-08-28 13:09:02', '2026-08-28 13:11:07');

-- --------------------------------------------------------

--
-- Table structure for table `leave_balances`
--

CREATE TABLE `leave_balances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `leave_type_id` bigint(20) UNSIGNED NOT NULL,
  `year` year(4) NOT NULL,
  `allocated` decimal(6,1) NOT NULL DEFAULT 0.0,
  `accrued` decimal(6,1) NOT NULL DEFAULT 0.0,
  `used` decimal(6,1) NOT NULL DEFAULT 0.0,
  `pending` decimal(6,1) NOT NULL DEFAULT 0.0,
  `adjusted` decimal(6,1) NOT NULL DEFAULT 0.0,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_balances`
--

INSERT INTO `leave_balances` (`id`, `employee_id`, `leave_type_id`, `year`, `allocated`, `accrued`, `used`, `pending`, `adjusted`, `remarks`, `created_at`, `updated_at`) VALUES
(11, 5, 1, '2026', 5.0, 5.0, 1.0, 0.0, 0.0, NULL, '2026-08-28 11:14:01', '2026-08-28 13:11:07'),
(12, 5, 2, '2026', 5.0, 5.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 11:14:01', '2026-08-28 12:58:53'),
(13, 5, 3, '2026', 6.3, 1.3, 0.0, 0.0, 0.0, NULL, '2026-08-28 11:14:01', '2026-08-28 12:58:53'),
(14, 6, 1, '2026', 12.0, 0.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 11:17:52', '2026-08-28 11:17:52'),
(15, 6, 2, '2026', 12.0, 0.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 11:17:52', '2026-08-28 11:17:52'),
(16, 6, 3, '2026', 15.0, 0.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 11:17:52', '2026-08-28 11:17:52'),
(17, 1, 1, '2026', 12.0, 12.0, 0.0, 0.0, 2.0, NULL, '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(18, 1, 2, '2026', 12.0, 12.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(19, 1, 3, '2026', 15.0, 10.0, 0.0, 0.0, 0.0, NULL, '2026-08-28 12:46:36', '2026-08-28 12:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `leave_balance_adjustments`
--

CREATE TABLE `leave_balance_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `leave_type_id` bigint(20) UNSIGNED NOT NULL,
  `year` year(4) NOT NULL,
  `previous_balance` decimal(6,1) NOT NULL,
  `adjustment_amount` decimal(6,1) NOT NULL,
  `new_balance` decimal(6,1) NOT NULL,
  `reason` text NOT NULL,
  `adjusted_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_balance_adjustments`
--

INSERT INTO `leave_balance_adjustments` (`id`, `employee_id`, `leave_type_id`, `year`, `previous_balance`, `adjustment_amount`, `new_balance`, `reason`, `adjusted_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026', 12.0, 2.0, 14.0, 'Annual performance bonus leave award', 9, '2026-08-28 12:46:36', '2026-08-28 12:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `leave_policies`
--

CREATE TABLE `leave_policies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `leave_year` year(4) NOT NULL DEFAULT 2026,
  `is_pro_rata` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_policies`
--

INSERT INTO `leave_policies` (`id`, `name`, `description`, `leave_year`, `is_pro_rata`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Standard Employee Policy 2026', 'Standard annual leave policy with monthly accrual for earned leave', '2026', 1, 1, NULL, '2026-08-28 12:46:36', '2026-08-28 12:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `leave_policy_rules`
--

CREATE TABLE `leave_policy_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `leave_policy_id` bigint(20) UNSIGNED NOT NULL,
  `leave_type_id` bigint(20) UNSIGNED NOT NULL,
  `annual_entitlement` decimal(5,1) NOT NULL DEFAULT 0.0,
  `accrual_method` enum('annual','monthly','manual') NOT NULL DEFAULT 'annual',
  `carry_forward` tinyint(1) NOT NULL DEFAULT 0,
  `max_carry_forward` decimal(5,1) NOT NULL DEFAULT 0.0,
  `allow_half_day` tinyint(1) NOT NULL DEFAULT 1,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_policy_rules`
--

INSERT INTO `leave_policy_rules` (`id`, `leave_policy_id`, `leave_type_id`, `annual_entitlement`, `accrual_method`, `carry_forward`, `max_carry_forward`, `allow_half_day`, `requires_approval`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 12.0, 'annual', 0, 0.0, 1, 1, '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(2, 1, 2, 12.0, 'annual', 0, 0.0, 1, 1, '2026-08-28 12:46:36', '2026-08-28 12:46:36'),
(3, 1, 3, 15.0, 'monthly', 1, 30.0, 1, 1, '2026-08-28 12:46:36', '2026-08-28 12:46:36');

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `annual_allocation` int(11) NOT NULL DEFAULT 0,
  `is_paid` tinyint(1) NOT NULL DEFAULT 1,
  `allow_half_day` tinyint(1) NOT NULL DEFAULT 1,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `gender_applicable` enum('all','male','female') NOT NULL DEFAULT 'all',
  `requires_attachment` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `code`, `description`, `annual_allocation`, `is_paid`, `allow_half_day`, `requires_approval`, `gender_applicable`, `requires_attachment`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Casual Leave', 'CL', NULL, 12, 1, 1, 1, 'all', 0, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Sick Leave', 'SL', NULL, 12, 1, 1, 1, 'all', 1, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Earned Leave', 'EL', NULL, 15, 1, 1, 1, 'all', 0, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `matrix_columns`
--

CREATE TABLE `matrix_columns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED NOT NULL,
  `header_name` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matrix_columns`
--

INSERT INTO `matrix_columns` (`id`, `test_id`, `header_name`, `display_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 18, '1:20', 1, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(2, 18, '1:40', 2, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(3, 18, '1:80', 3, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(4, 18, '1:160', 4, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(5, 18, '1:320', 5, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module_id` bigint(20) UNSIGNED DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `label` varchar(255) NOT NULL,
  `route_name` varchar(255) DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `permission_slug` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `module_id`, `parent_id`, `label`, `route_name`, `icon`, `permission_slug`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Dashboard', 'dashboard', 'fas fa-chart-line', 'dashboard.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(2, 2, NULL, 'Patient List', 'patients.index', 'fas fa-list', 'patients.view', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(3, 2, NULL, 'New Test Request', 'registration.create', 'fas fa-user-plus', 'orders.create', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(4, 2, NULL, 'Test Requests List', 'orders.index', 'fas fa-file-medical', 'orders.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(6, 3, NULL, 'Result Entry', 'results.entry', 'fas fa-keyboard', 'results.enter', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(7, 3, NULL, 'Verification Queue', 'reports.verification', 'fas fa-check-double', 'reports.verify', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(8, 3, NULL, 'Reports Queue', 'reports.index', 'fas fa-print', 'reports.view', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(9, 4, NULL, 'Invoices', 'invoices.index', 'fas fa-file-invoice', 'billing.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(10, 4, NULL, 'Collection', 'payments.index', 'fas fa-hand-holding-usd', 'billing.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(11, 4, NULL, 'Refunds', 'refunds.index', 'fas fa-undo', 'billing.refund', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(12, 5, NULL, 'Partners', 'partners.index', 'fas fa-handshake', 'referrals.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(13, 5, NULL, 'Settlements', 'settlements.index', 'fas fa-wallet', 'referrals.manage', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(14, 6, NULL, 'Items Master', 'inventory.items.index', 'fas fa-box-open', 'inventory.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(15, 6, NULL, 'Stock Status', 'inventory.stock.index', 'fas fa-warehouse', 'inventory.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(16, 6, NULL, 'Purchase Orders', 'inventory.purchases.index', 'fas fa-truck-loading', 'inventory.purchase', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(17, 6, NULL, 'Consumptions', 'inventory.consumptions.index', 'fas fa-dolly-flatbed', 'inventory.consume', 4, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(18, 7, NULL, 'New Expense', 'expenses.create', 'fas fa-plus-circle', 'expenses.create', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(19, 7, NULL, 'Expense List', 'expenses.index', 'fas fa-list-alt', 'expenses.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(20, 8, NULL, 'All Employees', 'employees.index', 'fas fa-id-card-alt', 'employees.view', 1, 1, '2026-08-17 15:17:53', '2026-08-28 12:51:00'),
(21, 8, NULL, 'Add Employee', 'employees.create', 'fas fa-user-plus', 'employees.create', 2, 1, '2026-08-17 15:17:53', '2026-08-28 12:51:00'),
(22, 8, NULL, 'Attendance', 'attendance.manage', 'fas fa-calendar-check', 'employees.attendance.manage', 3, 1, '2026-08-17 15:17:53', '2026-08-28 12:51:00'),
(23, 8, NULL, 'Leave Requests', 'leaves.manage', 'fas fa-umbrella-beach', 'employees.leave.approve', 5, 1, '2026-08-17 15:17:53', '2026-08-28 12:51:00'),
(24, 9, NULL, 'LIS Lab Reports', 'reports.analytics.lab', 'fas fa-microscope', 'reports.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(25, 9, NULL, 'Revenue Reports', 'reports.analytics.revenue', 'fas fa-chart-pie', 'billing.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(26, 10, NULL, 'My Dashboard', 'portal.dashboard', 'fas fa-home', 'portal.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(27, 10, NULL, 'My Profile', 'portal.profile', 'fas fa-id-card', 'portal.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(28, 10, NULL, 'My Attendance', 'portal.attendance', 'fas fa-user-clock', 'portal.view', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(29, 10, NULL, 'My Leave', 'portal.leave', 'fas fa-plane-departure', 'employees.leave.apply', 4, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(30, 10, NULL, 'My ID Card', 'portal.idcard', 'fas fa-address-card', 'portal.view', 5, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(31, 11, NULL, 'Role Management', 'roles.index', 'fas fa-user-tag', 'roles.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(32, 12, NULL, 'Lab Configurations', 'settings.index', 'fas fa-sliders-h', 'settings.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(33, 12, NULL, 'Test Master', 'tests.index', 'fas fa-vial', 'settings.view', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:43:40'),
(34, 13, NULL, 'System Audit Logs', 'audit.logs', 'fas fa-history', 'audit.view', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(35, 12, NULL, 'Prefix ID Config', 'settings.prefix_config.index', 'fas fa-hashtag', 'settings.view', 3, 1, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(37, 8, NULL, 'Leave Policies', 'leave-policies.index', 'fas fa-book-reader', 'employees.leave.approve', 4, 1, '2026-08-28 12:41:50', '2026-08-28 12:51:00');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_08_14_000001_create_rbac_tables', 1),
(2, '2026_08_14_000002_create_users_and_employees_tables', 1),
(3, '2026_08_14_000003_create_hr_tables', 1),
(4, '2026_08_14_000004_create_patient_and_test_tables', 1),
(5, '2026_08_14_000005_create_lab_orders_and_referral_tables', 1),
(6, '2026_08_14_000006_create_billing_tables', 1),
(7, '2026_08_14_000007_create_inventory_and_expense_tables', 1),
(8, '2026_08_14_000008_create_settings_and_notification_tables', 1),
(9, '2026_08_14_184714_create_activity_log_table', 1),
(10, '2026_08_15_060330_add_blood_group_and_emergency_contact_to_patients_table', 1),
(11, '2026_08_15_121249_create_collection_centres_table', 1),
(12, '2026_08_15_121315_add_collection_centre_id_to_lab_orders_table', 1),
(13, '2026_08_15_124049_add_secondary_referral_partner_to_lab_orders_table', 1),
(14, '2026_08_15_124107_update_referrals_settlement_status_column', 1),
(15, '2026_08_15_130000_create_test_prices_table', 1),
(16, '2026_08_15_142000_create_test_request_sequences_table', 1),
(17, '2026_08_15_143000_update_menu_labels_for_test_requests', 1),
(18, '2026_08_15_151044_add_section_and_style_to_test_parameters_table', 1),
(19, '2026_08_15_151500_add_detailed_age_fields_to_patients_table', 1),
(20, '2026_08_15_161749_add_sample_type_to_tests_table', 1),
(21, '2026_08_15_164710_remove_short_name_from_tests_table', 1),
(22, '2026_08_15_172510_remove_short_name_from_test_parameters_table', 1),
(23, '2026_08_15_180806_add_reference_type_to_reference_ranges_table', 1),
(24, '2026_08_16_044049_upgrade_test_master_architecture', 1),
(25, '2026_08_16_104000_refactor_test_departments_table', 1),
(26, '2026_08_16_104100_add_test_departments_menu_item', 1),
(27, '2026_08_17_170000_make_test_parameter_id_nullable_in_results_table', 1),
(28, '2026_08_17_180000_create_report_sections_table', 1),
(29, '2026_08_18_190000_add_report_type_and_matrix_columns', 1),
(30, '2026_08_18_200000_add_status_to_payments_table', 2),
(31, '2026_08_18_210000_create_referral_settlement_ledger_tables', 3),
(32, '2026_08_18_220000_refactor_sidebar_menu_hierarchy_and_permissions', 4),
(33, '2026_08_18_230000_create_employee_sequences_table', 5),
(34, '2026_08_18_240000_create_referral_partner_sequences_table', 6),
(35, '2026_08_22_000001_initialize_site_title_setting', 7),
(36, '2026_08_22_000002_add_registration_and_sample_collection_timestamps_to_lab_orders_table', 8),
(37, '2026_08_26_000001_create_prefix_id_configs_and_sequences_tables', 9),
(38, '2026_08_26_000002_add_comments_to_order_tests_table', 10),
(39, '2026_08_26_000003_add_cancellation_fields_to_order_tests_table', 11),
(40, '2026_08_28_000004_enhance_attendance_and_corrections_tables', 12),
(41, '2026_08_28_000005_add_attendance_settings_to_sidebar_menu', 13),
(42, '2026_08_28_000006_create_leave_policies_and_rules_tables', 14),
(43, '2026_08_28_000007_add_leave_policies_to_sidebar_menu', 14),
(44, '2026_08_28_000008_remove_attendance_settings_from_sidebar_menu', 15),
(45, '2026_08_29_000001_create_employee_id_cards_table', 16);

-- --------------------------------------------------------

--
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `modules`
--

INSERT INTO `modules` (`id`, `name`, `slug`, `icon`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Dashboard', 'dashboard', 'fas fa-chart-line', 1, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(2, 'Front Desk', 'front_desk', 'fas fa-desktop', 2, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(3, 'Lab Operations', 'lab_operations', 'fas fa-vials', 3, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(4, 'Billing', 'billing', 'fas fa-file-invoice-dollar', 4, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(5, 'Referral Partner', 'referral_partner', 'fas fa-hands-helping', 5, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(6, 'Inventory', 'inventory', 'fas fa-boxes', 6, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(7, 'Expenses', 'expenses', 'fas fa-receipt', 7, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(8, 'Employees', 'employees', 'fas fa-users', 8, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(9, 'Reports & Analytics', 'reports_analytics', 'fas fa-chart-bar', 9, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(10, 'My Portal', 'my_portal', 'fas fa-user-circle', 10, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(11, 'Users & Access', 'users_access', 'fas fa-user-shield', 11, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(12, 'Settings', 'settings', 'fas fa-cogs', 12, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37'),
(13, 'Audit Logs', 'audit_logs', 'fas fa-history', 13, 1, '2026-08-17 15:17:53', '2026-08-18 08:36:37');

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

CREATE TABLE `notification_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `code`, `name`, `subject`, `body`, `created_at`, `updated_at`) VALUES
(1, 'order_created', 'Lab Order Created', 'New Lab Order #{order_id} Created', 'Lab order #{order_id} has been created for patient {patient_name}. Tests: {test_names}.', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(2, 'report_ready', 'Report Ready', 'Report Ready for Order #{order_id}', 'The report for order #{order_id} (Patient: {patient_name}) is now ready. Please review and release.', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(3, 'report_released', 'Report Released', 'Report Released – Order #{order_id}', 'The final report for order #{order_id} has been verified and released by {pathologist_name}.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(4, 'payment_received', 'Payment Received', 'Payment Received – Invoice #{invoice_id}', 'Payment of ₹{amount} received for invoice #{invoice_id} (Patient: {patient_name}).', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(5, 'refund_approved', 'Refund Approved', 'Refund Approved – ₹{amount}', 'A refund of ₹{amount} has been approved for patient {patient_name} against invoice #{invoice_id}.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(6, 'leave_applied', 'Leave Application Submitted', 'Leave Application from {employee_name}', '{employee_name} has applied for {leave_type} from {from_date} to {to_date}. Please review.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(7, 'leave_approved', 'Leave Approved', 'Your Leave has been Approved', 'Your {leave_type} from {from_date} to {to_date} has been approved by {approved_by}.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(8, 'leave_rejected', 'Leave Rejected', 'Your Leave Application was Rejected', 'Your {leave_type} from {from_date} to {to_date} has been rejected. Reason: {reason}.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(9, 'low_stock', 'Low Stock Alert', 'Low Stock Alert – {item_name}', 'Inventory item \"{item_name}\" is running low. Current stock: {current_stock} {unit}. Please reorder.', '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(10, 'result_entered', 'Result Entered', 'Result Entered for Order #{order_id}', 'Results have been entered for order #{order_id} by technician {technician_name}. Pending verification.', '2026-08-17 15:17:55', '2026-08-17 15:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `order_tests`
--

CREATE TABLE `order_tests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `lab_order_id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `result_status` enum('pending','entered','submitted','correction_required','verified','cancelled') NOT NULL DEFAULT 'pending',
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `cancellation_details` text DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_tests`
--

INSERT INTO `order_tests` (`id`, `lab_order_id`, `test_id`, `price`, `result_status`, `cancellation_reason`, `cancellation_details`, `cancelled_at`, `cancelled_by`, `comments`, `created_at`, `updated_at`) VALUES
(1, 1, 75, 950.00, 'verified', NULL, NULL, NULL, NULL, NULL, '2026-08-17 15:54:45', '2026-08-17 16:21:32'),
(29, 30, 75, 950.00, 'cancelled', 'Patient requested cancellation', NULL, '2026-08-26 11:46:30', 9, NULL, '2026-08-19 01:28:29', '2026-08-26 11:46:30'),
(30, 31, 75, 950.00, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(31, 32, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:59:24', 9, NULL, '2026-08-19 01:28:29', '2026-08-26 11:59:24'),
(32, 33, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:59:36', 9, NULL, '2026-08-19 01:28:29', '2026-08-26 11:59:36'),
(33, 34, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:59:06', 9, NULL, '2026-08-19 01:28:30', '2026-08-26 11:59:06'),
(34, 35, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:47:50', 9, NULL, '2026-08-19 01:28:30', '2026-08-26 11:47:50'),
(35, 36, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:47:13', 9, NULL, '2026-08-19 01:28:30', '2026-08-26 11:47:13'),
(36, 37, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:46:59', 9, NULL, '2026-08-19 01:28:30', '2026-08-26 11:46:59'),
(37, 38, 75, 950.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:58:50', 9, NULL, '2026-08-20 08:47:03', '2026-08-26 11:58:50'),
(38, 39, 56, 50.00, 'verified', NULL, NULL, NULL, NULL, NULL, '2026-08-21 07:02:39', '2026-08-21 07:41:47'),
(39, 39, 62, 200.00, 'verified', NULL, NULL, NULL, NULL, NULL, '2026-08-21 07:02:39', '2026-08-21 07:41:47'),
(40, 39, 176, 350.00, 'verified', NULL, NULL, NULL, NULL, NULL, '2026-08-21 07:02:39', '2026-08-21 07:41:47'),
(41, 40, 14, 600.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:58:37', 9, NULL, '2026-08-22 02:56:15', '2026-08-26 11:58:37'),
(42, 41, 14, 600.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(43, 41, 39, 350.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(44, 41, 40, 400.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(45, 41, 65, 900.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(46, 41, 74, 700.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(47, 41, 75, 1200.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(48, 41, 84, 1100.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(49, 41, 86, 1450.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(50, 41, 139, 450.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(51, 41, 143, 400.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(52, 41, 145, 450.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(53, 41, 151, 450.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(54, 41, 154, 1300.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(55, 41, 156, 400.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(56, 41, 157, 480.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(57, 41, 158, 350.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(58, 41, 170, 600.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(59, 41, 171, 600.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(60, 41, 175, 750.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(61, 41, 177, 1000.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(62, 41, 183, 800.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(63, 41, 185, 300.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49'),
(64, 41, 187, 450.00, 'cancelled', 'Registered by mistake', NULL, '2026-08-26 11:48:49', 9, NULL, '2026-08-22 05:55:11', '2026-08-26 11:48:49');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `age_years` smallint(5) UNSIGNED DEFAULT NULL,
  `age_months` tinyint(3) UNSIGNED DEFAULT NULL,
  `age_days` tinyint(3) UNSIGNED DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `blood_group` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `pincode` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `registered_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `patient_id`, `name`, `gender`, `dob`, `age`, `age_years`, `age_months`, `age_days`, `mobile`, `email`, `blood_group`, `emergency_contact`, `address`, `city`, `state`, `pincode`, `is_active`, `registered_by`, `created_at`, `updated_at`) VALUES
(1, 'BLS641488165', 'Rocky Bhai', 'male', NULL, 1, 1, 0, 0, '2432423487', 'rakib@gmail.com', NULL, NULL, 'Barpeta', 'Barpeta', 'Assam', NULL, 1, 9, '2026-08-17 15:54:45', '2026-08-17 15:54:45'),
(23, 'BLS730403206', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:28', '2026-08-19 01:28:28'),
(24, 'BLS020229069', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(25, 'BLS243208522', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(26, 'BLS754809694', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(27, 'BLS360783213', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(28, 'BLS586564348', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(29, 'BLS835011627', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(30, 'BLS686219312', 'Rakibul Islam', 'male', NULL, 3, 3, 0, 0, '08638851516', 'itsrakibulariyan@gmail.com', NULL, NULL, 'Lakhmi Nagar Hatigaon', 'Guwahati', 'Assam', '781019', 1, 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(31, 'BLS525107874', 'Rakibul Islam', 'male', NULL, 1, 1, 0, 0, '08638851516', 'rakibulsci2@gmail.com', NULL, NULL, 'Barpeta', 'Barpeta', 'Assam', '781309', 1, 9, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(32, 'BLS037535273', 'Dipali Sutradhar', 'female', NULL, 45, 45, 0, 0, '99999999', NULL, NULL, NULL, 'Mandia', NULL, NULL, NULL, 1, 9, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(33, 'BLS883222508', 'Rakibul Miya', 'male', NULL, 30, 30, 0, 0, '6901312430', NULL, NULL, NULL, 'Palhazi', 'Barpeta', 'Assam', '781309', 1, 9, '2026-08-22 02:56:15', '2026-08-22 02:56:15');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'cash',
  `status` varchar(30) NOT NULL DEFAULT 'completed',
  `reference_number` varchar(255) DEFAULT NULL,
  `payment_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `received_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `invoice_id`, `amount`, `payment_method`, `status`, `reference_number`, `payment_date`, `notes`, `received_by`, `created_at`, `updated_at`) VALUES
(1, 1, 500.00, 'cash', 'completed', NULL, '2026-08-18', NULL, 9, '2026-08-17 15:54:45', '2026-08-17 16:11:11'),
(8, 7, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(9, 8, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(10, 9, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(11, 10, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(12, 11, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(13, 12, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(14, 13, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(15, 14, 950.00, 'cash', 'completed', NULL, '2026-08-19', 'Initial registration payment', 9, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(16, 15, 950.00, 'cash', 'completed', NULL, '2026-08-20', 'Initial registration payment', 9, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(17, 16, 600.00, 'cash', 'completed', NULL, '2026-08-21', 'Initial registration payment', 9, '2026-08-21 07:02:39', '2026-08-21 07:02:39'),
(18, 17, 600.00, 'cash', 'completed', NULL, '2026-08-22', 'Initial registration payment', 9, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(19, 18, 15480.00, 'cash', 'completed', NULL, '2026-08-22', 'Initial registration payment', 9, '2026-08-22 05:55:11', '2026-08-22 05:55:11');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `permission_group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `permission_group_id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'View default landing page metrics', 'dashboard.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(2, 2, 'View all employees lists and profiles', 'employees.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(3, 2, 'Add new employees to HR records', 'employees.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(4, 2, 'Edit employee employment profiles', 'employees.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(5, 2, 'Delete/Deactivate employees', 'employees.delete', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(6, 2, 'View employee salary information', 'employees.salary.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(7, 2, 'Configure basic, allowances & deductions', 'employees.salary.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(8, 2, 'View daily attendances', 'employees.attendance.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(9, 2, 'Log or change employee attendance', 'employees.attendance.manage', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(10, 2, 'View leave requests and remaining balances', 'employees.leave.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(11, 2, 'Submit leave requests', 'employees.leave.apply', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(12, 2, 'Approve or reject leave requests', 'employees.leave.approve', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(13, 3, 'View lists of registered patients', 'patients.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(14, 3, 'Register new patients', 'patients.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(15, 3, 'Edit existing patient info', 'patients.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(16, 4, 'View laboratory order list', 'orders.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(17, 4, 'Create new orders with test selections', 'orders.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(18, 4, 'Edit pending orders', 'orders.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(19, 4, 'Cancel order registrations', 'orders.cancel', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(20, 5, 'View invoices and payment receipts', 'billing.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(21, 5, 'Create bills, print lab copies and receipts', 'billing.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(22, 5, 'Adjust pricing and apply discounts', 'billing.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(23, 5, 'Approve customer refunds', 'billing.refund', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(24, 6, 'View result entries', 'results.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(25, 6, 'Enter parameter values as technician', 'results.enter', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(26, 6, 'Correct/modify already submitted values', 'results.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(27, 6, 'Submit values for verification', 'results.submit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(28, 6, 'View reports queue', 'reports.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(29, 6, 'Verify results as Pathologist', 'reports.verify', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(30, 6, 'Sign and release versioned final reports', 'reports.release', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(31, 6, 'Export/print reports as PDF', 'reports.download', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(32, 7, 'View referral partners and commissions', 'referrals.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(33, 7, 'Add partners, settlements, and incentive rules', 'referrals.manage', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(34, 8, 'View item stocks and batches', 'inventory.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(35, 8, 'Add new materials or suppliers', 'inventory.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(36, 8, 'Add purchases to increment inventory', 'inventory.purchase', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(37, 8, 'Record usage of stock by department', 'inventory.consume', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(38, 9, 'View administrative and clinic costs', 'expenses.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(39, 9, 'Log new expenses with invoices', 'expenses.create', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(40, 9, 'Edit logged expenses', 'expenses.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(41, 9, 'Remove expense items', 'expenses.delete', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(42, 10, 'View settings and test configuration masters', 'settings.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(43, 10, 'Edit configuration, pricing, and system parameters', 'settings.edit', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(44, 11, 'View logs of model modifications', 'audit.view', NULL, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(45, 12, 'View role definitions and permissions', 'roles.view', NULL, '2026-08-18 08:36:36', '2026-08-18 08:36:36'),
(46, 12, 'Create new custom roles', 'roles.create', NULL, '2026-08-18 08:36:36', '2026-08-18 08:36:36'),
(47, 12, 'Modify role permission matrix', 'roles.edit', NULL, '2026-08-18 08:36:36', '2026-08-18 08:36:36'),
(48, 12, 'Remove custom roles', 'roles.delete', NULL, '2026-08-18 08:36:36', '2026-08-18 08:36:36'),
(49, 13, 'Access personal employee portal', 'portal.view', NULL, '2026-08-18 08:36:36', '2026-08-18 08:36:36');

-- --------------------------------------------------------

--
-- Table structure for table `permission_groups`
--

CREATE TABLE `permission_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_groups`
--

INSERT INTO `permission_groups` (`id`, `name`, `slug`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Dashboard Access', 'dashboard', 1, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(2, 'Employee Management', 'employees', 2, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(3, 'Patient Management', 'patients', 3, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(4, 'Lab Orders', 'orders', 4, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(5, 'Billing & Invoice', 'billing', 5, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(6, 'Laboratory LIS', 'laboratory', 6, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(7, 'Referral Management', 'referrals', 7, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(8, 'Inventory System', 'inventory', 8, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(9, 'Expense Tracking', 'expenses', 9, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(10, 'System Settings', 'settings', 10, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(11, 'Audit Trails', 'audit', 11, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(12, 'Role Management', 'roles', 11, '2026-08-18 08:36:36', '2026-08-18 08:36:36'),
(13, 'My Portal Access', 'portal', 12, '2026-08-18 08:36:36', '2026-08-18 08:36:36');

-- --------------------------------------------------------

--
-- Table structure for table `prefix_id_configs`
--

CREATE TABLE `prefix_id_configs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entity_key` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `prefix` varchar(30) NOT NULL,
  `format` varchar(100) NOT NULL,
  `padding` smallint(5) UNSIGNED NOT NULL DEFAULT 5,
  `reset_period` enum('never','daily','monthly','yearly') NOT NULL DEFAULT 'yearly',
  `starting_number` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prefix_id_configs`
--

INSERT INTO `prefix_id_configs` (`id`, `entity_key`, `display_name`, `prefix`, `format`, `padding`, `reset_period`, `starting_number`, `is_active`, `description`, `created_at`, `updated_at`) VALUES
(1, 'test_request', 'Test Request / Lab Order', 'BLS', '{PREFIX}/{YY}/{MM}/{SEQ}', 5, 'monthly', 1, 1, 'Sequential order and test request identification number', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(2, 'invoice', 'Patient Invoice', 'INV', '{PREFIX}-{YYYY}-{SEQ}', 6, 'yearly', 1, 1, 'Patient billing and test requisition invoice number', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(3, 'patient', 'Patient ID (PID)', 'PT', '{PREFIX}-{YYYY}-{SEQ}', 4, 'yearly', 1, 1, 'Unique patient registration identifier', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(4, 'expense', 'Administrative Expense', 'EXP', '{PREFIX}-{YYYY}-{SEQ}', 6, 'yearly', 1, 1, 'Laboratory operational and administrative expense log number', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(5, 'referral_partner', 'Referral Partner ID', 'RF', '{PREFIX}/{YY}/{MM}/{SEQ}', 3, 'monthly', 1, 1, 'Affiliate doctor and hospital referral partner identifier', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(6, 'employee', 'Employee ID', 'E', '{PREFIX}{SEQ}', 4, 'never', 1, 1, 'Staff and laboratory technician employee code', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(7, 'settlement', 'Referral Settlement', 'SET', '{PREFIX}-{YYYY}-{SEQ}', 6, 'yearly', 1, 1, 'Referral commission payout and settlement voucher number', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(8, 'purchase', 'Inventory Purchase Order', 'PUR', '{PREFIX}-{YYYY}-{SEQ}', 6, 'yearly', 1, 1, 'Supplier inventory procurement and purchase requisition number', '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(9, 'inventory_item', 'Inventory Item Code', 'ITEM', '{PREFIX}-{YYYY}-{SEQ}', 6, 'yearly', 1, 1, 'Laboratory reagent, consumable, and stock catalog item code', '2026-08-26 02:27:43', '2026-08-26 02:27:43');

-- --------------------------------------------------------

--
-- Table structure for table `prefix_id_sequences`
--

CREATE TABLE `prefix_id_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prefix_id_config_id` bigint(20) UNSIGNED NOT NULL,
  `period_key` varchar(30) NOT NULL DEFAULT 'all',
  `current_number` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prefix_id_sequences`
--

INSERT INTO `prefix_id_sequences` (`id`, `prefix_id_config_id`, `period_key`, `current_number`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-08', 15, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(2, 2, '2026', 13, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(3, 3, '2026', 0, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(4, 4, '2026', 1, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(5, 5, '2026-08', 1, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(6, 6, 'all', 2, '2026-08-26 02:27:43', '2026-08-28 11:17:52'),
(7, 7, '2026', 0, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(8, 8, '2026', 0, '2026-08-26 02:27:43', '2026-08-26 02:27:43'),
(9, 9, '2026', 0, '2026-08-26 02:27:43', '2026-08-26 02:27:43');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_number` varchar(255) NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_number` varchar(255) DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_items`
--

CREATE TABLE `purchase_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purchase_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `batch_number` varchar(255) NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  `total_cost` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reference_ranges`
--

CREATE TABLE `reference_ranges` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED DEFAULT NULL,
  `test_parameter_id` bigint(20) UNSIGNED DEFAULT NULL,
  `gender` enum('male','female','all') NOT NULL DEFAULT 'all',
  `age_min` tinyint(3) UNSIGNED DEFAULT NULL,
  `age_max` tinyint(3) UNSIGNED DEFAULT NULL,
  `reference_type` varchar(30) NOT NULL DEFAULT 'between',
  `normal_min` decimal(10,3) DEFAULT NULL,
  `normal_max` decimal(10,3) DEFAULT NULL,
  `critical_low` decimal(10,3) DEFAULT NULL,
  `critical_high` decimal(10,3) DEFAULT NULL,
  `text_reference` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reference_ranges`
--

INSERT INTO `reference_ranges` (`id`, `test_id`, `test_parameter_id`, `gender`, `age_min`, `age_max`, `reference_type`, `normal_min`, `normal_max`, `critical_low`, `critical_high`, `text_reference`, `created_at`, `updated_at`) VALUES
(1, NULL, 7, 'male', NULL, NULL, 'between', 13.500, 17.500, 8.000, 20.000, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, NULL, 7, 'female', NULL, NULL, 'between', 12.000, 15.500, 7.000, 19.000, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, NULL, 8, 'all', NULL, NULL, 'between', 4000.000, 11000.000, 2000.000, 30000.000, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, NULL, 9, 'male', NULL, NULL, 'between', 4.500, 5.900, NULL, NULL, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(5, NULL, 9, 'female', NULL, NULL, 'between', 4.000, 5.200, NULL, NULL, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(6, NULL, 10, 'all', NULL, NULL, 'between', 1.500, 4.500, 0.500, 10.000, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(7, NULL, 11, 'all', NULL, NULL, 'between', 0.400, 4.500, 0.100, 20.000, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(8, NULL, 12, 'all', NULL, NULL, 'between', 4.000, 5.600, NULL, NULL, NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(9, 91, NULL, 'all', NULL, NULL, 'less_than', NULL, 31.000, NULL, NULL, NULL, '2026-08-17 15:22:21', '2026-08-17 15:22:21'),
(10, 92, NULL, 'all', NULL, NULL, 'less_than', NULL, 34.000, NULL, NULL, NULL, '2026-08-17 15:23:14', '2026-08-17 15:23:14'),
(11, 66, NULL, 'all', NULL, NULL, 'less_than', NULL, 38.000, NULL, NULL, NULL, '2026-08-17 15:24:11', '2026-08-17 15:24:11'),
(12, 50, NULL, 'all', NULL, NULL, 'between', 45.000, 155.000, NULL, NULL, NULL, '2026-08-17 15:24:38', '2026-08-17 15:24:38'),
(13, 87, NULL, 'all', NULL, NULL, 'less_than', NULL, 0.300, NULL, NULL, NULL, '2026-08-17 15:26:44', '2026-08-17 15:26:44'),
(14, 88, NULL, 'all', NULL, NULL, 'between', 0.200, 1.200, NULL, NULL, NULL, '2026-08-17 15:27:22', '2026-08-17 15:27:22'),
(15, 53, NULL, 'all', NULL, NULL, 'between', 0.100, 1.000, NULL, NULL, NULL, '2026-08-17 15:29:10', '2026-08-17 15:29:10'),
(16, 95, NULL, 'all', NULL, NULL, 'between', 5.000, 7.500, NULL, NULL, NULL, '2026-08-17 15:30:12', '2026-08-17 15:30:12'),
(17, 49, NULL, 'all', NULL, NULL, 'between', 3.500, 5.500, NULL, NULL, NULL, '2026-08-17 15:32:18', '2026-08-17 15:32:18'),
(18, 189, NULL, 'all', NULL, NULL, 'between', 2.500, 3.500, NULL, NULL, NULL, '2026-08-17 15:33:46', '2026-08-17 15:33:46'),
(19, 190, NULL, 'all', NULL, NULL, 'between', 0.900, 2.000, NULL, NULL, NULL, '2026-08-17 15:34:42', '2026-08-17 15:34:42'),
(48, 176, NULL, 'all', NULL, NULL, 'between', 0.300, 4.200, 0.100, 20.000, NULL, '2026-08-21 07:35:25', '2026-08-21 07:35:25'),
(49, 62, NULL, 'male', NULL, NULL, 'between', 0.700, 1.400, NULL, NULL, NULL, '2026-08-21 07:39:15', '2026-08-21 07:39:15'),
(50, 62, NULL, 'female', NULL, NULL, 'between', 0.600, 1.300, NULL, NULL, NULL, '2026-08-21 07:39:43', '2026-08-21 07:39:43'),
(51, 56, NULL, 'all', NULL, NULL, 'between', 80.000, 140.000, NULL, NULL, NULL, '2026-08-21 07:40:11', '2026-08-21 07:40:11');

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `lab_order_id` bigint(20) UNSIGNED NOT NULL,
  `partner_id` bigint(20) UNSIGNED NOT NULL,
  `commission_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `settlement_status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_partners`
--

CREATE TABLE `referral_partners` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `partner_id` varchar(255) NOT NULL,
  `partner_type_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referral_partners`
--

INSERT INTO `referral_partners` (`id`, `partner_id`, `partner_type_id`, `name`, `contact_person`, `mobile`, `email`, `address`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'REF-2026-000001', 1, 'Self', NULL, NULL, NULL, NULL, 1, '2026-08-17 15:53:37', '2026-08-17 15:53:37'),
(16, 'RF/26/08/001', 1, 'Mandia Model Hospital', NULL, NULL, NULL, NULL, 1, '2026-08-21 06:57:47', '2026-08-21 06:57:47');

-- --------------------------------------------------------

--
-- Table structure for table `referral_partner_sequences`
--

CREATE TABLE `referral_partner_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `last_value` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referral_partner_sequences`
--

INSERT INTO `referral_partner_sequences` (`id`, `year`, `month`, `last_value`, `created_at`, `updated_at`) VALUES
(2, 2026, 8, 1, '2026-08-21 06:57:47', '2026-08-21 06:57:47');

-- --------------------------------------------------------

--
-- Table structure for table `referral_partner_types`
--

CREATE TABLE `referral_partner_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referral_partner_types`
--

INSERT INTO `referral_partner_types` (`id`, `name`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Doctor', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 'Clinic', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 'Hospital', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(4, 'Pharmacy', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53');

-- --------------------------------------------------------

--
-- Table structure for table `referral_settlements`
--

CREATE TABLE `referral_settlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `settlement_number` varchar(30) DEFAULT NULL,
  `partner_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('posted','voided') NOT NULL DEFAULT 'posted',
  `settlement_date` date NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `voided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_settlement_items`
--

CREATE TABLE `referral_settlement_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `referral_settlement_id` bigint(20) UNSIGNED NOT NULL,
  `referral_id` bigint(20) UNSIGNED NOT NULL,
  `allocated_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `refund_date` date NOT NULL,
  `processed_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `invoice_id`, `amount`, `reason`, `payment_method`, `reference_number`, `refund_date`, `processed_by`, `created_at`, `updated_at`) VALUES
(5, 18, 15480.00, 'cancel test', 'cash', NULL, '2026-08-26', 9, '2026-08-26 12:02:19', '2026-08-26 12:02:19');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `lab_order_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `status` enum('draft','released','superseded') NOT NULL DEFAULT 'draft',
  `file_path` varchar(255) DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `released_by` bigint(20) UNSIGNED DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `pathologist_comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `lab_order_id`, `version`, `status`, `file_path`, `verified_by`, `verified_at`, `released_by`, `released_at`, `pathologist_comment`, `created_at`, `updated_at`) VALUES
(2, 1, 1, 'released', 'reports/BLS_26_08_00001_V1.pdf', 9, '2026-08-17 16:21:32', 9, '2026-08-17 16:21:32', 'Results Correlate clinically', '2026-08-17 16:21:32', '2026-08-17 16:21:32'),
(5, 39, 1, 'released', 'reports/BLS_26_08_00013_V1.pdf', 9, '2026-08-21 07:41:48', 9, '2026-08-21 07:41:48', NULL, '2026-08-21 07:41:48', '2026-08-21 07:41:48');

-- --------------------------------------------------------

--
-- Table structure for table `report_sections`
--

CREATE TABLE `report_sections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_sections`
--

INSERT INTO `report_sections` (`id`, `test_id`, `name`, `code`, `display_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 17, 'PHYSICAL EXAMINATION', 'PHYSICAL', 1, 'active', '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(2, 17, 'CHEMICAL EXAMINATION', 'CHEMICAL', 2, 'active', '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(3, 17, 'MICROSCOPIC EXAMINATION', 'MICROSCOPIC', 3, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(4, 18, 'WIDAL SLIDE AGGLUTINATION', 'WIDAL_SLIDE_AGGLUTINATION', 1, 'active', '2026-08-17 15:17:54', '2026-08-17 15:17:54');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_test_id` bigint(20) UNSIGNED NOT NULL,
  `test_parameter_id` bigint(20) UNSIGNED DEFAULT NULL,
  `matrix_column_id` bigint(20) UNSIGNED DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `flag` enum('normal','low','high','critical_low','critical_high') NOT NULL DEFAULT 'normal',
  `normal_range` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `entered_by` bigint(20) UNSIGNED DEFAULT NULL,
  `entered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`id`, `order_test_id`, `test_parameter_id`, `matrix_column_id`, `value`, `unit`, `flag`, `normal_range`, `comment`, `entered_by`, `entered_at`, `created_at`, `updated_at`) VALUES
(1, 1, 36, NULL, '1.0', 'mg/dL', 'normal', '0.2–1.2', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(2, 1, 37, NULL, '0.2', 'mg/dL', 'normal', '< 0.3', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(3, 1, 40, NULL, '1.3', 'mg/dL', 'high', '0.1–1', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(4, 1, 32, NULL, '44', 'IU/L', 'high', '< 31', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(5, 1, 33, NULL, '30', 'IU/L', 'normal', '< 34', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(6, 1, 34, NULL, '28', 'IU/L', 'normal', '< 38', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(7, 1, 35, NULL, '140', 'IU/L', 'normal', '45–155', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(8, 1, 38, NULL, '5.8', 'gm/dL', 'normal', '5–7.5', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(9, 1, 41, NULL, '3.5', 'gm/dL', 'normal', '3.5–5.5', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(10, 1, 42, NULL, '2.9', 'gm/dL', 'normal', '2.5–3.5', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(11, 1, 43, NULL, '1.4', 'Ratio', 'normal', '0.9–2', NULL, 9, '2026-08-17 15:57:27', '2026-08-17 15:54:45', '2026-08-17 15:57:27'),
(58, 29, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(59, 29, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(60, 29, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(61, 29, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(62, 29, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(63, 29, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(64, 29, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(65, 29, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(66, 29, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(67, 29, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(68, 29, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(69, 30, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(70, 30, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(71, 30, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(72, 30, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(73, 30, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(74, 30, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(75, 30, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(76, 30, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(77, 30, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(78, 30, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(79, 30, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(80, 31, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(81, 31, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(82, 31, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(83, 31, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(84, 31, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(85, 31, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(86, 31, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(87, 31, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(88, 31, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(89, 31, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(90, 31, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(91, 32, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(92, 32, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(93, 32, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(94, 32, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(95, 32, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(96, 32, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(97, 32, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(98, 32, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(99, 32, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(100, 32, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(101, 32, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:29', '2026-08-19 01:28:29'),
(102, 33, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(103, 33, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(104, 33, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(105, 33, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(106, 33, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(107, 33, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(108, 33, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(109, 33, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(110, 33, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(111, 33, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(112, 33, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(113, 34, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(114, 34, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(115, 34, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(116, 34, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(117, 34, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(118, 34, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(119, 34, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(120, 34, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(121, 34, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(122, 34, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(123, 34, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(124, 35, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(125, 35, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(126, 35, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(127, 35, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(128, 35, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(129, 35, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(130, 35, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(131, 35, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(132, 35, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(133, 35, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(134, 35, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(135, 36, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(136, 36, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(137, 36, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(138, 36, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(139, 36, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(140, 36, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(141, 36, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(142, 36, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(143, 36, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(144, 36, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(145, 36, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-19 01:28:30', '2026-08-19 01:28:30'),
(146, 37, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(147, 37, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(148, 37, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(149, 37, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(150, 37, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(151, 37, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(152, 37, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(153, 37, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(154, 37, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(155, 37, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(156, 37, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-20 08:47:03', '2026-08-20 08:47:03'),
(157, 38, NULL, NULL, '120', NULL, 'normal', '80–140', NULL, 9, '2026-08-21 07:41:34', '2026-08-21 07:02:39', '2026-08-21 07:41:34'),
(158, 39, NULL, NULL, '0.8', NULL, 'normal', '0.6–1.3', NULL, 9, '2026-08-21 07:41:34', '2026-08-21 07:02:39', '2026-08-21 07:41:34'),
(159, 40, NULL, NULL, '7.76', NULL, 'high', '0.3–4.2', NULL, 9, '2026-08-21 07:41:34', '2026-08-21 07:02:39', '2026-08-21 07:41:34'),
(160, 41, 7, NULL, NULL, 'g/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(161, 41, 8, NULL, NULL, '/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(162, 41, 9, NULL, NULL, 'million/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(163, 41, 10, NULL, NULL, 'lakhs/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 02:56:15', '2026-08-22 02:56:15'),
(164, 42, 7, NULL, NULL, 'g/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(165, 42, 8, NULL, NULL, '/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(166, 42, 9, NULL, NULL, 'million/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(167, 42, 10, NULL, NULL, 'lakhs/cumm', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(168, 43, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(169, 44, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(170, 45, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(171, 46, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(172, 47, 36, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(173, 47, 37, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(174, 47, 40, NULL, NULL, 'mg/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(175, 47, 32, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(176, 47, 33, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(177, 47, 34, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(178, 47, 35, NULL, NULL, 'IU/L', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(179, 47, 38, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(180, 47, 41, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(181, 47, 42, NULL, NULL, 'gm/dL', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(182, 47, 43, NULL, NULL, 'Ratio', 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(183, 48, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(184, 49, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(185, 50, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(186, 51, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(187, 52, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(188, 53, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(189, 54, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(190, 55, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(191, 56, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(192, 57, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(193, 58, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(194, 59, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(195, 60, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(196, 61, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(197, 62, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(198, 63, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11'),
(199, 64, NULL, NULL, NULL, NULL, 'normal', NULL, NULL, NULL, NULL, '2026-08-22 05:55:11', '2026-08-22 05:55:11');

-- --------------------------------------------------------

--
-- Table structure for table `result_versions`
--

CREATE TABLE `result_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `result_id` bigint(20) UNSIGNED NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `correction_reason` text DEFAULT NULL,
  `corrected_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
(2, 'Administrator', 'admin', 'Full administrative access', 1, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(3, 'Receptionist', 'receptionist', 'Patient registration, billing, and lab orders', 1, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(4, 'Technician', 'technician', 'Result entry and inventory management', 1, '2026-08-17 15:17:52', '2026-08-17 15:17:52'),
(5, 'Pathologist', 'pathologist', 'Result verification and report release', 1, '2026-08-17 15:17:52', '2026-08-17 15:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role_id`, `permission_id`) VALUES
(1, 2, 1),
(2, 2, 2),
(3, 2, 3),
(4, 2, 4),
(5, 2, 5),
(6, 2, 6),
(7, 2, 7),
(8, 2, 8),
(9, 2, 9),
(10, 2, 10),
(11, 2, 11),
(12, 2, 12),
(13, 2, 13),
(14, 2, 14),
(15, 2, 15),
(16, 2, 16),
(17, 2, 17),
(18, 2, 18),
(19, 2, 19),
(20, 2, 20),
(21, 2, 21),
(22, 2, 22),
(23, 2, 23),
(24, 2, 24),
(25, 2, 25),
(26, 2, 26),
(27, 2, 27),
(28, 2, 28),
(29, 2, 29),
(30, 2, 30),
(31, 2, 31),
(32, 2, 32),
(33, 2, 33),
(34, 2, 34),
(35, 2, 35),
(36, 2, 36),
(37, 2, 37),
(38, 2, 38),
(39, 2, 39),
(40, 2, 40),
(41, 2, 41),
(42, 2, 42),
(43, 2, 43),
(44, 2, 44),
(74, 2, 45),
(75, 2, 46),
(76, 2, 47),
(77, 2, 48),
(78, 2, 49),
(45, 3, 1),
(46, 3, 10),
(47, 3, 11),
(48, 3, 13),
(49, 3, 14),
(50, 3, 15),
(51, 3, 16),
(52, 3, 17),
(53, 3, 18),
(54, 3, 19),
(55, 3, 20),
(56, 3, 21),
(57, 3, 22),
(79, 3, 49),
(58, 4, 1),
(59, 4, 10),
(60, 4, 11),
(61, 4, 24),
(62, 4, 25),
(63, 4, 27),
(64, 4, 34),
(65, 4, 37),
(80, 4, 49),
(66, 5, 1),
(67, 5, 10),
(68, 5, 11),
(69, 5, 24),
(70, 5, 28),
(71, 5, 29),
(72, 5, 30),
(73, 5, 31),
(81, 5, 49);

-- --------------------------------------------------------

--
-- Table structure for table `salary_records`
--

CREATE TABLE `salary_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `hra` decimal(12,2) NOT NULL DEFAULT 0.00,
  `transport_allowance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_allowances` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(12,2) GENERATED ALWAYS AS (`basic_salary` + `hra` + `transport_allowance` + `other_allowances` - `deductions`) STORED,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `remarks` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salary_records`
--

INSERT INTO `salary_records` (`id`, `employee_id`, `basic_salary`, `hra`, `transport_allowance`, `other_allowances`, `deductions`, `effective_from`, `effective_to`, `is_current`, `remarks`, `created_by`, `created_at`, `updated_at`) VALUES
(4, 5, 8000.00, 2000.00, 500.00, 0.00, 232.00, '2026-08-28', NULL, 1, NULL, 9, '2026-08-28 11:14:01', '2026-08-28 11:14:01'),
(5, 6, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-08-28', NULL, 1, NULL, 9, '2026-08-28 11:17:52', '2026-08-28 11:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `type` varchar(255) NOT NULL DEFAULT 'text',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `group`, `type`, `description`, `created_at`, `updated_at`) VALUES
(1, 'lab_name', 'Barak Pathology Lab', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-26 11:55:21'),
(2, 'lab_email', 'therakibulx@gmail.com', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-26 11:55:21'),
(3, 'lab_phone', '8638851516', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-26 11:55:21'),
(4, 'lab_address', 'Sumir Complex, Muslimpatty, Barpeta Town', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-21 06:55:44'),
(5, 'lab_gstin', '07AAAAA0000A1Z2', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(6, 'timezone', 'Asia/Kolkata', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(7, 'currency', 'INR', 'billing', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(8, 'date_format', 'd-M-Y', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(9, 'prefix_patient', 'PAT', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(10, 'prefix_employee', 'EMP', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(11, 'prefix_order', 'ORD', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(12, 'prefix_invoice', 'INV', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(13, 'prefix_expense', 'EXP', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(14, 'prefix_partner', 'REF', 'general', 'text', NULL, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(15, 'report_footer', 'Computer Generated Invoice — No Signature Required', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(16, 'currency_symbol', '₹', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(17, 'print_paper_size', 'A4', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(18, 'print_orientation', 'portrait', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(19, 'print_top_offset', '45', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(20, 'print_bottom_offset', '30', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(21, 'print_left_offset', '15', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(22, 'print_right_offset', '15', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-18 08:45:53'),
(23, 'print_font_size', '20', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-22 12:19:17'),
(24, 'print_line_height', '1.4', 'general', 'text', NULL, '2026-08-18 08:45:53', '2026-08-22 12:20:16'),
(25, 'lab_logo', 'uploads/branding/w3qs8lORtoGDqNoE3j4ZQgJXIbVbrrIxK0L33jUM.png', 'general', 'text', NULL, '2026-08-21 06:55:45', '2026-08-21 06:55:45'),
(26, 'site_title', 'Barak PathLab', 'general', 'text', 'Web application and portal title for branding', '2026-08-22 12:06:18', '2026-08-26 11:55:21'),
(27, 'attendance_office_latitude', '26.273093', 'hr', 'text', 'Office GPS Latitude coordinate', '2026-08-28 12:24:52', '2026-08-28 12:44:32'),
(28, 'attendance_office_longitude', '91.042233', 'hr', 'text', 'Office GPS Longitude coordinate', '2026-08-28 12:24:52', '2026-08-28 12:44:32'),
(29, 'attendance_allowed_radius_meters', '100', 'hr', 'text', 'Allowed geofence radius around office in meters', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(30, 'attendance_require_location', '1', 'hr', 'boolean', 'Require GPS location for employee attendance', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(31, 'attendance_enforce_geofence', '1', 'hr', 'boolean', 'Enforce office geofence boundary restriction', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(32, 'attendance_max_gps_accuracy_meters', '200', 'hr', 'text', 'Maximum acceptable GPS accuracy threshold in meters', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(33, 'attendance_shift_start_time', '09:30', 'hr', 'text', 'Official shift start time (HH:MM)', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(34, 'attendance_shift_end_time', '18:00', 'hr', 'text', 'Official shift end time (HH:MM)', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(35, 'attendance_grace_period_minutes', '15', 'hr', 'text', 'Grace period in minutes after shift start before marking Late', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(36, 'attendance_half_day_hours', '4.5', 'hr', 'text', 'Minimum working hours required for Half Day', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(37, 'attendance_min_full_day_hours', '8', 'hr', 'text', 'Minimum working hours required for Full Day Present', '2026-08-28 12:24:52', '2026-08-28 12:44:32'),
(38, 'attendance_weekly_off_days', 'Sunday', 'hr', 'text', 'Weekly off days (comma-separated, e.g. Sunday)', '2026-08-28 12:24:52', '2026-08-28 12:24:52'),
(39, 'signatory_name', 'Dr. R. K. Sharma', 'general', 'text', NULL, '2026-08-28 14:15:41', '2026-08-28 14:15:41'),
(40, 'signatory_designation', 'Proprietor & Chief Pathologist', 'general', 'text', NULL, '2026-08-28 14:15:41', '2026-08-28 14:15:41'),
(41, 'signatory_signature', 'uploads/signatures/test_sig.png', 'general', 'text', NULL, '2026-08-28 14:15:41', '2026-08-28 14:15:41'),
(42, 'signatory_signature_enabled', '1', 'general', 'text', NULL, '2026-08-28 14:15:41', '2026-08-28 15:01:42');

-- --------------------------------------------------------

--
-- Table structure for table `stock_consumptions`
--

CREATE TABLE `stock_consumptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inventory_item_id` bigint(20) UNSIGNED NOT NULL,
  `inventory_batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `consumption_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `consumed_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `gstin` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tests`
--

CREATE TABLE `tests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `test_code` varchar(255) NOT NULL,
  `test_name` varchar(255) NOT NULL,
  `test_type` varchar(30) NOT NULL DEFAULT 'single',
  `report_type` varchar(30) NOT NULL DEFAULT 'standard',
  `result_type` varchar(50) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `tat_hours` int(11) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sample_type` varchar(255) NOT NULL DEFAULT 'Blood',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tests`
--

INSERT INTO `tests` (`id`, `test_department_id`, `test_code`, `test_name`, `test_type`, `report_type`, `result_type`, `unit`, `tat_hours`, `price`, `sample_type`, `is_active`, `created_at`, `updated_at`) VALUES
(14, 4, 'CBC', 'Complete Blood Count', 'parameterized', 'standard', NULL, NULL, 24, 600.00, 'Blood', 1, '2026-08-17 15:17:53', '2026-08-26 08:28:30'),
(15, 6, 'TSH', 'Thyroid Stimulating Hormone (TSH)', 'single', 'standard', NULL, NULL, 24, 450.00, 'Blood', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(16, 5, 'HBA1C', 'HbA1c (Glycated Hemoglobin)', 'single', 'standard', NULL, NULL, 12, 500.00, 'Blood', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(17, 7, 'URINE-RE', 'Urine R/E', 'parameterized', 'standard', NULL, NULL, 12, 200.00, 'Blood', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(18, 8, 'WIDAL-SM', 'Widal Test', 'parameterized', 'matrix', NULL, NULL, 2, 100.00, 'Serum', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(19, 4, 'ABSOL-337', 'Absolute Leucocytes Count (ALC)', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(20, 4, 'ABSOL-443', 'Absolute Eosinophil Count (AEC)', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(21, 4, 'ABSOL-775', 'Absolute Lymphocyte Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(22, 4, 'ABSOL-131', 'Absolute Monocytes Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(23, 4, 'ABSOL-325', 'Absolute Neutrophil Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(24, 4, 'APTT-564', 'APTT', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(25, 4, 'BANDC-288', 'Band Cell', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(26, 4, 'BANDC-446', 'Band cell for Neutrophil Ratio', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(27, 4, 'BLEED-576', 'Bleeding Time (BT)', 'single', 'standard', NULL, NULL, NULL, 50.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(28, 4, 'BLOOD-558', 'Blood R/E', 'single', 'standard', NULL, NULL, NULL, 280.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(29, 4, 'CLOTT-805', 'Clotting Time (CT)', 'single', 'standard', NULL, NULL, NULL, 50.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(30, 4, 'DLC-289', 'DLC', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:51:15'),
(31, 4, 'DLCOF-346', 'DLC of Body Fluid', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(32, 4, 'ESR-706', 'ESR', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:51:44'),
(33, 4, 'G6PD-991', 'G6PD', 'single', 'standard', NULL, NULL, NULL, 480.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(34, 4, 'G6PD-640', 'G6PD.', 'single', 'standard', NULL, NULL, NULL, 480.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(35, 4, 'MCH-156', 'MCH', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(36, 4, 'MCHC-215', 'MCHC', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(37, 4, 'MCV-826', 'MCV', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(38, 4, 'PBSEX-228', 'PBS Exam : Study (PBS study)', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(39, 4, 'PBSEX-728', 'PBS Exam: /RBC Morphology', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(40, 4, 'PBSFO-558', 'PBS for MP', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:52:18'),
(41, 4, 'PCVHC-177', 'PCV(Hct)', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(42, 4, 'PLATE-908', 'Platelet Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(43, 4, 'PROTH-189', 'Prothombin Time with INR....', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(44, 4, 'RBCCO-245', 'RBC Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(45, 4, 'RDWRE-957', 'RDW (Red cells Distribution Width)', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(46, 4, 'RETIC-706', 'Reticulocyte Count', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(47, 4, 'TC-607', 'TC', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(48, 4, 'TCOFB-926', 'TC of Body Fluid', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(49, 5, 'ALB', 'Albumin', 'single', 'standard', 'numeric', 'gm/dL', NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:31:50'),
(50, 5, 'ALP', 'Alkaline Phosphate', 'single', 'standard', 'numeric', 'IU/L', NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:25:08'),
(51, 5, 'AMYLA-132', 'Amylase', 'single', 'standard', NULL, NULL, NULL, 480.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(52, 5, 'BILIR-821', 'Bilirubin (Direct)', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(53, 5, 'IBILL', 'Bilirubin( Indirect)', 'single', 'standard', 'numeric', 'mg/dL', NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:28:40'),
(54, 5, 'BLOOD-497', 'Blood Sugar- Fasting (FBS)', 'single', 'standard', NULL, NULL, NULL, 50.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(55, 5, 'BLOOD-331', 'Blood Sugar- PP (PPBS)', 'single', 'standard', NULL, NULL, NULL, 50.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(56, 5, 'BLOOD-427', 'Blood Sugar- Random (RBS)', 'single', 'standard', 'numeric', 'mg/dL', NULL, 50.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-21 07:40:25'),
(57, 5, 'BLOOD-649', 'Blood Urea', 'single', 'standard', NULL, NULL, NULL, 180.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(58, 5, 'BLOOD-443', 'Blood Urea Nitrogen', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(59, 5, 'BUN-105', 'BUN', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(60, 5, 'CALCI-585', 'Calcium', 'single', 'standard', NULL, NULL, NULL, 240.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(61, 5, 'CHLOR-963', 'Chloride', 'single', 'standard', NULL, NULL, NULL, 250.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(62, 5, 'CREAT-508', 'Creatinine', 'single', 'standard', 'numeric', 'mg/dL', NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-21 07:38:25'),
(63, 5, 'CRP-184', 'CRP', 'single', 'standard', NULL, NULL, NULL, 490.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(64, 5, 'EGFR-927', 'EGFR', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(65, 5, 'ELECT-104', 'Electrolytes Panel', 'single', 'standard', NULL, NULL, NULL, 900.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(66, 5, 'GGT-649', 'GGT', 'single', 'standard', 'numeric', 'IU/L', NULL, 320.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:23:44'),
(67, 5, 'GLOBU-142', 'Globulin', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(68, 5, 'GLUCO-100', 'GLUCOSE TOLERANCE REPORT', 'single', 'standard', NULL, NULL, NULL, 500.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(69, 5, 'HPYLO-783', 'H. Pylori', 'single', 'standard', NULL, NULL, NULL, 500.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(70, 5, 'HBA1C-246', 'HbA1c', 'single', 'standard', NULL, NULL, NULL, 700.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(71, 5, 'HDL-313', 'HDL', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(72, 5, 'LDL-720', 'LDL', 'single', 'standard', NULL, NULL, NULL, 360.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(73, 5, 'LIPAS-331', 'Lipase', 'single', 'standard', NULL, NULL, NULL, 600.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(74, 5, 'LIPID-748', 'Lipid Profile', 'single', 'standard', NULL, NULL, NULL, 700.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:53:36'),
(75, 5, 'LFT', 'Liver Function Test (LFT)', 'parameterized', 'standard', NULL, NULL, NULL, 1200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:52:41'),
(76, 5, 'MAGNE-566', 'Magnesium', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(77, 5, 'OGTTF-383', 'OGTT (Fasting & after 2hrs PP)', 'single', 'standard', NULL, NULL, NULL, 270.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(78, 5, 'OGTTF-751', 'OGTT (Fasting, After 1 Hours & 2 Hours)', 'single', 'standard', NULL, NULL, NULL, 180.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(79, 5, 'OGTTO-345', 'OGTT / OGCT (After 50 gm of glucose ingestion)', 'single', 'standard', NULL, NULL, NULL, 120.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(80, 5, 'OGTTO-293', 'OGTT / OGCT (After 75 gm of glucose ingestion)', 'single', 'standard', NULL, NULL, NULL, 120.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(81, 5, 'OGTTF-564', 'OGTT(Fasting & 1st ,2nd & 3rd hrs PP)', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(82, 5, 'OGTT5-489', 'OGTT- 50 gm', 'single', 'standard', NULL, NULL, NULL, 120.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(83, 5, 'OGTT7-609', 'OGTT- 75 gm', 'single', 'standard', NULL, NULL, NULL, 120.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(84, 5, 'PANCR-506', 'Pancreatic Function', 'single', 'standard', NULL, NULL, NULL, 1100.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(85, 5, 'POTAS-421', 'Potassium', 'single', 'standard', NULL, NULL, NULL, 240.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(86, 5, 'RENAL-716', 'Renal Function Test (RFT)', 'single', 'standard', NULL, NULL, NULL, 1450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:53:11'),
(87, 5, 'DBILL', 'S. Bilirubin (Direct)', 'single', 'standard', 'numeric', 'mg/dL', NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:26:20'),
(88, 5, 'TBILL', 'S. Bilirubin (Total)', 'single', 'standard', 'numeric', 'mg/dL', NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:27:40'),
(89, 5, 'SBILI-216', 'S. Bilirubin Fraction', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(90, 5, 'SPROT-784', 'S. Protein Fraction', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(91, 5, 'SGOT', 'SGOT (AST)', 'single', 'standard', 'numeric', 'IU/L', NULL, 180.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:21:47'),
(92, 5, 'SGPT', 'SGPT (ALT)', 'single', 'standard', 'numeric', 'IU/L', NULL, 180.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:22:48'),
(93, 5, 'SODIU-749', 'Sodium', 'single', 'standard', NULL, NULL, NULL, 240.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(94, 5, 'TOTAL-385', 'Total Cholesterol', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(95, 5, 'TP', 'Total Protein', 'single', 'standard', 'numeric', 'gm/dL', NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:31:22'),
(96, 5, 'TRIGL-110', 'Triglyceride', 'single', 'standard', NULL, NULL, NULL, 230.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(97, 5, 'URICA-796', 'Uric acid', 'single', 'standard', NULL, NULL, NULL, 180.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(98, 7, 'SEMEN-862', 'Semen Analysis', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(99, 7, 'STOOL-138', 'Stool for Fungal Hyphae', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(100, 7, 'STOOL-855', 'Stool for Occult Blood', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(101, 7, 'STOOL-335', 'Stool for Occult Blood for 3 days', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(102, 7, 'STOOL-822', 'Stool for Reducing Substances', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(103, 7, 'STOOL-326', 'Stool R/E', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(104, 7, 'STOOL-234', 'Stool R/E for 3 days', 'single', 'standard', NULL, NULL, NULL, 420.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(105, 7, 'URINE-854', 'Urine for Creatinine', 'single', 'standard', NULL, NULL, NULL, 190.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(106, 7, 'URINE-692', 'Urine for Bence Jones protein', 'single', 'standard', NULL, NULL, NULL, 110.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(107, 7, 'URINE-807', 'Urine for Bile Pigment', 'single', 'standard', NULL, NULL, NULL, 80.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(108, 7, 'URINE-565', 'Urine for Bile Salt', 'single', 'standard', NULL, NULL, NULL, 80.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(109, 7, 'URINE-328', 'Urine for Bile Salt & Bile Pigment', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(110, 7, 'URINE-672', 'Urine for Blood', 'single', 'standard', NULL, NULL, NULL, 100.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(111, 7, 'URINE-116', 'Urine for Fasting Sugar', 'single', 'standard', NULL, NULL, NULL, 60.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(112, 7, 'URINE-404', 'Urine for Fat Globules', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(113, 7, 'URINE-753', 'Urine for Haemoglobin', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(114, 7, 'URINE-114', 'Urine for HCG', 'single', 'standard', NULL, NULL, NULL, 140.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(115, 7, 'URINE-819', 'Urine for MICRO ALBUMIN', 'single', 'standard', NULL, NULL, NULL, 550.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(116, 7, 'URINE-798', 'Urine for Porphobilinogen', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(117, 7, 'URINE-511', 'Urine for Potassium', 'single', 'standard', NULL, NULL, NULL, 240.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(118, 7, 'URINE-785', 'Urine for PP Sugar', 'single', 'standard', NULL, NULL, NULL, 60.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(119, 7, 'URINE-625', 'Urine for Protein', 'single', 'standard', NULL, NULL, NULL, 100.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(120, 7, 'URINE-371', 'Urine for Pus Cells', 'single', 'standard', NULL, NULL, NULL, 100.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(121, 7, 'URINE-226', 'Urine for Reducing Substances', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(122, 7, 'URINE-233', 'Urine for Sodium', 'single', 'standard', NULL, NULL, NULL, 240.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(123, 7, 'URINE-699', 'Urine for Specific Gravity', 'single', 'standard', NULL, NULL, NULL, 80.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(124, 7, 'URINE-219', 'Urine for Sugar (Fasting, P.P)', 'single', 'standard', NULL, NULL, NULL, 100.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(125, 7, 'URINE-411', 'Urine for Sugar (PP)', 'single', 'standard', NULL, NULL, NULL, 60.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(126, 7, 'URINE-828', 'Urine for Sugar (Random)', 'single', 'standard', NULL, NULL, NULL, 60.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(127, 7, 'URINE-887', 'Urine for Urea', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(128, 7, 'URINE-384', 'Urine for Uric Acid', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(129, 7, 'URINE-603', 'Urine for Urobilinogen', 'single', 'standard', NULL, NULL, NULL, 150.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(130, 7, 'URINE-142', 'Urine R/E for 3 Days', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(131, 8, 'AFBST-642', 'AFB stain for 2 sample', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(132, 8, 'AFBST-985', 'AFB stain for 3 sample (Spot, Morning , Morning )', 'single', 'standard', NULL, NULL, NULL, 550.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(133, 8, 'AFBST-531', 'AFB stain for 3 days sample', 'single', 'standard', NULL, NULL, NULL, 550.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(134, 8, 'AFBST-872', 'AFB stain for 3 sample (Spot, Morning , Spot )', 'single', 'standard', NULL, NULL, NULL, 550.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(135, 8, 'AFBST-941', 'AFB Staining', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(136, 8, 'CSBOD-629', 'C/S - Body fluid', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(137, 8, 'CSSTO-371', 'C/S - Stool', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(138, 8, 'CSURI-782', 'C/S - Urine', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(139, 8, 'CULTU-513', 'Culture & Sensitivity', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(140, 8, 'FUNGA-464', 'Fungal Stain', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(141, 8, 'GRAMS-363', 'Gram\'s Stain', 'single', 'standard', NULL, NULL, NULL, 250.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(142, 8, 'GRAMS-261', 'Gram`s Stain', 'single', 'standard', NULL, NULL, NULL, 250.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(143, 8, 'KLB-528', 'KLB', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(144, 8, 'MANTO-578', 'Mantoux Test', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(145, 8, 'ORALS-881', 'Oral Swab C/S', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(146, 8, 'PUSCS-636', 'Pus C/S', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(147, 8, 'SPUTU-382', 'Sputum C/S', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(148, 8, 'SPUTU-123', 'Sputum for AFB', 'single', 'standard', NULL, NULL, NULL, 200.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(149, 8, 'SPUTU-905', 'Sputum for AFB 2 sample', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(150, 8, 'SPUTU-710', 'Sputum for AFB 3 sampl', 'single', 'standard', NULL, NULL, NULL, 600.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(151, 8, 'THORA-278', 'Thorat Swab C/S', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(152, 9, 'ASOTI-769', 'ASO Titre', 'single', 'standard', NULL, NULL, NULL, 490.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(153, 9, 'BLOOD-349', 'Blood Group (ABO & RH)', 'single', 'standard', NULL, NULL, NULL, 80.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(154, 9, 'DENGU-465', 'Dengue Test', 'single', 'standard', NULL, NULL, NULL, 1300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(155, 9, 'ENTER-923', 'ENTEROCHECK', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(156, 9, 'HBSAG-802', 'HbSAg', 'single', 'standard', NULL, NULL, NULL, 400.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(157, 9, 'HCV-405', 'HCV', 'single', 'standard', NULL, NULL, NULL, 480.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(158, 9, 'HIV12-553', 'HIV 1 & 2', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(159, 9, 'PFPVM-998', 'PF/PV (MP Rapid Test)', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(160, 9, 'RAFAC-625', 'RA Factor', 'single', 'standard', NULL, NULL, NULL, 490.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(161, 9, 'RETRO-763', 'Retro Virus 1 & 2', 'single', 'standard', NULL, NULL, NULL, 500.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(162, 9, 'RHFAC-927', 'Rh Factor', 'single', 'standard', NULL, NULL, NULL, 490.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(163, 9, 'STYPH-646', 'S. Typhi IgM', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(164, 9, 'STYPH-731', 'S. Typhi IgG & IgM', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(165, 9, 'SALMO-655', 'Salmonella Typhi', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(166, 9, 'SERUM-177', 'Serum IgE', 'single', 'standard', NULL, NULL, NULL, 750.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(167, 9, 'VDRLR-807', 'VDRL (Rapid Test)', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(168, 9, 'WIDAL-525', 'Widal Test (Slide Method)', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(169, 9, 'WIDAL-880', 'WIDAL TEST (TUBE DILUTION)', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(170, 10, 'FREET-796', 'Free T3', 'single', 'standard', NULL, NULL, NULL, 600.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(171, 10, 'FREET-378', 'Free T4', 'single', 'standard', NULL, NULL, NULL, 600.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(172, 10, 'SPROL-588', 'S. Prolactin', 'single', 'standard', NULL, NULL, NULL, 600.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(173, 10, 'T3-785', 'T3', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(174, 10, 'T4-465', 'T4', 'single', 'standard', NULL, NULL, NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(175, 10, 'THYRO-782', 'Thyroid Profile (TSH, T3 & T4)', 'single', 'standard', NULL, NULL, NULL, 750.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-22 02:54:00'),
(176, 10, 'TSH-555', 'TSH', 'single', 'standard', 'numeric', 'mIU/L', NULL, 350.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-21 07:40:42'),
(177, 11, 'USGOF-352', 'USG OF WHOLE ABDOMEN', 'single', 'standard', NULL, NULL, NULL, 1000.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(178, 11, 'USGOF-709', 'USG OF UPPER ABDOMEN', 'single', 'standard', NULL, NULL, NULL, 800.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(179, 11, 'USGOF-290', 'USG OF LOWER ABDOMEN', 'single', 'standard', NULL, NULL, NULL, 800.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(180, 11, 'USGOF-353', 'USG OF KUB', 'single', 'standard', NULL, NULL, NULL, 800.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(181, 11, 'USGOF-928', 'USG OF NECK', 'single', 'standard', NULL, NULL, NULL, 900.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(182, 11, 'USGOF-426', 'USG OF PREGNANCY /GRAVID UTERUS', 'single', 'standard', NULL, NULL, NULL, 800.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(183, 11, 'USGOF-814', 'USG OF SOFT TISSUE', 'single', 'standard', NULL, NULL, NULL, 800.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(184, 11, 'CHEST-301', 'CHEST PA VIEW', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(185, 11, 'CHEST-894', 'CHEST AP VIEW', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(186, 11, 'XRAYE-645', 'X RAY ELBOE/WRIST/ ANKLE / FOOT/ WRIST /SHOULDER etc. AP VIEW', 'single', 'standard', NULL, NULL, NULL, 300.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(187, 11, 'XRAYE-889', 'X RAY ELBOE/WRIST/ANKLE/FOOT/WRIST ETC AP/LAT VIEW', 'single', 'standard', NULL, NULL, NULL, 450.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(188, 11, 'USGOF-240', 'USG OF SCROTUM', 'single', 'standard', NULL, NULL, NULL, 900.00, 'Blood', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(189, 5, 'GLB', 'Globulin', 'single', 'standard', 'numeric', 'gm/dL', NULL, 200.00, 'Blood', 1, '2026-08-17 15:33:28', '2026-08-17 15:33:28'),
(190, 5, 'AGR', 'A/G Ratio', 'single', 'standard', 'numeric', 'Ratio', NULL, 150.00, 'Blood', 1, '2026-08-17 15:34:27', '2026-08-17 15:34:27');

-- --------------------------------------------------------

--
-- Table structure for table `test_departments`
--

CREATE TABLE `test_departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_departments`
--

INSERT INTO `test_departments` (`id`, `name`, `code`, `is_active`, `created_at`, `updated_at`) VALUES
(4, 'Hematology', 'HEMA', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(5, 'Biochemistry', 'BIO', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(6, 'Endocrinology', 'ENDO', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(7, 'Clinical Pathology', 'CLIN_PATH', 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(8, 'Microbiology', NULL, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(9, 'SEROLOGY & IMMUNOLOGY', 'SERO', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(10, 'HORMONES', 'HORM', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(11, 'RADIOLOGY', 'RADI', 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54');

-- --------------------------------------------------------

--
-- Table structure for table `test_parameters`
--

CREATE TABLE `test_parameters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED NOT NULL,
  `report_section_id` bigint(20) UNSIGNED DEFAULT NULL,
  `parameter_test_id` bigint(20) UNSIGNED DEFAULT NULL,
  `section_name` varchar(255) DEFAULT NULL,
  `parameter_name` varchar(255) NOT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `result_type` varchar(255) NOT NULL DEFAULT 'numeric',
  `display_style` varchar(255) NOT NULL DEFAULT 'default',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_parameters`
--

INSERT INTO `test_parameters` (`id`, `test_id`, `report_section_id`, `parameter_test_id`, `section_name`, `parameter_name`, `unit`, `result_type`, `display_style`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(7, 14, NULL, NULL, NULL, 'Hemoglobin', 'g/dL', 'numeric', 'default', 1, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(8, 14, NULL, NULL, NULL, 'Total Leucocyte Count (WBC)', '/cumm', 'numeric', 'default', 2, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(9, 14, NULL, NULL, NULL, 'RBC Count', 'million/cumm', 'numeric', 'default', 3, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(10, 14, NULL, NULL, NULL, 'Platelet Count', 'lakhs/cumm', 'numeric', 'default', 4, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(11, 15, NULL, NULL, NULL, 'TSH Ultra-sensitive', 'uIU/mL', 'numeric', 'default', 1, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(12, 16, NULL, NULL, NULL, 'HbA1c', '%', 'numeric', 'default', 1, 1, '2026-08-17 15:17:53', '2026-08-17 15:17:53'),
(13, 17, 1, NULL, 'PHYSICAL EXAMINATION', 'Quantity', 'ml', 'text', 'two_column', 1, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(14, 17, 1, NULL, 'PHYSICAL EXAMINATION', 'Color', NULL, 'text', 'two_column', 2, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(15, 17, 1, NULL, 'PHYSICAL EXAMINATION', 'Appearance', NULL, 'text', 'two_column', 3, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(16, 17, 1, NULL, 'PHYSICAL EXAMINATION', 'Sediment', NULL, 'text', 'two_column', 4, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(17, 17, 1, NULL, 'PHYSICAL EXAMINATION', 'Sp. Gravity', NULL, 'numeric', 'two_column', 5, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(18, 17, 2, NULL, 'CHEMICAL EXAMINATION', 'Reaction', NULL, 'text', 'two_column', 6, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(19, 17, 2, NULL, 'CHEMICAL EXAMINATION', 'Sugar (R)', NULL, 'text', 'two_column', 7, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(20, 17, 2, NULL, 'CHEMICAL EXAMINATION', 'Protein', NULL, 'text', 'two_column', 8, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(21, 17, 2, NULL, 'CHEMICAL EXAMINATION', 'Blood', NULL, 'text', 'two_column', 9, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(22, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'RBC', '/HPF', 'text', 'two_column', 10, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(23, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'Pus cells', '/HPF', 'text', 'two_column', 11, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(24, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'Epithelial Cell', '/HPF', 'text', 'two_column', 12, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(25, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'Cast', NULL, 'text', 'two_column', 13, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(26, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'Crystal', NULL, 'text', 'two_column', 14, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(27, 17, 3, NULL, 'MICROSCOPIC EXAMINATION', 'Others', NULL, 'text', 'two_column', 15, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(28, 18, 4, NULL, NULL, 'S. typhi O', NULL, 'text', 'default', 1, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(29, 18, 4, NULL, NULL, 'S. typhi H', NULL, 'text', 'default', 2, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(30, 18, 4, NULL, NULL, 'S. paratyphi AH', NULL, 'text', 'default', 3, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(31, 18, 4, NULL, NULL, 'S. paratyphi BH', NULL, 'text', 'default', 4, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(32, 75, NULL, 91, NULL, 'SGOT (AST)', 'IU/L', 'numeric', 'default', 4, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(33, 75, NULL, 92, NULL, 'SGPT (ALT)', 'IU/L', 'numeric', 'default', 5, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(34, 75, NULL, 66, NULL, 'GGT', 'IU/L', 'numeric', 'default', 6, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(35, 75, NULL, 50, NULL, 'Alkaline Phosphate', 'IU/L', 'numeric', 'default', 7, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(36, 75, NULL, 88, NULL, 'S. Bilirubin (Total)', 'mg/dL', 'numeric', 'default', 1, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(37, 75, NULL, 87, NULL, 'S. Bilirubin (Direct)', 'mg/dL', 'numeric', 'default', 2, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(38, 75, NULL, 95, NULL, 'Total Protein', 'gm/dL', 'numeric', 'default', 8, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(40, 75, NULL, 53, NULL, 'Bilirubin( Indirect)', 'mg/dL', 'numeric', 'default', 3, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(41, 75, NULL, 49, NULL, 'Albumin', 'gm/dL', 'numeric', 'default', 9, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(42, 75, NULL, 189, NULL, 'Globulin', 'gm/dL', 'numeric', 'default', 10, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07'),
(43, 75, NULL, 190, NULL, 'A/G Ratio', 'Ratio', 'numeric', 'default', 11, 1, '2026-08-17 15:37:58', '2026-08-17 15:52:07');

-- --------------------------------------------------------

--
-- Table structure for table `test_prices`
--

CREATE TABLE `test_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `test_id` bigint(20) UNSIGNED NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_prices`
--

INSERT INTO `test_prices` (`id`, `test_id`, `price`, `effective_from`, `effective_to`, `is_current`, `created_at`, `updated_at`) VALUES
(1, 18, 100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:54', '2026-08-17 15:17:54'),
(2, 14, 350.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:50:31'),
(3, 15, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(4, 16, 500.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(5, 17, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(6, 19, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(7, 20, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(8, 21, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(9, 22, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(10, 23, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(11, 24, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(12, 25, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(13, 26, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(14, 27, 50.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(15, 28, 280.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(16, 29, 50.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(17, 30, 150.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:51:15'),
(18, 31, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(19, 32, 100.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:51:44'),
(20, 33, 480.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(21, 34, 480.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(22, 35, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(23, 36, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(24, 37, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(25, 38, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(26, 39, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(27, 40, 180.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:52:18'),
(28, 41, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(29, 42, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(30, 43, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(31, 44, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(32, 45, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(33, 46, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(34, 47, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(35, 48, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(36, 49, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(37, 50, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(38, 51, 480.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(39, 52, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(40, 53, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(41, 54, 50.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(42, 55, 50.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(43, 56, 50.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(44, 57, 180.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(45, 58, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(46, 59, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(47, 60, 240.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(48, 61, 250.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(49, 62, 150.00, '2026-08-17', '2026-08-20', 0, '2026-08-17 15:17:55', '2026-08-21 07:01:11'),
(50, 63, 490.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(51, 64, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(52, 65, 900.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(53, 66, 320.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(54, 67, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(55, 68, 500.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(56, 69, 500.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(57, 70, 700.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(58, 71, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(59, 72, 360.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(60, 73, 600.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(61, 74, 800.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:53:36'),
(62, 75, 950.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:52:41'),
(63, 76, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(64, 77, 270.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(65, 78, 180.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(66, 79, 120.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(67, 80, 120.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(68, 81, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(69, 82, 120.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(70, 83, 120.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(71, 84, 1100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(72, 85, 240.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(73, 86, 1250.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:53:11'),
(74, 87, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(75, 88, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(76, 89, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(77, 90, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(78, 91, 180.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(79, 92, 180.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(80, 93, 240.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(81, 94, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(82, 95, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(83, 96, 230.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(84, 97, 180.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(85, 98, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(86, 99, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(87, 100, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(88, 101, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(89, 102, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(90, 103, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(91, 104, 420.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(92, 105, 190.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(93, 106, 110.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(94, 107, 80.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(95, 108, 80.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(96, 109, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(97, 110, 100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(98, 111, 60.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(99, 112, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(100, 113, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(101, 114, 140.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(102, 115, 550.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(103, 116, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(104, 117, 240.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(105, 118, 60.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(106, 119, 100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(107, 120, 100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(108, 121, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(109, 122, 240.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(110, 123, 80.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(111, 124, 100.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(112, 125, 60.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(113, 126, 60.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(114, 127, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(115, 128, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(116, 129, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(117, 130, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(118, 131, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(119, 132, 550.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(120, 133, 550.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(121, 134, 550.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(122, 135, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(123, 136, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(124, 137, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(125, 138, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(126, 139, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(127, 140, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(128, 141, 250.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(129, 142, 250.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(130, 143, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(131, 144, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(132, 145, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(133, 146, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(134, 147, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(135, 148, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(136, 149, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(137, 150, 600.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(138, 151, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(139, 152, 490.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(140, 153, 80.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(141, 154, 1300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(142, 155, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(143, 156, 400.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(144, 157, 480.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(145, 158, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(146, 159, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(147, 160, 490.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(148, 161, 500.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(149, 162, 490.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(150, 163, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(151, 164, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(152, 165, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(153, 166, 750.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(154, 167, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(155, 168, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(156, 169, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(157, 170, 600.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(158, 171, 600.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(159, 172, 600.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(160, 173, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(161, 174, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(162, 175, 850.00, '2026-08-17', '2026-08-21', 0, '2026-08-17 15:17:55', '2026-08-22 02:54:00'),
(163, 176, 350.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(164, 177, 1000.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(165, 178, 800.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(166, 179, 800.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(167, 180, 800.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(168, 181, 900.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(169, 182, 800.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(170, 183, 800.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(171, 184, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(172, 185, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(173, 186, 300.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(174, 187, 450.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(175, 188, 900.00, '2026-08-17', NULL, 1, '2026-08-17 15:17:55', '2026-08-17 15:17:55'),
(176, 189, 200.00, '2026-08-17', NULL, 1, '2026-08-17 15:33:28', '2026-08-17 15:33:28'),
(177, 190, 150.00, '2026-08-17', NULL, 1, '2026-08-17 15:34:27', '2026-08-17 15:34:27'),
(178, 62, 200.00, '2026-08-21', NULL, 1, '2026-08-21 07:01:11', '2026-08-21 07:01:11'),
(179, 14, 600.00, '2026-08-22', NULL, 1, '2026-08-22 02:50:31', '2026-08-22 02:50:31'),
(180, 30, 200.00, '2026-08-22', NULL, 1, '2026-08-22 02:51:15', '2026-08-22 02:51:15'),
(181, 32, 200.00, '2026-08-22', NULL, 1, '2026-08-22 02:51:44', '2026-08-22 02:51:44'),
(182, 40, 400.00, '2026-08-22', NULL, 1, '2026-08-22 02:52:18', '2026-08-22 02:52:18'),
(183, 75, 1200.00, '2026-08-22', NULL, 1, '2026-08-22 02:52:41', '2026-08-22 02:52:41'),
(184, 86, 1450.00, '2026-08-22', NULL, 1, '2026-08-22 02:53:11', '2026-08-22 02:53:11'),
(185, 74, 700.00, '2026-08-22', NULL, 1, '2026-08-22 02:53:36', '2026-08-22 02:53:36'),
(186, 175, 750.00, '2026-08-22', NULL, 1, '2026-08-22 02:54:00', '2026-08-22 02:54:00');

-- --------------------------------------------------------

--
-- Table structure for table `test_request_sequences`
--

CREATE TABLE `test_request_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `last_value` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_request_sequences`
--

INSERT INTO `test_request_sequences` (`id`, `year`, `month`, `last_value`, `created_at`, `updated_at`) VALUES
(1, 2026, 8, 15, '2026-08-17 15:54:45', '2026-08-22 05:55:11');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive','suspended','terminated') NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `employee_id`, `name`, `email`, `password`, `status`, `last_login_at`, `remember_token`, `created_at`, `updated_at`) VALUES
(9, 'EMP-2026-000001', 'System Administrator', 'admin@baraklab.com', '$2y$12$yv3v2MdoIX.EnHBvYqqRdettHNKb.nh0B6Pzi76Jr1Xh1ty20oWg.', 'inactive', '2026-08-29 06:45:46', 'RSa8p3qdQ2uiUtUdasrKpnLddpCxObVuAGtIYwhSbNu9bwGKxFHiR0rSXxOW', '2026-08-17 15:17:53', '2026-08-29 07:08:31'),
(10, 'EMP-416257', 'Dr. Jana Koss DDS', 'cremin.chaim@example.org', '$2y$12$fNP2UuQkERZ7VXmUwCWrnejLE85YJdJ.ygUZU3DEidCE9NkyvJXEO', 'active', NULL, 'SrEB7LOQAz', '2026-08-18 08:39:34', '2026-08-18 08:39:34'),
(11, 'EMP-479350', 'Terence Paucek', 'mcclure.ewell@example.net', '$2y$12$fNP2UuQkERZ7VXmUwCWrnejLE85YJdJ.ygUZU3DEidCE9NkyvJXEO', 'active', NULL, 'exBn17iPqb', '2026-08-18 08:39:34', '2026-08-18 08:39:34'),
(12, 'EMP-875094', 'Jonathon Torp Sr.', 'mherman@example.com', '$2y$12$fNP2UuQkERZ7VXmUwCWrnejLE85YJdJ.ygUZU3DEidCE9NkyvJXEO', 'active', NULL, 'j1lffu2YqH', '2026-08-18 08:39:34', '2026-08-18 08:39:34'),
(16, 'E0001', 'Rocky Bhai', 'rakibulsync@gmail.com', '$2y$12$Is.hsQPUeEE3avaqjIZtIeHREdY8D909RN3ysXS0OYVBZqL9mhLQq', 'active', '2026-08-29 07:07:58', NULL, '2026-08-28 11:14:01', '2026-08-29 07:07:58'),
(17, 'E0002', 'Rakibul Islam', 'therakibulx@gmail.com', '$2y$12$eyxjDGePmYStl2C/OqdW7ecQtpobQsgXWHxuMYThIjD.4Gw39yr6C', 'active', NULL, NULL, '2026-08-28 11:17:52', '2026-08-28 11:17:52');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`) VALUES
(1, 9, 2),
(2, 10, 3),
(3, 11, 4),
(4, 12, 5),
(10, 16, 2),
(9, 17, 2);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject` (`subject_type`,`subject_id`),
  ADD KEY `causer` (`causer_type`,`causer_id`),
  ADD KEY `activity_log_log_name_index` (`log_name`);

--
-- Indexes for table `attendances`
--
ALTER TABLE `attendances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attendances_employee_id_date_unique` (`employee_id`,`date`),
  ADD KEY `attendances_status_id_foreign` (`status_id`),
  ADD KEY `attendances_marked_by_foreign` (`marked_by`),
  ADD KEY `attendances_corrected_by_foreign` (`corrected_by`);

--
-- Indexes for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendance_corrections_attendance_id_foreign` (`attendance_id`),
  ADD KEY `attendance_corrections_changed_by_foreign` (`changed_by`),
  ADD KEY `attendance_corrections_old_status_id_foreign` (`old_status_id`),
  ADD KEY `attendance_corrections_new_status_id_foreign` (`new_status_id`),
  ADD KEY `attendance_corrections_employee_id_date_index` (`employee_id`,`date`);

--
-- Indexes for table `attendance_statuses`
--
ALTER TABLE `attendance_statuses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `collection_centres`
--
ALTER TABLE `collection_centres`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `departments_name_unique` (`name`),
  ADD UNIQUE KEY `departments_code_unique` (`code`);

--
-- Indexes for table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `designations_department_id_foreign` (`department_id`);

--
-- Indexes for table `document_sequences`
--
ALTER TABLE `document_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_sequences_type_year_unique` (`type`,`year`),
  ADD UNIQUE KEY `document_sequences_type_unique` (`type`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employees_user_id_unique` (`user_id`),
  ADD KEY `employees_department_id_foreign` (`department_id`),
  ADD KEY `employees_designation_id_foreign` (`designation_id`),
  ADD KEY `employees_reporting_manager_id_foreign` (`reporting_manager_id`);

--
-- Indexes for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_documents_employee_id_foreign` (`employee_id`),
  ADD KEY `employee_documents_uploaded_by_foreign` (`uploaded_by`);

--
-- Indexes for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id_cards_card_number_unique` (`card_number`),
  ADD UNIQUE KEY `employee_id_cards_verification_token_unique` (`verification_token`),
  ADD KEY `employee_id_cards_created_by_foreign` (`created_by`),
  ADD KEY `employee_id_cards_employee_id_status_index` (`employee_id`,`status`),
  ADD KEY `employee_id_cards_verification_token_index` (`verification_token`);

--
-- Indexes for table `employee_leave_policies`
--
ALTER TABLE `employee_leave_policies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_leave_policies_leave_policy_id_foreign` (`leave_policy_id`),
  ADD KEY `employee_leave_policies_assigned_by_foreign` (`assigned_by`),
  ADD KEY `employee_leave_policies_employee_id_is_current_index` (`employee_id`,`is_current`);

--
-- Indexes for table `employee_sequences`
--
ALTER TABLE `employee_sequences`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expenses_expense_number_unique` (`expense_number`),
  ADD KEY `expenses_expense_category_id_foreign` (`expense_category_id`),
  ADD KEY `expenses_created_by_foreign` (`created_by`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expense_categories_name_unique` (`name`),
  ADD UNIQUE KEY `expense_categories_code_unique` (`code`);

--
-- Indexes for table `incentive_rules`
--
ALTER TABLE `incentive_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `incentive_rules_partner_id_foreign` (`partner_id`),
  ADD KEY `incentive_rules_test_id_foreign` (`test_id`);

--
-- Indexes for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_batches_inventory_item_id_batch_number_unique` (`inventory_item_id`,`batch_number`),
  ADD KEY `inventory_batches_supplier_id_foreign` (`supplier_id`);

--
-- Indexes for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_categories_name_unique` (`name`),
  ADD UNIQUE KEY `inventory_categories_code_unique` (`code`);

--
-- Indexes for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inventory_items_item_code_unique` (`item_code`),
  ADD KEY `inventory_items_inventory_category_id_foreign` (`inventory_category_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  ADD KEY `invoices_lab_order_id_foreign` (`lab_order_id`),
  ADD KEY `invoices_patient_id_foreign` (`patient_id`),
  ADD KEY `invoices_created_by_foreign` (`created_by`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  ADD KEY `invoice_items_test_id_foreign` (`test_id`);

--
-- Indexes for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `in_app_notifications_user_id_foreign` (`user_id`);

--
-- Indexes for table `lab_orders`
--
ALTER TABLE `lab_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `lab_orders_order_number_unique` (`order_number`),
  ADD KEY `lab_orders_patient_id_foreign` (`patient_id`),
  ADD KEY `lab_orders_referral_partner_id_foreign` (`referral_partner_id`),
  ADD KEY `lab_orders_created_by_foreign` (`created_by`),
  ADD KEY `lab_orders_collection_centre_id_foreign` (`collection_centre_id`),
  ADD KEY `lab_orders_secondary_referral_partner_id_foreign` (`secondary_referral_partner_id`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_applications_employee_id_foreign` (`employee_id`),
  ADD KEY `leave_applications_leave_type_id_foreign` (`leave_type_id`),
  ADD KEY `leave_applications_reviewed_by_foreign` (`reviewed_by`);

--
-- Indexes for table `leave_balances`
--
ALTER TABLE `leave_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `leave_balances_employee_id_leave_type_id_year_unique` (`employee_id`,`leave_type_id`,`year`),
  ADD KEY `leave_balances_leave_type_id_foreign` (`leave_type_id`);

--
-- Indexes for table `leave_balance_adjustments`
--
ALTER TABLE `leave_balance_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_balance_adjustments_leave_type_id_foreign` (`leave_type_id`),
  ADD KEY `leave_balance_adjustments_adjusted_by_foreign` (`adjusted_by`),
  ADD KEY `leave_balance_adjustments_employee_id_year_index` (`employee_id`,`year`);

--
-- Indexes for table `leave_policies`
--
ALTER TABLE `leave_policies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_policies_created_by_foreign` (`created_by`);

--
-- Indexes for table `leave_policy_rules`
--
ALTER TABLE `leave_policy_rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `leave_policy_rules_leave_policy_id_leave_type_id_unique` (`leave_policy_id`,`leave_type_id`),
  ADD KEY `leave_policy_rules_leave_type_id_foreign` (`leave_type_id`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `matrix_columns`
--
ALTER TABLE `matrix_columns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `matrix_columns_test_id_foreign` (`test_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `menu_items_module_id_foreign` (`module_id`),
  ADD KEY `menu_items_parent_id_foreign` (`parent_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `modules_slug_unique` (`slug`);

--
-- Indexes for table `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `notification_templates_code_unique` (`code`);

--
-- Indexes for table `order_tests`
--
ALTER TABLE `order_tests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_tests_lab_order_id_foreign` (`lab_order_id`),
  ADD KEY `order_tests_test_id_foreign` (`test_id`),
  ADD KEY `order_tests_cancelled_by_foreign` (`cancelled_by`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `patients_patient_id_unique` (`patient_id`),
  ADD KEY `patients_registered_by_foreign` (`registered_by`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payments_invoice_id_foreign` (`invoice_id`),
  ADD KEY `payments_received_by_foreign` (`received_by`),
  ADD KEY `payments_status_index` (`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_slug_unique` (`slug`),
  ADD KEY `permissions_permission_group_id_foreign` (`permission_group_id`);

--
-- Indexes for table `permission_groups`
--
ALTER TABLE `permission_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_groups_slug_unique` (`slug`);

--
-- Indexes for table `prefix_id_configs`
--
ALTER TABLE `prefix_id_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prefix_id_configs_entity_key_unique` (`entity_key`);

--
-- Indexes for table `prefix_id_sequences`
--
ALTER TABLE `prefix_id_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prefix_id_sequences_prefix_id_config_id_period_key_unique` (`prefix_id_config_id`,`period_key`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchases_purchase_number_unique` (`purchase_number`),
  ADD KEY `purchases_supplier_id_foreign` (`supplier_id`),
  ADD KEY `purchases_created_by_foreign` (`created_by`);

--
-- Indexes for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_items_purchase_id_foreign` (`purchase_id`),
  ADD KEY `purchase_items_inventory_item_id_foreign` (`inventory_item_id`);

--
-- Indexes for table `reference_ranges`
--
ALTER TABLE `reference_ranges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reference_ranges_test_parameter_id_foreign` (`test_parameter_id`),
  ADD KEY `reference_ranges_test_id_foreign` (`test_id`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `referrals_lab_order_id_foreign` (`lab_order_id`),
  ADD KEY `referrals_partner_id_foreign` (`partner_id`);

--
-- Indexes for table `referral_partners`
--
ALTER TABLE `referral_partners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referral_partners_partner_id_unique` (`partner_id`),
  ADD KEY `referral_partners_partner_type_id_foreign` (`partner_type_id`);

--
-- Indexes for table `referral_partner_sequences`
--
ALTER TABLE `referral_partner_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referral_partner_sequences_year_month_unique` (`year`,`month`);

--
-- Indexes for table `referral_partner_types`
--
ALTER TABLE `referral_partner_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `referral_settlements`
--
ALTER TABLE `referral_settlements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referral_settlements_settlement_number_unique` (`settlement_number`),
  ADD KEY `referral_settlements_partner_id_foreign` (`partner_id`),
  ADD KEY `referral_settlements_created_by_foreign` (`created_by`),
  ADD KEY `referral_settlements_voided_by_foreign` (`voided_by`);

--
-- Indexes for table `referral_settlement_items`
--
ALTER TABLE `referral_settlement_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settle_item_unique` (`referral_settlement_id`,`referral_id`),
  ADD KEY `referral_settlement_items_referral_id_foreign` (`referral_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `refunds_invoice_id_foreign` (`invoice_id`),
  ADD KEY `refunds_processed_by_foreign` (`processed_by`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reports_lab_order_id_foreign` (`lab_order_id`),
  ADD KEY `reports_verified_by_foreign` (`verified_by`),
  ADD KEY `reports_released_by_foreign` (`released_by`);

--
-- Indexes for table `report_sections`
--
ALTER TABLE `report_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `report_sections_test_id_foreign` (`test_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `results_order_test_id_foreign` (`order_test_id`),
  ADD KEY `results_test_parameter_id_foreign` (`test_parameter_id`),
  ADD KEY `results_entered_by_foreign` (`entered_by`),
  ADD KEY `results_matrix_column_id_foreign` (`matrix_column_id`);

--
-- Indexes for table `result_versions`
--
ALTER TABLE `result_versions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `result_versions_result_id_foreign` (`result_id`),
  ADD KEY `result_versions_corrected_by_foreign` (`corrected_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_unique` (`name`),
  ADD UNIQUE KEY `roles_slug_unique` (`slug`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_permissions_role_id_permission_id_unique` (`role_id`,`permission_id`),
  ADD KEY `role_permissions_permission_id_foreign` (`permission_id`);

--
-- Indexes for table `salary_records`
--
ALTER TABLE `salary_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `salary_records_employee_id_foreign` (`employee_id`),
  ADD KEY `salary_records_created_by_foreign` (`created_by`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `stock_consumptions`
--
ALTER TABLE `stock_consumptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_consumptions_inventory_item_id_foreign` (`inventory_item_id`),
  ADD KEY `stock_consumptions_inventory_batch_id_foreign` (`inventory_batch_id`),
  ADD KEY `stock_consumptions_department_id_foreign` (`department_id`),
  ADD KEY `stock_consumptions_consumed_by_foreign` (`consumed_by`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tests_test_code_unique` (`test_code`),
  ADD KEY `tests_test_department_id_foreign` (`test_department_id`);

--
-- Indexes for table `test_departments`
--
ALTER TABLE `test_departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `test_categories_code_unique` (`code`);

--
-- Indexes for table `test_parameters`
--
ALTER TABLE `test_parameters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_parameters_test_id_foreign` (`test_id`),
  ADD KEY `test_parameters_parameter_test_id_foreign` (`parameter_test_id`),
  ADD KEY `test_parameters_report_section_id_foreign` (`report_section_id`);

--
-- Indexes for table `test_prices`
--
ALTER TABLE `test_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_prices_test_id_foreign` (`test_id`);

--
-- Indexes for table `test_request_sequences`
--
ALTER TABLE `test_request_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `test_request_sequences_year_month_unique` (`year`,`month`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_employee_id_unique` (`employee_id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_roles_user_id_role_id_unique` (`user_id`,`role_id`),
  ADD KEY `user_roles_role_id_foreign` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `attendances`
--
ALTER TABLE `attendances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance_statuses`
--
ALTER TABLE `attendance_statuses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `collection_centres`
--
ALTER TABLE `collection_centres`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `document_sequences`
--
ALTER TABLE `document_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employee_documents`
--
ALTER TABLE `employee_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `employee_leave_policies`
--
ALTER TABLE `employee_leave_policies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `employee_sequences`
--
ALTER TABLE `employee_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `incentive_rules`
--
ALTER TABLE `incentive_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `inventory_items`
--
ALTER TABLE `inventory_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `lab_orders`
--
ALTER TABLE `lab_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `leave_applications`
--
ALTER TABLE `leave_applications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leave_balances`
--
ALTER TABLE `leave_balances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `leave_balance_adjustments`
--
ALTER TABLE `leave_balance_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leave_policies`
--
ALTER TABLE `leave_policies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leave_policy_rules`
--
ALTER TABLE `leave_policy_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `matrix_columns`
--
ALTER TABLE `matrix_columns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_tests`
--
ALTER TABLE `order_tests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `permission_groups`
--
ALTER TABLE `permission_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `prefix_id_configs`
--
ALTER TABLE `prefix_id_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `prefix_id_sequences`
--
ALTER TABLE `prefix_id_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_items`
--
ALTER TABLE `purchase_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reference_ranges`
--
ALTER TABLE `reference_ranges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `referral_partners`
--
ALTER TABLE `referral_partners`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `referral_partner_sequences`
--
ALTER TABLE `referral_partner_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `referral_partner_types`
--
ALTER TABLE `referral_partner_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `referral_settlements`
--
ALTER TABLE `referral_settlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `referral_settlement_items`
--
ALTER TABLE `referral_settlement_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `report_sections`
--
ALTER TABLE `report_sections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=312;

--
-- AUTO_INCREMENT for table `result_versions`
--
ALTER TABLE `result_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `salary_records`
--
ALTER TABLE `salary_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `stock_consumptions`
--
ALTER TABLE `stock_consumptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tests`
--
ALTER TABLE `tests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=227;

--
-- AUTO_INCREMENT for table `test_departments`
--
ALTER TABLE `test_departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `test_parameters`
--
ALTER TABLE `test_parameters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `test_prices`
--
ALTER TABLE `test_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT for table `test_request_sequences`
--
ALTER TABLE `test_request_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendances`
--
ALTER TABLE `attendances`
  ADD CONSTRAINT `attendances_corrected_by_foreign` FOREIGN KEY (`corrected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendances_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendances_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `attendance_statuses` (`id`);

--
-- Constraints for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  ADD CONSTRAINT `attendance_corrections_attendance_id_foreign` FOREIGN KEY (`attendance_id`) REFERENCES `attendances` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_corrections_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_corrections_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_corrections_new_status_id_foreign` FOREIGN KEY (`new_status_id`) REFERENCES `attendance_statuses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendance_corrections_old_status_id_foreign` FOREIGN KEY (`old_status_id`) REFERENCES `attendance_statuses` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `designations`
--
ALTER TABLE `designations`
  ADD CONSTRAINT `designations_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_reporting_manager_id_foreign` FOREIGN KEY (`reporting_manager_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD CONSTRAINT `employee_documents_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `employee_id_cards`
--
ALTER TABLE `employee_id_cards`
  ADD CONSTRAINT `employee_id_cards_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employee_id_cards_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_leave_policies`
--
ALTER TABLE `employee_leave_policies`
  ADD CONSTRAINT `employee_leave_policies_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employee_leave_policies_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_leave_policies_leave_policy_id_foreign` FOREIGN KEY (`leave_policy_id`) REFERENCES `leave_policies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`);

--
-- Constraints for table `incentive_rules`
--
ALTER TABLE `incentive_rules`
  ADD CONSTRAINT `incentive_rules_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `referral_partners` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incentive_rules_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `inventory_batches`
--
ALTER TABLE `inventory_batches`
  ADD CONSTRAINT `inventory_batches_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_batches_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD CONSTRAINT `inventory_items_inventory_category_id_foreign` FOREIGN KEY (`inventory_category_id`) REFERENCES `inventory_categories` (`id`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `invoices_lab_order_id_foreign` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`id`),
  ADD CONSTRAINT `invoices_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`);

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoice_items_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `in_app_notifications`
--
ALTER TABLE `in_app_notifications`
  ADD CONSTRAINT `in_app_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lab_orders`
--
ALTER TABLE `lab_orders`
  ADD CONSTRAINT `lab_orders_collection_centre_id_foreign` FOREIGN KEY (`collection_centre_id`) REFERENCES `collection_centres` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lab_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `lab_orders_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  ADD CONSTRAINT `lab_orders_referral_partner_id_foreign` FOREIGN KEY (`referral_partner_id`) REFERENCES `referral_partners` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lab_orders_secondary_referral_partner_id_foreign` FOREIGN KEY (`secondary_referral_partner_id`) REFERENCES `referral_partners` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD CONSTRAINT `leave_applications_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_applications_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`),
  ADD CONSTRAINT `leave_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leave_balances`
--
ALTER TABLE `leave_balances`
  ADD CONSTRAINT `leave_balances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_balances_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_balance_adjustments`
--
ALTER TABLE `leave_balance_adjustments`
  ADD CONSTRAINT `leave_balance_adjustments_adjusted_by_foreign` FOREIGN KEY (`adjusted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_balance_adjustments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_balance_adjustments_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_policies`
--
ALTER TABLE `leave_policies`
  ADD CONSTRAINT `leave_policies_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `leave_policy_rules`
--
ALTER TABLE `leave_policy_rules`
  ADD CONSTRAINT `leave_policy_rules_leave_policy_id_foreign` FOREIGN KEY (`leave_policy_id`) REFERENCES `leave_policies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_policy_rules_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `matrix_columns`
--
ALTER TABLE `matrix_columns`
  ADD CONSTRAINT `matrix_columns_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_module_id_foreign` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `menu_items_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `menu_items` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_tests`
--
ALTER TABLE `order_tests`
  ADD CONSTRAINT `order_tests_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_tests_lab_order_id_foreign` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_tests_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`);

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `permissions`
--
ALTER TABLE `permissions`
  ADD CONSTRAINT `permissions_permission_group_id_foreign` FOREIGN KEY (`permission_group_id`) REFERENCES `permission_groups` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `prefix_id_sequences`
--
ALTER TABLE `prefix_id_sequences`
  ADD CONSTRAINT `prefix_id_sequences_prefix_id_config_id_foreign` FOREIGN KEY (`prefix_id_config_id`) REFERENCES `prefix_id_configs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `purchases_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);

--
-- Constraints for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD CONSTRAINT `purchase_items_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  ADD CONSTRAINT `purchase_items_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reference_ranges`
--
ALTER TABLE `reference_ranges`
  ADD CONSTRAINT `reference_ranges_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reference_ranges_test_parameter_id_foreign` FOREIGN KEY (`test_parameter_id`) REFERENCES `test_parameters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referrals`
--
ALTER TABLE `referrals`
  ADD CONSTRAINT `referrals_lab_order_id_foreign` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referrals_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `referral_partners` (`id`);

--
-- Constraints for table `referral_partners`
--
ALTER TABLE `referral_partners`
  ADD CONSTRAINT `referral_partners_partner_type_id_foreign` FOREIGN KEY (`partner_type_id`) REFERENCES `referral_partner_types` (`id`);

--
-- Constraints for table `referral_settlements`
--
ALTER TABLE `referral_settlements`
  ADD CONSTRAINT `referral_settlements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `referral_settlements_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `referral_partners` (`id`),
  ADD CONSTRAINT `referral_settlements_voided_by_foreign` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `referral_settlement_items`
--
ALTER TABLE `referral_settlement_items`
  ADD CONSTRAINT `referral_settlement_items_referral_id_foreign` FOREIGN KEY (`referral_id`) REFERENCES `referrals` (`id`),
  ADD CONSTRAINT `referral_settlement_items_referral_settlement_id_foreign` FOREIGN KEY (`referral_settlement_id`) REFERENCES `referral_settlements` (`id`);

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `refunds_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  ADD CONSTRAINT `refunds_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_lab_order_id_foreign` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reports_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `report_sections`
--
ALTER TABLE `report_sections`
  ADD CONSTRAINT `report_sections_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_entered_by_foreign` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `results_matrix_column_id_foreign` FOREIGN KEY (`matrix_column_id`) REFERENCES `matrix_columns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_order_test_id_foreign` FOREIGN KEY (`order_test_id`) REFERENCES `order_tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_test_parameter_id_foreign` FOREIGN KEY (`test_parameter_id`) REFERENCES `test_parameters` (`id`);

--
-- Constraints for table `result_versions`
--
ALTER TABLE `result_versions`
  ADD CONSTRAINT `result_versions_corrected_by_foreign` FOREIGN KEY (`corrected_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `result_versions_result_id_foreign` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_records`
--
ALTER TABLE `salary_records`
  ADD CONSTRAINT `salary_records_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `salary_records_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_consumptions`
--
ALTER TABLE `stock_consumptions`
  ADD CONSTRAINT `stock_consumptions_consumed_by_foreign` FOREIGN KEY (`consumed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `stock_consumptions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_consumptions_inventory_batch_id_foreign` FOREIGN KEY (`inventory_batch_id`) REFERENCES `inventory_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_consumptions_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`);

--
-- Constraints for table `tests`
--
ALTER TABLE `tests`
  ADD CONSTRAINT `tests_test_department_id_foreign` FOREIGN KEY (`test_department_id`) REFERENCES `test_departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `test_parameters`
--
ALTER TABLE `test_parameters`
  ADD CONSTRAINT `test_parameters_parameter_test_id_foreign` FOREIGN KEY (`parameter_test_id`) REFERENCES `tests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `test_parameters_report_section_id_foreign` FOREIGN KEY (`report_section_id`) REFERENCES `report_sections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `test_parameters_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `test_prices`
--
ALTER TABLE `test_prices`
  ADD CONSTRAINT `test_prices_test_id_foreign` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_roles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
