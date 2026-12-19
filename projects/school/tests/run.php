<?php
/**
 * CLI test runner for the business rules. Run against a THROWAWAY database only:
 *   SCHOOL_CONFIG=/path/to/test_config.php php tests/run.php
 * It creates the schema and inserts/rolls back its own data inside one transaction where possible.
 * The test config's database must be empty or disposable; the script refuses to run if students already exist.
 */
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
require __DIR__ . '/../app/bootstrap.php';
$pass = 0; $fail = 0;
function ok($cond, $name) { global $pass, $fail; if ($cond) { $pass++; echo "  ok   $name\n"; } else { $fail++; echo "  FAIL $name\n"; } }

$sql = preg_replace('~^\s*--.*$~m', '', file_get_contents(__DIR__ . '/../database/schema.sql'));
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $st) { db()->exec($st); }
if (val('SELECT COUNT(*) FROM students') > 0) { exit("Refusing to run: database has students.\n"); }

echo "Setup\n";
foreach ([2024] as $y) { q('INSERT IGNORE INTO academic_sessions (year,label) VALUES (?,?)', [$y, "$y"]); }
$ses = (int)val('SELECT id FROM academic_sessions WHERE year = 2024');
foreach ([1, 2, 3] as $t) { q('INSERT IGNORE INTO academic_periods (session_id, term, is_active) VALUES (?,?,0)', [$ses, $t]); }
q('UPDATE academic_periods SET is_active = 1 WHERE session_id = ? AND term = 1', [$ses]);
q("INSERT IGNORE INTO assessment_components (name,max_score,sort_order) VALUES ('CA',40,1),('Exam',60,2)");
q("INSERT IGNORE INTO grading_scales (min_score,max_score,grade) VALUES (70,100,'A'),(0,69,'F')");
q("INSERT IGNORE INTO classes (name) VALUES ('T1')"); $cls = (int)val("SELECT id FROM classes WHERE name = 'T1'");
q("INSERT IGNORE INTO subjects (name,code) VALUES ('Maths','MTH')"); $sub = (int)val("SELECT id FROM subjects WHERE code = 'MTH'");
q("INSERT INTO students (admission_no,password_hash,first_name,last_name,class_id) VALUES ('T/1','x','A','B',?)", [$cls]); $sid = insert_id();
$stu = row('SELECT * FROM students WHERE id = ?', [$sid]);
q("INSERT INTO staff_users (username,email,full_name,password_hash,role) VALUES ('tt','tt@x.t','T','x','teacher')"); $uid = insert_id();
q('INSERT INTO teachers (user_id) VALUES (?)', [$uid]); $tid = insert_id();
$per = period_get(2024, 1);

echo "Score parsing & grading\n";
$c = ['name' => 'CA', 'max_score' => 40];
ok(parse_score('41', $c)[0] === false, 'score above max rejected');
ok(parse_score('-1', $c)[0] === false, 'negative rejected');
ok(parse_score('abc', $c)[0] === false, 'non-numeric rejected');
ok(parse_score('', $c) === [true, null, null], 'blank is null');
ok(grade_for(70) === 'A' && grade_for(69.4) === 'F', 'grade boundaries');

echo "Result gate order\n";
ok(result_gate($stu, 2021, 1)['state'] === 'invalid_session', 'year outside 2022-2027');
ok(result_gate($stu, 2024, 4)['state'] === 'invalid_term', 'term 4 invalid');
ok(result_gate($stu, 2025, 1)['state'] === 'not_configured', 'unconfigured period');
ok(result_gate($stu, 2024, 2)['state'] === 'not_configured', 'inactive term');
ok(result_gate($stu, 2024, 1)['state'] === 'no_record', 'no enrollment');
set_enrollment($sid, $ses, $cls, null);
ok(result_gate($stu, 2024, 1)['state'] === 'not_published', 'not published');
q("INSERT INTO result_submissions (period_id,class_id,subject_id,teacher_id,status) VALUES (?,?,?,?, 'submitted')", [$per['id'], $cls, $sub, $tid]); $subm = insert_id();
save_student_scores($subm, $sid, [1 => 30, 2 => 50], null, 'test');
$total = (float)val('SELECT total FROM results WHERE student_id = ?', [$sid]);
ok($total == 80.0 && val('SELECT grade FROM results WHERE student_id = ?', [$sid]) === 'A', 'total and grade computed');
ok(result_gate($stu, 2024, 1)['state'] === 'not_published', 'submitted by subject teacher but class not approved: hidden');
q('INSERT INTO class_result_approvals (period_id, class_id, arm_id, approved_by) VALUES (?,?,0,?)', [$per['id'], $cls, $tid]);
ok(result_gate($stu, 2024, 1)['state'] === 'needs_code', 'class teacher approved: locked behind code');
set_setting('release_mode', 'admin_release');
ok(result_gate($stu, 2024, 1)['state'] === 'not_published', 'admin_release mode waits for release');
q('UPDATE academic_periods SET results_published = 1 WHERE id = ?', [$per['id']]);
ok(result_gate($stu, 2024, 1)['state'] === 'needs_code', 'released: locked behind code');
set_setting('release_mode', 'on_approval');

