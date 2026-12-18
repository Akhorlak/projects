<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - <?php echo htmlspecialchars($config['business_name']); ?></title>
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
    <h1>Terms & Conditions</h1>

    <p>By using this website, you agree to these Terms & Conditions.</p>

    <h2>Website Use</h2>
    <p>You agree to use this website only for lawful purposes and in a way that does not harm the website, the business, or other users.</p>

    <h2>Communications Consent</h2>
    <p>By submitting your information through our forms and checking the consent box where applicable, you agree to receive communications from <?php echo htmlspecialchars($config['business_name']); ?>.</p>

    <h2>SMS Terms</h2>
    <p>Users who opt in may receive customer care, support, service-related, or business communication messages. Message frequency varies. Message and data rates may apply. Reply STOP to unsubscribe. Reply HELP for help.</p>

    <h2>Consent Conditions</h2>
    <p>Consent to receive SMS messages is not a condition of purchase. Users must actively opt in through the website form.</p>

    <h2>Changes</h2>
    <p>We may update these terms from time to time. Continued use of the website means you accept any revised terms.</p>

    <h2>Contact</h2>
    <p>For questions about these terms, contact <?php echo htmlspecialchars($config['email']); ?>.</p>

    <p><a class="btn" href="index.php">Back to Home</a></p>
</div>

</body>
</html>