<?php
require_once __DIR__ . '/functions.php';
$admin = require_admin();
function adm_head(string $title): void {
    global $admin; $cur = basename($_SERVER['SCRIPT_NAME']);
    $links = ['index.php' => ['Dashboard', 'fa-gauge'], 'orders.php' => ['Orders', 'fa-receipt'], 'products.php' => ['Products', 'fa-utensils'], 'categories.php' => ['Categories', 'fa-tags'], 'customers.php' => ['Customers', 'fa-users'], 'messages.php' => ['Messages', 'fa-envelope'], 'delivery.php' => ['Delivery & Tax', 'fa-truck']];
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' — Admin</title>'
        . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">'
        . '<link rel="stylesheet" href="' . url('assets/css/style.css') . '"><link rel="stylesheet" href="' . url('assets/css/admin.css') . '"></head><body class="adm"><aside class="adm-side"><a class="flogo" href="index.php">keora<span>Eats</span></a><nav>';
    foreach ($links as $f => [$l, $i]) echo '<a class="' . ($cur === $f ? 'on' : '') . '" href="' . $f . '"><i class="fa-solid ' . $i . '"></i> ' . $l . '</a>';
    echo '<a href="' . url('index.php') . '"><i class="fa-solid fa-arrow-up-right-from-square"></i> View site</a><form method="post" action="' . url('logout.php') . '">' . csrf_field() . '<button class="lo"><i class="fa-solid fa-right-from-bracket"></i> Log out</button></form></nav></aside><main class="adm-main"><h1>' . e($title) . '</h1>';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert alert-' . e($t) . '" role="alert">' . e($m) . '</div>'; unset($_SESSION['flash']);
}
function adm_foot(): void { echo '</main></body></html>'; }
function adm_post(): void { if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check(); }
