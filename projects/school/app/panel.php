<?php
/** Shared layout for the student portal, admin panel and teacher area. */
function panel_menu($area)
{
    if ($area === 'student') {
        return [['dashboard', 'portal/dashboard.php', 'th-large', 'Dashboard'], ['results', 'portal/results.php', 'file-signature', 'Results'],
                ['subjects', 'portal/subjects.php', 'book-open', 'Subjects'], ['fees', 'portal/fees.php', 'receipt', 'School Fees'],
                ['news', 'portal/news.php', 'newspaper', 'News & Events'], ['profile', 'portal/profile.php', 'id-card', 'Profile'],
                ['settings', 'portal/settings.php', 'cog', 'Settings']];
    }
    $m = [];
    $u = current_staff();
    if ($u && $u['role'] === 'teacher') {
        return [['dashboard', 'teacher/index.php', 'th-large', 'My Assignments'], ['account', 'admin/account.php', 'user-cog', 'My Account']];
    }
    $m[] = ['dashboard', 'admin/index.php', 'th-large', 'Dashboard'];
    if (can('students.view')) { $m[] = ['students', 'admin/students.php', 'user-graduate', 'Students']; }
    if (can('students.manage')) { $m[] = ['import', 'admin/import.php', 'file-import', 'Bulk Import']; }
    if (can('academics.manage')) { $m[] = ['classes', 'admin/classes.php', 'sitemap', 'Classes & Arms']; $m[] = ['subjects', 'admin/subjects.php', 'book', 'Subjects']; $m[] = ['sessions', 'admin/sessions.php', 'calendar-alt', 'Sessions & Terms']; }
    if (can('teachers.manage')) { $m[] = ['teachers', 'admin/teachers.php', 'chalkboard-teacher', 'Teachers & Links']; }
    if (can('results.review')) { $m[] = ['results', 'admin/results.php', 'clipboard-check', 'Results Review']; $m[] = ['remarks', 'admin/remarks.php', 'comment-dots', 'Remarks & Attendance']; }
    if (can('grading.manage')) { $m[] = ['grading', 'admin/grading.php', 'percent', 'Grading Setup']; }
    if (can('fees.manage')) { $m[] = ['fees', 'admin/fees.php', 'money-bill-wave', 'Fees']; $m[] = ['payments', 'admin/payments.php', 'credit-card', 'Payments']; }
    if (can('scratch.manage')) { $m[] = ['scratch', 'admin/scratch.php', 'key', 'Scratch Codes']; }
    if (can('content.manage')) { $m[] = ['news', 'admin/news.php', 'newspaper', 'News']; $m[] = ['events', 'admin/events.php', 'calendar-day', 'Events']; }
    if (can('users.manage')) { $m[] = ['users', 'admin/users.php', 'users-cog', 'Staff Accounts']; }
    if (can('settings.manage')) { $m[] = ['settings', 'admin/settings.php', 'sliders-h', 'Settings']; }
    if (can('audit.view')) { $m[] = ['audit', 'admin/audit.php', 'history', 'Audit Log']; }
    $m[] = ['account', 'admin/account.php', 'user-cog', 'My Account'];
    return $m;
}

