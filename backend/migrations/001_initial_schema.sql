-- Startup Jigawa Digital Innovation Center
-- Migration 001: Initial Normalized MySQL Schema
-- Compatible with MySQL 8.0+ and MariaDB 10.6+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- 1. RBAC & Authentication
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` CHAR(36) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `refresh_tokens` (
  `id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `revoked_at` TIMESTAMP NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rt_token_hash` (`token_hash`),
  KEY `idx_rt_user_expires` (`user_id`, `expires_at`),
  CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` CHAR(36) NULL,
  `user_email` VARCHAR(191) NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(80) NOT NULL,
  `entity_id` VARCHAR(80) NULL,
  `details_json` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rate_limits` (
  `rate_key` VARCHAR(191) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rate_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Media Assets
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `media` (
  `id` CHAR(36) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `folder` VARCHAR(80) NOT NULL DEFAULT 'general',
  `mime_type` VARCHAR(100) NOT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL,
  `storage_path` VARCHAR(500) NOT NULL,
  `public_url` VARCHAR(500) NOT NULL,
  `alt_text` VARCHAR(255) NULL,
  `caption` VARCHAR(500) NULL,
  `uploaded_by` CHAR(36) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_media_folder` (`folder`),
  KEY `idx_media_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_media_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Pages & Navigation & Site Settings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pages` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `meta_title` VARCHAR(200) NULL,
  `meta_description` VARCHAR(500) NULL,
  `status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `author_id` CHAR(36) NULL,
  `reviewed_by` CHAR(36) NULL,
  `approved_by` CHAR(36) NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `next_review_date` DATE NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`),
  KEY `idx_pages_status` (`status`),
  CONSTRAINT `fk_pages_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_sections` (
  `id` CHAR(36) NOT NULL,
  `page_id` CHAR(36) NOT NULL,
  `section_key` VARCHAR(100) NOT NULL,
  `heading` VARCHAR(255) NULL,
  `subheading` VARCHAR(500) NULL,
  `body` MEDIUMTEXT NULL,
  `data_json` JSON NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_page_section_key` (`page_id`, `section_key`),
  CONSTRAINT `fk_ps_page` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` JSON NOT NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` CHAR(36) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `navigation_items` (
  `id` CHAR(36) NOT NULL,
  `location` ENUM('HEADER','FOOTER_ABOUT','FOOTER_PROGRAMS','FOOTER_INNOVATION','FOOTER_LEGAL') NOT NULL DEFAULT 'HEADER',
  `parent_id` CHAR(36) NULL,
  `label` VARCHAR(120) NOT NULL,
  `href` VARCHAR(255) NOT NULL,
  `description` VARCHAR(255) NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_nav_location` (`location`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Core Institutional Content Modules
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `programs` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `summary` TEXT NOT NULL,
  `description` MEDIUMTEXT NULL,
  `category` VARCHAR(120) NOT NULL,
  `delivery_mode` ENUM('PHYSICAL','VIRTUAL','HYBRID') NOT NULL DEFAULT 'HYBRID',
  `location` VARCHAR(200) NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `deadline` DATE NULL,
  `program_status` ENUM('UPCOMING','OPEN','CLOSED','ONGOING','COMPLETED') NOT NULL DEFAULT 'UPCOMING',
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `target_audience` TEXT NULL,
  `eligibility` TEXT NULL,
  `cover_image_url` VARCHAR(500) NULL,
  `application_url` VARCHAR(500) NULL,
  `outcomes_json` JSON NULL,
  `author_id` CHAR(36) NULL,
  `approved_by` CHAR(36) NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `next_review_date` DATE NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_programs_slug` (`slug`),
  KEY `idx_programs_status` (`editorial_status`, `program_status`),
  KEY `idx_programs_featured` (`featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opportunities` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `summary` TEXT NOT NULL,
  `type` ENUM('BOOTCAMP','FELLOWSHIP','INTERNSHIP','TRAINING','COMPETITION','CALL','EVENT','JOB','SCHOLARSHIP','GRANT') NOT NULL DEFAULT 'TRAINING',
  `opportunity_status` ENUM('UPCOMING','OPEN','CLOSED') NOT NULL DEFAULT 'UPCOMING',
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `deadline` DATE NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `location` VARCHAR(200) NULL,
  `application_url` VARCHAR(500) NULL,
  `program_id` CHAR(36) NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `eligibility` TEXT NULL,
  `author_id` CHAR(36) NULL,
  `approved_by` CHAR(36) NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_opportunities_slug` (`slug`),
  KEY `idx_opps_status` (`editorial_status`, `opportunity_status`),
  CONSTRAINT `fk_opps_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `labs` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `tagline` VARCHAR(300) NOT NULL,
  `description` MEDIUMTEXT NOT NULL,
  `focus_areas_json` JSON NULL,
  `capabilities_json` JSON NULL,
  `lead_name` VARCHAR(150) NULL,
  `lead_title` VARCHAR(150) NULL,
  `icon_name` VARCHAR(60) NULL,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_labs_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `tagline` VARCHAR(300) NOT NULL,
  `description` MEDIUMTEXT NOT NULL,
  `product_status` ENUM('CONCEPT','RESEARCH','PROTOTYPE','PILOT','LIVE','PAUSED') NOT NULL DEFAULT 'CONCEPT',
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `target_users` VARCHAR(255) NULL,
  `lab_id` CHAR(36) NULL,
  `external_url` VARCHAR(500) NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_lab` (`lab_id`),
  CONSTRAINT `fk_products_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sectors` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `tagline` VARCHAR(300) NOT NULL,
  `overview` MEDIUMTEXT NOT NULL,
  `challenges_json` JSON NULL,
  `initiatives_json` JSON NULL,
  `beneficiaries_json` JSON NULL,
  `icon_name` VARCHAR(60) NULL,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sectors_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `impact_metrics` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `numeric_value` DECIMAL(15,2) NULL,
  `display_value` VARCHAR(80) NOT NULL,
  `unit` VARCHAR(80) NOT NULL,
  `definition` TEXT NULL,
  `reporting_period_start` DATE NULL,
  `reporting_period_end` DATE NULL,
  `source_reference` VARCHAR(255) NULL,
  `verification_status` ENUM('UNVERIFIED','PENDING','VERIFIED','SUPERSEDED') NOT NULL DEFAULT 'PENDING',
  `public_visibility` TINYINT(1) NOT NULL DEFAULT 0,
  `display_order` INT NOT NULL DEFAULT 0,
  `verified_by` CHAR(36) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_metrics_public` (`verification_status`, `public_visibility`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `impact_stories` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `summary` TEXT NOT NULL,
  `challenge` TEXT NOT NULL,
  `intervention` TEXT NOT NULL,
  `participants` VARCHAR(255) NOT NULL,
  `solution` TEXT NOT NULL,
  `outcome` TEXT NOT NULL,
  `evidence_reference` VARCHAR(255) NULL,
  `program_name` VARCHAR(200) NULL,
  `cover_image_url` VARCHAR(500) NULL,
  `consent_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stories_slug` (`slug`),
  KEY `idx_stories_status` (`editorial_status`, `featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partners` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `logo_url` VARCHAR(500) NULL,
  `website_url` VARCHAR(500) NULL,
  `category` VARCHAR(100) NOT NULL,
  `public_relationship_label` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `internal_status` ENUM('PROPOSED','INFORMAL','MOU_PENDING','ACTIVE_MOU','CONTRACT','PAST') NOT NULL DEFAULT 'PROPOSED',
  `logo_permission_confirmed` TINYINT(1) NOT NULL DEFAULT 0,
  `public_visibility` TINYINT(1) NOT NULL DEFAULT 0,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_partners_slug` (`slug`),
  KEY `idx_partners_public` (`editorial_status`, `public_visibility`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `publications` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `summary` TEXT NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `authors_json` JSON NOT NULL,
  `published_date` DATE NULL,
  `cover_image_url` VARCHAR(500) NULL,
  `file_url` VARCHAR(500) NULL,
  `file_size_bytes` BIGINT UNSIGNED NULL,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_publications_slug` (`slug`),
  KEY `idx_publications_status` (`editorial_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `excerpt` TEXT NOT NULL,
  `content` MEDIUMTEXT NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `cover_image_url` VARCHAR(500) NULL,
  `author_name` VARCHAR(150) NOT NULL,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `read_time_minutes` INT UNSIGNED NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `idx_posts_status` (`editorial_status`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `events` (
  `id` CHAR(36) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `summary` TEXT NOT NULL,
  `description` MEDIUMTEXT NULL,
  `type` VARCHAR(100) NOT NULL,
  `venue` VARCHAR(255) NULL,
  `mode` ENUM('PHYSICAL','VIRTUAL','HYBRID') NOT NULL DEFAULT 'PHYSICAL',
  `start_date_time` DATETIME NOT NULL,
  `end_date_time` DATETIME NULL,
  `registration_url` VARCHAR(500) NULL,
  `capacity` INT UNSIGNED NULL,
  `event_status` ENUM('UPCOMING','HAPPENING_NOW','COMPLETED','CANCELLED','POSTPONED') NOT NULL DEFAULT 'UPCOMING',
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `speakers_json` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_events_slug` (`slug`),
  KEY `idx_events_status` (`editorial_status`, `start_date_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_members` (
  `id` CHAR(36) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `role` VARCHAR(200) NOT NULL,
  `department` VARCHAR(120) NULL,
  `bio` TEXT NOT NULL,
  `profile_pic_url` VARCHAR(500) NULL,
  `contact_email` VARCHAR(191) NULL,
  `linkedin_url` VARCHAR(500) NULL,
  `twitter_url` VARCHAR(500) NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `editorial_status` ENUM('DRAFT','REVIEW','APPROVED','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_team_order` (`editorial_status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. Enquiries & Newsletter
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` CHAR(36) NOT NULL,
  `type` ENUM('GENERAL','PARTNERSHIP','PROGRAM','MEDIA','TECHNOLOGY') NOT NULL DEFAULT 'GENERAL',
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `organization` VARCHAR(200) NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `consent_given` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('NEW','IN_REVIEW','REPLIED','ARCHIVED') NOT NULL DEFAULT 'NEW',
  `assigned_to` CHAR(36) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` CHAR(36) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `consent_given` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('ACTIVE','UNSUBSCRIBED') NOT NULL DEFAULT 'ACTIVE',
  `subscribed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

