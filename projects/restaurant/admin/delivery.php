<?php
require_once __DIR__ . '/../includes/admin-layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $vals = ['delivery_fee' => $_POST['delivery_fee'] ?? '', 'free_delivery_over' => $_POST['free_delivery_over'] ?? '', 'tax_rate' => $_POST['tax_percent'] ?? ''];
    $ok = true; foreach ($vals as $v) if (!preg_match('/^\d{1,6}(\.\d{1,4})?$/', $v)) $ok = false;
    if (!$ok || (float) $vals['tax_rate'] > 100) flash('error', 'Enter valid non-negative numbers.');
    else { $vals['tax_rate'] = (string) ((float) $vals['tax_rate'] / 100); $st = db()->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)'); foreach ($vals as $k => $v) $st->execute([$k, $v]); flash('success', 'Saved.'); }
    redirect('admin/delivery.php');
}
adm_head('Delivery & Tax');
echo '<form method="post" class="co-card narrow">' . csrf_field() . '<label>Delivery fee (' . e(cfg('currency_symbol')) . ')<input name="delivery_fee" required value="' . e((string) cfg('delivery_fee')) . '"></label><label>Free delivery over (0 = never)<input name="free_delivery_over" required value="' . e((string) cfg('free_delivery_over')) . '"></label><label>Tax rate (%)<input name="tax_percent" required value="' . e((string) round(cfg('tax_rate') * 100, 4)) . '"></label><button class="btn btn-sm">Save</button></form><p class="muted small">Saved values override the .env defaults. Per-area fees are not implemented yet.</p>';
adm_foot();
