-- Great Heights College School Management System: installation schema.
-- Safe to re-run: every statement is CREATE TABLE IF NOT EXISTS. It never drops or alters data.
-- BACK UP YOUR DATABASE BEFORE RUNNING ANY SQL AGAINST A LIVE SYSTEM.

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(80) NOT NULL PRIMARY KEY,
  v TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL,
  email VARCHAR(150) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','school_admin','bursar','academic','teacher') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_staff_username (username),
  UNIQUE KEY uq_staff_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teachers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  staff_no VARCHAR(40) NULL,
  phone VARCHAR(30) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_teacher_user (user_id),
  CONSTRAINT fk_teacher_user FOREIGN KEY (user_id) REFERENCES staff_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  level_name VARCHAR(80) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_class_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_arms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id INT UNSIGNED NOT NULL,
  name VARCHAR(40) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_arm (class_id, name),
  CONSTRAINT fk_arm_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_department_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academic_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  year SMALLINT UNSIGNED NOT NULL,
  label VARCHAR(40) NOT NULL,
  UNIQUE KEY uq_session_year (year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS academic_periods (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id INT UNSIGNED NOT NULL,
  term TINYINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,        -- term exists / is configured
  marks_open TINYINT(1) NOT NULL DEFAULT 0,       -- teachers may enter marks
  under_review TINYINT(1) NOT NULL DEFAULT 0,
  results_published TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_period (session_id, term),
  CONSTRAINT fk_period_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(20) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_subject_code (code),
  UNIQUE KEY uq_subject_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- department_id NULL = core subject offered by every student in the class.
CREATE TABLE IF NOT EXISTS class_subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  department_id INT UNSIGNED NULL,
  UNIQUE KEY uq_cs_dept (class_id, subject_id, department_id),
  CONSTRAINT fk_cs_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_cs_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_cs_dept FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teacher_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  period_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_assignment (class_id, subject_id, period_id),
  KEY idx_assign_teacher (teacher_id),
  CONSTRAINT fk_ta_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_ta_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_ta_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_ta_period FOREIGN KEY (period_id) REFERENCES academic_periods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A class teacher compiles and approves the final result for a class (or one arm of it) per session.
-- arm_id 0 = the whole class (all arms).
CREATE TABLE IF NOT EXISTS class_teachers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  arm_id INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_teacher (session_id, class_id, arm_id),
  KEY idx_ct_teacher (teacher_id),
  CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_ct_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  CONSTRAINT fk_ct_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assessment_components (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  max_score DECIMAL(5,2) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_component_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS grading_scales (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  min_score DECIMAL(5,2) NOT NULL,
  max_score DECIMAL(5,2) NOT NULL,
  grade VARCHAR(5) NOT NULL,
  remark VARCHAR(60) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admission_no VARCHAR(40) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  first_name VARCHAR(80) NOT NULL,
  middle_name VARCHAR(80) NULL,
  last_name VARCHAR(80) NOT NULL,
  gender ENUM('male','female') NULL,
  date_of_birth DATE NULL,
  email VARCHAR(150) NULL,
  phone VARCHAR(30) NULL,
  guardian_name VARCHAR(150) NULL,
  guardian_phone VARCHAR(30) NULL,
  guardian_email VARCHAR(150) NULL,
  address VARCHAR(255) NULL,
  photo VARCHAR(255) NULL,
  admission_date DATE NULL,
  status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  class_id INT UNSIGNED NULL,
  arm_id INT UNSIGNED NULL,
  department_id INT UNSIGNED NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admission (admission_no),
  KEY idx_student_status (status),
  KEY idx_student_class (class_id),
  KEY idx_student_name (last_name, first_name),
  CONSTRAINT fk_student_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_student_arm FOREIGN KEY (arm_id) REFERENCES class_arms(id),
  CONSTRAINT fk_student_dept FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per student per session: preserves the class a student was in for historical results.
CREATE TABLE IF NOT EXISTS student_enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  arm_id INT UNSIGNED NULL,
  department_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrollment (student_id, session_id),
  KEY idx_enr_class (session_id, class_id),
  CONSTRAINT fk_enr_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_enr_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  CONSTRAINT fk_enr_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_enr_arm FOREIGN KEY (arm_id) REFERENCES class_arms(id),
  CONSTRAINT fk_enr_dept FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A subject removed from ONE student for ONE session even though their class/department offers it.
CREATE TABLE IF NOT EXISTS student_subject_exclusions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  reason VARCHAR(200) NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_exclusion (student_id, session_id, subject_id),
  CONSTRAINT fk_ex_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_ex_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  CONSTRAINT fk_ex_subject FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The class teacher's final approval: this is what makes a class's results visible to students.
CREATE TABLE IF NOT EXISTS class_result_approvals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  arm_id INT UNSIGNED NOT NULL DEFAULT 0,
  approved_by INT UNSIGNED NOT NULL,
  approved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_approval (period_id, class_id, arm_id),
  CONSTRAINT fk_cra_period FOREIGN KEY (period_id) REFERENCES academic_periods(id),
  CONSTRAINT fk_cra_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_cra_teacher FOREIGN KEY (approved_by) REFERENCES teachers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS result_submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  teacher_id INT UNSIGNED NULL,
  status ENUM('draft','submitted','returned','approved','rejected') NOT NULL DEFAULT 'draft',
  submitted_at DATETIME NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_submission (period_id, class_id, subject_id),
  KEY idx_sub_status (status),
  CONSTRAINT fk_sub_period FOREIGN KEY (period_id) REFERENCES academic_periods(id),
  CONSTRAINT fk_sub_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_sub_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_sub_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_sub_reviewer FOREIGN KEY (reviewed_by) REFERENCES staff_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  total DECIMAL(6,2) NULL,
  grade VARCHAR(5) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_result (submission_id, student_id),
  KEY idx_result_student (student_id),
  CONSTRAINT fk_res_sub FOREIGN KEY (submission_id) REFERENCES result_submissions(id),
  CONSTRAINT fk_res_student FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS result_scores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  result_id INT UNSIGNED NOT NULL,
  component_id INT UNSIGNED NOT NULL,
  score DECIMAL(5,2) NULL,
  UNIQUE KEY uq_result_component (result_id, component_id),
  CONSTRAINT fk_rs_result FOREIGN KEY (result_id) REFERENCES results(id),
  CONSTRAINT fk_rs_component FOREIGN KEY (component_id) REFERENCES assessment_components(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS result_score_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  result_id INT UNSIGNED NOT NULL,
  component_id INT UNSIGNED NOT NULL,
  old_score DECIMAL(5,2) NULL,
  new_score DECIMAL(5,2) NULL,
  changed_by INT UNSIGNED NULL,
  reason VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_hist_result (result_id),
  CONSTRAINT fk_hist_result FOREIGN KEY (result_id) REFERENCES results(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS report_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  period_id INT UNSIGNED NOT NULL,
  teacher_remark VARCHAR(500) NULL,
  principal_remark VARCHAR(500) NULL,
  days_present SMALLINT UNSIGNED NULL,
  days_open SMALLINT UNSIGNED NULL,
  UNIQUE KEY uq_report_card (student_id, period_id),
  CONSTRAINT fk_rc_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_rc_period FOREIGN KEY (period_id) REFERENCES academic_periods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fee_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  term TINYINT UNSIGNED NULL,               -- NULL = whole session
  class_id INT UNSIGNED NULL,               -- NULL = every class
  amount DECIMAL(12,2) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fee_session (session_id, term),
  CONSTRAINT fk_fee_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  CONSTRAINT fk_fee_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  purpose ENUM('scratch_code','school_fee') NOT NULL,
  method ENUM('paystack','offline','waiver') NOT NULL DEFAULT 'paystack',
  reference VARCHAR(100) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  status ENUM('pending','success','failed','reversed') NOT NULL DEFAULT 'pending',
  schedule_id INT UNSIGNED NULL,
  period_id INT UNSIGNED NULL,
  paystack_txn_id VARCHAR(40) NULL,
  channel VARCHAR(30) NULL,
  note VARCHAR(255) NULL,
  recorded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at DATETIME NULL,
  UNIQUE KEY uq_payment_ref (reference),
  KEY idx_pay_student (student_id, status),
  KEY idx_pay_status (status, created_at),
  CONSTRAINT fk_pay_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_pay_schedule FOREIGN KEY (schedule_id) REFERENCES fee_schedules(id),
  CONSTRAINT fk_pay_period FOREIGN KEY (period_id) REFERENCES academic_periods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS scratch_codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_hash CHAR(64) NOT NULL,
  code_hint CHAR(4) NOT NULL,
  code_enc TEXT NULL,                       -- only for purchased codes, so the buyer can re-read their receipt
  status ENUM('unused','redeemed','revoked') NOT NULL DEFAULT 'unused',
  source ENUM('admin','purchase') NOT NULL,
  expires_at DATETIME NULL,
  bound_student_id INT UNSIGNED NULL,       -- when set only this student may redeem
  bound_period_id INT UNSIGNED NULL,        -- when set only this result period may be unlocked
  payment_id INT UNSIGNED NULL,
  redeemed_by INT UNSIGNED NULL,
  redeemed_at DATETIME NULL,
  redeemed_period_id INT UNSIGNED NULL,
  batch_label VARCHAR(80) NULL,
  created_by INT UNSIGNED NULL,
  revoked_by INT UNSIGNED NULL,
  revoked_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_code_hash (code_hash),
  UNIQUE KEY uq_code_payment (payment_id),
  KEY idx_code_status (status),
  CONSTRAINT fk_code_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permanent record of which student unlocked which result period. Rows are never deleted by the app.
CREATE TABLE IF NOT EXISTS result_access (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  period_id INT UNSIGNED NOT NULL,
  scratch_code_id INT UNSIGNED NULL,
  method ENUM('scratch','purchase','admin_grant') NOT NULL,
  granted_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_access (student_id, period_id),
  CONSTRAINT fk_acc_student FOREIGN KEY (student_id) REFERENCES students(id),
  CONSTRAINT fk_acc_period FOREIGN KEY (period_id) REFERENCES academic_periods(id),
  CONSTRAINT fk_acc_code FOREIGN KEY (scratch_code_id) REFERENCES scratch_codes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(40) NOT NULL,
  ident VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rl (bucket, ident, created_at),
  KEY idx_rl_ip (bucket, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS news (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL,
  summary VARCHAR(500) NULL,
  body MEDIUMTEXT NOT NULL,
  image VARCHAR(255) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_news_slug (slug),
  KEY idx_news_pub (status, published_at),
  CONSTRAINT fk_news_author FOREIGN KEY (author_id) REFERENCES staff_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description MEDIUMTEXT NULL,
  image VARCHAR(255) NULL,
  venue VARCHAR(200) NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_event_pub (status, starts_at),
  CONSTRAINT fk_event_author FOREIGN KEY (author_id) REFERENCES staff_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teacher_links (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  assignment_id INT UNSIGNED NOT NULL,
  teacher_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_link_token (token_hash),
  CONSTRAINT fk_link_assign FOREIGN KEY (assignment_id) REFERENCES teacher_assignments(id),
  CONSTRAINT fk_link_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_type ENUM('staff','student','system') NOT NULL,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity VARCHAR(60) NULL,
  entity_id VARCHAR(40) NULL,
  detail TEXT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (created_at),
  KEY idx_audit_entity (entity, entity_id),
  KEY idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
