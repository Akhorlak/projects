<?php
require_once __DIR__ . '/../includes/admin-layout.php';
$q = fn($sql) => (float) db()->query($sql)->fetchColumn();
adm_head('Dashboard');
$stats = [['Orders', $q('SELECT COUNT(*) FROM orders')], ['Pending orders', $q("SELECT COUNT(*) FROM orders WHERE status='pending'")], ['Revenue (paid)', money($q("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'"))], ['Customers', $q("SELECT COUNT(*) FROM users WHERE role='customer'")], ['Active products', $q('SELECT COUNT(*) FROM products WHERE is_active=1')], ['Unread messages', $q('SELECT COUNT(*) FROM contact_messages WHERE is_read=0')]];
echo '<div class="stats">'; foreach ($stats as [$l, $v]) echo '<div class="stat"><span>' . e($l) . '</span><b>' . e((string) (is_float($v) ? (int) $v : $v)) . '</b></div>'; echo '</div><h2>Recent orders</h2><div class="tbl-wrap"><table class="tbl"><tr><th>Ref</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>';
foreach (db()->query('SELECT reference,customer_name,total,status,created_at FROM orders ORDER BY id DESC LIMIT 8') as $o) echo '<tr><td><a href="orders.php?ref=' . urlencode($o['reference']) . '">' . e($o['reference']) . '</a></td><td>' . e($o['customer_name']) . '</td><td>' . money((float) $o['total']) . '</td><td>' . e($o['status']) . '</td><td>' . e($o['created_at']) . '</td></tr>';
echo '</table></div>'; adm_foot();
