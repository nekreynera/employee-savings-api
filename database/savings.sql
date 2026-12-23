-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for employee_savings_loan
DROP DATABASE IF EXISTS `employee_savings_loan`;
CREATE DATABASE IF NOT EXISTS `employee_savings_loan` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `employee_savings_loan`;

-- Dumping structure for table employee_savings_loan.cache
DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.cache: ~0 rows (approximately)
DELETE FROM `cache`;

-- Dumping structure for table employee_savings_loan.cache_locks
DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.cache_locks: ~0 rows (approximately)
DELETE FROM `cache_locks`;

-- Dumping structure for table employee_savings_loan.contributions
DROP TABLE IF EXISTS `contributions`;
CREATE TABLE IF NOT EXISTS `contributions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `contribution_batch_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `contribution_date` date NOT NULL,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'posted',
  `created_by` bigint unsigned DEFAULT NULL,
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wallet_provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hasAttachedFile` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_employee_contribution_batch` (`contribution_batch_id`,`employee_id`),
  KEY `contributions_employee_id_foreign` (`employee_id`),
  KEY `contributions_created_by_foreign` (`created_by`),
  CONSTRAINT `contributions_contribution_batch_id_foreign` FOREIGN KEY (`contribution_batch_id`) REFERENCES `contribution_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contributions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contributions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=1046 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.contributions: ~611 rows (approximately)
DELETE FROM `contributions`;
INSERT INTO `contributions` (`id`, `employee_id`, `contribution_batch_id`, `amount`, `contribution_date`, `reference_no`, `status`, `created_by`, `payment_method`, `payment_reference`, `wallet_provider`, `hasAttachedFile`, `created_at`, `updated_at`) VALUES
	(1043, 30, NULL, 1000.00, '2026-12-23', NULL, 'posted', 3, 'cash', NULL, NULL, 0, '2026-12-22 21:34:46', '2026-12-22 21:34:46'),
	(1044, 29, NULL, 2000.00, '2026-12-23', NULL, 'posted', 3, 'cash', NULL, NULL, 0, '2026-12-22 21:35:02', '2026-12-22 21:35:02'),
	(1045, 31, NULL, 1000.00, '2026-12-23', NULL, 'posted', 3, 'cash', NULL, NULL, 0, '2026-12-22 21:35:09', '2026-12-22 21:35:09');

-- Dumping structure for table employee_savings_loan.contribution_batches
DROP TABLE IF EXISTS `contribution_batches`;
CREATE TABLE IF NOT EXISTS `contribution_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payroll_date` date NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contribution_batches_batch_code_unique` (`batch_code`),
  KEY `contribution_batches_created_by_foreign` (`created_by`),
  CONSTRAINT `contribution_batches_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.contribution_batches: ~0 rows (approximately)
DELETE FROM `contribution_batches`;

-- Dumping structure for table employee_savings_loan.employees
DROP TABLE IF EXISTS `employees`;
CREATE TABLE IF NOT EXISTS `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `last_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `suffix` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_hired` date DEFAULT NULL,
  `contribution_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_employee_no_unique` (`employee_no`),
  UNIQUE KEY `employees_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.employees: ~31 rows (approximately)
DELETE FROM `employees`;
INSERT INTO `employees` (`id`, `last_name`, `employee_no`, `first_name`, `middle_name`, `suffix`, `email`, `contact_no`, `department`, `position`, `date_hired`, `contribution_amount`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
	(29, 'DELIVA', 'EMP-0029', 'LUIGI', 'Pascual', NULL, 'camille.salazar@example.test', '09171230029', 'Accounting', 'Accountant', '2020-04-25', 1500.00, 'active', '2026-11-01 00:41:14', '2026-11-01 00:41:14', NULL),
	(30, 'ABALOS', 'EMP-0030', 'BOKNOY', 'Reyes', 'Jr.', 'mark.mercado@example.test', '09171230030', 'Operations', 'Supervisor', '2018-03-15', 2000.00, 'active', '2026-11-01 00:41:14', '2026-11-01 00:41:14', NULL),
	(31, 'REYNERA', '2024-071924', 'NEEKO', 'VILLERO', NULL, 'nekreynera@gmail.com', NULL, 'IMISS', 'ISA II', '2024-07-19', 1000.00, 'active', '2026-11-01 02:25:20', '2026-11-01 02:25:20', NULL);

-- Dumping structure for table employee_savings_loan.failed_jobs
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.failed_jobs: ~0 rows (approximately)
DELETE FROM `failed_jobs`;

-- Dumping structure for table employee_savings_loan.fund_transactions
DROP TABLE IF EXISTS `fund_transactions`;
CREATE TABLE IF NOT EXISTS `fund_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_date` date NOT NULL,
  `transaction_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fund_transactions_created_by_foreign` (`created_by`),
  KEY `fund_transactions_transaction_date_index` (`transaction_date`),
  KEY `fund_transactions_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  CONSTRAINT `fund_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1045 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.fund_transactions: ~601 rows (approximately)
DELETE FROM `fund_transactions`;
INSERT INTO `fund_transactions` (`id`, `transaction_date`, `transaction_type`, `direction`, `amount`, `reference_type`, `reference_id`, `description`, `created_by`, `created_at`, `updated_at`) VALUES
	(1042, '2026-12-23', 'contribution', 'inflow', 1000.00, 'contribution', 1043, 'Employee savings contribution - BOKNOY Reyes ABALOS Jr.', 3, '2026-12-22 21:34:46', '2026-12-22 21:34:46'),
	(1043, '2026-12-23', 'contribution', 'inflow', 2000.00, 'contribution', 1044, 'Employee savings contribution - LUIGI Pascual DELIVA', 3, '2026-12-22 21:35:02', '2026-12-22 21:35:02'),
	(1044, '2026-12-23', 'contribution', 'inflow', 1000.00, 'contribution', 1045, 'Employee savings contribution - NEEKO VILLERO REYNERA', 3, '2026-12-22 21:35:09', '2026-12-22 21:35:09');

-- Dumping structure for table employee_savings_loan.jobs
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.jobs: ~0 rows (approximately)
DELETE FROM `jobs`;

-- Dumping structure for table employee_savings_loan.job_batches
DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.job_batches: ~0 rows (approximately)
DELETE FROM `job_batches`;

-- Dumping structure for table employee_savings_loan.loan_installments
DROP TABLE IF EXISTS `loan_installments`;
CREATE TABLE IF NOT EXISTS `loan_installments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_request_id` bigint unsigned NOT NULL,
  `installment_no` int unsigned NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(12,2) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','partial','paid','overdue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_installments_loan_request_id_installment_no_unique` (`loan_request_id`,`installment_no`),
  CONSTRAINT `loan_installments_loan_request_id_foreign` FOREIGN KEY (`loan_request_id`) REFERENCES `loan_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.loan_installments: ~0 rows (approximately)
DELETE FROM `loan_installments`;

-- Dumping structure for table employee_savings_loan.loan_interest_accruals
DROP TABLE IF EXISTS `loan_interest_accruals`;
CREATE TABLE IF NOT EXISTS `loan_interest_accruals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_request_id` bigint unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `accrual_date` date NOT NULL,
  `principal_balance` decimal(12,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `interest_amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_interest_period_unique` (`loan_request_id`,`period_start`,`period_end`),
  CONSTRAINT `loan_interest_accruals_loan_request_id_foreign` FOREIGN KEY (`loan_request_id`) REFERENCES `loan_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.loan_interest_accruals: ~7 rows (approximately)
