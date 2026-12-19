<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('academics.manage');
if (post_ok()) {
    $id = inp_int('id'); $p = period_by_id($id);
    if ($p) {
        $act = isset($_POST['is_active']) ? 1 : 0; $open = isset($_POST['marks_open']) ? 1 : 0; $rev = isset($_POST['under_review']) ? 1 : 0; $pub = isset($_POST['results_published']) ? 1 : 0; $cur = isset($_POST['is_current']) ? 1 : 0;
        $err = null;
        if ($pub && !can('results.publish')) { $err = 'You do not have permission to publish results.'; $pub = (int)$p['results_published']; }
        if ($pub && !$p['results_published'] && !val('SELECT COUNT(*) FROM class_result_approvals WHERE period_id = ?', [$id])) { $err = 'Cannot release: no class teacher has approved any class for this term yet.'; $pub = 0; }
        if (!$act) { $open = 0; $pub = 0; $cur = 0; }
        if ($cur) { q('UPDATE academic_periods SET is_current = 0'); }
        q('UPDATE academic_periods SET is_active=?, marks_open=?, under_review=?, results_published=?, is_current=?, published_at = CASE WHEN ? = 1 AND results_published = 0 THEN NOW() WHEN ? = 0 THEN NULL ELSE published_at END WHERE id=?', [$act, $open, $rev, $pub, $cur, $pub, $pub, $id]);
        audit('period.updated', 'period', $id, json_encode(compact('act', 'open', 'rev', 'pub', 'cur')));
        if ($pub != $p['results_published']) { audit($pub ? 'results.published' : 'results.unpublished', 'period', $id); }
        flash($err ? 'warning' : 'success', $err ?: 'Term settings saved.');
    }
    redirect('admin/sessions.php');
}
$periods = rows('SELECT p.*, s.year, (SELECT COUNT(*) FROM class_result_approvals ca WHERE ca.period_id = p.id) approved, (SELECT COUNT(*) FROM result_submissions rs WHERE rs.period_id = p.id AND rs.status = "submitted") pending FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id ORDER BY s.year DESC, p.term');
panel_open('staff', 'Sessions & Terms', 'sessions');
?>
<div class="page-head"><div><h1>Sessions &amp; Terms</h1><p>Students can only check results for 2022-2027 terms that are <b>configured</b> here and whose class result has been <b>approved by the class teacher</b>.</p></div></div>
<div class="card"><div class="table-wrap"><table><thead><tr><th>Session</th><th>Term</th><th>Configured</th><th>Marks open</th><th>Under review</th><th>Released</th><th>Current</th><th>Classes approved / subjects submitted</th><th></th></tr></thead><tbody>
<?php foreach ($periods as $p): ?><tr>
<td><b><?= e($p['year']) ?></b></td><td><?= e(term_name($p['term'])) ?></td>
<td><input form="f<?= (int)$p['id'] ?>" type="checkbox" name="is_active" <?= $p['is_active'] ? 'checked' : '' ?>></td><td><input form="f<?= (int)$p['id'] ?>" type="checkbox" name="marks_open" <?= $p['marks_open'] ? 'checked' : '' ?>></td><td><input form="f<?= (int)$p['id'] ?>" type="checkbox" name="under_review" <?= $p['under_review'] ? 'checked' : '' ?>></td>
<td><input form="f<?= (int)$p['id'] ?>" type="checkbox" name="results_published" <?= $p['results_published'] ? 'checked' : '' ?> <?= can('results.publish') ? '' : 'disabled' ?>></td><td><input form="f<?= (int)$p['id'] ?>" type="checkbox" name="is_current" <?= $p['is_current'] ? 'checked' : '' ?>></td>
<td><?= (int)$p['approved'] ?> / <?= (int)$p['pending'] ?></td><td><form id="f<?= (int)$p['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<p class="locked" style="margin-top:12px">"Released" only matters if Settings → result release is set to <i>admin release</i> (default: results appear as soon as the class teacher approves). Unchecking "Configured" hides the term from students entirely. Only one term can be "current".</p></div>
<?php panel_close();
