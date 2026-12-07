-- Ecommerce Sales CRM Tables (for Hostinger Live phpMyAdmin)
CREATE TABLE IF NOT EXISTS `ecom_crm_leads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `lead_code` varchar(30) NOT NULL,
  `buyer_name` varchar(191) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `source` varchar(50) NOT NULL DEFAULT 'WhatsApp',
  `product_name` varchar(191) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `owner_id` int(10) unsigned DEFAULT NULL,
  `stage` varchar(40) NOT NULL DEFAULT 'New',
  `response_due_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecom_crm_leads_business_id_index` (`business_id`),
  KEY `ecom_crm_leads_lead_code_index` (`lead_code`),
  KEY `ecom_crm_leads_owner_id_index` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ecom_crm_followups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `title` varchar(191) NOT NULL,
  `buyer_name` varchar(191) DEFAULT NULL,
  `contact_id` int(10) unsigned DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `owner_id` int(10) unsigned DEFAULT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'Normal',
  `status` varchar(30) NOT NULL DEFAULT 'Open',
  `completed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecom_crm_followups_business_id_index` (`business_id`),
  KEY `ecom_crm_followups_contact_id_index` (`contact_id`),
  KEY `ecom_crm_followups_owner_id_index` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ecom_crm_product_artisans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `artisan_group` varchar(120) DEFAULT NULL,
  `reserved_qty` int(11) NOT NULL DEFAULT 0,
  `lead_time_days` int(11) DEFAULT NULL,
  `readiness_status` varchar(60) NOT NULL DEFAULT 'Ready',
  `owner_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ecom_crm_product_artisans_business_id_product_id_unique` (`business_id`,`product_id`),
  KEY `ecom_crm_product_artisans_business_id_index` (`business_id`),
  KEY `ecom_crm_product_artisans_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ecom_crm_samples` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `reference_code` varchar(30) NOT NULL,
  `buyer_name` varchar(191) NOT NULL,
  `item_name` varchar(191) NOT NULL,
  `channel` varchar(40) NOT NULL DEFAULT 'WhatsApp',
  `sent_date` date DEFAULT NULL,
  `tracking_no` varchar(80) DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'Catalogue Shared',
  `feedback` text DEFAULT NULL,
  `owner_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecom_crm_samples_business_id_index` (`business_id`),
  KEY `ecom_crm_samples_reference_code_index` (`reference_code`),
  KEY `ecom_crm_samples_owner_id_index` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ecom_crm_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int(10) unsigned NOT NULL,
  `case_code` varchar(30) NOT NULL,
  `order_no` varchar(60) DEFAULT NULL,
  `buyer_name` varchar(191) NOT NULL,
  `reason` varchar(191) NOT NULL,
  `resolution` varchar(40) NOT NULL DEFAULT 'Replacement',
  `status` varchar(40) NOT NULL DEFAULT 'Pending',
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `owner_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecom_crm_returns_business_id_index` (`business_id`),
  KEY `ecom_crm_returns_case_code_index` (`case_code`),
  KEY `ecom_crm_returns_owner_id_index` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
