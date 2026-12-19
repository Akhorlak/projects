/* MOBILE MENU */

/* MOBILE MENU */ const hamburger = document.getElementById("hamburger"); const mobileMenu = document.getElementById("mobileMenu"); const closeMenu = document.getElementById("closeMenu"); /* OPEN MENU */ if (hamburger) hamburger.addEventListener("click", () => { mobileMenu.classList.add("active"); }); /* CLOSE MENU */ if (closeMenu) closeMenu.addEventListener("click", () => { mobileMenu.classList.remove("active"); });

/* HERO IMAGE SLIDER */

const hero = document.getElementById("hero");

const heroImages = [

    "assets/images/hero1.png",
    "assets/images/hero2.png",
    "assets/images/hero3.png",
    "assets/images/hero4.png",
    "assets/images/hero5.png"

];

let currentImage = 0;

/* INITIAL IMAGE */

if (hero) hero.style.backgroundImage = `url('${heroImages[currentImage]}')`;

/* CHANGE IMAGE EVERY 5 SECONDS */

if (hero) setInterval(() => {

    currentImage++;

    if(currentImage >= heroImages.length){
        currentImage = 0;
    }

    hero.style.backgroundImage =
    `url('${heroImages[currentImage]}')`;

}, 3000);