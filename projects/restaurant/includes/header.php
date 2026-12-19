<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? cfg('brand') . ' — ' . cfg('tagline');
$pageDesc = $pageDesc ?? 'Delicious meals, made fresh and delivered to your doorstep.';
$nav = ['index.php' => 'Home', 'menu.php' => 'Menu', 'about.php' => 'About', 'contact.php' => 'Contact'];
$cur = basename($_SERVER['SCRIPT_NAME']);
$user = current_user();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta name="csrf" content="<?= csrf_token() ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Caveat:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="container header-in">
    <a href="<?= url('index.php') ?>" class="logo" aria-label="keoraEats home"><img src="<?= img('logo.png') ?>" alt="keoraEats" width="130" height="44"></a>
    <nav id="nav" class="nav" aria-label="Main">
      <?php foreach ($nav as $f => $label): ?>
        <a href="<?= url($f) ?>" class="<?= $cur === $f ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="header-actions">
      <button class="icon-btn" id="searchToggle" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      <?php if ($user): ?>
        <a href="<?= url('account.php') ?>" class="acct"><i class="fa-regular fa-user"></i><span><?= e(explode(' ', $user['name'])[0]) ?></span></a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="acct"><i class="fa-regular fa-user"></i><span>Login / Sign Up</span></a>
      <?php endif; ?>
      <a href="<?= url('cart.php') ?>" class="icon-btn cart-link" aria-label="Cart"><i class="fa-solid fa-cart-shopping"></i><b class="badge" id="cartCount"><?= cart_count() ?></b></a>
      <button class="icon-btn burger" id="burger" aria-label="Menu" aria-expanded="false" aria-controls="nav"><i class="fa-solid fa-bars"></i></button>
    </div>
  </div>
  <form class="searchbar" id="searchbar" action="<?= url('search.php') ?>" method="get" hidden>
    <div class="container"><input type="search" name="q" placeholder="Search dishes…" aria-label="Search dishes" required><button class="btn btn-sm">Search</button></div>
  </form>
</header>
<div class="toasts" id="toasts" aria-live="polite"></div>
<main id="main">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="container"><div class="alert alert-<?= e($t) ?>" role="alert"><?= e($m) ?></div></div><?php endforeach; unset($_SESSION['flash']); ?>
