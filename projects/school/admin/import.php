<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('students.manage');
$dir = ROOT . '/storage/imports';
$cols = ['admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'class', 'arm', 'department', 'email', 'phone', 'guardian_name', 'guardian_phone', 'guardian_email', 'admission_date'];

if (qs('template')) {
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="student_import_template.csv"');
    echo implode(',', $cols) . "\r\n" . 'GHC/2026/0001,Ada,,Obi,female,2014-05-21,SS 1,A,Science,parent@example.com,08030000000,Mr Obi,08030000001,,2026-09-14' . "\r\n"; exit;
}
if (qs('creds')) {   // one-time credential download
    $tok = preg_replace('/[^a-f0-9]/', '', qs('creds')); $f = "$dir/creds_{$tok}.csv";
    if ($tok === '' || !is_file($f) || ($_SESSION['import_creds'] ?? '') !== $tok) { flash('error', 'Credential file is no longer available.'); redirect('admin/import.php'); }
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="student_credentials.csv"'); readfile($f); @unlink($f); unset($_SESSION['import_creds']); exit;
}
if (qs('errors')) {
    $tok = preg_replace('/[^a-f0-9]/', '', qs('errors')); $f = "$dir/errors_{$tok}.csv";
    if (!is_file($f)) { redirect('admin/import.php'); }
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="import_errors.csv"'); readfile($f); exit;
}

/** Parse + validate a CSV file. Returns [rows(valid), errors[line=>msgs], total] */
function import_check($path, array $cols)
{
    $fh = fopen($path, 'r'); if (!$fh) { return [[], [[0, 'Cannot read file']], 0]; }
    $head = fgetcsv($fh); if (!$head) { return [[], [[0, 'File is empty']], 0]; }
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
    $head = array_map(function ($h) { return strtolower(trim($h)); }, $head);
    foreach (['admission_no', 'first_name', 'last_name', 'class'] as $req) { if (!in_array($req, $head, true)) { return [[], [[0, "Missing required column: $req"]], 0]; } }
    $classes = []; foreach (rows('SELECT id, name FROM classes WHERE is_active = 1') as $c) { $classes[strtolower($c['name'])] = $c['id']; }
    $arms = []; foreach (rows('SELECT id, class_id, name FROM class_arms WHERE is_active = 1') as $a) { $arms[$a['class_id']][strtolower($a['name'])] = $a['id']; }
    $depts = []; foreach (rows('SELECT id, name FROM departments WHERE is_active = 1') as $dp) { $depts[strtolower($dp['name'])] = $dp['id']; }
    $existing = []; foreach (rows('SELECT admission_no FROM students') as $r) { $existing[strtoupper($r['admission_no'])] = true; }
    $seen = []; $ok = []; $bad = []; $line = 1; $total = 0;
    while (($r = fgetcsv($fh)) !== false) {
        $line++; if (count(array_filter($r, 'strlen')) === 0) { continue; }
        $total++; $d = []; foreach ($head as $i => $h) { $d[$h] = trim($r[$i] ?? ''); }
        $e = [];
        $adm = strtoupper($d['admission_no'] ?? '');
        if (!preg_match('~^[A-Za-z0-9/_.-]{3,40}$~', $adm)) { $e[] = 'Invalid admission_no'; }
        elseif (isset($seen[$adm])) { $e[] = "Duplicate admission_no in file (first on line {$seen[$adm]})"; }
        elseif (isset($existing[$adm])) { $e[] = 'Admission number already exists in the system'; }
        $seen[$adm] = $seen[$adm] ?? $line;
        $cid = $classes[strtolower($d['class'] ?? '')] ?? null; if (!$cid) { $e[] = 'Unknown or inactive class "' . ($d['class'] ?? '') . '"'; }
        $aid = null; if (($d['arm'] ?? '') !== '') { $aid = $arms[$cid][strtolower($d['arm'])] ?? null; if (!$aid) { $e[] = 'Unknown arm "' . $d['arm'] . '" for that class'; } }
        $did = null; if (($d['department'] ?? '') !== '') { $did = $depts[strtolower($d['department'])] ?? null; if (!$did) { $e[] = 'Unknown department "' . $d['department'] . '"'; } }
        [$ve, $c] = validate_student(['first_name' => $d['first_name'] ?? '', 'middle_name' => $d['middle_name'] ?? '', 'last_name' => $d['last_name'] ?? '', 'gender' => strtolower($d['gender'] ?? ''), 'date_of_birth' => $d['date_of_birth'] ?? '',
            'admission_date' => $d['admission_date'] ?? '', 'email' => $d['email'] ?? '', 'phone' => $d['phone'] ?? '', 'guardian_name' => $d['guardian_name'] ?? '', 'guardian_phone' => $d['guardian_phone'] ?? '', 'guardian_email' => $d['guardian_email'] ?? '']);
        $e = array_merge($e, $ve);
        if ($e) { $bad[] = [$line, implode('; ', $e), $adm]; } else { $c['admission_no'] = $adm; $c['class_id'] = $cid; $c['arm_id'] = $aid; $c['department_id'] = $did; $ok[] = $c + ['line' => $line]; }
    }
    fclose($fh);
    return [$ok, $bad, $total];
}

$state = null; $summary = null;
if (post_ok()) {
    $a = inp('action');
    if ($a === 'upload') {
        $f = $_FILES['csv'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2097152 || !preg_match('/\.csv$/i', $f['name'])) { flash('error', 'Upload a .csv file under 2 MB (Excel: Save As → CSV).'); redirect('admin/import.php'); }
        $tok = bin2hex(random_bytes(12)); move_uploaded_file($f['tmp_name'], "$dir/up_$tok.csv"); $_SESSION['import_tok'] = $tok;
        redirect('admin/import.php?preview=1');
    } elseif ($a === 'confirm') {
        $tok = $_SESSION['import_tok'] ?? ''; $path = "$dir/up_$tok.csv";
        if (!$tok || !is_file($path)) { flash('error', 'Upload expired. Please upload the file again.'); redirect('admin/import.php'); }
        [$ok, $bad] = import_check($path, $cols);   // re-validate at write time: never trust the preview
        if (inp('mode') === 'all_or_nothing' && $bad) { flash('error', 'Import blocked: fix the rejected rows or choose "import valid rows only".'); redirect('admin/import.php?preview=1'); }
        $creds = [['admission_no', 'name', 'temporary_password']]; $n = 0; $cur = current_period();
        $pdo = db(); $pdo->beginTransaction();
        try {
            foreach ($ok as $c) {
                $pw = random_password();
                q('INSERT INTO students (admission_no, password_hash, must_change_password, first_name, middle_name, last_name, gender, date_of_birth, email, phone, guardian_name, guardian_phone, guardian_email, admission_date, status, class_id, arm_id, department_id) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?,?, ?,?,?,?)',
                  [$c['admission_no'], password_hash($pw, PASSWORD_DEFAULT), $c['first_name'], $c['middle_name'], $c['last_name'], $c['gender'], $c['date_of_birth'], $c['email'], $c['phone'], $c['guardian_name'], $c['guardian_phone'], $c['guardian_email'], $c['admission_date'] ?: date('Y-m-d'), 'active', $c['class_id'], $c['arm_id'], $c['department_id']]);
                $sid = insert_id(); if ($cur) { set_enrollment($sid, $cur['session_id'], $c['class_id'], $c['arm_id'], $c['department_id']); }
                $creds[] = [$c['admission_no'], $c['first_name'] . ' ' . $c['last_name'], $pw]; $n++;
            }
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); error_log('import failed: ' . $ex->getMessage()); flash('error', 'Import failed and nothing was saved. Please check for duplicate admission numbers and retry.'); redirect('admin/import.php'); }
        $ctok = bin2hex(random_bytes(12)); $fh = fopen("$dir/creds_$ctok.csv", 'w'); foreach ($creds as $r) { fputcsv($fh, $r); } fclose($fh); $_SESSION['import_creds'] = $ctok;
        $etok = null; if ($bad) { $etok = bin2hex(random_bytes(12)); $fh = fopen("$dir/errors_$etok.csv", 'w'); fputcsv($fh, ['line', 'admission_no', 'problems']); foreach ($bad as $b) { fputcsv($fh, [$b[0], $b[2] ?? '', $b[1]]); } fclose($fh); }
        @unlink($path); unset($_SESSION['import_tok']); audit('students.imported', 'student', null, "created=$n rejected=" . count($bad));
        $summary = ['created' => $n, 'rejected' => count($bad), 'creds' => $ctok, 'errors' => $etok];
    } elseif ($a === 'cancel') { $tok = $_SESSION['import_tok'] ?? ''; if ($tok) { @unlink("$dir/up_$tok.csv"); } unset($_SESSION['import_tok']); redirect('admin/import.php'); }
}
panel_open('staff', 'Bulk import', 'import');
?>
<div class="page-head"><div><h1>Bulk student import</h1><p>Upload a CSV, review the preview, then confirm.</p></div><a class="btn btn-line" href="?template=1"><i class="fas fa-download"></i> Download template</a></div>
<?php if ($summary): ?>
<div class="card"><h3>Import complete</h3><dl class="kv"><dt>Accounts created</dt><dd><?= (int)$summary['created'] ?></dd><dt>Rows rejected</dt><dd><?= (int)$summary['rejected'] ?></dd></dl>
<p style="margin-top:14px" class="actions"><a class="btn btn-gold" href="?creds=<?= e($summary['creds']) ?>"><i class="fas fa-key"></i> Download credentials (one time only)</a>
<?php if ($summary['errors']): ?><a class="btn btn-line" href="?errors=<?= e($summary['errors']) ?>">Download error details</a><?php endif; ?></p>
<p class="locked">Initial passwords exist only in this file; they are stored hashed and students must change them at first sign-in.</p></div>
<?php elseif (qs('preview') && !empty($_SESSION['import_tok']) && is_file("$dir/up_{$_SESSION['import_tok']}.csv")):
    [$ok, $bad, $total] = import_check("$dir/up_{$_SESSION['import_tok']}.csv", $cols); ?>
