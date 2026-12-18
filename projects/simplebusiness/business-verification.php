<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Verification - <?php echo htmlspecialchars($config['business_name']); ?></title>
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
    <h1>Business Verification</h1>
    <p>This page is provided to identify our business, communication purpose, and messaging compliance practices.</p>

    <div class="info-grid">
        <div class="info-box">
            <h3>Legal Business Name</h3>
            <p><?php echo htmlspecialchars($config['business_name']); ?></p>
        </div>

        <div class="info-box">
            <h3>Brand Name</h3>
            <p><?php echo htmlspecialchars($config['brand_name']); ?></p>
        </div>

        <div class="info-box">
            <h3>Domain</h3>
            <p><?php echo htmlspecialchars($config['domain']); ?></p>
        </div>

        <div class="info-box">
            <h3>Contact Email</h3>
            <p><?php echo htmlspecialchars($config['email']); ?></p>
        </div>

        <div class="info-box">
            <h3>Contact Phone</h3>
            <p><?php echo htmlspecialchars($config['phone']); ?></p>
        </div>

        <div class="info-box">
            <h3>Business Address</h3>
            <p><?php echo htmlspecialchars($config['address']); ?></p>
        </div>
    </div>

    <h2>Messaging Purpose</h2>
    <p><?php echo htmlspecialchars($config['campaign_purpose']); ?></p>

    <h2>Business Credentials</h2>

    <div class="info-grid">
        <div class="info-box">
            <h3>BBB Registration</h3>
            <p>
                <?php echo htmlspecialchars($config['business_name']); ?> has been registered with the
                Better Business Bureau (BBB) since 2023.
            </p>
            <p class="small">
                <a href="https://www.bbb.org/us/ga/snellville/profile/network-computer/chrishart-cybersec-llc-0443-91836573" target="_blank" rel="noopener noreferrer">View BBB Listing</a>
            </p>
        </div>

        <div class="info-box">
            <h3>Compliance & Transparency</h3>
            <p>
                Our business maintains transparent communication practices, clear opt-in consent
                procedures, and publicly available policies to support responsible messaging and
                customer communication.
            </p>
        </div>
    </div>

    <h2>Opt-In Method</h2>
    <p><?php echo htmlspecialchars($config['opt_in_method']); ?></p>
    <p>Users opt in through a website form and must actively check a consent checkbox before submitting their details.</p>

    <h2>Opt-Out Method</h2>
    <p><?php echo htmlspecialchars($config['opt_out_method']); ?></p>

    <h2>Example SMS Message</h2>
    <div class="code-box">
        <?php echo htmlspecialchars($config['business_name']); ?>: Your support request has been received. Our team will review it shortly. Reply STOP to opt out. Reply HELP for help.
    </div>

    <h2>Compliance Summary</h2>
    <table>
        <tr>
            <th>Item</th>
            <th>Status</th>
        </tr>
        <tr>
            <td>Privacy Policy</td>
            <td><a href="privacy-policy.php">Available</a></td>
        </tr>
        <tr>
            <td>Terms & Conditions</td>
            <td><a href="terms.php">Available</a></td>
        </tr>
        <tr>
            <td>Consent Checkbox</td>
            <td>Enabled on website form</td>
        </tr>
        <tr>
            <td>Message Frequency Disclosure</td>
            <td>Included</td>
        </tr>
        <tr>
            <td>Message and Data Rates Disclosure</td>
            <td>Included</td>
        </tr>
        <tr>
            <td>STOP / HELP Instructions</td>
            <td>Included</td>
        </tr>
        <tr>
            <td>Consent Logging</td>
            <td>Stored in server CSV logs</td>
        </tr>
        <tr>
			<td>BBB Registration</td>
            <td>Registered since 2023</td>
        </tr>
    </table>

    <p><a class="btn" href="index.php">Back to Home</a></p>
</div>

</body>
</html>