DELETE FROM `loan_interest_accruals`;

-- Dumping structure for table employee_savings_loan.loan_repayments
DROP TABLE IF EXISTS `loan_repayments`;
CREATE TABLE IF NOT EXISTS `loan_repayments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_request_id` bigint unsigned DEFAULT NULL,
  `loan_installment_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_type` enum('interest_only','principal_only','both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','online_transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `wallet_provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `received_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `interest_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `principal_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `loan_repayments_loan_installment_id_foreign` (`loan_installment_id`),
  KEY `loan_repayments_received_by_foreign` (`received_by`),
  KEY `loan_repayments_payment_date_index` (`payment_date`),
  KEY `loan_repayments_loan_request_id_foreign` (`loan_request_id`),
  CONSTRAINT `loan_repayments_loan_installment_id_foreign` FOREIGN KEY (`loan_installment_id`) REFERENCES `loan_installments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loan_repayments_loan_request_id_foreign` FOREIGN KEY (`loan_request_id`) REFERENCES `loan_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loan_repayments_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.loan_repayments: ~5 rows (approximately)
DELETE FROM `loan_repayments`;

-- Dumping structure for table employee_savings_loan.loan_repayment_interest_allocations
DROP TABLE IF EXISTS `loan_repayment_interest_allocations`;
CREATE TABLE IF NOT EXISTS `loan_repayment_interest_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_repayment_id` bigint unsigned NOT NULL,
  `interest_accrual_id` bigint unsigned NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `repayment_interest_allocation_repayment_fk` (`loan_repayment_id`),
  KEY `repayment_interest_allocation_accrual_fk` (`interest_accrual_id`),
  CONSTRAINT `repayment_interest_allocation_accrual_fk` FOREIGN KEY (`interest_accrual_id`) REFERENCES `loan_interest_accruals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `repayment_interest_allocation_repayment_fk` FOREIGN KEY (`loan_repayment_id`) REFERENCES `loan_repayments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table employee_savings_loan.loan_repayment_interest_allocations: ~7 rows (approximately)
DELETE FROM `loan_repayment_interest_allocations`;

-- Dumping structure for table employee_savings_loan.loan_requests
DROP TABLE IF EXISTS `loan_requests`;
CREATE TABLE IF NOT EXISTS `loan_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_amount` decimal(12,2) NOT NULL,
  `employee_id` bigint unsigned DEFAULT NULL,
  `applicant_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `applicant_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `co_maker_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `co_maker_contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `co_maker_address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreement_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agreement_signed_at` date DEFAULT NULL,
  `loan_term` int unsigned DEFAULT NULL,
  `payment_schedule_type` enum('release_date','salary_period_10','salary_period_25') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'release_date',
  `interest_rate` decimal(5,2) NOT NULL,
  `interest_period` enum('weekly','monthly') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `total_interest` decimal(12,2) NOT NULL,
  `total_payable` decimal(12,2) NOT NULL,
  `monthly_installment` decimal(12,2) NOT NULL,
  `loan_purpose` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `released_at` date DEFAULT NULL,
  `settlement_due_date` date DEFAULT NULL,
  `next_payment_date` date DEFAULT NULL,
  `next_interest_accrual_date` date DEFAULT NULL,
  `outstanding_principal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `accrued_interest` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `loan_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `loan_requests_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `loan_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loan_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.loan_requests: ~3 rows (approximately)
DELETE FROM `loan_requests`;
INSERT INTO `loan_requests` (`id`, `loan_amount`, `employee_id`, `applicant_type`, `applicant_name`, `contact_number`, `co_maker_name`, `co_maker_contact_number`, `co_maker_address`, `agreement_file`, `agreement_signed_at`, `loan_term`, `payment_schedule_type`, `interest_rate`, `interest_period`, `total_interest`, `total_payable`, `monthly_installment`, `loan_purpose`, `status`, `reviewed_by`, `reviewed_at`, `remarks`, `released_at`, `settlement_due_date`, `next_payment_date`, `next_interest_accrual_date`, `outstanding_principal`, `accrued_interest`, `created_at`, `updated_at`) VALUES
	(23, 4000.00, 29, 'member', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'release_date', 5.00, 'monthly', 0.00, 4000.00, 0.00, 'CASINO PLUS', 'approved', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 4000.00, 200.00, '2026-12-21 21:37:51', '2026-12-21 21:37:51');

-- Dumping structure for table employee_savings_loan.migrations
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.migrations: ~17 rows (approximately)
DELETE FROM `migrations`;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_10_31_235822_create_personal_access_tokens_table', 1),
	(5, '2026_11_01_001132_create_employees_table', 1),
	(6, '2026_11_01_001143_create_contribution_batches_table', 1),
	(7, '2026_11_01_001147_create_contributions_table', 1),
	(8, '2026_11_01_001152_create_fund_transactions_table', 1),
	(9, '2026_11_01_012336_add_payment_details_to_contributions_table', 2),
	(10, '2026_11_01_052547_create_loan_requests_table', 3),
	(11, '2026_11_01_065055_add_payment_schedule_fields_to_loan_requests_table', 4),
	(12, '2026_11_01_065322_add_payment_schedule_fields_to_loan_requests_table', 5),
	(13, '2026_11_01_072722_create_loan_installments_table', 6),
	(14, '2026_11_01_074852_create_loan_repayments_table', 7),
	(15, '2026_11_04_013511_add_flexible_loan_fields_to_loan_requests_table', 8),
	(16, '2026_11_04_013713_add_flexible_loan_fields_to_loan_requests_table', 9),
	(17, '2026_11_04_013845_create_loan_interest_accruals_table', 10),
	(18, '2026_11_04_014235_add_payment_allocation_to_loan_repayments_table', 11),
	(19, '2026_11_04_020422_update_loan_repayments_for_flexible_loans', 12),
	(20, '2026_11_04_021033_add_completed_status_to_loan_requests', 13);

-- Dumping structure for table employee_savings_loan.password_reset_tokens
DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.password_reset_tokens: ~0 rows (approximately)
DELETE FROM `password_reset_tokens`;

-- Dumping structure for table employee_savings_loan.personal_access_tokens
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.personal_access_tokens: ~4 rows (approximately)
DELETE FROM `personal_access_tokens`;
INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
	(1, 'App\\Models\\User', 1, 'employee-savings-app', '97fea26afdcce5ac996a97526478951a33fb8fcd835d5dd24453ac4f6658a3cd', '["*"]', NULL, NULL, '2026-11-01 02:11:36', '2026-11-01 02:11:36'),
	(2, 'App\\Models\\User', 1, 'employee-savings-app', '23a9f3d5a8985e794ea57ec83e25f00c6afca707507510fb2fb1a5aeb4b56811', '["*"]', '2026-11-01 02:18:44', NULL, '2026-11-01 02:13:49', '2026-11-01 02:18:44'),
	(5, 'App\\Models\\User', 1, 'employee-savings-app', 'e44abb19dc38bcf43d557121724f134207eeb1fb6f7b5e5409da41b0cb3feed7', '["*"]', NULL, NULL, '2026-11-03 19:20:58', '2026-11-03 19:20:58'),
	(10, 'App\\Models\\User', 3, 'employee-savings-app', 'b885cbb6181fc2e40c5095493381e9516f1c3d97181dedfb59a07db1e0a0d4a8', '["*"]', '2026-12-22 21:43:54', NULL, '2026-11-24 06:22:57', '2026-12-22 21:43:54');

-- Dumping structure for table employee_savings_loan.sessions
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.sessions: ~0 rows (approximately)
DELETE FROM `sessions`;

-- Dumping structure for table employee_savings_loan.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table employee_savings_loan.users: ~0 rows (approximately)
DELETE FROM `users`;
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, 'System Administrator', 'admin@example.com', NULL, '$2y$12$itws7oN.NU9dGvuN2F5a2OaouZfmALcHH30I.JIKdDlFI5LCH1NSe', NULL, '2026-11-01 01:59:47', '2026-11-01 01:59:47'),
	(3, 'localadmin', 'localadmin@example.com', NULL, '$2y$12$MGMqjKuz0D2cXdnr4Unhdusme3rVp.tmK9tV6pmJe2Wa/MD.wobkm', NULL, '2026-11-24 06:22:40', '2026-11-24 06:22:40');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
