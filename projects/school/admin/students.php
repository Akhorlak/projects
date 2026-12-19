<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('students.view');
if (post_ok() && can('students.manage') && inp('action') === 'set_dept') {
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    $did = inp_int('department_id') ?: null; $cur0 = current_period();
    if (!$ids) { flash('error', 'Tick at least one student first.'); }
    elseif ($did && !val('SELECT COUNT(*) FROM departments WHERE id = ? AND is_active = 1', [$did])) { flash('error', 'Unknown department.'); }
    else {
        $in = implode(',', $ids);
        q("UPDATE students SET department_id = ? WHERE id IN ($in)", [$did]);
        if ($cur0) { q("UPDATE student_enrollments SET department_id = ? WHERE session_id = ? AND student_id IN ($in)", [$did, $cur0['session_id']]); }
        audit('students.department_set', 'student', null, 'count=' . count($ids) . ' dept=' . ($did ?: 'none'));
        flash('success', count($ids) . ' student(s) updated' . ($cur0 ? ' for ' . $cur0['year'] . ' session.' : '. (No current term set, so enrollments were not changed.)'));
    }
    redirect('admin/students.php?' . http_build_query(array_diff_key($_GET, ['page' => 1])));
}
$search = qs('q'); $status = qs('status'); $classF = qs('class');
$where = ['1=1']; $p = [];
if ($search !== '') { $where[] = '(s.admission_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)'; $like = '%' . $search . '%'; array_push($p, $like, $like, $like); }
if (in_array($status, ['active', 'inactive', 'archived'], true)) { $where[] = 's.status = ?'; $p[] = $status; }
if ($classF === 'none') { $where[] = 's.class_id IS NULL'; } elseif ((int)$classF > 0) { $where[] = 's.class_id = ?'; $p[] = (int)$classF; }
$w = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM students s WHERE $w", $p), 25);
$list = rows("SELECT s.*, c.name AS class_name, a.name AS arm_name, dp.name AS dept_name FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN class_arms a ON a.id = s.arm_id LEFT JOIN departments dp ON dp.id = s.department_id WHERE $w ORDER BY s.last_name, s.first_name LIMIT ? OFFSET ?", array_merge($p, [$pg['per'], $pg['offset']]));
panel_open('staff', 'Students', 'students');
?>
<div class="page-head"><div><h1>Students</h1><p><?= (int)$pg['total'] ?> record(s)</p></div>
<?php if (can('students.manage')): ?><div class="actions"><a class="btn btn-line" href="import.php"><i class="fas fa-file-import"></i> Bulk import</a><a class="btn btn-gold" href="student-edit.php"><i class="fas fa-plus"></i> Admit student</a></div><?php endif; ?></div>
<form class="filters" method="get"><?php f_input('Search', 'q', $search, 'search', 'placeholder="Name or admission no."');
f_select('Status', 'status', ['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'], $status, '', 'All');
f_select('Class', 'class', ['none' => '— No class —'] + opt_classes(false), $classF, '', 'All'); ?><button class="btn">Filter</button></form>
<div class="card"><?php if (!$list): ?><div class="empty"><i class="fas fa-user-graduate"></i><h3>No students found</h3></div><?php else: ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set_dept">
<?php if (can('students.manage')): ?><div class="filters"><?php f_select('Set department for ticked students', 'department_id', opt_departments(), '', '', '— Clear department —'); ?><button class="btn btn-line" data-confirm="Apply to all ticked students?">Apply</button></div><?php endif; ?>
<div class="table-wrap"><table><thead><tr><?php if (can('students.manage')): ?><th></th><?php endif; ?><th>Admission No.</th><th>Name</th><th>Class</th><th>Department</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr><?php if (can('students.manage')): ?><td><input type="checkbox" name="ids[]" value="<?= (int)$s['id'] ?>"></td><?php endif; ?><td><?= e($s['admission_no']) ?></td><td><b><?= e($s['last_name'] . ', ' . $s['first_name']) ?></b></td><td><?= e(($s['class_name'] ?? '—') . ($s['arm_name'] ? ' ' . $s['arm_name'] : '')) ?></td><td><?= e($s['dept_name'] ?? '—') ?></td><td><?= status_badge($s['status']) ?></td>
<td class="actions"><a class="btn btn-sm btn-line" href="student-view.php?id=<?= (int)$s['id'] ?>">View</a><?php if (can('students.manage')): ?><a class="btn btn-sm btn-line" href="student-edit.php?id=<?= (int)$s['id'] ?>">Edit</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></form><?= pager($pg) ?><?php endif; ?></div>
<?php panel_close();
