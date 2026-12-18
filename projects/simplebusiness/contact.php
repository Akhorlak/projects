<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - <?php echo htmlspecialchars($config['business_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="img/favicon.png">
<link rel="icon" type="image/png" sizes="16x16" href="img/favicon.png">
<link rel="apple-touch-icon" href="img/favicon.png">
</head>
<body>

<header>
    <div class="container">
<div><img src="img/logo.png" alt="<?php echo htmlspecialchars($config['business_name']); ?>" class="site-logo"></div>
</div>
</header>

<div class="container section">
    <h1>Contact Us</h1>

    <div class="info-grid">
        <div class="info-box">
            <h3>Business Name</h3>
            <p><?php echo htmlspecialchars($config['business_name']); ?></p>
        </div>
        <div class="info-box">
            <h3>Email</h3>
            <p><?php echo htmlspecialchars($config['email']); ?></p>
        </div>
        <div class="info-box">
            <h3>Phone</h3>
            <p><?php echo htmlspecialchars($config['phone']); ?></p>
        </div>
        <div class="info-box">
            <h3>Hours</h3>
            <p><?php echo htmlspecialchars($config['business_hours']); ?></p>
        </div>
    </div>

    <p><a class="btn" href="index.php#contact">Go to Contact Form</a></p>
</div>

</body>
</html>