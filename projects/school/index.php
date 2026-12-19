<?php include("layouts/header.php"); ?>

<!-- HERO SECTION -->
<section class="hero" id="hero">

    <div class="hero-overlay">

        <div class="hero-content">

            <h1>Welcome to Great Heights College</h1>

            <p>
                Building future leaders through quality education,
                discipline and excellence.
            </p>

            <div class="hero-buttons">

                <a href="#" class="btn">
                    Apply Now
                </a>

                <a href="#" class="btn secondary-btn">
                    Explore School
                </a>

            </div>

        </div>

    </div>

</section>
<!-- SCHOOLS SECTION -->

<section class="schools-section" style="margin:20px;">

    <div class="section-header">

        <h2>Our Schools</h2>

        <p>
            Providing quality education across all learning stages.
        </p>

    </div>

    <div class="schools-container">

        <!-- CARD 1 -->

        <div class="school-card">

            <div class="school-image">

                <img src="assets/images/ece.png" alt="ECE School">

            </div>

            <div class="school-content">

                <h3>Great Heights ECE</h3>

                <p>
                    Unlock your child’s potential with our nurturing
                    early childhood education programs.
                </p>

                <a href="#" class="school-btn">
                    Learn More
                </a>

            </div>

        </div>

        <!-- CARD 2 -->

        <div class="school-card">

            <div class="school-image">

                <img src="assets/images/primary.png" alt="Primary School">

            </div>

            <div class="school-content">

                <h3>Great Heights Primary School</h3>

                <p>
                    Building strong academic foundations and creativity
                    for future success.
                </p>

                <a href="#" class="school-btn">
                    Learn More
                </a>

            </div>

        </div>

        <!-- CARD 3 -->

        <div class="school-card">

            <div class="school-image">

                <img src="assets/images/highschool.png" alt="High School">

            </div>

            <div class="school-content">

                <h3>Great Heights High School</h3>

                <p>
                    Preparing students with leadership, discipline
                    and academic excellence.
                </p>

                <a href="#" class="school-btn">
                    Learn More
                </a>

            </div>

        </div>

    </div>

</section>

<!-- QUICK ACCESS -->
<section class="quick-access">

    <h2 class="section-title">Quick Access</h2>

    <div class="quick-grid">

        <div class="quick-card">
            <i class="fa-solid fa-newspaper"></i>
            <h3>News</h3>
        </div>

        <div class="quick-card">
            <i class="fa-solid fa-calendar"></i>
            <h3>Events</h3>
        </div>

        <div class="quick-card">
            <i class="fa-solid fa-image"></i>
            <h3>Gallery</h3>
        </div>

        <div class="quick-card">
            <i class="fa-solid fa-download"></i>
            <h3>Downloads</h3>
        </div>

    </div>

</section>

<!-- ABOUT SECTION -->
<section class="about-section">

    <div class="about-container">

        <div class="about-text">

            <h2>About Our School</h2>

            <p>
                Great Heights College is committed to academic excellence,
                discipline, leadership and innovation.
            </p>

            <a href="#" class="btn">Read More</a>

        </div>

        <div class="about-image">
            <img src="assets/images/about.png" alt="">
        </div>

    </div>

</section>

<!-- STATISTICS -->
<section class="stats-section">

    <div class="stats-container">

        <div class="stat-box">
            <h2>1500+</h2>
            <p>Students</p>
        </div>

        <div class="stat-box">
            <h2>120+</h2>
            <p>Teachers</p>
        </div>

        <div class="stat-box">
            <h2>30+</h2>
            <p>Awards</p>
        </div>

        <div class="stat-box">
            <h2>25+</h2>
            <p>Years</p>
        </div>

    </div>

</section>

<!-- NEWS SECTION (database-driven) -->
<?php
$latestNews = []; $upcoming = [];
try {
$latestNews = rows("SELECT title, slug, summary, image FROM news WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3");
$upcoming = rows("SELECT id, title, image, starts_at FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT 3");
} catch (Throwable $ex) { error_log('home: ' . $ex->getMessage()); } // keep the public site up even if the DB is down
?>
<section class="news-section">
    <div class="section-header"><h2>Latest News</h2><p>Stay updated with activities and events happening in our school.</p></div>
    <div class="news-wrapper">
    <?php if (!$latestNews): ?><p style="text-align:center;color:#666">No news has been published yet.</p><?php endif; ?>
    <?php foreach ($latestNews as $n): ?>
        <div class="news-item">
            <div class="news-image"><img loading="lazy" src="<?= e(img_src($n['image'], 'assets/images/news1.png')) ?>" alt="<?= e($n['title']) ?>"></div>
            <div class="news-content"><h3><?= e($n['title']) ?></h3><p><?= e($n['summary']) ?></p>
                <a href="news-view.php?slug=<?= urlencode($n['slug']) ?>" class="news-btn">Read More</a></div>
        </div>
    <?php endforeach; ?>
    </div>
    <p style="text-align:center;margin-top:18px"><a href="news.php" class="btn">All news</a></p>
</section>

<!-- EVENTS SECTION (database-driven) -->
<section class="events-section">
    <h2 class="section-title">Upcoming Events</h2>
    <div class="events-container">
    <?php if (!$upcoming): ?><p style="text-align:center;color:#666;width:100%">No upcoming events at the moment.</p><?php endif; ?>
    <?php foreach ($upcoming as $ev): ?>
        <div class="event-card"><img loading="lazy" src="<?= e(img_src($ev['image'], 'assets/images/event1.png')) ?>" alt="">
            <div class="event-content"><h3><?= e($ev['title']) ?></h3><p>Date: <?= e(fdate($ev['starts_at'], 'F j, Y')) ?></p>
                <a href="event-view.php?id=<?= (int)$ev['id'] ?>" class="btn small-btn">View Event</a></div></div>
    <?php endforeach; ?>
    </div>
</section>

<?php include("layouts/footer.php"); ?>