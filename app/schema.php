<?php
declare(strict_types=1);

// Database upgrade steps. Each step is safe to run more than once. Fresh installs get everything from database/schema.sql.

const DDL_POSITIONS = "CREATE TABLE positions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  term_id     INT UNSIGNED NOT NULL,
  student_id  INT UNSIGNED NOT NULL,
  position    ENUM('governor','vice_president','treasurer','auditor','secretary','class_officer','class_treasurer') NOT NULL,
  section     VARCHAR(40) NULL,
  assigned_by INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pos_student (term_id, student_id),
  KEY idx_pos_role (term_id, position, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_BATCHES = "CREATE TABLE collection_batches (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_MARKS = "CREATE TABLE collection_marks (
  batch_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  other_amount  DECIMAL(10,2) NULL,
  marked_at     DATETIME NOT NULL,
  PRIMARY KEY (batch_id, enrollment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_ATT_SHEETS = "CREATE TABLE attendance_sheets (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_ATT_MARKS = "CREATE TABLE attendance_marks (
  sheet_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  status        ENUM('present','late','excused','absent') NOT NULL,
  note          VARCHAR(160) NULL,
  marked_by     INT UNSIGNED NOT NULL,
  marked_at     DATETIME NOT NULL,
  PRIMARY KEY (sheet_id, enrollment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_ACTIVITIES = "CREATE TABLE event_activities (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id    INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  starts_at   DATETIME NOT NULL,
  venue       VARCHAR(120) NOT NULL,
  created_by  INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL,
  KEY idx_act_event (event_id, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_ATT_DISPUTES = "CREATE TABLE attendance_disputes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_USER_TOKENS = "CREATE TABLE user_tokens (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  purpose     ENUM('reset','verify') NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  email       VARCHAR(190) NULL,
  created_at  DATETIME NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  ip          VARCHAR(45) NULL,
  UNIQUE KEY uq_token (token_hash),
  KEY idx_token_user (user_id, purpose, created_at),
  KEY idx_token_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_LIQ_REPORTS = "CREATE TABLE liquidation_reports (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_LIQ_ITEMS = "CREATE TABLE liquidation_items (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const DDL_NOTIFICATIONS = "CREATE TABLE notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

function table_exists(string $t): bool
{
    return (bool)q('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$t])->fetch();
}

function col_exists(string $t, string $c): bool
{
    return (bool)q('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$t, $c])->fetch();
}

/** @return array<string, array{0:string,1:callable,2:callable}> key => [label, isDone, apply] */
function schema_steps(): array
{
    return [
        'phase5_columns' => ['Disbursement workflow columns', static fn() => phase5_missing() === [], static function () {
            foreach (phase5_missing() as $col) {
                q('ALTER TABLE disbursement_requests ADD COLUMN `' . $col . '` ' . PHASE5_COLUMNS[$col]);
            }
        }],
        'positions' => ['Student officer positions', static fn() => table_exists('positions'), static fn() => db()->exec(DDL_POSITIONS)],
        'pos_secretary' => ['Secretary position', static fn() => !table_exists('positions') || position_has_secretary(), static function () {
            q("ALTER TABLE positions MODIFY position ENUM('governor','vice_president','treasurer','auditor','secretary','class_officer','class_treasurer') NOT NULL");
        }],
        'liq_reports' => ['Liquidation reports', static fn() => table_exists('liquidation_reports'), static fn() => db()->exec(DDL_LIQ_REPORTS)],
        'liq_items' => ['Liquidation report items', static fn() => table_exists('liquidation_items'), static fn() => db()->exec(DDL_LIQ_ITEMS)],
        'liq_item_details' => ['Liquidation lines: store name and invoice number', static fn() => !table_exists('liquidation_items') || col_exists('liquidation_items', 'invoice_no'), static function () {
            q("ALTER TABLE liquidation_items ADD COLUMN store_name VARCHAR(120) NULL AFTER item_date, ADD COLUMN invoice_no VARCHAR(40) NULL AFTER store_name");
        }],
        'visit_stats' => ['Site activity counters', static fn() => table_exists('visit_stats') && table_exists('visit_users') && col_exists('users', 'last_seen'), static function () {
            db()->exec("CREATE TABLE IF NOT EXISTS visit_stats (day DATE NOT NULL PRIMARY KEY, views INT UNSIGNED NOT NULL DEFAULT 0, guest_views INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            db()->exec("CREATE TABLE IF NOT EXISTS visit_users (day DATE NOT NULL, user_id INT UNSIGNED NOT NULL, PRIMARY KEY (day, user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (!col_exists('users', 'last_seen')) {
                db()->exec('ALTER TABLE users ADD COLUMN last_seen DATETIME NULL AFTER last_login');
            }
        }],
        'notifications' => ['Notifications (bell)', static fn() => table_exists('notifications'), static fn() => db()->exec(DDL_NOTIFICATIONS)],
        'batches' => ['Collection sheets', static fn() => table_exists('collection_batches'), static fn() => db()->exec(DDL_BATCHES)],
        'marks' => ['Collection sheet ticks', static fn() => table_exists('collection_marks'), static fn() => db()->exec(DDL_MARKS)],
        'payments_batch' => ['Link payments to collection sheets', static fn() => col_exists('payments', 'batch_id'), static function () {
            q('ALTER TABLE payments ADD COLUMN batch_id INT UNSIGNED NULL');
            q('ALTER TABLE payments ADD KEY idx_pay_batch (batch_id)');
        }],
        'att_sheets' => ['Attendance sheets', static fn() => table_exists('attendance_sheets'), static fn() => db()->exec(DDL_ATT_SHEETS)],
        'att_marks' => ['Attendance marks', static fn() => table_exists('attendance_marks'), static fn() => db()->exec(DDL_ATT_MARKS)],
        'activities' => ['Activities under events (attendance per activity)', static fn() => table_exists('event_activities'), static fn() => db()->exec(DDL_ACTIVITIES)],
        'att_sheet_activity' => ['Attendance per activity: 20-minute window and group photo', static fn() => !table_exists('attendance_sheets') || col_exists('attendance_sheets', 'activity_id'), static function () {
            db()->exec("ALTER TABLE attendance_sheets ADD COLUMN activity_id INT UNSIGNED NOT NULL DEFAULT 0 AFTER event_id, ADD COLUMN closes_at DATETIME NULL,
                        ADD COLUMN auto_closed TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN photo_path VARCHAR(80) NULL, ADD COLUMN photo_at DATETIME NULL,
                        DROP INDEX uq_att_sheet, ADD UNIQUE KEY uq_att_sheet (event_id, activity_id, section)");
        }],
        'att_disputes' => ['Attendance disputes (students report a wrong mark)', static fn() => table_exists('attendance_disputes'), static fn() => db()->exec(DDL_ATT_DISPUTES)],
        'user_email' => ['Email on accounts (for password reset)', static fn() => col_exists('users', 'email'), static function () {
            db()->exec('ALTER TABLE users ADD COLUMN email VARCHAR(190) NULL AFTER section, ADD COLUMN email_verified_at DATETIME NULL AFTER email, ADD KEY idx_user_email (email)');
        }],
        'user_tokens' => ['Password reset and email verification links', static fn() => table_exists('user_tokens'), static fn() => db()->exec(DDL_USER_TOKENS)],
        'turnover_setting' => ['Turnover setting', static fn() => (bool)q("SELECT 1 FROM settings WHERE key_name = 'require_turnover'")->fetch(),
            static fn() => q("INSERT IGNORE INTO settings (key_name, value) VALUES ('require_turnover', '1')")],
    ];
}

function pending_steps(): array
{
    $out = [];
    foreach (schema_steps() as $k => [$label, $done]) {
        if (!$done()) {
            $out[$k] = $label;
        }
    }
    return $out;
}

function position_has_secretary(): bool
{
    $r = q("SELECT column_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'positions' AND column_name = 'position'")->fetch();
    return $r && str_contains((string)$r['column_type'], "'secretary'");
}

/** True when liquidation reports and the Secretary position are available. */
function liq_ready(): bool
{
    static $ok = null;
    return $ok ??= table_exists('liquidation_reports') && table_exists('liquidation_items') && col_exists('liquidation_items', 'invoice_no') && table_exists('positions') && position_has_secretary();
}

function phase6_ready(): bool
{
    static $ok = null;
    return $ok ??= table_exists('positions') && table_exists('collection_batches') && table_exists('collection_marks') && col_exists('payments', 'batch_id');
}

function att_ready(): bool
{
    static $ok = null;
    return $ok ??= table_exists('attendance_sheets') && table_exists('attendance_marks') && col_exists('attendance_sheets', 'activity_id')
        && table_exists('event_activities') && table_exists('attendance_disputes');
}
