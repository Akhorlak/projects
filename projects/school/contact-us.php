<?php include 'layouts/header.php'; ?>

<!-- HERO SECTION -->
<section class="contact-hero">

    <div class="contact-overlay"></div>

    <div class="contact-hero-content">
        <h1>Contact Us</h1>
        <p>
            We would love to hear from you. Reach out to us for enquiries,
            admissions, partnerships or support.
        </p>
    </div>

</section>

<!-- CONTACT SECTION -->
<section class="contact-section">

    <!-- LEFT -->
    <div class="contact-info">

        <h2>Get In Touch</h2>

        <p>
            Our team is always ready to assist parents, students and visitors.
            Send us a message and we will respond as quickly as possible.
        </p>

        <div class="info-box">
            <i class="fas fa-map-marker-alt"></i>

            <div>
                <h4>Address</h4>
                <span>Greater Heights School, Lagos, Nigeria</span>
            </div>
        </div>

        <div class="info-box">
            <i class="fas fa-phone"></i>

            <div>
                <h4>Phone</h4>
                <span>+234 800 000 0000</span>
            </div>
        </div>

        <div class="info-box">
            <i class="fas fa-envelope"></i>

            <div>
                <h4>Email</h4>
                <span>info@greaterheightsschool.com</span>
            </div>
        </div>

    </div>

    <!-- RIGHT -->
    <div class="contact-form-wrapper">

        <form action="" method="POST" class="contact-form">

            <div class="form-row">

                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="firstname" placeholder="John">
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="lastname" placeholder="Doe">
                </div>

            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="example@email.com">
            </div>

            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" placeholder="Enter subject">
            </div>

            <div class="form-group">
                <label>Message</label>
                <textarea name="message" rows="6" placeholder="Write your message..."></textarea>
            </div>

            <button type="submit" class="contact-btn">
                Send Message
            </button>

        </form>

    </div>

</section>

<!-- IMAGE SECTION -->
<section class="contact-gallery">

    <div class="gallery-content">

        <span>WELCOME TO GREATER HEIGHTS SCHOOL</span>

        <h2>
            Building Future Leaders Through Excellence & Discipline
        </h2>

        <p>
            Our school provides a safe and inspiring environment where
            students grow academically, morally and socially.
        </p>

        <a href="#" class="gallery-btn">
            Explore School
        </a>

    </div>

    <div class="gallery-image">
        <img src="assets/images/about.png" alt="School Image">
    </div>

</section>

<!-- MAP SECTION -->
<section class="map-section" style="margin:20px;">

    <iframe
        src="https://maps.google.com/maps?q=lagos&t=&z=13&ie=UTF8&iwloc=&output=embed"
        allowfullscreen=""
        loading="lazy">
    </iframe>

</section>

<?php include 'layouts/footer.php'; ?>