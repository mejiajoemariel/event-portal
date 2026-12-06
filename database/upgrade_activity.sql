-- Site activity counters. Only needed if you cannot use System upgrade in the app.
ALTER TABLE users ADD COLUMN last_seen DATETIME NULL AFTER last_login;

CREATE TABLE IF NOT EXISTS visit_stats (
  day         DATE NOT NULL PRIMARY KEY,
  views       INT UNSIGNED NOT NULL DEFAULT 0,
  guest_views INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visit_users (
  day     DATE NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (day, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
