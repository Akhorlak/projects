<?php
require_once __DIR__ . '/../includes/admin-layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); db()->prepare('UPDATE contact_messages SET is_read=1 WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]); redirect('admin/messages.php'); }
adm_head('Messages');
foreach (db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200') as $m) echo '<div class="co-card' . ($m['is_read'] ? '' : ' unread') . '"><b>' . e($m['subject']) . '</b><span class="muted small">' . e($m['name']) . ' &lt;' . e($m['email']) . '&gt; · ' . e($m['created_at']) . '</span><p>' . nl2br(e($m['message'])) . '</p>' . ($m['is_read'] ? '' : '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . $m['id'] . '"><button class="btn btn-sm">Mark read</button></form>') . '</div>';
adm_foot();
