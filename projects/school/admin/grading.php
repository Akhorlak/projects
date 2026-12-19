<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('grading.manage');
if (post_ok()) {
    $a = inp('action');
    if ($a === 'component') {
        $id = inp_int('id'); $name = inp('name'); $max = (float)inp('max_score'); $ord = inp_int('sort_order'); $act = isset($_POST['is_active']) || !$id ? 1 : 0;
        if ($name === '' || $max <= 0 || $max > 100) { flash('error', 'Enter a name and a maximum between 1 and 100.'); }
        elseif (val('SELECT COUNT(*) FROM assessment_components WHERE name = ? AND id <> ?', [$name, $id])) { flash('error', 'Component name already exists.'); }
        else {
            $locked = $id && val('SELECT COUNT(*) FROM result_scores WHERE component_id = ?', [$id]);
            if ($locked) { $old = row('SELECT max_score FROM assessment_components WHERE id = ?', [$id]); if (abs((float)$old['max_score'] - $max) > 0.001) { flash('error', 'Scores already recorded against this component: its maximum cannot be changed. Add a new component instead.'); redirect('admin/grading.php'); } }
            if ($id) { q('UPDATE assessment_components SET name=?, max_score=?, sort_order=?, is_active=? WHERE id=?', [$name, $max, $ord, $act, $id]); } else { q('INSERT INTO assessment_components (name, max_score, sort_order) VALUES (?,?,?)', [$name, $max, $ord]); }
            $sum = (float)val('SELECT COALESCE(SUM(max_score),0) FROM assessment_components WHERE is_active = 1');
            audit('component.saved', 'component', $id ?: insert_id(), $name); flash($sum == 100.0 ? 'success' : 'warning', $sum == 100.0 ? 'Saved.' : "Saved, but active components now add up to $sum (not 100). Totals and grades follow whatever you configure.");
        }
    } elseif ($a === 'scale') {
        $min = (float)inp('min_score'); $max = (float)inp('max_score'); $g = strtoupper(inp('grade')); $rem = inp('remark');
        if ($g === '' || $min < 0 || $max < $min || $max > 100) { flash('error', 'Enter a grade and a valid range (0-100).'); }
        elseif (val('SELECT COUNT(*) FROM grading_scales WHERE NOT (max_score < ? OR min_score > ?)', [$min, $max])) { flash('error', 'That range overlaps an existing grade.'); }
        else { q('INSERT INTO grading_scales (min_score, max_score, grade, remark) VALUES (?,?,?,?)', [$min, $max, $g, $rem ?: null]); audit('scale.added', 'grading', null, "$g $min-$max"); flash('success', 'Grade added.'); }
    } elseif ($a === 'scale_del') { q('DELETE FROM grading_scales WHERE id = ?', [inp_int('id')]); audit('scale.deleted', 'grading', inp_int('id')); flash('success', 'Grade removed.'); }
    elseif ($a === 'recalc') {
        $n = 0; foreach (rows('SELECT id FROM results') as $r) { recalc_result($r['id']); $n++; } audit('results.recalculated', 'results', null, "count=$n"); flash('success', "$n result rows recalculated using the current components and grade scale.");
    }
    redirect('admin/grading.php');
}
$edit = qs('edit') ? row('SELECT * FROM assessment_components WHERE id = ?', [(int)qs('edit')]) : null;
$comps = rows('SELECT * FROM assessment_components ORDER BY sort_order, id'); $scales = rows('SELECT * FROM grading_scales ORDER BY min_score DESC');
panel_open('staff', 'Grading Setup', 'grading');
?>
<div class="page-head"><div><h1>Grading Setup</h1><p>Assessment components and grade boundaries. The student result sheet and teacher entry form follow this configuration.</p></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="recalc"><button class="btn btn-line" data-confirm="Recalculate every stored total and grade with the current setup?">Recalculate all totals &amp; grades</button></form></div>
<div class="grid g2"><div class="card"><h3>Assessment components</h3>
<table><thead><tr><th>Name</th><th class="num">Max</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($comps as $c): ?><tr><td><?= e($c['name']) ?></td><td class="num"><?= (float)$c['max_score'] ?></td><td><?= status_badge($c['is_active'] ? 'active' : 'inactive') ?></td><td><a class="btn btn-sm btn-line" href="?edit=<?= (int)$c['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table>
<form method="post" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="action" value="component"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><div class="form-grid">
<?php f_input('Name', 'name', $edit['name'] ?? '', 'text', 'required'); f_input('Maximum score', 'max_score', $edit['max_score'] ?? '', 'number', 'required min="1" max="100" step="0.5"'); f_input('Order', 'sort_order', $edit['sort_order'] ?? count($comps) + 1, 'number'); ?></div>
<?php if ($edit): ?><label><input type="checkbox" name="is_active" <?= $edit['is_active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
<div class="actions" style="margin-top:10px"><button class="btn btn-gold"><?= $edit ? 'Update' : 'Add component' ?></button></div></form></div>
<div class="card"><h3>Grade scale</h3><table><thead><tr><th>Range</th><th>Grade</th><th>Remark</th><th></th></tr></thead><tbody><?php foreach ($scales as $g): ?><tr><td><?= (float)$g['min_score'] ?> – <?= (float)$g['max_score'] ?></td><td><b><?= e($g['grade']) ?></b></td><td><?= e($g['remark']) ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="scale_del"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Remove this grade?">Remove</button></form></td></tr><?php endforeach; ?></tbody></table>
<form method="post" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="action" value="scale"><div class="form-grid"><?php f_input('From', 'min_score', '', 'number', 'required min="0" max="100" step="0.5"'); f_input('To', 'max_score', '', 'number', 'required min="0" max="100" step="0.5"'); f_input('Grade', 'grade', '', 'text', 'required maxlength="5"'); f_input('Remark', 'remark'); ?></div><button class="btn btn-gold">Add grade</button></form>
<p class="locked" style="margin-top:10px">Totals are rounded to the nearest whole number before the grade is looked up. After changing the scale, use "Recalculate".</p></div></div>
<?php panel_close();
