<?php
require_once __DIR__ . '/../includes/admin-layout.php';
adm_head('Customers');
echo '<div class="tbl-wrap"><table class="tbl"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th></tr>';
foreach (db()->query("SELECT u.name,u.email,u.phone,u.created_at,(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) n FROM users u WHERE u.role='customer' ORDER BY u.id DESC LIMIT 300") as $u) echo '<tr><td>' . e($u['name']) . '</td><td>' . e($u['email']) . '</td><td>' . e($u['phone']) . '</td><td>' . (int) $u['n'] . '</td><td>' . e($u['created_at']) . '</td></tr>';
echo '</table></div>'; adm_foot();
