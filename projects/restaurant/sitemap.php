<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach (['index.php', 'menu.php', 'about.php', 'contact.php'] as $p) echo '<url><loc>' . e(url($p)) . '</loc></url>';
foreach (db()->query('SELECT slug FROM products WHERE is_active=1') as $r) echo '<url><loc>' . e(url('product.php?slug=' . urlencode($r['slug']))) . '</loc></url>';
echo '</urlset>';
