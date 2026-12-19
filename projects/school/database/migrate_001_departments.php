<?php
/**
 * Upgrade for databases installed BEFORE departments existed.
 * BACK UP YOUR DATABASE FIRST (phpMyAdmin -> Export).
 * Run once from the project folder:   php database/migrate_001_departments.php
 * Safe to re-run: every step checks whether it is already applied. Existing data is kept;
 * all existing class subjects become "core" (offered by every student), exactly as before.
 */
if (PHP_SAPI !== 'cli') { exit('Run from the command line.'); }
require __DIR__ . '/../app/bootstrap.php';
$dbn = cfg('db.name');
$has_col = function ($t, $c) use ($dbn) { return (int)val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$dbn, $t, $c]) > 0; };
$has_idx = function ($t, $i) use ($dbn) { return (int)val('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?', [$dbn, $t, $i]) > 0; };
$step = function ($label, $sql) { echo "- $label ... "; db()->exec($sql); echo "done\n"; };

$step('departments table', "CREATE TABLE IF NOT EXISTS departments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, UNIQUE KEY uq_department_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$step('student_subject_exclusions table', "CREATE TABLE IF NOT EXISTS student_subject_exclusions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED NOT NULL, session_id INT UNSIGNED NOT NULL, subject_id INT UNSIGNED NOT NULL, reason VARCHAR(200) NOT NULL, created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_exclusion (student_id, session_id, subject_id), CONSTRAINT fk_ex_student FOREIGN KEY (student_id) REFERENCES students(id), CONSTRAINT fk_ex_session FOREIGN KEY (session_id) REFERENCES academic_sessions(id), CONSTRAINT fk_ex_subject FOREIGN KEY (subject_id) REFERENCES subjects(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (!$has_col('class_subjects', 'department_id')) { $step('class_subjects.department_id', 'ALTER TABLE class_subjects ADD COLUMN department_id INT UNSIGNED NULL AFTER subject_id, ADD CONSTRAINT fk_cs_dept FOREIGN KEY (department_id) REFERENCES departments(id)'); }
if (!$has_idx('class_subjects', 'uq_cs_dept')) { $step('class_subjects new unique key', 'ALTER TABLE class_subjects ADD UNIQUE KEY uq_cs_dept (class_id, subject_id, department_id)'); }
if ($has_idx('class_subjects', 'uq_class_subject')) { $step('drop old class_subjects unique key', 'ALTER TABLE class_subjects DROP INDEX uq_class_subject'); }
if (!$has_col('students', 'department_id')) { $step('students.department_id', 'ALTER TABLE students ADD COLUMN department_id INT UNSIGNED NULL AFTER arm_id, ADD CONSTRAINT fk_student_dept FOREIGN KEY (department_id) REFERENCES departments(id)'); }
if (!$has_col('student_enrollments', 'department_id')) { $step('student_enrollments.department_id', 'ALTER TABLE student_enrollments ADD COLUMN department_id INT UNSIGNED NULL AFTER arm_id, ADD CONSTRAINT fk_enr_dept FOREIGN KEY (department_id) REFERENCES departments(id)'); }
echo "Migration complete.\n";
