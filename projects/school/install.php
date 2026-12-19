<?php
/**
 * One-time web installer for shared hosting.
 * 1) Create an empty MySQL database, 2) create config/config.local.php, 3) open /install.php
 * It refuses to run again once storage/installed.lock exists. DELETE THIS FILE AFTER INSTALLING.
 */
require __DIR__ . '/app/bootstrap.php';
$lock = ROOT . '/storage/installed.lock';
$errors = []; $done = false;
function page($body) {
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install</title><link rel="stylesheet" href="assets/css/panel.css">'
       . '<body style="background:#f2f4f8"><div style="max-width:620px;margin:40px auto;padding:0 16px">' . $body . '</div></body>';
    exit;
}
if (is_file($lock)) { page('<div class="card"><h3>Already installed</h3><p>The system is installed. For security, delete <code class="inline">install.php</code> from the server.</p></div>'); }
if (!cfg('db')) { page('<div class="card"><h3>Configuration missing</h3><p>Copy <code class="inline">config/config.sample.php</code> to <code class="inline">config/config.local.php</code>, fill in the database details and a unique <code class="inline">app_key</code>, then reload.</p></div>'); }
try { db(); } catch (Throwable $e) { page('<div class="card"><h3>Cannot connect to the database</h3><p>Check the credentials in your config file.</p></div>'); }
if (!cfg('app_key') || cfg('app_key') === 'CHANGE_ME_64_HEX_CHARS') { page('<div class="card"><h3>app_key not set</h3><p>Set a long random <code class="inline">app_key</code> in your config file (see the comment in the sample).</p></div>'); }

if (post_ok()) {
    $user = inp('username'); $email = inp('email'); $name = inp('full_name'); $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    $year = max(2022, min(2027, (int)inp('year', date('Y'))));
    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $user)) { $errors[] = 'Username must be 3-40 letters, numbers, dots, dashes or underscores.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email.'; }
    if ($name === '') { $errors[] = 'Enter the administrator name.'; }
    if ($pw !== $pw2) { $errors[] = 'Passwords do not match.'; }
    if ($p = password_problem($pw)) { $errors[] = $p; }
    if (strlen($pw) < 10) { $errors[] = 'Use at least 10 characters for the super administrator.'; }
    if (!$errors) {
        $sql = preg_replace('~^\s*--.*$~m', '', file_get_contents(ROOT . '/database/schema.sql'));
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) { db()->exec($stmt); }
        // Default settings (all editable in Admin → Settings)
        $defaults = ['school_name' => 'Great Heights College', 'school_email' => '', 'school_phone' => '', 'school_address' => '', 'support_contact' => 'Contact the school office for help.',
                     'currency' => 'NGN', 'scratch_price' => '1000', 'fee_policy' => 'selected_period', 'release_mode' => 'on_approval', 'login_max_attempts' => '5', 'code_max_attempts' => '5',
                     'teacher_link_hours' => '72', 'code_expiry_days' => '365', 'approved_image_hosts' => '', 'admission_prefix' => 'GHC'];
        foreach ($defaults as $k => $v) { q('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)', [$k, $v]); }
        foreach (range(2022, 2027) as $y) {
            q('INSERT IGNORE INTO academic_sessions (year, label) VALUES (?, ?)', [$y, $y . '/' . ($y + 1)]);
            $sid = (int)val('SELECT id FROM academic_sessions WHERE year = ?', [$y]);
            foreach ([1, 2, 3] as $t) { q('INSERT IGNORE INTO academic_periods (session_id, term, is_active) VALUES (?, ?, 0)', [$sid, $t]); }
        }
        $sid = (int)val('SELECT id FROM academic_sessions WHERE year = ?', [$year]);
        q('UPDATE academic_periods SET is_active = 1, marks_open = 1 WHERE session_id = ?', [$sid]);
        q('UPDATE academic_periods SET is_current = 1 WHERE session_id = ? AND term = 1', [$sid]);
        // Starter assessment structure & grade scale. These are assumptions, change them in Grading Setup.
        if (!val('SELECT COUNT(*) FROM assessment_components')) {
            q("INSERT INTO assessment_components (name, max_score, sort_order) VALUES ('Continuous Assessment', 40, 1), ('Examination', 60, 2)");
        }
        if (!val('SELECT COUNT(*) FROM grading_scales')) {
            foreach ([[70, 100, 'A', 'Excellent'], [60, 69, 'B', 'Very Good'], [50, 59, 'C', 'Good'], [45, 49, 'D', 'Fair'], [40, 44, 'E', 'Pass'], [0, 39, 'F', 'Fail']] as $g) {
                q('INSERT INTO grading_scales (min_score, max_score, grade, remark) VALUES (?,?,?,?)', $g);
            }
        }
        q("INSERT INTO staff_users (username, email, full_name, password_hash, role) VALUES (?,?,?,?, 'super_admin')", [$user, $email, $name, password_hash($pw, PASSWORD_DEFAULT)]);
        file_put_contents($lock, date('c'));
        $done = true;
    }
}
if ($done) { page('<div class="card"><h3>Installation complete</h3><p>Sign in at <a href="admin/login.php">admin/login.php</a>. <strong>Now delete install.php</strong> from the server.</p></div>'); }
ob_start(); ?>
<div class="card"><h3>Install School Management System</h3>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><span><?= e($er) ?></span></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<?php f_input('Super administrator full name', 'full_name', inp('full_name'), 'text', 'required');
f_input('Username', 'username', inp('username'), 'text', 'required autocomplete="off"');
f_input('Email', 'email', inp('email'), 'email', 'required');
f_input('Password (min 10 chars)', 'password', '', 'password', 'required autocomplete="new-password"');
f_input('Confirm password', 'password2', '', 'password', 'required autocomplete="new-password"');
f_select('Current academic session (2022-2027)', 'year', array_combine(range(2022, 2027), range(2022, 2027)), inp('year', min(2027, max(2022, (int)date('Y')))));
?><button class="btn btn-gold" type="submit">Install</button></form></div>
<?php page(ob_get_clean());
