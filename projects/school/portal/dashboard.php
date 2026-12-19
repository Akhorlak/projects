<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$page_title = 'Dashboard'; $active = 'dashboard';
$cur = current_period();
$enr = $cur ? student_enrollment($s['id'], $cur['session_id']) : null;
$subjectCount = $enr ? count(student_subjects($s['id'], $cur['session_id'], $enr['class_id'], $enr['department_id'])) : 0;
$fees = ($cur && $enr) ? fee_status($s['id'], $cur) : null;
$news = rows("SELECT id, title, slug, summary, published_at FROM news WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3");
$events = rows("SELECT id, title, venue, starts_at FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT 3");
$published = rows("SELECT p.id, p.term, ses.year,
        (SELECT COUNT(*) FROM result_access ra WHERE ra.student_id = ? AND ra.period_id = p.id) AS unlocked
    FROM academic_periods p JOIN academic_sessions ses ON ses.id = p.session_id
    JOIN student_enrollments en ON en.session_id = ses.id AND en.student_id = ?
    WHERE p.is_active = 1 AND (? = 'on_approval' OR p.results_published = 1)
      AND EXISTS (SELECT 1 FROM class_result_approvals ca WHERE ca.period_id = p.id AND ca.class_id = en.class_id AND (ca.arm_id = 0 OR ca.arm_id = IFNULL(en.arm_id, 0)))
    ORDER BY ses.year DESC, p.term DESC LIMIT 3", [$s['id'], $s['id'], release_mode()]);
$pendingPay = (int)val("SELECT COUNT(*) FROM payments WHERE student_id = ? AND status = 'pending' AND method = 'paystack' AND created_at > (NOW() - INTERVAL 2 DAY)", [$s['id']]);
include 'includes/header.php';
?>
<div class="hero-card">
  <img src="<?= e($s['photo'] ? img_src($s['photo']) : base_url('portal/assets/images/user.png')) ?>" alt="">
  <div><h1><?= e($s['first_name'] . ' ' . $s['last_name']) ?></h1><p>Admission No. <?= e($s['admission_no']) ?></p>
    <div class="chips">
      <span class="chip"><?= $enr ? e($enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '')) : ($s['class_name'] ? e($s['class_name']) : 'Class not assigned') ?></span>
      <span class="chip"><?= $cur ? e(period_label($cur)) : 'No current term set' ?></span>
    </div></div>
</div>
<?php if ($cur && !$enr): ?><div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i><span>You are not enrolled for the current session yet. Please contact the school office.</span></div><?php endif; ?>
<?php if ($fees && $fees['outstanding'] > 0): ?><div class="alert alert-warning"><i class="fas fa-receipt"></i><span>Outstanding school fees: <b><?= e(naira($fees['outstanding'])) ?></b>. <a href="fees.php">View &amp; pay</a></span></div><?php endif; ?>
<?php if ($pendingPay): ?><div class="alert alert-info"><i class="fas fa-clock"></i><span>You have a payment awaiting confirmation. It will be applied automatically once Paystack confirms it. <a href="fees.php">Check status</a></span></div><?php endif; ?>

<div class="quick">
  <a href="results.php"><i class="fas fa-file-signature"></i>Results</a><a href="subjects.php"><i class="fas fa-book-open"></i>Subjects</a>
  <a href="profile.php"><i class="fas fa-id-card"></i>Profile</a><a href="settings.php"><i class="fas fa-cog"></i>Settings</a><a href="news.php"><i class="fas fa-newspaper"></i>News &amp; Events</a>
</div>
<div class="grid g3" style="margin-bottom:22px">
  <div class="stat"><i class="fas fa-book"></i><small>Registered subjects</small><b><?= $enr ? $subjectCount : '—' ?></b></div>
  <div class="stat <?= ($fees && $fees['outstanding'] > 0) ? 'warn' : '' ?>"><i class="fas fa-receipt"></i><small>Fee status (current term)</small>
    <b style="font-size:20px"><?= !$fees ? '—' : ($fees['total'] == 0 ? 'No fees set' : ($fees['outstanding'] > 0 ? e(naira($fees['outstanding'])) . ' due' : 'Fully paid')) ?></b></div>
  <div class="stat"><i class="fas fa-calendar-check"></i><small>Last sign-in</small><b style="font-size:18px"><?= e(fdatetime($s['last_login_at'])) ?></b></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Recently published results</h3>
    <?php if (!$published): ?><div class="empty"><i class="fas fa-file-alt"></i><p>No results have been published for you yet.</p></div>
    <?php else: ?><ul class="list-plain"><?php foreach ($published as $p): ?>
      <li><span><b><?= e(term_name($p['term'])) ?>, <?= e($p['year']) ?></b><br><small class="locked"><i class="fas fa-<?= $p['unlocked'] ? 'lock-open' : 'lock' ?>"></i><?= $p['unlocked'] ? 'Unlocked' : 'Locked: scratch code needed' ?></small></span>
      <a class="btn btn-sm btn-line" href="results.php?session=<?= (int)$p['year'] ?>&term=<?= (int)$p['term'] ?>">Open</a></li><?php endforeach; ?></ul><?php endif; ?></div>
  <div class="card"><h3>Upcoming events</h3>
    <?php if (!$events): ?><div class="empty"><i class="fas fa-calendar"></i><p>No upcoming events.</p></div>
    <?php else: ?><ul class="list-plain"><?php foreach ($events as $ev): ?>
      <li><span><b><?= e($ev['title']) ?></b><br><small class="locked"><?= e($ev['venue'] ?: '') ?></small></span><span><?= e(fdate($ev['starts_at'], 'j M')) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<div class="card"><h3>School news &amp; announcements</h3>
  <?php if (!$news): ?><div class="empty"><i class="fas fa-newspaper"></i><p>No news yet.</p></div>
  <?php else: ?><ul class="list-plain"><?php foreach ($news as $n): ?>
    <li><span><a href="<?= e(base_url('news-view.php?slug=' . urlencode($n['slug']))) ?>"><b><?= e($n['title']) ?></b></a><br><small class="locked"><?= e($n['summary']) ?></small></span><span class="locked"><?= e(fdate($n['published_at'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
