<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('settings.manage');
$fields = ['school_name', 'school_email', 'school_phone', 'school_address', 'support_contact', 'admission_prefix', 'approved_image_hosts', 'teacher_link_hours', 'code_expiry_days', 'login_max_attempts', 'code_max_attempts'];
if (post_ok()) {
    $err = [];
    $pol = inp('fee_policy'); if (!in_array($pol, ['selected_period', 'cumulative', 'none'], true)) { $err[] = 'Invalid fee policy.'; }
    if (inp('school_name') === '') { $err[] = 'School name is required.'; }
    if (inp('school_email') !== '' && !filter_var(inp('school_email'), FILTER_VALIDATE_EMAIL)) { $err[] = 'School email is invalid.'; }
    $logo = setting('school_logo');
    if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) { [$ok, $r] = save_image($_FILES['logo'], 'students', 1048576, 500); if ($ok) { $logo = $r; } else { $err[] = $r; } }
    if ($err) { foreach ($err as $x) { flash('error', $x); } }
    else {
        foreach ($fields as $f) { $v = inp($f); if (in_array($f, ['teacher_link_hours', 'code_expiry_days', 'login_max_attempts', 'code_max_attempts'], true)) { $v = (string)max(1, (int)$v); } set_setting($f, $v); }
        set_setting('fee_policy', $pol); set_setting('release_mode', inp('release_mode') === 'admin_release' ? 'admin_release' : 'on_approval'); if ($logo) { set_setting('school_logo', $logo); }
        audit('settings.updated', 'settings', null, 'fee_policy=' . $pol); flash('success', 'Settings saved.');
    }
    redirect('admin/settings.php');
}
$s = function ($k, $d = '') { return setting($k, $d); };
panel_open('staff', 'Settings', 'settings');
?>
<div class="page-head"><div><h1>Settings</h1></div></div>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="card"><h3>School profile</h3><div class="form-grid"><?php f_input('School name', 'school_name', $s('school_name'), 'text', 'required'); f_input('Contact email', 'school_email', $s('school_email'), 'email'); f_input('Phone', 'school_phone', $s('school_phone')); f_input('Address (printed on result sheets)', 'school_address', $s('school_address'));
f_input('Help / support text shown to students', 'support_contact', $s('support_contact')); f_input('Admission number prefix', 'admission_prefix', $s('admission_prefix', 'GHC'), 'text', 'maxlength="10"'); ?>
<div class="field"><label>School logo (result sheets)</label><input type="file" name="logo" accept="image/png,image/jpeg"><small>Leave empty to keep the current logo.</small></div></div></div>
<div class="card"><h3>Result access &amp; fees</h3><div class="form-grid"><?php f_select('Outstanding-fee rule for viewing results', 'fee_policy', ['selected_period' => 'Block only if fees for the SELECTED term/session are unpaid', 'cumulative' => 'Block if ANY fees up to the selected term are unpaid', 'none' => 'Never block results because of fees'], $s('fee_policy', 'selected_period'));
f_select('When do approved results become visible?', 'release_mode', ['on_approval' => 'As soon as the class teacher approves the class', 'admin_release' => 'Only after an administrator also ticks "Released" for the term'], $s('release_mode', 'on_approval'));
f_input('Default scratch-code expiry (days)', 'code_expiry_days', $s('code_expiry_days', '365'), 'number', 'min="1"'); f_input('Max wrong code attempts / 30 min', 'code_max_attempts', $s('code_max_attempts', '5'), 'number', 'min="1"'); f_input('Max failed sign-ins / 15 min', 'login_max_attempts', $s('login_max_attempts', '5'), 'number', 'min="1"'); ?></div>
<p class="locked">Scratch-code price is managed under <a href="scratch.php">Scratch Codes</a>. Currency: <?= e(setting('currency', 'NGN')) ?>.</p></div>
<div class="card"><h3>Teachers &amp; content</h3><div class="form-grid"><?php f_input('Teacher link validity (hours)', 'teacher_link_hours', $s('teacher_link_hours', '72'), 'number', 'min="1"'); f_input('Approved external image hosts (comma-separated)', 'approved_image_hosts', $s('approved_image_hosts'), 'text', 'placeholder="images.example.com"', 'Only HTTPS images from these hosts can be used in news/events.'); ?></div></div>
<div class="card"><h3>Payment integration status</h3><dl class="kv"><dt>Paystack</dt><dd><?= paystack_configured() ? '<span class="badge badge-ok">Configured (' . e(paystack_mode()) . ' mode)</span>' : '<span class="badge badge-bad">Not configured</span>' ?></dd><dt>Webhook URL</dt><dd><code class="inline"><?= e(app_url('api/paystack-webhook.php')) ?></code></dd><dt>Callback URL</dt><dd><code class="inline"><?= e(app_url('portal/payment-callback.php')) ?></code></dd></dl>
<p class="locked" style="margin-top:8px">API keys live in the server config file, never in the database or browser.</p></div>
<button class="btn btn-gold">Save settings</button></form>
<?php panel_close();