echo "Fees\n";
q('INSERT INTO fee_schedules (name,session_id,term,amount) VALUES (?,?,1,5000)', ['Tuition', $ses]); $fee = insert_id();
ok(result_gate($stu, 2024, 1)['state'] === 'fees_outstanding', 'outstanding fee blocks');
record_offline_payment($sid, $fee, 5000, 'offline', 'teller 123', null);
ok(result_gate($stu, 2024, 1)['state'] === 'needs_code', 'paid fee unblocks');
set_setting('fee_policy', 'none'); q("UPDATE payments SET status = 'reversed'");
ok(result_gate($stu, 2024, 1)['state'] === 'needs_code', 'policy none never blocks');
record_offline_payment($sid, $fee, 5000, 'offline', 'teller 124', null);
set_setting('fee_policy', 'selected_period');

echo "Scratch codes\n";
$raw = random_code(); q("INSERT INTO scratch_codes (code_hash,code_hint,status,source) VALUES (?,?, 'unused','admin')", [code_hash($raw), substr(normalize_code($raw), -4)]);
[$r1] = redeem_scratch_code($stu, $per, 'WRONG-CODE-0000'); ok($r1 === false, 'wrong code rejected');
[$r2] = redeem_scratch_code($stu, $per, strtolower($raw)); ok($r2 === true, 'valid code accepted (case-insensitive)');
ok(result_gate($stu, 2024, 1)['state'] === 'allowed', 'access persists after redemption');
q("INSERT INTO students (admission_no,password_hash,first_name,last_name) VALUES ('T/2','x','C','D')"); $s2 = row('SELECT * FROM students WHERE id = ?', [insert_id()]);
[$r3, $m3] = redeem_scratch_code($s2, $per, $raw); ok($r3 === false && strpos($m3, 'already been used') !== false, 'redeemed code cannot be reused');
$raw2 = random_code(); q("INSERT INTO scratch_codes (code_hash,code_hint,status,source,expires_at) VALUES (?,?, 'unused','admin', '2000-01-01')", [code_hash($raw2), 'XXXX']);
ok(redeem_scratch_code($s2, $per, $raw2)[0] === false, 'expired code rejected');
$raw3 = random_code(); q("INSERT INTO scratch_codes (code_hash,code_hint,status,source) VALUES (?,?, 'revoked','admin')", [code_hash($raw3), 'YYYY']);
ok(redeem_scratch_code($s2, $per, $raw3)[0] === false, 'revoked code rejected');
for ($i = 0; $i < 6; $i++) { redeem_scratch_code($s2, $per, 'AAAA-BBBB-CCCC'); }
ok(strpos(redeem_scratch_code($s2, $per, 'AAAA-BBBB-CCCC')[1], 'Too many') === 0, 'brute force throttled');

echo "Crypto helpers\n";
ok(dec_secret(enc_secret('SECRET')) === 'SECRET', 'encrypt/decrypt round-trip');
ok(code_hash('abcd-efgh-jkmn') === code_hash('ABCDEFGHJKMN'), 'code hash normalises');

