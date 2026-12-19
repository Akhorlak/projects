<?php require_once __DIR__ . "/../app/bootstrap.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Great Heights College</title>

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="shortcut icon" type="image/icon" href="assets/images/logo.png">

    <!-- Font Awesome -->
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<!-- TOP BAR -->
<div class="top-bar">
    Admissions are currently open for 2026 Academic Session
</div>

<!-- HEADER -->
<header class="header">

    <!-- LOGO -->
    <div class="logo">

        <img src="assets/images/logo.png" alt="School Logo">

        <h2>Great Heights College</h2>

    </div>

    <!-- DESKTOP NAV -->
    <nav class="desktop-nav">

        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="about-us.php">About</a></li>
            <li><a href="news.php">News</a></li>
            <li><a href="events.php">Events</a></li>
            <li><a href="#">Schools</a></li>
            <li><a href="#">Archive</a></li>
            <li><a href="portal/">Student Portal</a></li>			
            <li><a href="contact-us.php">Contact</a></li>
        </ul>

    </nav>

    <!-- MOBILE HAMBURGER -->
    <div class="hamburger" id="hamburger">
        <i class="fa-solid fa-bars"></i>
    </div>

</header>

<!-- MOBILE MENU -->
<div class="mobile-menu" id="mobileMenu">
	<div class="close-menu" id="closeMenu"> <i class="fa-solid fa-xmark"></i> </div>

    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="about-us.php">About</a></li>
        <li><a href="news.php">News</a></li>
        <li><a href="events.php">Events</a></li>
        <li><a href="#">Schools</a></li>
        <li><a href="#">Archive</a></li>
		<li><a href="portal/">Student Portal</a></li>
        <li><a href="contact-us.php">Contact</a></li>
    </ul>

</div>