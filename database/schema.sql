-- Event Contributions Portal: Phase 1 schema
-- Import in phpMyAdmin (select your empty database first, then Import).
-- Works on MySQL 5.7+/8 and MariaDB 10.3+. Money is DECIMAL(10,2) in pesos.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- System ----------
CREATE TABLE settings (
  key_name   VARCHAR(60)  NOT NULL PRIMARY KEY,
  value      VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE terms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  school_year VARCHAR(9)  NOT NULL,
  semester    VARCHAR(20) NOT NULL,
  is_current  TINYINT(1)  NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_term (school_year, semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- People and access ----------
CREATE TABLE students (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  student_no  VARCHAR(30)  NOT NULL,
  lastname    VARCHAR(80)  NOT NULL,
  firstname   VARCHAR(80)  NOT NULL,
  middlename  VARCHAR(80)  NOT NULL DEFAULT '',
  address     VARCHAR(255) NOT NULL DEFAULT '',
  course      VARCHAR(60)  NOT NULL,
  birthday    DATE NULL,
  photo_path  VARCHAR(255) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_no (student_no),
  KEY idx_name (lastname, firstname)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enrollments (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  student_id       INT UNSIGNED NOT NULL,
  term_id          INT UNSIGNED NOT NULL,
  section          VARCHAR(40) NOT NULL,
  status           ENUM('enrolled','withdrawn') NOT NULL DEFAULT 'enrolled',
  withdrawn_reason VARCHAR(120) NULL,
  withdrawn_at     DATETIME NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enroll (student_id, term_id),
  KEY idx_section (term_id, section),
  CONSTRAINT fk_en_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_en_term    FOREIGN KEY (term_id)    REFERENCES terms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username             VARCHAR(40)  NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,
  full_name            VARCHAR(120) NOT NULL,
  role                 ENUM('admin','chair','vice_president','org_adviser','governor',
                            'treasurer','auditor','class_officer','student') NOT NULL,
  student_id           INT UNSIGNED NULL,
  section              VARCHAR(40)  NULL,
  email                VARCHAR(190) NULL,
  email_verified_at    DATETIME NULL,
  must_change_password TINYINT(1)   NOT NULL DEFAULT 1,
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  failed_attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until         DATETIME NULL,
  last_login           DATETIME NULL,
  last_seen            DATETIME NULL,
  created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_username (username),
  UNIQUE KEY uq_user_student (student_id),
  KEY idx_user_email (email),
  CONSTRAINT fk_user_student FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_tokens (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Events and fees ----------
CREATE TABLE events (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  term_id    INT UNSIGNED NOT NULL,
  name       VARCHAR(120) NOT NULL,
  event_date DATE NULL,
  status     ENUM('draft','open','closed') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_event_term (term_id),
  CONSTRAINT fk_ev_term FOREIGN KEY (term_id) REFERENCES terms(id),
  CONSTRAINT fk_ev_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fees (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id    INT UNSIGNED NOT NULL,
  amount      DECIMAL(10,2) NOT NULL,
  status      ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fee_event (event_id),
  CONSTRAINT fk_fee_event FOREIGN KEY (event_id)    REFERENCES events(id),
  CONSTRAINT fk_fee_user  FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fee_installments (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fee_id   INT UNSIGNED NOT NULL,
  seq      TINYINT UNSIGNED NOT NULL,
  label    VARCHAR(40) NOT NULL,
  due_date DATE NOT NULL,
  amount   DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uq_inst (fee_id, seq),
  CONSTRAINT fk_inst_fee FOREIGN KEY (fee_id) REFERENCES fees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_fees (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fee_id           INT UNSIGNED NOT NULL,
  enrollment_id    INT UNSIGNED NOT NULL,
  amount_due       DECIMAL(10,2) NOT NULL,
  exemption_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  exemption_reason VARCHAR(160) NULL,
  UNIQUE KEY uq_sf (fee_id, enrollment_id),
  CONSTRAINT fk_sf_fee FOREIGN KEY (fee_id)        REFERENCES fees(id),
  CONSTRAINT fk_sf_en  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Collections (balances are always computed from these rows) ----------
CREATE TABLE payments (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  receipt_no    VARCHAR(20) NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  paid_at       DATETIME NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  received_by   INT UNSIGNED NOT NULL,
  status        ENUM('active','void') NOT NULL DEFAULT 'active',
  void_reason   VARCHAR(160) NULL,
  voided_by     INT UNSIGNED NULL,
  voided_at     DATETIME NULL,
  notes         VARCHAR(255) NULL,
  batch_id      INT UNSIGNED NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_receipt (receipt_no),
  KEY idx_pay_batch (batch_id),
  KEY idx_pay_en (enrollment_id),
  CONSTRAINT fk_pay_en   FOREIGN KEY (enrollment_id) REFERENCES enrollments(id),
  CONSTRAINT fk_pay_recv FOREIGN KEY (received_by)   REFERENCES users(id),
  CONSTRAINT fk_pay_void FOREIGN KEY (voided_by)     REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_allocations (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id     INT UNSIGNED NOT NULL,
  student_fee_id INT UNSIGNED NOT NULL,
  installment_id INT UNSIGNED NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  KEY idx_alloc_sf (student_fee_id),
  CONSTRAINT fk_al_pay  FOREIGN KEY (payment_id)     REFERENCES payments(id),
  CONSTRAINT fk_al_sf   FOREIGN KEY (student_fee_id) REFERENCES student_fees(id),
  CONSTRAINT fk_al_inst FOREIGN KEY (installment_id) REFERENCES fee_installments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Expenses and disbursements ----------
CREATE TABLE budgets (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id       INT UNSIGNED NOT NULL,
  category       VARCHAR(60) NOT NULL,
  planned_amount DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uq_budget (event_id, category),
  CONSTRAINT fk_bud_event FOREIGN KEY (event_id) REFERENCES events(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE disbursement_requests (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_no    VARCHAR(20) NOT NULL,
  event_id      INT UNSIGNED NOT NULL,
  category      VARCHAR(60)  NOT NULL,
  purpose       VARCHAR(200) NOT NULL,
  payee         VARCHAR(120) NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  kind          ENUM('advance','reimbursement') NOT NULL DEFAULT 'advance',
  route         ENUM('governor','full') NOT NULL,
  status        ENUM('requested','approved','conforme','released','liquidated','rejected') NOT NULL DEFAULT 'requested',
  requested_by  INT UNSIGNED NOT NULL,
  requested_at  DATETIME NOT NULL,
  conforme_by   INT UNSIGNED NULL,
  conforme_at   DATETIME NULL,
  released_by   INT UNSIGNED NULL,
  released_at   DATETIME NULL,
  liquidated_at DATETIME NULL,
  liquidated_amount DECIMAL(10,2) NULL,
  liquidated_by INT UNSIGNED NULL,
  liquidation_note VARCHAR(255) NULL,
  returned_at   DATETIME NULL,
  rejected_reason VARCHAR(255) NULL,
  rejected_by   INT UNSIGNED NULL,
  rejected_at   DATETIME NULL,
  flagged_at    DATETIME NULL,
  flagged_by    INT UNSIGNED NULL,
  flag_note     VARCHAR(255) NULL,
  remarks       VARCHAR(255) NULL,
  UNIQUE KEY uq_req_no (request_no),
  KEY idx_req_status (status),
  CONSTRAINT fk_dr_event FOREIGN KEY (event_id)     REFERENCES events(id),
  CONSTRAINT fk_dr_req   FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_dr_conf  FOREIGN KEY (conforme_by)  REFERENCES users(id),
  CONSTRAINT fk_dr_rel   FOREIGN KEY (released_by)  REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE disbursement_approvals (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id  INT UNSIGNED NOT NULL,
  role        ENUM('governor','chair','vice_president','org_adviser') NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  decision    ENUM('approved','rejected') NOT NULL,
  remarks     VARCHAR(255) NULL,
  decided_at  DATETIME NOT NULL,
  UNIQUE KEY uq_appr (request_id, role),
  CONSTRAINT fk_ap_req  FOREIGN KEY (request_id) REFERENCES disbursement_requests(id),
  CONSTRAINT fk_ap_user FOREIGN KEY (user_id)    REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attachments (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_type    ENUM('payment','disbursement') NOT NULL,
  owner_id      INT UNSIGNED NOT NULL,
  file_path     VARCHAR(255) NOT NULL,
  original_name VARCHAR(160) NOT NULL,
  uploaded_by   INT UNSIGNED NOT NULL,
  uploaded_at   DATETIME NOT NULL,
  KEY idx_att_owner (owner_type, owner_id),
  CONSTRAINT fk_att_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Attendance ----------
CREATE TABLE attendance_sessions (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id  INT UNSIGNED NOT NULL,
  section   VARCHAR(40) NOT NULL,
  status    ENUM('open','closed') NOT NULL DEFAULT 'open',
  opened_by INT UNSIGNED NULL,
  closed_by INT UNSIGNED NULL,
  closed_at DATETIME NULL,
  UNIQUE KEY uq_att_session (event_id, section),
  CONSTRAINT fk_as_event FOREIGN KEY (event_id)  REFERENCES events(id),
  CONSTRAINT fk_as_open  FOREIGN KEY (opened_by) REFERENCES users(id),
  CONSTRAINT fk_as_close FOREIGN KEY (closed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_records (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  session_id    INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  status        ENUM('present','late','excused','absent') NOT NULL,
  marked_by     INT UNSIGNED NOT NULL,
  marked_at     DATETIME NOT NULL,
  remark        VARCHAR(160) NULL,
  UNIQUE KEY uq_att_rec (session_id, enrollment_id),
  CONSTRAINT fk_ar_session FOREIGN KEY (session_id)    REFERENCES attendance_sessions(id),
  CONSTRAINT fk_ar_en      FOREIGN KEY (enrollment_id) REFERENCES enrollments(id),
  CONSTRAINT fk_ar_user    FOREIGN KEY (marked_by)     REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Student officers and collection sheets ----------
CREATE TABLE positions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  term_id     INT UNSIGNED NOT NULL,
  student_id  INT UNSIGNED NOT NULL,
  position    ENUM('governor','vice_president','treasurer','auditor','secretary','class_officer','class_treasurer') NOT NULL,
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

-- ---------- Attendance ----------
CREATE TABLE attendance_sheets (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  activity_id   INT UNSIGNED NOT NULL DEFAULT 0,
  section       VARCHAR(40) NOT NULL,
  status        ENUM('open','closed') NOT NULL DEFAULT 'open',
  opened_by     INT UNSIGNED NOT NULL,
  opened_at     DATETIME NOT NULL,
  closed_by     INT UNSIGNED NULL,
  closed_at     DATETIME NULL,
  reopen_count  INT UNSIGNED NOT NULL DEFAULT 0,
  reopen_reason VARCHAR(255) NULL,
  closes_at     DATETIME NULL,
  auto_closed   TINYINT(1) NOT NULL DEFAULT 0,
  photo_path    VARCHAR(80) NULL,
  photo_at      DATETIME NULL,
  UNIQUE KEY uq_att_sheet (event_id, activity_id, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE attendance_marks (
  sheet_id      INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  status        ENUM('present','late','excused','absent') NOT NULL,
  note          VARCHAR(160) NULL,
  marked_by     INT UNSIGNED NOT NULL,
  marked_at     DATETIME NOT NULL,
  PRIMARY KEY (sheet_id, enrollment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Audit trail ----------
CREATE TABLE audit_log (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,
  entity     VARCHAR(60)  NULL,
  entity_id  VARCHAR(40)  NULL,
  detail     TEXT NULL,
  ip         VARCHAR(45)  NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (created_at),
  KEY idx_audit_action (action),
  KEY idx_audit_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Starting data ----------
INSERT INTO settings (key_name, value) VALUES
  ('disbursement_threshold', '3000'),
  ('due_soon_days', '7'),
  ('session_minutes', '30'),
  ('require_turnover', '1');

INSERT INTO terms (school_year, semester, is_current) VALUES ('2026-2027', '2nd Sem', 1);

CREATE TABLE liquidation_reports (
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

CREATE TABLE liquidation_items (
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

CREATE TABLE notifications (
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

CREATE TABLE visit_stats (
  day         DATE NOT NULL PRIMARY KEY,
  views       INT UNSIGNED NOT NULL DEFAULT 0,
  guest_views INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visit_users (
  day     DATE NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (day, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
