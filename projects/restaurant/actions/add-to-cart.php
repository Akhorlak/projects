<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(json_encode(['ok' => false])); }
csrf_check();
$pid = (int) ($_POST['product_id'] ?? 0);
$qty = max(1, min(20, (int) ($_POST['qty'] ?? 1)));
$opts = array_values(array_unique(array_map('intval', (array) ($_POST['options'] ?? []))));
sort($opts);
$s = db()->prepare('SELECT id,name FROM products WHERE id=? AND is_active=1'); $s->execute([$pid]);
if (!($p = $s->fetch())) { http_response_code(404); exit(json_encode(['ok' => false, 'message' => 'Item unavailable.'])); }
$key = $pid . '|' . implode(',', $opts);
$cur = $_SESSION['cart'][$key]['qty'] ?? 0;
$_SESSION['cart'][$key] = ['product_id' => $pid, 'options' => $opts, 'qty' => min(20, $cur + $qty)];
echo json_encode(['ok' => true, 'count' => cart_count(), 'message' => $p['name'] . ' added to cart']);
