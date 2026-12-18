<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Terms - <?php echo htmlspecialchars($config['business_name']); ?></title>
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
    <h1>SMS Terms</h1>

    <div class="info-grid">
        <div class="info-box">
            <h3>Program Name</h3>
            <p><?php echo htmlspecialchars($config['business_name']); ?> Alerts & Support</p>
        </div>

        <div class="info-box">
            <h3>Message Purpose</h3>
            <p>Customer care, service updates, account-related notifications, and cybersecurity support messages.</p>
        </div>

        <div class="info-box">
            <h3>Opt-In</h3>
            <p>Users opt in by submitting the website form and checking the consent checkbox.</p>
        </div>

        <div class="info-box">
            <h3>Message Frequency</h3>
            <p>Message frequency varies.</p>
        </div>

        <div class="info-box">
            <h3>Rates</h3>
            <p>Message and data rates may apply.</p>
        </div>

        <div class="info-box">
            <h3>Opt-Out / Help</h3>
            <p>Reply STOP to opt out. Reply HELP for help.</p>
        </div>

        <div class="info-box">
            <h3>Consent</h3>
            <p>Consent to receive SMS messages is not a condition of purchase.</p>
        </div>

        <div class="info-box">
            <h3>Policies</h3>
            <p>
                <a href="privacy-policy.php">Privacy Policy</a><br>
                <a href="terms.php">Terms & Conditions</a>
            </p>
        </div>
    </div>

    <h2>Sample Message</h2>
    <div class="code-box">
        <?php echo htmlspecialchars($config['business_name']); ?>: Your request has been received and our team will review it shortly. Reply STOP to opt out. Reply HELP for help.
    </div>

    <p style="margin-top:20px;">
        <a class="btn" href="index.php">Back to Home</a>
    </p>
</div>

</body>
</html>