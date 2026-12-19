<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$page_title = 'My Profile'; $active = 'profile';
$cur = current_period(); $enr = $cur ? student_enrollment($s['id'], $cur['session_id']) : null;
include 'includes/header.php';
$managed = '<span class="locked"><i class="fas fa-lock"></i>Managed by the school</span>';
$v = function ($x) { return $x !== null && $x !== '' ? e($x) : '<span class="locked">Not provided</span>'; };
?>
<div class="page-head"><div><h1>My Profile</h1><p>Official information is maintained by the school.</p></div><a class="btn btn-line" href="settings.php"><i class="fas fa-pen"></i> Edit contact details</a></div>
<div class="grid g2">
<div class="card"><h3>Official information</h3>
  <div style="display:flex;gap:18px;margin-bottom:16px;align-items:center"><img src="<?= e($s['photo'] ? img_src($s['photo']) : base_url('portal/assets/images/user.png')) ?>" alt="" style="width:96px;height:96px;object-fit:cover;border:2px solid var(--gold)"><div><h2><?= e(trim($s['first_name'] . ' ' . $s['middle_name'] . ' ' . $s['last_name'])) ?></h2><?= status_badge($s['status']) ?></div></div>
  <dl class="kv"><dt>Admission number</dt><dd><?= e($s['admission_no']) ?></dd>
    <dt>Class &amp; arm</dt><dd><?= $enr ? e($enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '')) : $v($s['class_name']) ?></dd>
    <dt>Gender</dt><dd><?= $v($s['gender'] ? ucfirst($s['gender']) : '') ?></dd>
    <dt>Date of birth</dt><dd><?= $s['date_of_birth'] ? e(fdate($s['date_of_birth'])) : $v('') ?></dd>
    <dt>Admission date</dt><dd><?= $s['admission_date'] ? e(fdate($s['admission_date'])) : $v('') ?></dd></dl>
  <p class="locked" style="margin-top:12px"><i class="fas fa-lock"></i>These details are managed by the school. Contact the office to correct them.</p></div>
<div class="grid" style="align-content:start">
<div class="card"><h3>Contact details <small class="locked">(you can edit these)</small></h3>
  <dl class="kv"><dt>Email</dt><dd><?= $v($s['email']) ?></dd><dt>Phone</dt><dd><?= $v($s['phone']) ?></dd><dt>Address</dt><dd><?= $v($s['address']) ?></dd></dl></div>
<div class="card"><h3>Parent / guardian <small class="locked">(managed by school)</small></h3>
  <dl class="kv"><dt>Name</dt><dd><?= $v($s['guardian_name']) ?></dd><dt>Phone</dt><dd><?= $v($s['guardian_phone']) ?></dd><dt>Email</dt><dd><?= $v($s['guardian_email']) ?></dd></dl></div>
</div></div>
<?php include 'includes/footer.php'; ?>
