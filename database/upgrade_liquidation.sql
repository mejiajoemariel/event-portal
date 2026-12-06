-- Liquidation reports and the Secretary position. Only needed if you cannot use System upgrade in the app.
-- Safe to run once. Skip any line that says the table already exists.
ALTER TABLE positions MODIFY position ENUM('governor','vice_president','treasurer','auditor','secretary','class_officer','class_treasurer') NOT NULL;

CREATE TABLE IF NOT EXISTS liquidation_reports (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id    INT UNSIGNED NOT NULL,
  status        ENUM('draft','submitted','returned','approved') NOT NULL DEFAULT 'draft',
  revision      INT UNSIGNED NOT NULL DEFAULT 1,
  prepared_by   INT UNSIGNED NOT NULL,
  note          VARCHAR(255) NULL,
  total         DECIMAL(10,2) NULL,
  submitted_at  DATETIME NULL,
  audited_by    INT UNSIGNED NULL,
  audited_at    DATETIME NULL,
  audit_remarks VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL,
  UNIQUE KEY uq_liq_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS liquidation_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_id     INT UNSIGNED NOT NULL,
  item_date     DATE NOT NULL,
  store_name    VARCHAR(120) NULL,
  invoice_no    VARCHAR(40) NULL,
  description   VARCHAR(160) NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  attachment_id INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL,
  KEY idx_liq_item_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If you installed the earlier liquidation version, add the store name and invoice number columns:
ALTER TABLE liquidation_items ADD COLUMN IF NOT EXISTS store_name VARCHAR(120) NULL AFTER item_date, ADD COLUMN IF NOT EXISTS invoice_no VARCHAR(40) NULL AFTER store_name;
