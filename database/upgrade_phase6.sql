-- Phase 6 update (student officers + collection sheets). Prefer the in-app "System upgrade" page.
-- Run once in phpMyAdmin on a database that already has Phase 5. If a statement says the column/table
-- already exists, skip it.
CREATE TABLE positions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  term_id     INT UNSIGNED NOT NULL,
  student_id  INT UNSIGNED NOT NULL,
  position    ENUM('governor','vice_president','treasurer','auditor','class_officer','class_treasurer') NOT NULL,
  section     VARCHAR(40) NULL,
  assigned_by INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pos_student (term_id, student_id),
  KEY idx_pos_role (term_id, position, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collection_batches (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  batch_no       VARCHAR(20) NOT NULL,
  term_id        INT UNSIGNED NOT NULL,
  event_id       INT UNSIGNED NOT NULL,
  installment_id INT UNSIGNED NOT NULL,
  section        VARCHAR(40) NOT NULL,
  status         ENUM('draft','submitted','received','discarded') NOT NULL DEFAULT 'draft',
  opened_by      INT UNSIGNED NOT NULL,
  opened_at      DATETIME NOT NULL,
  counted_cash   DECIMAL(10,2) NULL,
  total          DECIMAL(10,2) NULL,
  student_count  INT UNSIGNED NULL,
  submitted_at   DATETIME NULL,
  received_by    INT UNSIGNED NULL,
  received_at    DATETIME NULL,
  received_cash  DECIMAL(10,2) NULL,
  variance_note  VARCHAR(255) NULL,
  active_key     VARCHAR(80) NULL,
  UNIQUE KEY uq_batch_no (batch_no),
  UNIQUE KEY uq_batch_active (active_key),
  KEY idx_batch_ev (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collection_marks (
  batch_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  other_amount  DECIMAL(10,2) NULL,
  marked_at     DATETIME NOT NULL,
  PRIMARY KEY (batch_id, enrollment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE payments ADD COLUMN batch_id INT UNSIGNED NULL;
ALTER TABLE payments ADD KEY idx_pay_batch (batch_id);
INSERT IGNORE INTO settings (key_name, value) VALUES ('require_turnover', '1');
