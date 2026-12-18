<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - <?php echo htmlspecialchars($config['business_name']); ?></title>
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
    <h1>Privacy Policy</h1>

    <p>At <?php echo htmlspecialchars($config['business_name']); ?>, we value your privacy and are committed to protecting your personal information.</p>

    <h2>Information We Collect</h2>
    <p>We may collect your name, email address, mobile number, and any other information you voluntarily submit through our website forms.</p>

    <h2>How We Use Information</h2>
    <p>We use submitted information to respond to inquiries, provide support, send service-related updates, and communicate with users who have opted in.</p>

    <h2>SMS Privacy</h2>
    <p>If you opt in to receive SMS messages, message frequency may vary. Message and data rates may apply. You may opt out at any time by replying STOP. For help, reply HELP.</p>

    <h2>Sharing of Information</h2>
    <p>Mobile opt-in data, consent records, and phone numbers collected for SMS purposes will not be shared, sold, rented, or disclosed to third parties or affiliates for their marketing or promotional purposes.</p>

    <h2>Data Security</h2>
    <p>We use reasonable safeguards to protect submitted information from unauthorized access, disclosure, or misuse.</p>

    <h2>Contact</h2>
    <p>If you have privacy questions, contact us at <?php echo htmlspecialchars($config['email']); ?>.</p>

    <p><a class="btn" href="index.php">Back to Home</a></p>
</div>

</body>
</html>