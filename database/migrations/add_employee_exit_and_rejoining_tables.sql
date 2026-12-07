-- ============================================================================
-- Employee Exit & Employee Rejoining Tables (Live Server SQL)
-- Covers migration: 2026_12_07_000001_create_employee_exit_and_rejoining_tables
-- ============================================================================

CREATE TABLE IF NOT EXISTS `employee_exits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `separation_type` varchar(100) DEFAULT NULL,
  `date_of_resignation` date DEFAULT NULL,
  `reason_for_leaving` varchar(150) DEFAULT NULL,
  `notice_period_days` int(11) DEFAULT NULL,
  `last_working_day` date DEFAULT NULL,
  `resignation_letter_path` varchar(500) DEFAULT NULL,
  `clearance_data` json DEFAULT NULL,
  `pending_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `leave_encashment` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_payments` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deductions_recoveries` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_fnf_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fnf_payment_status` varchar(50) NOT NULL DEFAULT 'Pending',
  `fnf_payment_date` date DEFAULT NULL,
  `exit_documents` json DEFAULT NULL,
  `exit_interview` varchar(50) NOT NULL DEFAULT 'Pending',
  `company_assets_returned` varchar(50) NOT NULL DEFAULT 'No',
  `official_email_deactivated` varchar(50) NOT NULL DEFAULT 'No',
  `hrms_access_deactivated` varchar(50) NOT NULL DEFAULT 'No',
  `final_exit_status` varchar(50) NOT NULL DEFAULT 'Initiated',
  `exit_closure_date` date DEFAULT NULL,
  `hr_remarks` text DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_exits_business_id_index` (`business_id`),
  KEY `employee_exits_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_rejoinings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `previous_exit_date` date DEFAULT NULL,
  `rejoining_date` date DEFAULT NULL,
  `rejoining_type` varchar(100) DEFAULT NULL,
  `previous_employee_ref` varchar(150) DEFAULT NULL,
  `rejoining_department` varchar(150) DEFAULT NULL,
  `rejoining_designation` varchar(150) DEFAULT NULL,
  `offered_ctc` decimal(12,2) DEFAULT NULL,
  `rejoining_status` varchar(50) NOT NULL DEFAULT 'Pending',
  `reactivate_hrms_access` varchar(20) NOT NULL DEFAULT 'No',
  `rejoining_letter_path` varchar(500) DEFAULT NULL,
  `hr_remarks` text DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_rejoinings_business_id_index` (`business_id`),
  KEY `employee_rejoinings_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @next_batch = COALESCE((SELECT MAX(`batch`) FROM `migrations`), 0) + 1;
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_07_000001_create_employee_exit_and_rejoining_tables', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000001_create_employee_exit_and_rejoining_tables');
