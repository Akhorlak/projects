<?php require "config.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo htmlspecialchars($config['business_name']); ?></title>

<meta name="description" content="Professional cybersecurity solutions for individuals and businesses.">

<link rel="stylesheet" href="style.css">
<link rel="icon" type="image/png" sizes="32x32" href="img/favicon.png">
<link rel="icon" type="image/png" sizes="16x16" href="img/favicon.png">
<link rel="apple-touch-icon" href="img/favicon.png">

<!-- Business structured data -->
<script type="application/ld+json">
{
 "@context": "https://schema.org",
 "@type": "ProfessionalService",
 "name": "<?php echo htmlspecialchars($config['business_name']); ?>",
 "url": "https://<?php echo htmlspecialchars($config['domain']); ?>/",
 "email": "<?php echo htmlspecialchars($config['email']); ?>",
 "telephone": "<?php echo htmlspecialchars($config['phone']); ?>",
 "address": {
   "@type": "PostalAddress",
   "streetAddress": "<?php echo htmlspecialchars($config['address']); ?>",
   "addressCountry": "US"
 },
 "areaServed": "United States",
 "description": "Cybersecurity consulting, security support, and cyber awareness services for individuals and businesses.",
 "sameAs": [
   "https://www.bbb.org/us/ga/snellville/profile/network-computer/chrishart-cybersec-llc-0443-91836573"
 ]
}
</script>

</head>
<body>

<header>
<div class="container">
<div><img src="img/logo.png" alt="<?php echo htmlspecialchars($config['business_name']); ?>" class="site-logo"></div>
</div>
</header>
<section class="hero">
<div class="container">
<h1>Stay Safe Online with Our Security Services</h1>
<p>
Professional cybersecurity solutions for individuals and businesses.
We help protect your systems, strengthen online safety,
and provide dependable security support.
</p>

<a class="btn" href="#contact">Contact Us</a>
<a class="btn" href="#subscribe">Subscribe</a>
</div>
</section>

<section class="section">
<div class="container">

<h2>Our Story</h2>

<div class="cards">

<div class="card">
<h3>Security Consulting</h3>
<p>
We help businesses identify vulnerabilities and improve their cybersecurity
readiness with practical guidance and risk reduction strategies.
</p>
</div>

<div class="card">
<h3>Threat Monitoring</h3>
<p>
We support clients with monitoring, response awareness,
and security-focused communication to help keep systems protected.
</p>
</div>

<div class="card">
<h3>Cyber Education</h3>
<p>
We provide training and awareness resources so individuals and
organizations can make better decisions online and reduce risks.
</p>
</div>

</div>
</div>
</section>

<section id="contact" class="section">
<div class="container">

<h2>Contact Us</h2>

<?php if (isset($_GET['contact']) && $_GET['contact'] === 'success'): ?>
<div class="notice success">Your message has been sent successfully.</div>
<?php endif; ?>

<?php if (isset($_GET['contact']) && $_GET['contact'] === 'error'): ?>
<div class="notice error">There was a problem sending your message.</div>
<?php endif; ?>

<form method="POST" action="submit-contact.php">

<input type="text" name="name" placeholder="Full Name" required>

<input type="email" name="email" placeholder="Email Address" required>

<input type="tel" name="phone" placeholder="Phone Number">

<textarea name="message" placeholder="Your Message" required></textarea>

<button class="btn" type="submit">Send Message</button>

</form>

</div>
</section>

<section id="subscribe" class="section">
<div class="container">

<h2>Subscribe for Updates</h2>

<?php if (isset($_GET['subscribe']) && $_GET['subscribe'] === 'success'): ?>
<div class="notice success">Subscription received successfully.</div>
<?php endif; ?>

<?php if (isset($_GET['subscribe']) && $_GET['subscribe'] === 'error'): ?>
<div class="notice error">Please complete the form and accept the consent checkbox.</div>
<?php endif; ?>

<form method="POST" action="subscribe.php">

<input type="text" name="name" placeholder="Full Name" required>

<input type="email" name="email" placeholder="Email Address" required>

<input type="tel" name="phone" placeholder="Mobile Number" required>

<p class="small">
Sign up to receive customer care, service updates, account-related notifications,and cybersecurity support messages from <?php echo htmlspecialchars($config['business_name']); ?>.
</p>