echo "Departments & per-student subject removal\n";
q("INSERT INTO departments (name) VALUES ('Science'), ('Commercial')");
$sci = (int)val("SELECT id FROM departments WHERE name = 'Science'"); $com = (int)val("SELECT id FROM departments WHERE name = 'Commercial'");
q("INSERT INTO subjects (name,code) VALUES ('Physics','PHY')"); $phy = (int)val("SELECT id FROM subjects WHERE code = 'PHY'");
q('INSERT INTO class_subjects (class_id, subject_id, department_id) VALUES (?,?,NULL)', [$cls, $sub]);
q('INSERT INTO class_subjects (class_id, subject_id, department_id) VALUES (?,?,?)', [$cls, $phy, $sci]);
q("INSERT INTO students (admission_no,password_hash,first_name,last_name,class_id) VALUES ('T/A','x','Sci','Student',?)", [$cls]); $sa = insert_id();
q("INSERT INTO students (admission_no,password_hash,first_name,last_name,class_id) VALUES ('T/B','x','Com','Student',?)", [$cls]); $sb = insert_id();
set_enrollment($sa, $ses, $cls, null, $sci); set_enrollment($sb, $ses, $cls, null, $com);
ok(array_column(student_subjects($sa, $ses, $cls, $sci), 'code') === ['MTH', 'PHY'], 'science student offers core + physics');
ok(array_column(student_subjects($sb, $ses, $cls, $com), 'code') === ['MTH'], 'commercial student does not get physics');
$ids = array_column(subject_roster($ses, $cls, $phy), 'id');
ok(in_array($sa, $ids) && !in_array($sb, $ids), 'physics roster has science students only');
q('INSERT INTO student_subject_exclusions (student_id, session_id, subject_id, reason) VALUES (?,?,?,?)', [$sa, $ses, $phy, 'test']);
ok(array_column(student_subjects($sa, $ses, $cls, $sci), 'code') === ['MTH'], 'removing a subject hides it for that student');
ok(!in_array($sa, array_column(subject_roster($ses, $cls, $phy), 'id')), 'removed student leaves the teacher roster');

echo "Class teacher compile, previous term, PDF\n";
q('INSERT INTO class_teachers (teacher_id, session_id, class_id, arm_id) VALUES (?,?,?,0)', [$tid, $ses, $cls]);
$ctRow = row('SELECT * FROM class_teachers WHERE class_id = ?', [$cls]);
$cs = compile_status($ctRow, $per);
ok($cs['ready'] === false && count($cs['problems']) >= 2, 'compile blocked while students lack marks');
save_student_scores($subm, $sa, [1 => 20, 2 => 30], null, 't'); save_student_scores($subm, $sb, [1 => 10, 2 => 20], null, 't');
$cs = compile_status($ctRow, $per);
ok($cs['ready'] === true, 'compile ready once all marks and submissions exist');
ok($cs['totals'][$sid]['pos'] === 1 && $cs['totals'][$sb]['pos'] === 3, 'class positions computed');
q('UPDATE academic_periods SET is_active = 1 WHERE session_id = ? AND term = 2', [$ses]); $per2 = period_get(2024, 2);
q("INSERT INTO result_submissions (period_id,class_id,subject_id,teacher_id,status) VALUES (?,?,?,?, 'submitted')", [$per2['id'], $cls, $sub, $tid]); $sub2 = insert_id();
save_student_scores($sub2, $sid, [1 => 20, 2 => 40], null, 't');
ok(compile_status($ctRow, $per2)['ready'] === false, 'term 2 not ready: other students have no marks yet');
q('INSERT INTO class_result_approvals (period_id, class_id, arm_id, approved_by) VALUES (?,?,0,?)', [$per2['id'], $cls, $tid]);
$enr = student_enrollment($sid, $ses);
$r1 = result_report($sid, $per, $enr); $r2 = result_report($sid, $per2, $enr);
ok($r1['subjects'][0]['prev'] === null && $r1['cum_avg'] === null, 'term 1 has no previous-term values');
ok(abs($r2['subjects'][0]['prev'] - 80) < 0.01 && abs($r2['subjects'][0]['cum'] - 70) < 0.01, 'term 2 previous = 80, cumulative = (80+60)/2');
ok(abs($r2['prev_avg'] - 80) < 0.01 && abs($r2['cum_avg'] - 70) < 0.01, 'overall previous and cumulative averages');
$pdfBytes = result_pdf($stu, $per2, $enr, $r2);
ok(substr($pdfBytes, 0, 5) === '%PDF-' && strpos($pdfBytes, '%%EOF') !== false, 'result PDF generated');
q("INSERT INTO classes (name) VALUES ('OTHERCLASS')"); $oc = insert_id();
q('INSERT INTO fee_schedules (name,session_id,term,class_id,amount) VALUES (?,?,1,?,100)', ['Other class fee', $ses, $oc]); $of = insert_id();
ok(fee_applies($sid, $fee) === true && fee_applies($sid, $of) === false, 'fee from another class does not apply to the student');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
