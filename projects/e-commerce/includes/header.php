<?php
require_once __DIR__ . '/bootstrap.php';
$page_title = isset($page_title) ? $page_title . ' | WishCraft' : 'WishCraft | Birthday Cards for Every Moment';
$page_desc  = isset($page_desc) ? $page_desc : 'Beautifully designed birthday cards for kids, partners, family and friends. Funny, heartfelt and milestone cards, delivered to your door.';
$nav_active = isset($nav_active) ? $nav_active : '';
$user = current_user();
$first = $user ? preg_split('/\s+/', trim($user['name']))[0] : '';
$count = cart_count();
$cats = categories();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?></title>
<meta name="description" content="<?= e($page_desc) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="theme-color" content="#2B1B3D">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1">
<script>document.documentElement.className = 'js';</script>
<script src="<?= e(asset('js/app.js')) ?>?v=1" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="demo-bar" role="note">Demo store: a portfolio project. No real payments are taken and no orders will be shipped.</div>
<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="WishCraft home">
      <img src="<?= e(asset('img/logo-mark.svg')) ?>" width="40" height="40" alt="">
      <span class="brand-word">Wish<span>Craft</span></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu"><span></span><span></span><span></span></button>
    <div class="nav-wrap" id="site-nav">
      <form class="search-form" role="search" action="<?= e(url('shop.php')) ?>" method="get">
        <label class="sr-only" for="q">Search cards</label>
        <input id="q" type="search" name="q" placeholder="Search cards…" value="<?= e(isset($_GET['q']) && is_string($_GET['q']) && basename($_SERVER['SCRIPT_NAME']) === 'shop.php' ? $_GET['q'] : '') ?>">
        <button type="submit" aria-label="Search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
      </form>
      <nav aria-label="Main">
        <ul class="nav-list">
          <li><a class="<?= $nav_active === 'home' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a></li>
          <li><a class="<?= $nav_active === 'shop' ? 'active' : '' ?>" href="<?= e(url('shop.php')) ?>">Shop</a></li>
          <li class="has-menu">
            <details class="menu">
              <summary class="<?= $nav_active === 'categories' ? 'active' : '' ?>">Categories</summary>
              <ul>
                <?php foreach ($cats as $slug => $c): ?>
                <li><a href="<?= e(url('shop.php?cat=' . $slug)) ?>"><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
              </ul>
            </details>
          </li>
          <li><a class="<?= $nav_active === 'about' ? 'active' : '' ?>" href="<?= e(url('about.php')) ?>">About</a></li>
          <li><a class="<?= $nav_active === 'contact' ? 'active' : '' ?>" href="<?= e(url('contact.php')) ?>">Contact</a></li>
          <?php if ($user): ?>
          <li class="nav-logout"><form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form></li>
          <?php endif; ?>
        </ul>
      </nav>
      <div class="header-actions">
        <?php if ($user): ?>
          <a class="btn btn-ghost btn-small" href="<?= e(url('account.php')) ?>">Hi, <?= e($first) ?></a>
        <?php else: ?>
          <a class="btn btn-ghost btn-small" href="<?= e(url('login.php')) ?>">Log in</a>
        <?php endif; ?>
        <a class="cart-link" href="<?= e(url('cart.php')) ?>" aria-label="Cart, <?= (int)$count ?> items">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6h15l-1.6 8.2a2 2 0 0 1-2 1.6H8.4a2 2 0 0 1-2-1.6L4.7 3H2"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>
          <span class="cart-badge" id="cartCount"<?= $count ? '' : ' hidden' ?>><?= (int)$count ?></span>
        </a>
      </div>
    </div>
  </div>
</header>
<div class="container flash-wrap" id="flash" aria-live="polite">
<?php foreach (flash_pull() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
</div>
<main id="main">
