<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('academics.manage');
if (post_ok()) {
    $a = inp('action');
    if ($a === 'subject') {
        $id = inp_int('id'); $name = inp('name'); $code = strtoupper(inp('code')); $act = $id ? (isset($_POST['is_active']) ? 1 : 0) : 1;
        if ($name === '' || !preg_match('/^[A-Z0-9_-]{2,20}$/', $code)) { flash('error', 'Name and a code (2-20 letters/numbers) are required.'); }
        elseif (val('SELECT COUNT(*) FROM subjects WHERE (code = ? OR name = ?) AND id <> ?', [$code, $name, $id])) { flash('error', 'A subject with that name or code already exists.'); }
        elseif ($id) { q('UPDATE subjects SET name=?, code=?, is_active=? WHERE id=?', [$name, $code, $act, $id]); audit('subject.updated', 'subject', $id); flash('success', 'Subject updated.'); }
        else { q('INSERT INTO subjects (name, code) VALUES (?,?)', [$name, $code]); audit('subject.created', 'subject', insert_id()); flash('success', 'Subject created.'); }
    } elseif ($a === 'assign') {
        $cid = inp_int('class_id'); $sids = array_map('intval', (array)($_POST['subject_ids'] ?? [])); $did = inp_int('department_id') ?: null;
        if (!val('SELECT COUNT(*) FROM classes WHERE id = ?', [$cid])) { flash('error', 'Choose a class.'); }
        elseif ($did && !val('SELECT COUNT(*) FROM departments WHERE id = ?', [$did])) { flash('error', 'Unknown department.'); }
        else {
            $n = 0;
            foreach ($sids as $sid) {
                if (!val('SELECT COUNT(*) FROM subjects WHERE id = ?', [$sid])) { continue; }
                if (val('SELECT COUNT(*) FROM class_subjects WHERE class_id = ? AND subject_id = ? AND department_id <=> ?', [$cid, $sid, $did])) { continue; }
                q('INSERT INTO class_subjects (class_id, subject_id, department_id) VALUES (?,?,?)', [$cid, $sid, $did]); $n++;
            }
            audit('class_subjects.assigned', 'class', $cid, "added=$n dept=" . ($did ?: 'all')); flash('success', "$n subject(s) assigned (duplicates skipped).");
        }
    } elseif ($a === 'unassign') {
        $cid = inp_int('class_id'); $sid = inp_int('subject_id'); $did = inp_int('department_id') ?: null;
        if (val('SELECT COUNT(*) FROM result_submissions WHERE class_id = ? AND subject_id = ?', [$cid, $sid])) { flash('error', 'This subject already has result submissions for the class and cannot be unassigned.'); }
        else { q('DELETE FROM class_subjects WHERE class_id = ? AND subject_id = ? AND department_id <=> ?', [$cid, $sid, $did]); audit('class_subjects.removed', 'class', $cid, $sid); flash('success', 'Removed.'); }
    }
    redirect('admin/subjects.php' . (inp_int('class_id') ? '?class=' . inp_int('class_id') : ''));
}
$edit = qs('edit') ? row('SELECT * FROM subjects WHERE id = ?', [(int)qs('edit')]) : null;
$subs = rows('SELECT * FROM subjects ORDER BY name'); $classSel = (int)qs('class');
$assigned = $classSel ? rows('SELECT sb.id, sb.name, sb.code, cs.department_id, d.name AS dept FROM class_subjects cs JOIN subjects sb ON sb.id = cs.subject_id LEFT JOIN departments d ON d.id = cs.department_id WHERE cs.class_id = ? ORDER BY d.name IS NOT NULL, d.name, sb.name', [$classSel]) : [];
panel_open('staff', 'Subjects', 'subjects');
?>
<div class="page-head"><div><h1>Subjects</h1></div></div>
<div class="grid g2"><div class="card"><h3><?= $edit ? 'Edit subject' : 'Add subject' ?></h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="subject"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<?php f_input('Subject name', 'name', $edit['name'] ?? '', 'text', 'required maxlength="120"'); f_input('Code', 'code', $edit['code'] ?? '', 'text', 'required maxlength="20" style="text-transform:uppercase"', 'Unique, e.g. MTH'); ?>
<?php if ($edit): ?><label><input type="checkbox" name="is_active" <?= $edit['is_active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
<div class="actions" style="margin-top:12px"><button class="btn btn-gold">Save</button><?php if ($edit): ?><a class="btn btn-line" href="subjects.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card"><h3>Assign subjects to a class</h3><form method="get" class="filters"><?php f_select('Class', 'class', opt_classes(), $classSel, 'onchange="this.form.submit()"', '— Select class —'); ?><noscript><button class="btn">Go</button></noscript></form>
<?php if ($classSel): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="class_id" value="<?= $classSel ?>">
<?php f_select('Offered by', 'department_id', opt_departments(), '', '', 'All students in the class (core subject)'); ?><div class="field"><label>Add subjects</label><select name="subject_ids[]" multiple size="6"><?php foreach (opt_subjects() as $k => $l): ?><option value="<?= (int)$k ?>"><?= e($l) ?></option><?php endforeach; ?></select><small>Hold Ctrl/Cmd to select several.</small></div><button class="btn btn-gold">Assign</button></form>
<?php if ($assigned): ?><ul class="list-plain" style="margin-top:14px"><?php foreach ($assigned as $a): ?><li><span><?= e($a['name']) ?> <small class="locked"><?= e($a['code']) ?></small> <?= $a['dept'] ? '<span class="badge badge-info">' . e($a['dept']) . ' only</span>' : '<span class="badge badge-muted">Core</span>' ?></span><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unassign"><input type="hidden" name="class_id" value="<?= $classSel ?>"><input type="hidden" name="department_id" value="<?= (int)$a['department_id'] ?>"><input type="hidden" name="subject_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Remove from class?">Remove</button></form></li><?php endforeach; ?></ul><?php endif; endif; ?></div></div>
<div class="card"><h3>All subjects</h3><?php if (!$subs): ?><div class="empty"><p>No subjects yet.</p></div><?php else: ?><table><thead><tr><th>Subject</th><th>Code</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($subs as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= e($s['code']) ?></td><td><?= status_badge($s['is_active'] ? 'active' : 'inactive') ?></td><td><a class="btn btn-sm btn-line" href="?edit=<?= (int)$s['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php panel_close();
