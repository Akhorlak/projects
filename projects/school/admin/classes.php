<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('academics.manage');
if (post_ok()) {
    $a = inp('action');
    if ($a === 'class') {
        $id = inp_int('id'); $name = inp('name'); $lvl = inp('level_name'); $ord = inp_int('sort_order'); $act = isset($_POST['is_active']) ? 1 : 0;
        if ($name === '' || mb_strlen($name) > 80) { flash('error', 'Class name is required.'); }
        elseif (val('SELECT COUNT(*) FROM classes WHERE name = ? AND id <> ?', [$name, $id])) { flash('error', 'A class with that name already exists.'); }
        elseif ($id) { q('UPDATE classes SET name=?, level_name=?, sort_order=?, is_active=? WHERE id=?', [$name, $lvl ?: null, $ord, $act, $id]); audit('class.updated', 'class', $id); flash('success', 'Class updated.'); }
        else { q('INSERT INTO classes (name, level_name, sort_order, is_active) VALUES (?,?,?,1)', [$name, $lvl ?: null, $ord]); audit('class.created', 'class', insert_id()); flash('success', 'Class created.'); }
    } elseif ($a === 'arm') {
        $cid = inp_int('class_id'); $name = inp('name');
        if ($name === '' || !val('SELECT COUNT(*) FROM classes WHERE id = ?', [$cid])) { flash('error', 'Choose a class and enter an arm name.'); }
        elseif (val('SELECT COUNT(*) FROM class_arms WHERE class_id = ? AND name = ?', [$cid, $name])) { flash('error', 'That arm already exists for the class.'); }
        else { q('INSERT INTO class_arms (class_id, name) VALUES (?,?)', [$cid, $name]); audit('arm.created', 'class', $cid, $name); flash('success', 'Arm added.'); }
    } elseif ($a === 'dept') {
        $name = inp('name');
        if ($name === '' || mb_strlen($name) > 80) { flash('error', 'Enter a department name.'); }
        elseif (val('SELECT COUNT(*) FROM departments WHERE name = ?', [$name])) { flash('error', 'That department already exists.'); }
        else { q('INSERT INTO departments (name) VALUES (?)', [$name]); audit('department.created', 'department', insert_id(), $name); flash('success', 'Department added.'); }
    } elseif ($a === 'dept_toggle') { q('UPDATE departments SET is_active = 1 - is_active WHERE id = ?', [inp_int('id')]); audit('department.toggled', 'department', inp_int('id')); flash('success', 'Department updated.');
    } elseif ($a === 'arm_toggle') { q('UPDATE class_arms SET is_active = 1 - is_active WHERE id = ?', [inp_int('id')]); flash('success', 'Arm updated.'); }
    redirect('admin/classes.php');
}
$edit = qs('edit') ? row('SELECT * FROM classes WHERE id = ?', [(int)qs('edit')]) : null;
$classes = rows('SELECT c.*, (SELECT COUNT(*) FROM student_enrollments e WHERE e.class_id = c.id) enrolled FROM classes c ORDER BY c.sort_order, c.name');
$arms = []; foreach (rows('SELECT * FROM class_arms ORDER BY name') as $a) { $arms[$a['class_id']][] = $a; }
panel_open('staff', 'Classes & Arms', 'classes');
?>
<div class="page-head"><div><h1>Classes &amp; Arms</h1><p>Define your school's own class structure. Classes in use are archived (deactivated), never deleted, so historical results stay intact.</p></div></div>
<div class="grid g2"><div class="card"><h3><?= $edit ? 'Edit class' : 'Add class' ?></h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="class"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<?php f_input('Class name', 'name', $edit['name'] ?? '', 'text', 'required maxlength="80" placeholder="e.g. JSS 1"'); f_input('Level / section', 'level_name', $edit['level_name'] ?? '', 'text', 'placeholder="e.g. Junior Secondary"'); f_input('Sort order', 'sort_order', $edit['sort_order'] ?? 0, 'number'); ?>
<?php if ($edit): ?><label><input type="checkbox" name="is_active" <?= $edit['is_active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
<div class="actions" style="margin-top:12px"><button class="btn btn-gold">Save class</button><?php if ($edit): ?><a class="btn btn-line" href="classes.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card"><h3>Add arm</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="arm"><?php f_select('Class', 'class_id', opt_classes(), '', 'required', '— Select —'); f_input('Arm name', 'name', '', 'text', 'required maxlength="40" placeholder="e.g. A, Gold"'); ?><button class="btn btn-gold">Add arm</button></form></div></div>
<div class="card"><h3>Departments <small class="locked">(e.g. Science, Commercial, Arts: used to give each stream its own subjects)</small></h3>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="dept"><?php f_input('New department', 'name', '', 'text', 'required maxlength="80"'); ?><button class="btn btn-gold">Add</button></form>
<?php foreach (opt_departments(false) as $did => $dn): $on = (int)val('SELECT is_active FROM departments WHERE id = ?', [$did]); ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="dept_toggle"><input type="hidden" name="id" value="<?= (int)$did ?>"><button class="badge <?= $on ? 'badge-ok' : 'badge-muted' ?>" style="border:0;cursor:pointer" title="Click to toggle active"><?= e($dn) ?></button></form> <?php endforeach; ?>
<p class="locked" style="margin-top:8px">Next: assign each student a department (student record), then on <b>Subjects</b> tie subjects to a department.</p></div>
<div class="card"><h3>All classes</h3><?php if (!$classes): ?><div class="empty"><p>No classes yet. Add your first class above.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Class</th><th>Level</th><th>Arms</th><th>Enrolled (all sessions)</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($classes as $c): ?><tr><td><b><?= e($c['name']) ?></b></td><td><?= e($c['level_name']) ?></td><td><?php foreach ($arms[$c['id']] ?? [] as $a): ?>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="arm_toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="badge <?= $a['is_active'] ? 'badge-ok' : 'badge-muted' ?>" style="border:0;cursor:pointer" title="Click to toggle active"><?= e($a['name']) ?></button></form> <?php endforeach; ?></td>
<td><?= (int)$c['enrolled'] ?></td><td><?= status_badge($c['is_active'] ? 'active' : 'archived') ?></td><td><a class="btn btn-sm btn-line" href="?edit=<?= (int)$c['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php panel_close();
