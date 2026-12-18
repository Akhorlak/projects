<?php
$page = [
    'title' => 'Web Development Training Courses | Akhorlak LTD',
    'desc'  => 'Learn web development with Akhorlak: a 2-week beginners course and a 4-week standard course covering HTML, CSS, JavaScript, APIs, a real project and deployment.',
    'path'  => '/digitalservice/training/',
    'nav'   => 'training',
];
require dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="page-head">
  <div class="wrap page-head__inner">
    <p class="crumbs"><a href="/">Home</a> / <a href="/digitalservice/">Digital services</a> / Training</p>
    <h1 data-anim data-anim-hero>Learn web development, <em>properly.</em></h1>
    <p class="lede" data-anim data-anim-hero>Two practical courses that take you from first line of HTML to a deployed project.</p>
  </div>
</section>

<section class="section section--tight" aria-labelledby="courses-h">
  <div class="wrap">
    <h2 id="courses-h" class="sr-only">Courses</h2>
    <div class="courses">
      <article class="course" data-anim>
        <h3>Beginners Course</h3>
        <p class="course__price">$20</p>
        <p class="course__meta">Duration: 2 weeks</p>
        <h4>What you will learn</h4>
        <ul>
          <li>HTML &amp; CSS fundamentals</li>
          <li>Intro to JavaScript</li>
          <li>Basic responsive design</li>
          <li>Intro to Git/GitHub</li>
        </ul>
      </article>
      <article class="course course--feature" data-anim>
        <h3>Standard Course</h3>
        <p class="course__price">$50</p>
        <p class="course__meta">Duration: 4 weeks</p>
        <h4>What you will learn</h4>
        <ul>
          <li>Everything in the Beginners Course</li>
          <li>Advanced HTML, CSS and Flex/Grid</li>
          <li>JavaScript ES6 and DOM manipulation</li>
          <li>Bootstrap, APIs and a real project</li>
          <li>Deployment &amp; hosting</li>
        </ul>
      </article>
    </div>
  </div>
</section>

<section class="section on-dark" id="enroll" aria-labelledby="enroll-h">
  <div class="wrap contact">
    <div class="contact__info">
      <p class="eyebrow" data-anim>Enrol</p>
      <h2 id="enroll-h" data-anim>Register your <em>interest.</em></h2>
      <p class="lede" data-anim>Submit your interest and we will contact you. Need help with payment, or want to talk first?</p>
      <p data-anim style="display:flex;flex-wrap:wrap;gap:.7rem">
        <a class="btn btn--light btn--sm" href="https://wa.me/2347044228671" target="_blank" rel="noopener">WhatsApp support<span class="sr-only"> (opens in a new tab)</span></a>
        <a class="btn btn--ghost btn--sm" href="mailto:akhorlak@gmail.com">Email us</a>
      </p>
    </div>
    <div class="contact__panel" data-anim>
      <form class="form" id="enroll-form" method="post" action="/mail.php" data-ajax-form novalidate>
        <input type="hidden" name="form_type" value="enroll">
        <input type="hidden" name="page" value="training">
        <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="company_site" tabindex="-1" autocomplete="off"></label></div>
        <div class="field">
          <label for="enroll-name">Full name</label>
          <input id="enroll-name" name="sname" type="text" autocomplete="name" required maxlength="100" aria-describedby="enroll-name-err">
          <p class="field__err" id="enroll-name-err" role="alert"></p>
        </div>
        <div class="field">
          <label for="enroll-email">Email address</label>
          <input id="enroll-email" name="semail" type="email" autocomplete="email" required maxlength="150" aria-describedby="enroll-email-err">
          <p class="field__err" id="enroll-email-err" role="alert"></p>
        </div>
        <div class="field">
          <label for="enroll-course">Course</label>
          <select id="enroll-course" name="course" required aria-describedby="enroll-course-err">
            <option value="">Choose a course</option>
            <option value="beginner">Beginners Course ($20)</option>
            <option value="standard">Standard Course ($50)</option>
          </select>
          <p class="field__err" id="enroll-course-err" role="alert"></p>
        </div>
        <button class="btn btn--primary btn--block" type="submit"><span class="btn__label">Submit interest</span><span class="btn__spinner" aria-hidden="true"></span></button>
        <p class="form__status" role="status" aria-live="polite"></p>
        <p class="form__note">By submitting you agree to our <a href="/digitalservice/terms_of_service/">digital services terms</a>.</p>
      </form>
    </div>
  </div>
</section>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