<div class="grid g3"><div class="stat"><small>Rows read</small><b><?= (int)$total ?></b></div><div class="stat"><small>Accepted</small><b><?= count($ok) ?></b></div><div class="stat warn"><small>Rejected</small><b><?= count($bad) ?></b></div></div>
<?php if ($bad): ?><div class="card" style="margin-top:22px"><h3>Rejected rows</h3><div class="table-wrap"><table><thead><tr><th>Line</th><th>Admission no.</th><th>Problems</th></tr></thead><tbody><?php foreach (array_slice($bad, 0, 200) as $b): ?><tr><td><?= (int)$b[0] ?></td><td><?= e($b[2] ?? '') ?></td><td><?= e($b[1]) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php if ($ok): ?><div class="card"><h3>Preview (first 20 accepted)</h3><div class="table-wrap"><table><thead><tr><th>Admission</th><th>Name</th><th>Class</th></tr></thead><tbody><?php $cn = opt_classes(false); foreach (array_slice($ok, 0, 20) as $c): ?><tr><td><?= e($c['admission_no']) ?></td><td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td><td><?= e($cn[$c['class_id']] ?? '') ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="confirm">
<?php f_select('If some rows are rejected', 'mode', ['valid_only' => 'Import the valid rows only', 'all_or_nothing' => 'Import nothing unless every row is valid'], 'valid_only'); ?>
<div class="actions"><button class="btn btn-gold" <?= $ok ? '' : 'disabled' ?> data-confirm="Create <?= count($ok) ?> student account(s)?">Confirm &amp; import</button><button class="btn btn-line" name="action" value="cancel" formnovalidate>Cancel</button></div></form>
<?php else: ?>
<form method="post" enctype="multipart/form-data" class="card" style="max-width:620px"><?= csrf_field() ?><input type="hidden" name="action" value="upload"><h3>Step 1: Upload CSV</h3>
<p class="locked" style="margin-bottom:12px">Required: admission_no, first_name, last_name, class. The class (and arm, if given) must already exist. Existing admission numbers are rejected, never overwritten.</p>
<div class="field"><input type="file" name="csv" accept=".csv" required></div><button class="btn btn-gold">Upload &amp; preview</button></form>
<?php endif; panel_close();
