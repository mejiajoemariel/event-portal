-- Attendance update. Prefer the in-app System upgrade page. Run once in phpMyAdmin.
CREATE TABLE attendance_sheets (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  section       VARCHAR(40) NOT NULL,
  status        ENUM('open','closed') NOT NULL DEFAULT 'open',
  opened_by     INT UNSIGNED NOT NULL,
  opened_at     DATETIME NOT NULL,
  closed_by     INT UNSIGNED NULL,
  closed_at     DATETIME NULL,
  reopen_count  INT UNSIGNED NOT NULL DEFAULT 0,
  reopen_reason VARCHAR(255) NULL,
  UNIQUE KEY uq_att_sheet (event_id, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_marks (
  sheet_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  status        ENUM('present','late','excused','absent') NOT NULL,
  note          VARCHAR(160) NULL,
  marked_by     INT UNSIGNED NOT NULL,
  marked_at     DATETIME NOT NULL,
  PRIMARY KEY (sheet_id, enrollment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
