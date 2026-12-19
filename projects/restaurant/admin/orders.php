<?php
require_once __DIR__ . '/../includes/admin-layout.php';
$statuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled']; $pays = ['pending', 'paid', 'failed', 'refunded'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $st = $_POST['status'] ?? ''; $ps = $_POST['payment_status'] ?? ''; $ref = $_POST['ref'] ?? '';
    if (in_array($st, $statuses, true) && in_array($ps, $pays, true)) {
        $pdo = db(); $pdo->beginTransaction();
        $pdo->prepare('UPDATE orders SET status=?, payment_status=? WHERE reference=?')->execute([$st, $ps, $ref]);
        $pdo->prepare('UPDATE payments p JOIN orders o ON o.id=p.order_id SET p.status=? WHERE o.reference=?')->execute([$ps, $ref]);
        $pdo->commit(); flash('success', 'Order updated.');
    } else flash('error', 'Invalid status.');
    redirect('admin/orders.php?ref=' . urlencode($ref));
}
adm_head('Orders');
if ($ref = trim($_GET['ref'] ?? '')) {
    $o = db()->prepare('SELECT * FROM orders WHERE reference=?'); $o->execute([$ref]); $o = $o->fetch();
    if (!$o) echo '<p>Not found.</p>'; else {
        $its = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $its->execute([$o['id']]);
        echo '<div class="co-card"><b>' . e($o['reference']) . '</b> · ' . e($o['created_at']) . '<p>' . e($o['customer_name']) . ' · ' . e($o['customer_phone']) . ' · ' . e($o['customer_email']) . '</p><p>' . e($o['address'] . ', ' . $o['city'] . ', ' . $o['state']) . '</p>' . ($o['instructions'] ? '<p class="muted">Note: ' . e($o['instructions']) . '</p>' : '') . '<div class="totals">';
        foreach ($its->fetchAll() as $i) echo '<div><span>' . (int) $i['quantity'] . ' × ' . e($i['product_name']) . ($i['options_text'] ? ' (' . e($i['options_text']) . ')' : '') . '</span><span>' . money((float) $i['line_total']) . '</span></div>';
        echo '<div><span>Delivery</span><span>' . money((float) $o['delivery_fee']) . '</span></div><div><span>Tax</span><span>' . money((float) $o['tax']) . '</span></div><div class="grand"><span>Total</span><span>' . money((float) $o['total']) . '</span></div></div>'
            . '<form method="post" class="inline wrap">' . csrf_field() . '<input type="hidden" name="ref" value="' . e($o['reference']) . '"><label>Status <select name="status">';
        foreach ($statuses as $s) echo '<option ' . ($s === $o['status'] ? 'selected' : '') . '>' . $s . '</option>';
        echo '</select></label><label>Payment <select name="payment_status">'; foreach ($pays as $s) echo '<option ' . ($s === $o['payment_status'] ? 'selected' : '') . '>' . $s . '</option>';
        echo '</select></label><button class="btn btn-sm">Update</button></form></div><p><a class="more" href="orders.php">← All orders</a></p>';
    }
} else {
    echo '<div class="tbl-wrap"><table class="tbl"><tr><th>Ref</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th></tr>';
    foreach (db()->query('SELECT reference,customer_name,total,status,payment_status,created_at FROM orders ORDER BY id DESC LIMIT 200') as $o) echo '<tr><td><a href="?ref=' . urlencode($o['reference']) . '">' . e($o['reference']) . '</a></td><td>' . e($o['customer_name']) . '</td><td>' . money((float) $o['total']) . '</td><td>' . e($o['status']) . '</td><td>' . e($o['payment_status']) . '</td><td>' . e($o['created_at']) . '</td></tr>';
    echo '</table></div>';
}
adm_foot();
