-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Apr 16, 2025 at 03:00 AM
-- Server version: 10.11.10-MariaDB
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u666104618_revax`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `tenant_id` char(36) DEFAULT NULL,
  `action` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ip_address_id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `tenant_id`, `action`, `created_at`, `deleted_at`, `updated_at`, `ip_address_id`) VALUES
('2942b21b-a758-48ec-821a-2e818c7b0f7d', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '5a341129-020d-11f0-bac0-9e24d7cb74e1', 'Created role: Tenant Manager', '2025-03-22 04:40:25', NULL, '2025-03-23 21:33:55', '00000000-0000-0000-0000-000000000000'),
('48c3b791-3e74-43e2-85ec-3c120612d55b', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', NULL, 'Created Role: Tenant', '2025-03-22 02:45:14', NULL, '2025-03-23 21:33:55', '00000000-0000-0000-0000-000000000000'),
('f4ace205-a3e7-476c-a019-d72ab8860d82', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', NULL, 'Assigned role \'Admin\' to user ID: 8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '2025-03-22 04:16:28', NULL, '2025-03-23 21:33:55', '00000000-0000-0000-0000-000000000000');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` longtext NOT NULL,
  `expiration` int(11) NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `features`
--

CREATE TABLE `features` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `summary` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `features`
--

