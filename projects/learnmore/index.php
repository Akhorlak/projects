<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	  <meta http-equiv="cache-control" content="no-cache">
	  <meta http-equiv="pragma" content="no-cache">
	  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700&display=swap">
	   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
	  <link rel="shortcut icon" type="image/icon" href="https://akhorlak.com/img/favicon.png">
	  <link rel="stylesheet" href="https://akhorlak.com/css/style.css">
    <title>AKHORLAK LIMITED - Digital Service and Development</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        header, footer {
            background-color: #333;
            color: white;
            padding: 10px 0;
            text-align: center;
        }

        nav ul {
            list-style-type: none;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            gap: 20px;
        }
		header{
			 margin-top:80px;
		 }
        nav ul li {
            display: inline;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-size: 16px;
        }

        nav ul li a:hover {
            text-decoration: underline;
        }

        .content {
            padding: 20px;
        }

        .works-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .work-item {
            position: relative;
            background-color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .work-item img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            opacity: 0.8; /* Slight transparency */
        }

        .work-item .work-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 18px;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.6);
            background-color: rgba(0, 0, 0, 0.5); /* Semi-transparent background */
            padding: 10px;
            border-radius: 5px;
        }

        .work-item h3 {
            font-size: 18px;
            margin-top: 15px;
        }

        .view-work {
            display: inline-block;
            margin-top: 10px;
            color: #0066cc;
            text-decoration: none;
        }

        .view-work:hover {
            text-decoration: underline;
        }

        .contact-form {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .contact-form input, .contact-form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .contact-form button {
            padding: 10px 20px;
            background-color: #0066cc;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .contact-form button:hover {
            background-color: #0055a0;
        }

        .terms-link {
            text-align: center;
            margin-top: 10px;
        }

        .terms-link a {
            color: #0066cc;
            text-decoration: none;
        }

        .terms-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
		 header{
			 margin-top:110px;
		 }
		 
		 @media (min-width: 591px) and (max-width: 768px) {
		 header{
			 margin-top:80px;
		 }
		 
		h1 {
		    font-size: 18px;
		}

		h2 {
			font-size: 16px;
			color:#333;
		}

		h1, h2 {
		  line-height: 1.2;
		}
            .works-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .works-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div id="mySidenav" class="sidenav1">
  <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
  <a href="https://akhorlak.com/digitalservice/">Home</a>
  <a href="https://akhorlak.com/offers">Services</a>
  <a href="https://akhorlak.com/clients">Support & FAQs</a>
  <a href="https://akhorlak.com/offers/#contact">Contact</a>
</div>
<div id="searchOverlay" class="search-overlay">
  <span class="close-search" onclick="closeSearch()">×</span>
  <input type="text" placeholder="Search here..." />
  <div class="faq-suggestions">
    <p>Popular Searches:</p>
    <ul>
      <li>Web development enquiry</li>
      <li>How can i contact you</li>
      <li>How do i apply course</li>
      <li>What is the course duration</li>
      <li>How long does course daily lecture take</li>
      <li>Is this a certificate course</li>
    </ul>
  </div>
</div>
 <div class="navbar2">
  <div class="upnavbar3">
    
    <div class="logo-container">
      <img src="https://akhorlak.com/img/logo2.png" alt="AKHORLAK logo" class="akhorlak-img-logo-none">
    </div>

    <div class="navbar-actions" style="display:flex; align-items:center; gap:15px;">
	<div class="d-none d-md-block" onclick="openNav()" style="cursor:pointer; color:#333; font-size:16px;">☰</div>
      <div class="dropdown d-none d-md-block">
        <button onclick="myFunction()" class="dropbtn2">Menu</button>
        <div id="myDropdown" class="dropdown-content">
          <a href="https://akhorlak.com/digitalservice/learnmore">What we offer</a>
          <a href="https://akhorlak.com/digitalservice/training">Apply Course</a>
          <a href="https://akhorlak.com/offers/#contact">Contact Us</a>
        </div>
      </div>
    </div>

    <div class="company-name2 d-none d-md-block">
      AKHORLAK LIMITED
    </div>
	<div class="mobile-menu d-flex d-md-none justify-content-between px-4 py-2" style="font-size:30px;">
  <div style="margin-right:10px; color:#333;" onclick="openNav()">☰</div>
  <div style="color:#333;"><i onclick="openSearch()" class="fa fa-search" aria-hidden="true"></i></div>
</div>
	 <div class="search-container d-none d-md-block">
      <input class="search-cont" type="text" id="searchInput" placeholder="Search here...">
      <button class="search-button" onclick="searchAndScroll()">
        <i class="fa fa-search"></i>
      </button>
    </div>
	<ul class="menu d-flex d-md-none list-unstyled mb-0">
      <li class="active px-3 px-custom-sm"><a href="https://akhorlak.com/digitalservice/">Home</a></li>
      <li class="px-3 px-custom-sm"><a href="https://akhorlak.com/digitalservice/training">Apply Course</a></li>
      <li class="px-3 px-custom-sm"><a href="https://akhorlak.com/digitalservice/learnmore">Learn More</a></li>
      <li class="px-3 px-custom-sm"><a href="https://akhorlak.com/offers/#contact">Contact Us</a></li>
    </ul>
  </div>
  </div>
</div>
<!-- HEADER -->
<header >
    <h1>Digital Services</h1>
</header>

<!-- NAVIGATION BAR -->

<!-- MAIN CONTENT -->
<div class="container">
<section class="py-5 bg-light text-dark" id="what-we-offer">
  <div class="container">
    <h2 class="text-center fw-bold mb-5">What We Offer</h2>

    <!-- Web Development Services -->
    <div class="mb-5">
      <h3 class="fw-semibold mb-3"><i class="bi bi-globe2"></i> Web Development Services</h3>
      <p class="mb-3">
        At <strong>AKHORLAK Digital Services</strong>, we specialize in building modern, high-performing websites tailored to your brand, audience, and goals. Whether you’re a business owner, entrepreneur, or organization, our solutions are designed to help you grow online.
      </p>
      <ul class="list-unstyled small">
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>Custom Website Design</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>Business Websites & Landing Pages</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>E-Commerce Development</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>Blog & Portfolio Sites</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>Responsive & Mobile-First Design</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>SEO Optimization</li>
  <li><i class="bi bi-check-circle-fill text-success me-2"></i>Ongoing Support & Maintenance</li>
</ul>
    </div>

    <!-- Training Courses -->
    <div>
      <h3 class="fw-semibold mb-3"><i class="bi bi-journal-bookmark-fill"></i> Web Development Training Courses</h3>
      <p class="mb-3">
        Interested in learning how to build websites yourself? Join our hands-on training programs designed for aspiring developers of all levels. No prior experience required!
      </p>

    <div class="bg-white p-4 rounded shadow-sm h-100">
  <h5 class="fw-bold">
    <i class="bi bi-person-fill text-primary me-2"></i>Beginners Course – $20 (2 Weeks)
  </h5>
  <p class="small text-muted">Perfect for absolute beginners.</p>
  <ul class="small">
    <li>Introduction to HTML & CSS</li>
    <li>Basic Website Structure</li>
    <li>Responsive Design Concepts</li>
    <li>Intro to JavaScript</li>
    <li>Hands-on practice with real examples</li>
  </ul>
</div>

<div class="bg-white p-4 rounded shadow-sm h-100">
  <h5 class="fw-bold">
    <i class="bi bi-laptop text-success me-2"></i> Standard Course – $50 (4 Weeks)
  </h5>
  <p class="small text-muted">Take your skills to the next level.</p>
  <ul class="small">
    <li>Everything in Beginner Course</li>
    <li>Advanced HTML, CSS (Flexbox, Grid)</li>
    <li>JavaScript (DOM, Events, ES6+)</li>
    <li>Building Real Projects (Business Website, Portfolio)</li>
    <li>Introduction to GitHub & Hosting</li>
    <li>Certification of Completion</li>
  </ul>
</div>


      <p class="mt-4">
        Each course includes practical assignments, one-on-one mentoring, and access to support even after the training ends. Whether you want to become a freelancer, work for a tech company, or just build your own website — we’ve got you covered.
      </p>
    </div>

    <!-- CTA -->
    <div class="text-center mt-5">
      <a href="https://akhorlak.com/digitalservice/#getstarted" class="btn btn-primary px-5 py-3">Start Your Journey Today</a>
    </div>
  </div>
</section>
</div>

<!-- FOOTER -->
<footer>
    <p>&copy; 2025 My Digital Services. All rights reserved.</p>
</footer>
  <script>
    document.getElementById('myForm').addEventListener('submit', function (e) {
    const semail = document.getElementById('semail');
	const message = document.getElementById('show');
	
	message.textContent = '';
	
    if (!semail.value) {
      e.preventDefault(); // Prevent form submission
	  message.textContent = 'Please enter a valid email.';
    }
  });
  
  document.getElementById('myForm').addEventListener('submit', function (e) {
  const checkbox = document.querySelector('.checkbox');
  if (!checkbox.checked) {
    e.preventDefault(); // Prevent form submission
    alert('You must agree to the terms and conditions to proceed.');
  }
});
  
  document.getElementById('myForms').addEventListener('submit', function (e) {
    const email = document.getElementById('email');
	const mes = document.getElementById('mes');
	
	mes.textContent = '';
	
    if (!email.value) {
      e.preventDefault(); // Prevent form submission
      mes.textContent = 'Please enter a valid email.';
    }
  });
	
	
	// Toggle between hiding and showing the dropdown content when clicked
   function myFunction() {
      document.getElementById("myDropdown").classList.toggle("show");
    }

    // Close the dropdown if the user clicks outside of it
    window.onclick = function(event) {
      if (!event.target.matches('.dropbtn2')) {
        var dropdowns = document.getElementsByClassName("dropdown-content");
        for (var i = 0; i < dropdowns.length; i++) {
          var openDropdown = dropdowns[i];
          if (openDropdown.classList.contains('show')) {
            openDropdown.classList.remove('show');
          }
        }
      }
    }
  </script>
   <script>
  function openNav() {
    document.getElementById("mySidenav").style.width = "250px";
  }

  function closeNav() {
    document.getElementById("mySidenav").style.width = "0";
  }
  
  function openSearch() {
  document.getElementById("searchOverlay").classList.add("active");
}

function closeSearch() {
  document.getElementById("searchOverlay").classList.remove("active");
}
</script>

<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/68608cd13819e5190c8b7a9d/1iusic55l';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->

</body>
</html>