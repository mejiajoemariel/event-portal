-- Attendance per activity (only if you cannot use System upgrade in the portal).
-- Run once in phpMyAdmin on a database that already has attendance.
ALTER TABLE attendance_sheets ADD COLUMN activity_id INT UNSIGNED NOT NULL DEFAULT 0 AFTER event_id, ADD COLUMN closes_at DATETIME NULL,
  ADD COLUMN auto_closed TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN photo_path VARCHAR(80) NULL, ADD COLUMN photo_at DATETIME NULL,
  DROP INDEX uq_att_sheet, ADD UNIQUE KEY uq_att_sheet (event_id, activity_id, section);

CREATE TABLE event_activities (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id    INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  starts_at   DATETIME NOT NULL,
  venue       VARCHAR(120) NOT NULL,
  created_by  INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL,
  KEY idx_act_event (event_id, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_disputes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sheet_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  student_id    INT UNSIGNED NOT NULL,
  current_status VARCHAR(10) NULL,
  wanted        ENUM('present','late','excused','absent') NOT NULL,
  reason        VARCHAR(255) NOT NULL,
  status        ENUM('open','accepted','rejected') NOT NULL DEFAULT 'open',
  created_at    DATETIME NOT NULL,
  resolved_by   INT UNSIGNED NULL,
  resolved_at   DATETIME NULL,
  resolve_note  VARCHAR(255) NULL,
  UNIQUE KEY uq_dispute (sheet_id, enrollment_id),
  KEY idx_dispute_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