INSERT INTO `features` (`id`, `name`, `summary`, `description`, `created_at`, `updated_at`, `deleted_at`) VALUES
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', 'Business Profile', 'Create & manage your public business identity', 'Enables profile creation, public search indexing, QR sharing, and SEO metadata customization', '2025-04-12 15:21:55', '2025-04-12 15:21:55', NULL),
('a6e4adc5-40d9-4aca-8fd2-839631e11ae6', 'Websites', 'Can create websites', 'A platform to create and manage websities.', '2025-04-12 15:25:12', '2025-04-12 15:25:12', NULL),
('e80e965f-fe9a-4c47-8c16-4a09b0b31ff7', 'Analytics & Insights Pro', 'Enhanced analytics tools', 'Now includes predictive analytics and advanced reporting options.', '2025-04-12 15:25:54', '2025-04-12 20:16:01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `feature_has_permissions`
--

CREATE TABLE `feature_has_permissions` (
  `feature_id` char(36) NOT NULL,
  `permission_id` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feature_has_permissions`
--

INSERT INTO `feature_has_permissions` (`feature_id`, `permission_id`, `created_at`, `updated_at`) VALUES
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', '04f751e5-6e8e-44d6-8554-7af4c8c64767', '2025-04-12 21:03:42', '2025-04-12 21:03:42'),
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', '4cd93983-24d6-4b53-a504-81d1ec21b9c2', '2025-04-12 21:03:42', '2025-04-12 21:03:42'),
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', '7c22fd04-4d31-476b-ad49-4d5c0b873e06', '2025-04-12 21:03:42', '2025-04-12 21:03:42'),
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', 'b606bbb9-bc24-4ac6-8918-5f394f719320', '2025-04-12 21:03:42', '2025-04-12 21:03:42'),
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', 'b782d953-8a5e-4fee-9973-187bc1d5fdee', '2025-04-12 21:03:42', '2025-04-12 21:03:42'),
('2ee21529-8b4e-496f-bcc8-8b00ce34a069', 'f57d7705-b663-413d-affe-f29f07cd436d', '2025-04-12 21:03:42', '2025-04-12 21:03:42');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `tenant_id` char(36) NOT NULL,
  `payment_id` char(36) DEFAULT NULL,
  `subscription_id` char(36) DEFAULT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `due_date` date NOT NULL,
  `issued_date` timestamp NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('unpaid','paid','overdue','refunded') NOT NULL DEFAULT 'unpaid',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ip_addresses`
--

CREATE TABLE `ip_addresses` (
  `id` char(36) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `location_accuracy` float DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ip_addresses`
--

INSERT INTO `ip_addresses` (`id`, `ip_address`, `latitude`, `longitude`, `city`, `state`, `country`, `location_accuracy`, `created_at`, `updated_at`) VALUES
('00000000-0000-0000-0000-000000000000', '0.0.0.0', NULL, NULL, NULL, NULL, NULL, NULL, '2025-03-23 21:36:59', '2025-03-23 21:36:59'),
('15fbb204-acf9-4d54-af5c-a28710bf17d6', '127.0.0.1', NULL, NULL, NULL, NULL, NULL, NULL, '2025-03-24 01:41:34', '2025-03-24 01:41:34'),
('ca64467f-fd7e-4664-b352-955b145c91a5', '127.0.0.1', NULL, NULL, NULL, NULL, NULL, NULL, '2025-03-24 01:33:29', '2025-03-24 01:33:29'),
('edce3f1d-b6b2-4cfa-adbc-2a0d9ce36c1a', '127.0.0.1', NULL, NULL, NULL, NULL, NULL, NULL, '2025-03-24 01:15:18', '2025-03-24 01:15:18');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`, `deleted_at`) VALUES
(1, '2025_03_13_021127_create_personal_access_tokens_table', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `model_has_permissions`
--

CREATE TABLE `model_has_permissions` (
  `permission_id` char(36) NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `model_has_roles`
--

CREATE TABLE `model_has_roles` (
  `model_id` char(36) NOT NULL,
  `role_id` char(36) NOT NULL,
  `tenant_uuid` char(36) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `model_type` varchar(255) NOT NULL DEFAULT 'App\\Models\\User',
  `id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `model_has_roles`
--

INSERT INTO `model_has_roles` (`model_id`, `role_id`, `tenant_uuid`, `created_at`, `updated_at`, `deleted_at`, `model_type`, `id`) VALUES
('8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', NULL, '2025-04-04 01:28:39', '2025-04-04 01:28:39', NULL, 'App\\Models\\User', '2354576f-10f4-11f0-bac0-9e24d7cb74e1');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `tenant_id` char(36) NOT NULL,
  `subscription_id` char(36) DEFAULT NULL,
  `transaction_reference` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `payment_method` enum('credit_card','paypal','bank_transfer','crypto') NOT NULL,
  `status` enum('pending','successful','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_date` timestamp NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL DEFAULT 'api',
  `description` text DEFAULT NULL,
  `condition_label` varchar(255) DEFAULT NULL,
  `is_dynamic` tinyint(1) DEFAULT 0,
  `condition_expression` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `description`, `condition_label`, `is_dynamic`, `condition_expression`, `created_at`, `updated_at`, `deleted_at`) VALUES
('04f751e5-6e8e-44d6-8554-7af4c8c64767', 'cards:unshare', 'api', 'Permission to remove sharing permissions from business cards', 'User must be the owner to unshare the card', 1, 'user.id == resource.owner_id', '2025-04-06 12:52:21', '2025-04-06 12:52:21', NULL),
('4cd93983-24d6-4b53-a504-81d1ec21b9c2', 'cards:read', 'api', 'Permission to read business cards', 'User must be the owner or shared with the card', 1, 'user.id == resource.owner_id || resource.shared_with.contains(user.id)', '2025-04-06 12:48:38', '2025-04-06 12:48:38', NULL),
('7c22fd04-4d31-476b-ad49-4d5c0b873e06', 'cards:delete', 'api', 'Permission to delete business cards', 'User must be the owner of the card', 1, 'user.id == resource.owner_id', '2025-04-06 12:51:48', '2025-04-06 12:51:48', NULL),
('8e817862-ded2-437d-8119-4b647769460f', 'cards:read_all', 'api', 'Permission to read all business cards within a user\'s scope', 'User can read all cards within the same organization', 1, 'user.organization_id == resource.organization_id', '2025-04-06 12:52:01', '2025-04-06 12:52:01', NULL),
('b606bbb9-bc24-4ac6-8918-5f394f719320', 'cards:create', 'api', 'Permission to create business cards', 'User must be the owner of the card', 1, 'user.id == resource.owner_id', '2025-04-06 02:52:49', '2025-04-06 04:40:47', NULL),
('b782d953-8a5e-4fee-9973-187bc1d5fdee', 'cards:update', 'api', 'Permission to update business cards', 'User must be the owner of the card', 1, 'user.id == resource.owner_id', '2025-04-06 12:51:38', '2025-04-06 12:51:38', NULL),
('f57d7705-b663-413d-affe-f29f07cd436d', 'cards:share', 'api', 'Permission to share business cards with other users', 'User must be the owner to share the card', 1, 'user.id == resource.owner_id', '2025-04-06 12:52:11', '2025-04-06 12:52:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(13, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '1c08b78f583ad87cd5e88dfe010ae005e50a77988ae1dc40837eca0cb9751292', '[\"*\"]', NULL, '2025-03-14 03:42:08', '2025-03-13 03:42:08', '2025-03-13 03:42:08', NULL),
(14, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '7d64f5d2cd9a274116a414744a7fafa8cc678331d9be59c2c30da5b4686fdef6', '[\"*\"]', NULL, '2025-03-14 03:52:38', '2025-03-13 03:52:38', '2025-03-13 03:52:38', NULL),
(15, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '45763837557e03595a7c923fd2fe02eb9497ed08400383b59547a7c47f4c467b', '[\"*\"]', NULL, '2025-03-14 03:54:02', '2025-03-13 03:54:02', '2025-03-13 03:54:02', NULL),
(16, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'fc067e19a3439271061b50130195c51f1378fcee09edb1741be63ef75f1a87a3', '[\"*\"]', NULL, '2025-03-14 03:59:08', '2025-03-13 03:59:08', '2025-03-13 03:59:08', NULL),
(17, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '2a2e20c1d86e98ba2114d6d72fc043575e06ae31fd1c2482efefc2cbd8281d8c', '[\"*\"]', '2025-03-14 02:48:15', '2025-03-15 02:45:14', '2025-03-14 02:45:14', '2025-03-14 02:48:15', NULL),
(18, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '40464a6891f2d31375e64e230f15afe5dd20a81fd4507967e7239d2713e98bdb', '[\"*\"]', NULL, '2025-03-16 20:45:03', '2025-03-15 20:45:03', '2025-03-15 20:45:03', NULL),
(19, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'a7a783fb5e49e21e8a94483b92db2c7447bf6e36ec71916a912e897c73d0795a', '[\"*\"]', NULL, '2025-03-16 21:55:47', '2025-03-15 21:55:47', '2025-03-15 21:55:47', NULL),
(20, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'c88c01d69eb1ef83e682101632ee282992c1c6fd753ca45405ce9e2ab5c5a38f', '[\"*\"]', NULL, '2025-03-17 01:56:54', '2025-03-16 01:56:53', '2025-03-16 01:56:54', NULL),
(21, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '83a674ede30a526ed474ecab25428bc95714001eb064daa4eabc68c189e8082d', '[\"*\"]', '2025-03-16 02:28:47', '2025-03-17 01:57:00', '2025-03-16 01:57:00', '2025-03-16 02:28:47', NULL),
(22, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'a9903b2fb96a3e3bf88d4440a54bbbd95f7488efc0aa82ccaee1b92e4a29b770', '[\"*\"]', '2025-03-16 03:07:18', '2025-03-17 02:39:11', '2025-03-16 02:39:11', '2025-03-16 03:07:18', NULL),
(23, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'a1683ff61630dea5efc8c4f375dd8c2a778345ef6d8958e555815555260eb253', '[\"*\"]', '2025-03-16 19:20:52', '2025-03-17 03:07:27', '2025-03-16 03:07:27', '2025-03-16 19:20:52', NULL),
(24, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '9b2a441b120e507ef0bdef4e18cfc97bc916fbda2f7de5146db35440d0b58a18', '[\"*\"]', NULL, '2025-03-17 03:48:25', '2025-03-16 03:48:25', '2025-03-16 03:48:25', NULL),
(25, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '200320182acde800d1ff5b95ed4c87a01fb33419f87607b9d523a05ade08ec22', '[\"*\"]', '2025-03-16 19:55:07', '2025-03-17 03:49:11', '2025-03-16 03:49:11', '2025-03-16 19:55:07', NULL),
(26, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'bb3090f66552eab47d0077682b1c5cd3e1f88ea7c996bb15aec016da6336df2b', '[\"*\"]', '2025-03-22 04:40:23', '2025-03-23 02:35:38', '2025-03-22 02:35:38', '2025-03-22 04:40:23', NULL),
(27, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '703cb55e95d0e365fcafd6b60b3c96bc1ed36aa47fbd537c221b59a917a17db9', '[\"*\"]', '2025-03-22 04:16:39', '2025-03-23 02:54:58', '2025-03-22 02:54:58', '2025-03-22 04:16:39', NULL),
(28, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'ea108f64ec38b7300ae827ffbbc81e6ec17e9f4ea978cef3b2871350a56dcfb6', '[\"*\"]', '2025-03-22 15:23:30', '2025-03-23 14:44:03', '2025-03-22 14:44:03', '2025-03-22 15:23:30', NULL),
(29, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'a0671e0a6baf8fcc560a11df45589c20deaab20b0c4b36665465bc34f071aee8', '[\"*\"]', '2025-03-31 01:08:34', '2025-04-01 01:05:30', '2025-03-31 01:05:30', '2025-03-31 01:08:34', NULL),
(30, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '14a7f05728c4637b80807c4a3e09eebaa94233e80cfbdc6d5f12108611023d9d', '[\"*\"]', '2025-04-03 03:26:30', '2025-04-04 00:53:35', '2025-04-03 00:53:35', '2025-04-03 03:26:30', NULL),
(31, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '18ad1507dfec4e2aca0878d506172123aeabc481264f3745b689fb3ae5c16a22', '[\"*\"]', '2025-04-04 02:56:15', '2025-04-04 23:42:54', '2025-04-03 23:42:54', '2025-04-04 02:56:15', NULL),
(32, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'c406a56459b72fbdfb3cdf6ae9a67ccc75387d49397634f208afc31d483e23da', '[\"*\"]', '2025-04-06 14:28:44', '2025-04-07 02:24:47', '2025-04-06 02:24:47', '2025-04-06 14:28:44', NULL),
(33, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '426a53d91310bf10f22f3370119d61ee882244c7b849f92bcab016e612014d9a', '[\"*\"]', NULL, '2025-04-13 15:13:05', '2025-04-12 15:13:04', '2025-04-12 15:13:05', NULL),
(34, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '09f37317f0aff14624b296a72d24214c7ed9c4fc2596560acc5e942737790d88', '[\"*\"]', '2025-04-12 21:03:41', '2025-04-13 15:20:49', '2025-04-12 15:20:48', '2025-04-12 21:03:41', NULL),
(35, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'ae077d8b46583d3a9b1b81a298a6a9e6c8cfac8cd7a1928760d6753c58413d52', '[\"*\"]', '2025-04-14 01:32:51', '2025-04-14 22:48:18', '2025-04-13 22:48:18', '2025-04-14 01:32:51', NULL),
(36, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', '4fc8bad4119a34170ca9fe0dd21f749bd0a2c4efd35cd82002726aaab12409d3', '[\"*\"]', '2025-04-15 01:32:02', '2025-04-16 01:22:57', '2025-04-15 01:22:57', '2025-04-15 01:32:02', NULL),
(37, 'App\\Models\\User', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', 'CardifyAPI', 'c70a68ada4cfd7718a8aa239c0d4cc66b8e61462a8e719729b151fce3bae3b83', '[\"*\"]', '2025-04-16 02:43:07', '2025-04-17 02:00:22', '2025-04-16 02:00:21', '2025-04-16 02:43:07', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

CREATE TABLE `plans` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration_days` int(11) NOT NULL,
  `api_access` tinyint(1) DEFAULT 0,
  `api_rate_limit` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `name`, `price`, `duration_days`, `api_access`, `api_rate_limit`, `created_at`, `updated_at`, `deleted_at`) VALUES
('9717dfab-e0d3-4ce8-ae8b-507f8305ebd9', 'Enterprise', 0.00, 30, 1, 1000, '2025-04-15 01:23:13', '2025-04-16 02:43:08', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `plan_features`
--

CREATE TABLE `plan_features` (
  `plan_id` char(36) NOT NULL,
  `feature_id` char(36) NOT NULL,
  `limit` int(10) UNSIGNED DEFAULT NULL,
  `access` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_features`
--

INSERT INTO `plan_features` (`plan_id`, `feature_id`, `limit`, `access`, `created_at`, `updated_at`) VALUES
('9717dfab-e0d3-4ce8-ae8b-507f8305ebd9', '2ee21529-8b4e-496f-bcc8-8b00ce34a069', 100, 'full', '2025-04-16 02:03:05', '2025-04-16 02:03:05'),
('9717dfab-e0d3-4ce8-ae8b-507f8305ebd9', 'a6e4adc5-40d9-4aca-8fd2-839631e11ae6', 100, 'full', '2025-04-16 02:03:05', '2025-04-16 02:03:05'),
('9717dfab-e0d3-4ce8-ae8b-507f8305ebd9', 'e80e965f-fe9a-4c47-8c16-4a09b0b31ff7', 100, 'full', '2025-04-16 02:03:05', '2025-04-16 02:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL DEFAULT 'api',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`, `deleted_at`) VALUES
('06d61b80-5630-454f-924c-3ebf519f7937', 'editor', 'api', '2025-04-03 01:04:57', '2025-04-04 02:56:15', NULL),
('3621f762-d2a3-447e-8107-bb1208311027', 'tenant_admin', 'api', '2025-04-03 01:05:48', '2025-04-03 01:05:48', NULL),
('b3d94c71-d610-41ce-957c-d3e8c3ee798d', 'viewer', 'api', '2025-04-04 01:42:32', '2025-04-04 01:42:32', NULL),
('e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', 'super_admin', 'api', '2025-03-15 21:24:38', '2025-04-03 01:05:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `role_has_permissions`
--

CREATE TABLE `role_has_permissions` (
  `permission_id` char(36) NOT NULL,
  `role_id` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`, `created_at`, `updated_at`) VALUES
('4cd93983-24d6-4b53-a504-81d1ec21b9c2', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41'),
('7c22fd04-4d31-476b-ad49-4d5c0b873e06', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41'),
('8e817862-ded2-437d-8119-4b647769460f', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41'),
('b606bbb9-bc24-4ac6-8918-5f394f719320', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41'),
('b782d953-8a5e-4fee-9973-187bc1d5fdee', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41'),
('f57d7705-b663-413d-affe-f29f07cd436d', 'e6a9f26e-01e3-11f0-bac0-9e24d7cb74e1', '2025-04-06 13:25:41', '2025-04-06 13:25:41');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `payload` varchar(255) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `ip_address_id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` char(36) NOT NULL,
  `status` enum('active','canceled','pending') NOT NULL DEFAULT 'pending',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `renewal_date` date DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `payment_id` char(36) DEFAULT NULL,
  `auto_renew` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp(6) NOT NULL DEFAULT current_timestamp(6),
  `updated_at` timestamp(6) NOT NULL DEFAULT current_timestamp(6),
  `user_id` varchar(36) DEFAULT NULL,
  `plan_id` varchar(36) DEFAULT NULL,
  `tenant_id` varchar(36) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `domain`, `created_at`, `updated_at`, `deleted_at`) VALUES
('356bc8f7-46c2-457b-856d-e0f715d2c005', 'Cool Zone Service', 'coolzone.ac', '2025-04-03 02:06:57', '2025-04-03 02:06:57', NULL),
('5a341129-020d-11f0-bac0-9e24d7cb74e1', 'RevaX', 'revax.io', '2025-03-16 02:21:21', '2025-03-16 02:21:21', NULL),
('63412a32-3fa5-4243-afbd-bc2fe965d815', 'Updated Corporation', 'updated.com', '2025-03-16 17:45:39', '2025-03-16 19:20:46', '2025-03-16 19:20:46'),
('ab4126c8-a238-4481-a43c-9af48ea79c2a', 'Alok Rathava', 'alokrathava.me', '2025-03-16 03:33:44', '2025-03-16 03:33:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tenant_user`
--

CREATE TABLE `tenant_user` (
  `tenant_id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tenant_user`
--

INSERT INTO `tenant_user` (`tenant_id`, `user_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
('356bc8f7-46c2-457b-856d-e0f715d2c005', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '2025-04-03 02:06:57', '2025-04-03 02:06:57', NULL),
('5a341129-020d-11f0-bac0-9e24d7cb74e1', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '2025-03-16 17:53:54', '2025-03-16 17:53:54', '0000-00-00 00:00:00'),
('63412a32-3fa5-4243-afbd-bc2fe965d815', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '2025-03-16 17:54:13', '2025-03-16 17:54:13', '0000-00-00 00:00:00'),
('ab4126c8-a238-4481-a43c-9af48ea79c2a', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', '2025-03-16 17:54:38', '2025-03-16 17:54:38', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` char(36) NOT NULL,
  `subscription_id` char(36) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `coordinates` point DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive','pending','restricted','banned','suspended') NOT NULL DEFAULT 'active',
  `otp` varchar(6) DEFAULT NULL,
  `otp_expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `subscription_id`, `name`, `email`, `username`, `phone_number`, `email_verified_at`, `password`, `is_active`, `coordinates`, `created_at`, `updated_at`, `deleted_at`, `status`, `otp`, `otp_expires_at`) VALUES
('8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', NULL, 'Alok Rathava', 'alokrathava@gmail.com', 'alok-rathava', '@S3770k3g', '2025-03-13 01:18:06', '$2y$12$43A.qGHrNiTv.sI8bIlTFOxO8bN8skGqcTiKhwtzsL/PLP26KwTtC', 1, NULL, '2025-03-13 01:17:25', '2025-03-16 17:45:39', NULL, 'active', NULL, NULL),
('a93dbffb-a389-4396-a3a7-58bc96e95bfa', NULL, 'Alok Rathava', 'rathava1998@gmail.com', 'alok-rathava', '4379897419', NULL, '$2y$12$HZTl78dBTHgC6L29.Fgg1ueSPVQeFGsrVPZFmk18feDAqgNAIIFYO', 0, NULL, '2025-03-24 01:41:34', '2025-03-24 01:41:34', NULL, 'pending', '304068', '2025-03-24 01:51:34');

-- --------------------------------------------------------

--
-- Table structure for table `user_geolocation`
--

CREATE TABLE `user_geolocation` (
  `id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `session_id` char(36) DEFAULT NULL,
  `event_type` enum('signup','login','transaction') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `ip_address_id` char(36) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_geolocation`
--

INSERT INTO `user_geolocation` (`id`, `user_id`, `session_id`, `event_type`, `created_at`, `updated_at`, `deleted_at`, `ip_address_id`) VALUES
('05f0df26-bf40-4feb-9d7a-0b78bee80f02', '8ce7e6a7-395f-46cf-b41a-c79c3a335d1f', NULL, 'signup', '2025-03-13 01:17:30', '2025-03-23 21:37:51', NULL, '00000000-0000-0000-0000-000000000000'),
('062d71ee-56e7-46f6-9515-909dfffb36d9', 'a93dbffb-a389-4396-a3a7-58bc96e95bfa', NULL, 'signup', '2025-03-24 01:41:34', '2025-03-24 01:41:34', NULL, '15fbb204-acf9-4d54-af5c-a28710bf17d6');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_audit_ip` (`ip_address_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `features`
--
ALTER TABLE `features`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feature_has_permissions`
--
ALTER TABLE `feature_has_permissions`
  ADD PRIMARY KEY (`feature_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ip_addresses`
--
ALTER TABLE `ip_addresses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`model_id`,`model_type`);

--
-- Indexes for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_role_tenant` (`model_id`,`role_id`,`tenant_uuid`),
  ADD UNIQUE KEY `uq_model_roles_tenant` (`model_id`,`role_id`,`tenant_uuid`),
  ADD KEY `fk_user_roles_user` (`model_id`),
  ADD KEY `fk_user_roles_role` (`role_id`),
  ADD KEY `fk_user_roles_tenant` (`tenant_uuid`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `unique_permission_name` (`name`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `idx_tokenable_id` (`tokenable_id`);

--
-- Indexes for table `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `plan_features`
--
ALTER TABLE `plan_features`
  ADD PRIMARY KEY (`plan_id`,`feature_id`),
  ADD KEY `feature_id` (`feature_id`),
  ADD KEY `idx_plan_features_access` (`access`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `fk_role_has_permissions_role` (`role_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sessions_user` (`user_id`),
  ADD KEY `fk_sessions_ip` (`ip_address_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_subscriptions_plan` (`plan_id`),
  ADD KEY `fk_subscriptions_user` (`user_id`),
  ADD KEY `fk_subscriptions_tenant` (`tenant_id`),
  ADD KEY `fk_subscriptions_payment` (`payment_id`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `domain` (`domain`),
  ADD UNIQUE KEY `unique_tenant_domain` (`domain`);
ALTER TABLE `tenants` ADD FULLTEXT KEY `ft_index_tenants` (`name`,`domain`);

--
-- Indexes for table `tenant_user`
--
ALTER TABLE `tenant_user`
  ADD PRIMARY KEY (`tenant_id`,`user_id`),
  ADD KEY `fk_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `users` ADD FULLTEXT KEY `ft_index_users` (`name`,`username`,`email`);

--
-- Indexes for table `user_geolocation`
--
ALTER TABLE `user_geolocation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_geolocation_user` (`user_id`),
  ADD KEY `idx_geolocation_event` (`event_type`),
  ADD KEY `fk_geolocation_session` (`session_id`),
  ADD KEY `fk_geolocation_ip` (`ip_address_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_audit_ip` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feature_has_permissions`
--
ALTER TABLE `feature_has_permissions`
  ADD CONSTRAINT `feature_has_permissions_ibfk_1` FOREIGN KEY (`feature_id`) REFERENCES `features` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feature_has_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `fk_model_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `fk_model_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_model_roles_user` FOREIGN KEY (`model_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_roles_tenant` FOREIGN KEY (`tenant_uuid`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`model_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_features`
--
ALTER TABLE `plan_features`
  ADD CONSTRAINT `plan_features_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `plan_features_ibfk_2` FOREIGN KEY (`feature_id`) REFERENCES `features` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `fk_role_has_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_role_has_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_ip` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_subscriptions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_subscriptions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tenant_user`
--
ALTER TABLE `tenant_user`
  ADD CONSTRAINT `fk_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_geolocation`
--
ALTER TABLE `user_geolocation`
  ADD CONSTRAINT `fk_geolocation_ip` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_geolocation_session` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_geolocation_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
