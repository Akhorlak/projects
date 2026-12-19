<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('students.manage');
$id = (int)qs('id'); $st = $id ? row('SELECT * FROM students WHERE id = ?', [$id]) : null;
if ($id && !$st) { flash('error', 'Student not found.'); redirect('admin/students.php'); }
$cur = current_period(); $newCreds = null;
if (post_ok()) {
    [$err, $c] = validate_student($_POST, $id);
    $adm = strtoupper(inp('admission_no'));
    if ($adm === '' && !$id) { $adm = next_admission_no(); }
    if ($id) { $adm = $st['admission_no']; }  // admission numbers are immutable once issued
    if (!preg_match('~^[A-Za-z0-9/_.-]{3,40}$~', $adm)) { $err[] = 'Admission number may contain letters, numbers, / . _ - (3-40 chars).'; }
    elseif (!$id && val('SELECT COUNT(*) FROM students WHERE admission_no = ?', [$adm])) { $err[] = 'That admission number already exists.'; }
    $photo = $st['photo'] ?? null;
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) { [$ok, $r] = save_image($_FILES['photo'], 'students', 1048576, 600); if ($ok) { $photo = $r; } else { $err[] = $r; } }
    if (!$err) {
        if ($id) {
            q('UPDATE students SET first_name=?, middle_name=?, last_name=?, gender=?, date_of_birth=?, email=?, phone=?, guardian_name=?, guardian_phone=?, guardian_email=?, address=?, admission_date=?, status=?, class_id=?, arm_id=?, department_id=?, photo=? WHERE id=?',
              [$c['first_name'], $c['middle_name'], $c['last_name'], $c['gender'], $c['date_of_birth'], $c['email'], $c['phone'], $c['guardian_name'], $c['guardian_phone'], $c['guardian_email'], $c['address'], $c['admission_date'], $c['status'], $c['class_id'], $c['arm_id'], $c['department_id'], $photo, $id]);
            audit('student.updated', 'student', $id);
        } else {
            $pw = random_password();
            q('INSERT INTO students (admission_no, password_hash, must_change_password, first_name, middle_name, last_name, gender, date_of_birth, email, phone, guardian_name, guardian_phone, guardian_email, address, admission_date, status, class_id, arm_id, department_id, photo) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
              [$adm, password_hash($pw, PASSWORD_DEFAULT), $c['first_name'], $c['middle_name'], $c['last_name'], $c['gender'], $c['date_of_birth'], $c['email'], $c['phone'], $c['guardian_name'], $c['guardian_phone'], $c['guardian_email'], $c['address'], $c['admission_date'] ?: date('Y-m-d'), $c['status'], $c['class_id'], $c['arm_id'], $c['department_id'], $photo]);
            $id = insert_id(); audit('student.created', 'student', $id, $adm);
            $newCreds = ['adm' => $adm, 'pw' => $pw];
        }
        // keep the current-session enrollment in step with the class so lists and results work immediately
        if ($c['class_id'] && $cur) { set_enrollment($id, $cur['session_id'], $c['class_id'], $c['arm_id'], $c['department_id']); }
        if (!$newCreds) { flash('success', 'Student saved.'); redirect('admin/student-view.php?id=' . $id); }
        $st = row('SELECT * FROM students WHERE id = ?', [$id]);
    } else { foreach ($err as $x) { flash('error', $x); } $st = array_merge($st ?: [], $_POST); }
}
$v = function ($k) use ($st) { return $st[$k] ?? ''; };
$classes = opt_classes(); $arms = [];
foreach (rows('SELECT id, class_id, name FROM class_arms WHERE is_active = 1 ORDER BY name') as $a) { $arms[$a['id']] = $a['name']; }
panel_open('staff', $id ? 'Edit student' : 'Admit student', 'students');
if ($newCreds): ?>
<div class="card"><h3>Student created. Share these credentials securely</h3><p>The password is shown <b>only once</b>; the student must change it at first sign-in.</p>
<div class="codebox">Admission No: <?= e($newCreds['adm']) ?> &nbsp; Password: <?= e($newCreds['pw']) ?></div>
<p style="margin-top:14px" class="actions"><a class="btn" href="student-view.php?id=<?= (int)$id ?>">View student</a><a class="btn btn-line" href="student-edit.php">Admit another</a></p></div>
<?php else: ?>
<div class="page-head"><div><h1><?= $id ? 'Edit student' : 'Admit a new student' ?></h1></div></div>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
<div class="form-grid">
<?php if ($id): ?><div class="field"><label>Admission number</label><input value="<?= e($st['admission_no']) ?>" disabled><small>Issued numbers cannot be changed.</small></div>
<?php else: f_input('Admission number', 'admission_no', $v('admission_no'), 'text', 'maxlength="40"', 'Leave blank to auto-generate.'); endif;
f_select('Status', 'status', ['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'], $v('status') ?: 'active');
f_input('First name', 'first_name', $v('first_name'), 'text', 'required maxlength="80"'); f_input('Middle name', 'middle_name', $v('middle_name'), 'text', 'maxlength="80"');
f_input('Last name', 'last_name', $v('last_name'), 'text', 'required maxlength="80"'); f_select('Gender', 'gender', ['male' => 'Male', 'female' => 'Female'], $v('gender'), '', '—');
f_input('Date of birth', 'date_of_birth', $v('date_of_birth'), 'date'); f_input('Admission date', 'admission_date', $v('admission_date'), 'date');
f_select('Class', 'class_id', $classes, $v('class_id'), '', '— Not assigned —'); f_select('Arm', 'arm_id', $arms, $v('arm_id'), '', '— None —'); f_select('Department / stream', 'department_id', opt_departments(), $v('department_id'), '', '— None (core subjects only) —');
f_input('Email', 'email', $v('email'), 'email'); f_input('Phone', 'phone', $v('phone'), 'tel');
f_input('Guardian name', 'guardian_name', $v('guardian_name')); f_input('Guardian phone', 'guardian_phone', $v('guardian_phone'), 'tel'); f_input('Guardian email', 'guardian_email', $v('guardian_email'), 'email');
f_input('Address', 'address', $v('address')); ?>
<div class="field"><label>Photograph</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>JPG/PNG/WEBP, max 1 MB.</small></div></div>
<?php if ($cur): ?><p class="locked"><i class="fas fa-info-circle"></i> Saving also enrolls the student in <?= e(period_label($cur)) ?>'s session under the chosen class.</p><?php endif; ?>
<div class="actions" style="margin-top:14px"><button class="btn btn-gold" type="submit">Save student</button><a class="btn btn-line" href="students.php">Cancel</a></div></form>
<?php endif; panel_close();