function panel_open($area, $title, $active = '')
{
    $isStudent = ($area === 'student');
    $user = $isStudent ? current_student() : current_staff();
    $name = $user ? ($isStudent ? $user['first_name'] . ' ' . $user['last_name'] : $user['full_name']) : 'Guest';
    $sub = $isStudent ? ($user ? $user['admission_no'] : '') : ($user ? ROLE_LABELS[$user['role']] : '');
    $photo = ($isStudent && $user && $user['photo']) ? img_src($user['photo']) : base_url('portal/assets/images/user.png');
    $logout = $isStudent ? 'portal/logout.php' : 'admin/logout.php';
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> · <?= e(school_name()) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/panel.css')) ?>">
<link rel="shortcut icon" href="<?= e(base_url('assets/images/logo.png')) ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="area-<?= e($area) ?>">
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <img src="<?= e(base_url('assets/images/logo.png')) ?>" alt="Logo">
      <div><strong><?= e(school_name()) ?></strong><small><?= $isStudent ? 'Student Portal' : ($user && $user['role'] === 'teacher' ? 'Teacher Area' : 'Administration') ?></small></div>
      <button type="button" id="closeSidebar" aria-label="Close menu"><i class="fas fa-times"></i></button>
    </div>
    <nav>
      <?php foreach (panel_menu($area) as $m): ?>
        <a href="<?= e(base_url($m[1])) ?>" class="<?= $m[0] === $active ? 'on' : '' ?>"><i class="fas fa-<?= e($m[2]) ?>"></i><span><?= e($m[3]) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <a class="sidebar-logout" href="<?= e(base_url($logout)) ?>"><i class="fas fa-sign-out-alt"></i><span>Sign out</span></a>
  </aside>
  <div class="main">
    <header class="topbar">
      <button type="button" id="menuBtn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
      <div class="topbar-title"><?= e($title) ?></div>
      <div class="topbar-user"><img src="<?= e($photo) ?>" alt=""><div><b><?= e($name) ?></b><small><?= e($sub) ?></small></div></div>
    </header>
    <main class="content">
      <?= flash_render() ?>
<?php
}
function panel_close()
{
    ?>
    </main>
    <footer class="panel-foot">© <?= date('Y') ?> <?= e(school_name()) ?><?php if ($h = setting('support_contact')): ?> · Need help? <?= e($h) ?><?php endif; ?></footer>
  </div>
</div>
<script src="<?= e(base_url('assets/js/panel.js')) ?>"></script>
</body>
</html>
<?php
}

/* ---------- small form helpers (all output escaped) ---------- */
function f_input($label, $name, $value = '', $type = 'text', $attrs = '', $help = '')
{
    echo '<div class="field"><label for="f_' . e($name) . '">' . e($label) . '</label><input id="f_' . e($name) . '" type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . $attrs . '>'
       . ($help ? '<small>' . e($help) . '</small>' : '') . '</div>';
}
function f_select($label, $name, array $options, $selected = '', $attrs = '', $blank = null)
{
    echo '<div class="field"><label for="f_' . e($name) . '">' . e($label) . '</label><select id="f_' . e($name) . '" name="' . e($name) . '" ' . $attrs . '>';
    if ($blank !== null) { echo '<option value="">' . e($blank) . '</option>'; }
    foreach ($options as $k => $v) { echo '<option value="' . e($k) . '"' . ((string)$k === (string)$selected ? ' selected' : '') . '>' . e($v) . '</option>'; }
    echo '</select></div>';
}
function f_textarea($label, $name, $value = '', $rows = 4, $attrs = '')
{
    echo '<div class="field"><label for="f_' . e($name) . '">' . e($label) . '</label><textarea id="f_' . e($name) . '" name="' . e($name) . '" rows="' . (int)$rows . '" ' . $attrs . '>' . e($value) . '</textarea></div>';
}
/** [id => label] helpers for dropdowns */
function opt_sessions() { $o = []; foreach (rows('SELECT id, year FROM academic_sessions ORDER BY year DESC') as $r) { $o[$r['id']] = $r['year'] . ' session'; } return $o; }
function opt_periods() { $o = []; foreach (rows('SELECT p.id, p.term, s.year FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id WHERE p.is_active = 1 ORDER BY s.year DESC, p.term') as $r) { $o[$r['id']] = term_name($r['term']) . ' ' . $r['year']; } return $o; }
function opt_classes($activeOnly = true) { $o = []; foreach (rows('SELECT id, name FROM classes ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY sort_order, name') as $r) { $o[$r['id']] = $r['name']; } return $o; }
function opt_subjects() { $o = []; foreach (rows('SELECT id, name, code FROM subjects WHERE is_active = 1 ORDER BY name') as $r) { $o[$r['id']] = $r['name'] . ' (' . $r['code'] . ')'; } return $o; }
function opt_teachers() { $o = []; foreach (rows('SELECT t.id, u.full_name FROM teachers t JOIN staff_users u ON u.id = t.user_id WHERE u.is_active = 1 ORDER BY u.full_name') as $r) { $o[$r['id']] = $r['full_name']; } return $o; }
