-- Saliheen & Associates — one-file deployment import (fresh database).
-- Run schema, catalogue seed and default settings in the correct order.
-- Usage: import this file, then run: php db/seeds/2026-11-15-service-catalog.php
--        and php setup/create-admin.php. Do NOT run db/migrations afterwards.

-- Saliheen & Associates client service portal
-- Schema for MySQL 8.0+ / MariaDB 10.6+
-- Run once against the database configured in backend/config.local.php.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS companies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(190) NOT NULL,
  business_type VARCHAR(80) NOT NULL,
  country VARCHAR(100) NOT NULL,
  contact_email VARCHAR(190) DEFAULT NULL,
  contact_phone VARCHAR(40) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_companies_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED DEFAULT NULL,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) DEFAULT NULL,
  auth_provider ENUM('email','google','apple') NOT NULL DEFAULT 'email',
  role ENUM('client','admin') NOT NULL DEFAULT 'client',
  company_role ENUM('admin','member') NOT NULL DEFAULT 'admin',
  designation VARCHAR(120) DEFAULT NULL,
  country VARCHAR(100) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  whatsapp VARCHAR(40) DEFAULT NULL,
  avatar_path VARCHAR(255) DEFAULT NULL,
  email_verified_at DATETIME DEFAULT NULL,
  notifications_seen_at DATETIME DEFAULT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_users_email (email),
  KEY idx_users_company (company_id),
  KEY idx_users_role (role),
  CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'i-scale',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_services_slug (slug),
  KEY idx_services_status_order (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_features (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id INT UNSIGNED NOT NULL,
  feature VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_features_service (service_id, sort_order),
  CONSTRAINT fk_features_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  package_id INT UNSIGNED DEFAULT NULL,
  request_description TEXT DEFAULT NULL,
  status ENUM('pending','under_review','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  assigned_to VARCHAR(160) DEFAULT NULL,
  info_requested_at DATETIME DEFAULT NULL,
  admin_notes TEXT DEFAULT NULL,
  reviewed_by INT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_requests_status (status, created_at),
  KEY idx_requests_company (company_id),
  KEY idx_requests_service (service_id),
  CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_requests_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_requests_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE RESTRICT,
  CONSTRAINT fk_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  request_id INT UNSIGNED DEFAULT NULL,
  request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  activation_date DATETIME DEFAULT NULL,
  assigned_staff VARCHAR(160) DEFAULT NULL,
  admin_notes TEXT DEFAULT NULL,
  progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','pending_approval','under_review','inactive') NOT NULL DEFAULT 'pending_approval',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_company_service (company_id, service_id),
  KEY idx_client_services_user (user_id),
  KEY idx_client_services_status (status),
  CONSTRAINT fk_client_services_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_client_services_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_client_services_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE RESTRICT,
  CONSTRAINT fk_client_services_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  provider ENUM('google','apple') NOT NULL,
  provider_user_id VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_oauth_provider_sub (provider, provider_user_id),
  KEY idx_oauth_user (user_id),
  CONSTRAINT fk_oauth_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('verify','reset') NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tokens_hash (token_hash),
  KEY idx_tokens_user_type (user_id, type),
  CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_states (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  state_hash CHAR(64) NOT NULL,
  provider ENUM('google','apple') NOT NULL,
  nonce VARCHAR(64) NOT NULL,
  verifier VARCHAR(128) NOT NULL,
  service_id INT UNSIGNED DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_oauth_state (state_hash),
  KEY idx_oauth_state_expiry (expires_at),
  CONSTRAINT fk_oauth_state_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_selections (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash CHAR(64) NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_selection_token (token_hash),
  KEY idx_selection_expiry (expires_at),
  CONSTRAINT fk_selection_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE,
  CONSTRAINT fk_selection_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id INT UNSIGNED DEFAULT NULL,
  event VARCHAR(80) NOT NULL,
  subject_type VARCHAR(40) DEFAULT NULL,
  subject_id INT UNSIGNED DEFAULT NULL,
  meta JSON DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_event (event, created_at),
  KEY idx_audit_actor (actor_user_id),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  action VARCHAR(60) NOT NULL,
  identifier VARCHAR(190) NOT NULL,
  window_start DATETIME NOT NULL,
  count INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_rate_window (action, identifier, window_start),
  KEY idx_rate_cleanup (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_contents (
  service_id INT UNSIGNED NOT NULL,
  public_title VARCHAR(160) NOT NULL DEFAULT '',
  tagline VARCHAR(180) NOT NULL DEFAULT '',
  overview TEXT NOT NULL,
  scope TEXT NOT NULL,
  deliverables TEXT NOT NULL,
  benefits TEXT NOT NULL,
  process TEXT NOT NULL,
  consultation_fee DECIMAL(12,2) DEFAULT NULL,
  fee_note VARCHAR(255) DEFAULT NULL,
  published TINYINT(1) NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (service_id),
  CONSTRAINT fk_service_contents_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_faqs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id INT UNSIGNED NOT NULL,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_service_faq (service_id, question),
  KEY idx_faq_service (service_id, sort_order),
  CONSTRAINT fk_service_faqs_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_packages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  price DECIMAL(12,2) DEFAULT NULL,
  billing_cycle ENUM('one_time','monthly','custom') NOT NULL DEFAULT 'one_time',
  features TEXT DEFAULT NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_service_package (service_id, name),
  KEY idx_packages_service (service_id, sort_order),
  CONSTRAINT fk_service_packages_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_request_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED DEFAULT NULL,
  author_role ENUM('client','admin','system') NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_request_messages (request_id, created_at),
  CONSTRAINT fk_request_messages_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_request_messages_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_request_documents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED DEFAULT NULL,
  uploaded_by_role ENUM('client','admin') NOT NULL,
  original_name VARCHAR(190) NOT NULL,
  stored_name VARCHAR(190) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_document_stored (stored_name),
  KEY idx_documents_request (request_id, created_at),
  CONSTRAINT fk_request_documents_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_request_documents_user FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NOT NULL,
  request_id INT UNSIGNED DEFAULT NULL,
  package_id INT UNSIGNED DEFAULT NULL,
  kind ENUM('consultation','package','advance','custom_quote','recurring') NOT NULL DEFAULT 'package',
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  status ENUM('draft','sent','awaiting_verification','paid','void') NOT NULL DEFAULT 'sent',
  due_date DATE DEFAULT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_invoices_company (company_id, status),
  KEY idx_invoices_request (request_id),
  CONSTRAINT fk_invoices_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_invoices_request FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE SET NULL,
  CONSTRAINT fk_invoices_package FOREIGN KEY (package_id) REFERENCES service_packages (id) ON DELETE SET NULL,
  CONSTRAINT fk_invoices_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  method ENUM('bkash','bank','sslcommerz') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  payer_reference VARCHAR(160) DEFAULT NULL,
  transaction_ref VARCHAR(120) DEFAULT NULL,
  note TEXT DEFAULT NULL,
  status ENUM('initiated','submitted','verified','rejected','failed') NOT NULL DEFAULT 'submitted',
  gateway_tran_id VARCHAR(80) DEFAULT NULL,
  gateway_val_id VARCHAR(120) DEFAULT NULL,
  gateway_payload MEDIUMTEXT DEFAULT NULL,
  verified_by INT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_gateway_tran (gateway_tran_id),
  KEY idx_payments_invoice (invoice_id, status),
  KEY idx_payments_company (company_id, created_at),
  CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Service catalogue
-- Service catalogue. Safe to re-run; features for the eight core services are replaced.

INSERT INTO services (id, slug, name, description, icon, status, sort_order) VALUES
(1, 'legal-matters', 'Legal Matters',
 'Professional legal assistance and advisory support for business-related legal matters.',
 'i-scale', 'active', 1),
(2, 'corporate-governance', 'Corporate Governance',
 'Structured corporate governance and secretarial support to help businesses maintain organised corporate records and governance practices.',
 'i-bank', 'active', 2),
(3, 'compliance-management', 'Compliance Management',
 'Organised compliance supervision to help businesses monitor important regulatory and corporate obligations.',
 'i-shield', 'active', 3),
(4, 'cyber-governance', 'Cyber Governance',
 'Practical legal cyber risk and data protection governance support for businesses.',
 'i-lock', 'active', 4),
(5, 'labor-hr-governance', 'Labor & HR Governance',
 'Legal support for employment documentation, workplace policies and labour law governance.',
 'i-briefcase', 'active', 5),
(6, 'board-decision-support', 'Board Decision Support',
 'Legal risk insights and decision-support documentation to help directors and boards make informed decisions.',
 'i-check', 'active', 6),
(7, 'disciplinary-adr', 'Disciplinary & ADR',
 'Structured support for domestic inquiries, disciplinary proceedings and alternative dispute resolution.',
 'i-gavel', 'active', 7),
(8, 'legal-financial-advisory', 'Legal & Financial Advisory',
 'Legal and financial documentation support for business transactions, investment-related matters and corporate obligations.',
 'i-chart', 'active', 8)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  description = VALUES(description),
  icon = VALUES(icon),
  status = VALUES(status),
  sort_order = VALUES(sort_order);

DELETE FROM service_features WHERE service_id BETWEEN 1 AND 8;

INSERT INTO service_features (service_id, feature, sort_order) VALUES
(1, 'Legal matter assessment.', 1),
(1, 'Legal advisory requests.', 2),
(1, 'Legal documentation support.', 3),
(1, 'Matter progress tracking.', 4),
(1, 'Supporting document submission.', 5),
(1, 'Communication with assigned legal professionals.', 6),

(2, 'Board meeting management.', 1),
(2, 'AGM preparation.', 2),
(2, 'Meeting notices and agendas.', 3),
(2, 'Board minutes and resolutions.', 4),
(2, 'Statutory registers.', 5),
(2, 'Annual return tracking.', 6),
(2, 'Corporate governance calendar.', 7),

(3, 'Income tax compliance tracking.', 1),
(3, 'VAT compliance.', 2),
(3, 'Customs compliance.', 3),
(3, 'Licence renewal tracking.', 4),
(3, 'Regulatory obligation management.', 5),
(3, 'Quarterly compliance reports.', 6),
(3, 'Compliance calendar and reminders.', 7),

(4, 'Legal cyber risk assessment.', 1),
(4, 'Data protection policies.', 2),
(4, 'Incident response protocols.', 3),
(4, 'Vendor contract review.', 4),
(4, 'Cyber risk register.', 5),
(4, 'Risk mitigation tracking.', 6),

(5, 'Employment contracts.', 1),
(5, 'HR policies.', 2),
(5, 'Labour compliance audits.', 3),
(5, 'Termination advisory records.', 4),
(5, 'Employment documentation.', 5),
(5, 'Disciplinary support.', 6),

(6, 'Board decision requests.', 1),
(6, 'Short legal risk notes.', 2),
(6, 'Legal opinions.', 3),
(6, 'Supporting document management.', 4),
(6, 'Review and approval workflow.', 5),
(6, 'Decision history.', 6),

(7, 'Domestic inquiries.', 1),
(7, 'Disciplinary proceedings.', 2),
(7, 'Mediation.', 3),
(7, 'Arbitration.', 4),
(7, 'Hearing schedules.', 5),
(7, 'Supporting documents.', 6),
(7, 'Case progress tracking.', 7),

(8, 'Tax planning support.', 1),
(8, 'Financing documents.', 2),
(8, 'Foreign investment documentation.', 3),
(8, 'Cross-border payment documentation.', 4),
(8, 'Due diligence.', 5),
(8, 'Directors'' duties.', 6),
(8, 'Anti-money laundering policies.', 7);

-- Default website settings
-- Initial Google Calendar appointment schedule for the public booking page.
-- INSERT IGNORE keeps any value already saved from Admin > Website Settings.
INSERT IGNORE INTO settings (setting_key, setting_value, updated_by) VALUES
  ('booking_calendar_url', 'https://calendar.app.google/Mq8JYby2Ggjx9QKDA', NULL),
  ('booking_enabled', '1', NULL);
