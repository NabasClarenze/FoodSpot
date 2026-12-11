CREATE DATABASE IF NOT EXISTS foodspot
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE foodspot;

CREATE TABLE IF NOT EXISTS admins (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admins (email, password_hash)
VALUES ('admin@gmail.com', '$2y$10$vw8pC9NuwgfWX.HTAzD7v.OVrE9UBIlZh7Cr9AA61emJseyGKEzbm')
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

CREATE TABLE IF NOT EXISTS user_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  role ENUM('customer', 'community', 'development', 'adviser') NOT NULL,
  account_status VARCHAR(20) NOT NULL DEFAULT 'active',
  account_status_reason VARCHAR(1000) DEFAULT NULL,
  suspended_from DATETIME DEFAULT NULL,
  suspended_until DATETIME DEFAULT NULL,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_accounts_email (email),
  KEY idx_user_accounts_role (role),
  KEY idx_user_accounts_account_status (account_status),
  KEY idx_user_accounts_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vendors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) DEFAULT NULL,
  password_hash VARCHAR(255) DEFAULT NULL,
  business_name VARCHAR(150) NOT NULL,
  category VARCHAR(80) NOT NULL,
  location VARCHAR(120) NOT NULL,
  address VARCHAR(255) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  opening_hours VARCHAR(120) DEFAULT NULL,
  image_url VARCHAR(500) DEFAULT NULL,
  status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  account_status VARCHAR(20) NOT NULL DEFAULT 'active',
  account_status_reason VARCHAR(1000) DEFAULT NULL,
  suspended_from DATETIME DEFAULT NULL,
  suspended_until DATETIME DEFAULT NULL,
  store_disabled_at TIMESTAMP NULL DEFAULT NULL,
  store_disabled_reason VARCHAR(1000) DEFAULT NULL,
  store_deleted_at TIMESTAMP NULL DEFAULT NULL,
  rejection_reason VARCHAR(1000) DEFAULT NULL,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  verified_by BIGINT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vendors_email (email),
  KEY idx_vendors_status_name (status, business_name),
  KEY idx_vendors_category (category),
  KEY idx_vendors_location (location),
  KEY idx_vendors_account_status (account_status),
  KEY idx_vendors_store_deleted_at (store_deleted_at),
  KEY idx_vendors_deleted_at (deleted_at),
  CONSTRAINT fk_vendors_verified_by
    FOREIGN KEY (verified_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  vendor_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(1000) DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  verified_by BIGINT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_vendor_status_name (vendor_id, status, name),
  KEY idx_products_status (status),
  CONSTRAINT fk_products_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors (id) ON DELETE CASCADE,
  CONSTRAINT fk_products_verified_by
    FOREIGN KEY (verified_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_favorites (
  user_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, vendor_id),
  KEY idx_favorites_vendor (vendor_id),
  CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES user_accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS adviser_feedback (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  message VARCHAR(2000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_adviser_feedback_created (created_at),
  CONSTRAINT fk_adviser_feedback_user FOREIGN KEY (user_id) REFERENCES user_accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  vendor_id BIGINT UNSIGNED DEFAULT NULL,
  reported_user_id BIGINT UNSIGNED DEFAULT NULL,
  reporter_user_id BIGINT UNSIGNED DEFAULT NULL,
  reporter_vendor_id BIGINT UNSIGNED DEFAULT NULL,
  reporter_name VARCHAR(100) DEFAULT NULL,
  reporter_email VARCHAR(190) DEFAULT NULL,
  message VARCHAR(1000) NOT NULL,
  status ENUM('open', 'reviewed', 'resolved') NOT NULL DEFAULT 'open',
  moderation_status VARCHAR(32) NOT NULL DEFAULT 'pending',
  evidence_path VARCHAR(500) DEFAULT NULL,
  reviewed_by BIGINT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reports_status_created (status, created_at),
  KEY idx_reports_moderation_status (moderation_status, created_at),
  KEY idx_reports_vendor (vendor_id),
  KEY idx_reports_reported_user (reported_user_id),
  KEY idx_reports_reporter_user (reporter_user_id),
  KEY idx_reports_reporter_vendor (reporter_vendor_id),
  CONSTRAINT fk_reports_vendor
    FOREIGN KEY (vendor_id) REFERENCES vendors (id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_reported_user
    FOREIGN KEY (reported_user_id) REFERENCES user_accounts (id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_reviewed_by
    FOREIGN KEY (reviewed_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_report_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id BIGINT UNSIGNED NOT NULL,
  admin_id BIGINT UNSIGNED NOT NULL,
  note VARCHAR(2000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_admin_report_notes_report_created (report_id, created_at),
  CONSTRAINT fk_admin_report_notes_report
    FOREIGN KEY (report_id) REFERENCES community_reports (id) ON DELETE CASCADE,
  CONSTRAINT fk_admin_report_notes_admin
    FOREIGN KEY (admin_id) REFERENCES admins (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  recipient_type VARCHAR(16) NOT NULL,
  recipient_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_account_notifications_recipient (recipient_type, recipient_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