<p class="small">
You will only receive SMS or email communications after submitting this form
and providing explicit consent. Consent is not a condition of purchase.
</p>

<div class="checkbox">
<input type="checkbox" id="consent" name="consent" value="yes" required>

<label for="consent">
<?php echo htmlspecialchars($config['sms_notice']); ?>

View our
<a href="privacy-policy.php">Privacy Policy</a>
and
<a href="terms.php">Terms & Conditions</a>.
</label>
</div>

<button class="btn" type="submit">Subscribe</button>

</form>

<p class="small">
SMS consent is collected through this website form only.
Users may opt out any time by replying STOP.
</p>

</div>
</section>

<section class="section">
<div class="container">
<h2>SMS Program Details</h2>

<div class="info-grid">

<div class="info-box">
<h3>Program Name</h3>
<p><?php echo htmlspecialchars($config['business_name']); ?> Alerts & Support</p>
</div>

<div class="info-box">
<h3>Message Type</h3>
<p>Customer care, service updates, account-related notifications, and cybersecurity support messages.</p>
</div>

<div class="info-box">
<h3>Opt-In Method</h3>
<p>Users opt in by completing the website form and checking the consent checkbox before submitting.</p>
</div>

<div class="info-box">
<h3>Message Frequency</h3>
<p>Message frequency varies based on your interaction or service activity.</p>
</div>

<div class="info-box">
<h3>Rates</h3>
<p>Message and data rates may apply depending on your mobile carrier and plan.</p>
</div>

<div class="info-box">
<h3>Opt-Out / Help</h3>
<p>Reply STOP to unsubscribe at any time. Reply HELP for help.</p>
</div>

<div class="info-box">
<h3>Consent Requirement</h3>
<p>Consent to receive SMS messages is not a condition of purchase.</p>
</div>

<div class="info-box">
<h3>Sample SMS Message</h3>
<p style="font-family:monospace;background:#f4f4f4;padding:10px;border-radius:6px;">
<?php echo htmlspecialchars($config['business_name']); ?>:
Your request has been received and our team will review it shortly.
Reply STOP to opt out. Reply HELP for help.
</p>
</div>

</div>
</div>
</section>

<section class="section">
<div class="container">

<h2>Business Information</h2>

<div class="info-grid">

<div class="info-box">
<h3>Business Name</h3>
<p><?php echo htmlspecialchars($config['business_name']); ?></p>
</div>

<div class="info-box">
<h3>Phone</h3>
<p><?php echo htmlspecialchars($config['phone']); ?></p>
</div>

<div class="info-box">
<h3>Email</h3>
<p><?php echo htmlspecialchars($config['email']); ?></p>
</div>

<div class="info-box">
<h3>Business Hours</h3>
<p><?php echo htmlspecialchars($config['business_hours']); ?></p>
</div>

</div>
</div>
</section>

<footer>
<div class="container">

<div class="footer-grid">

<div>
<h3><?php echo htmlspecialchars($config['business_name']); ?></h3>

<p><?php echo htmlspecialchars($config['address']); ?></p>

<p><?php echo htmlspecialchars($config['phone']); ?></p>

<p><?php echo htmlspecialchars($config['email']); ?></p>

<p class="small">
BBB Registered Business since 2023 –
<a href="https://www.bbb.org/us/ga/snellville/profile/network-computer/chrishart-cybersec-llc-0443-91836573" target="_blank">
View BBB Listing
</a>
</p>

</div>

<div>
<h3>Quick Links</h3>

<p><a href="privacy-policy.php">Privacy Policy</a></p>
<p><a href="terms.php">Terms & Conditions</a></p>
<p><a href="sms-terms.php">SMS Terms</a></p>
<p><a href="contact.php">Contact Page</a></p>
<p><a href="business-verification.php">Business Verification</a></p>

</div>

</div>

<div class="compliance-block">

<strong>SMS Compliance Notice:</strong>

<p class="small" style="color:#e2e8f0;">
By providing your mobile number and opting in through our website form,
you consent to receive SMS communications from
<?php echo htmlspecialchars($config['business_name']); ?> related to
customer care, service updates, and business communication.
Message frequency varies. Message and data rates may apply.
Reply STOP to opt out. Reply HELP for help.
Consent is not a condition of purchase.
</p></div>

</div>
</footer>

</body>
</html>