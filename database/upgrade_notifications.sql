-- Notification bell. Only needed if you cannot use System upgrade in the app.

CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  for_role   VARCHAR(20) NULL,
  kind       VARCHAR(24) NOT NULL,
  ref_type   VARCHAR(16) NOT NULL,
  ref_id     INT UNSIGNED NOT NULL,
  title      VARCHAR(120) NOT NULL,
  body       VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  read_at    DATETIME NULL,
  KEY idx_notif_user (user_id, read_at, id),
  KEY idx_notif_ref (ref_type, ref_id, kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
