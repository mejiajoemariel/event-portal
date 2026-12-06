-- Optional manual alternative to the in-app "System upgrade" page (admin home page).
-- Run this ONLY if the page cannot apply the update, and only once.
-- If you installed with the Phase 5 (or newer) schema.sql, you do not need it.
ALTER TABLE disbursement_requests
  ADD COLUMN kind ENUM('advance','reimbursement') NOT NULL DEFAULT 'advance',
  ADD COLUMN liquidated_amount DECIMAL(10,2) NULL,
  ADD COLUMN liquidated_by INT UNSIGNED NULL,
  ADD COLUMN liquidation_note VARCHAR(255) NULL,
  ADD COLUMN returned_at DATETIME NULL,
  ADD COLUMN rejected_reason VARCHAR(255) NULL,
  ADD COLUMN rejected_by INT UNSIGNED NULL,
  ADD COLUMN rejected_at DATETIME NULL,
  ADD COLUMN flagged_at DATETIME NULL,
  ADD COLUMN flagged_by INT UNSIGNED NULL,
  ADD COLUMN flag_note VARCHAR(255) NULL;
