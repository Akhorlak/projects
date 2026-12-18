<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gadiso — God-Level Cinematic Portfolio</title>

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollToPlugin.min.js"></script>

<style>
body{margin:0;background:#050816;color:white;font-family:sans-serif;overflow-x:hidden;}
html{scroll-behavior:smooth;}

section{
  height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  position:relative;
  scroll-snap-align:start;
}
body{
  scroll-snap-type:y mandatory;
}

.glass{
  backdrop-filter:blur(24px);
  background:rgba(255,255,255,0.05);
  border:1px solid rgba(255,255,255,0.08);
  padding:48px;
  border-radius:32px;
  transform:translateY(60px);
  opacity:0;
}

.hero-video{
  position:absolute;inset:0;width:100%;height:100%;object-fit:cover;
  opacity:0.38;filter:contrast(1.25) saturate(1.35) brightness(0.9);
}
.hero-overlay{
  position:absolute;inset:0;
  background:radial-gradient(circle at center, rgba(0,0,0,0.15), rgba(5,8,22,1));
}
.hero-content{position:relative;z-index:2;text-align:center;}
.big{font-size:clamp(2.8rem,6vw,6.5rem);font-weight:900;line-height:1.05;letter-spacing:-1px;}
.sub{color:#a1a1aa;max-width:620px;margin:auto;}

.cursor{
  position:fixed;width:400px;height:400px;
  background:radial-gradient(circle, rgba(168,85,247,0.22), transparent 60%);
  pointer-events:none;
  transform:translate(-50%,-50%);
  z-index:999;
  mix-blend-mode:screen;
}

.layer{
  position:absolute;
  font-size:10vw;
  font-weight:900;
  opacity:0.04;
  letter-spacing:10px;
}

nav{
  position:fixed;top:0;left:0;width:100%;
  display:flex;justify-content:space-between;
  padding:20px 40px;
  z-index:1000;
  backdrop-filter:blur(18px);
  background:rgba(0,0,0,0.2);
}

nav a{color:#aaa;text-decoration:none;margin:0 10px;transition:0.3s;}
nav a:hover{color:white;}

.flash{
  position:fixed;inset:0;background:black;
  opacity:0;pointer-events:none;z-index:9999;
}

/* GLOBAL BLUR EFFECT */
.blur-active{
  filter:blur(10px);
  transition:filter 0.6s ease;
}
</style>
</head>
<body>

<div class="cursor" id="cursor"></div>
<div class="flash" id="flash"></div>

<nav>
  <div style="color:#a855f7;font-weight:700">GADISO</div>
  <div>
    <a href="#hero">Home</a>
    <a href="#s1">Design</a>
    <a href="#s2">Motion</a>
    <a href="#s3">Build</a>
  </div>
</nav>

<section id="hero">
  <video class="hero-video" autoplay muted loop>
    <source src="https://cdn.coverr.co/videos/coverr-driving-through-a-city-at-night-7611/1080p.mp4">
  </video>
  <div class="hero-overlay"></div>
  <div class="hero-content">
    <h1 class="big">Gadiso</h1>
    <p class="sub">A god-level cinematic portfolio engineered like an Apple keynote experience.</p>
  </div>
</section>

<section id="s1">
  <div class="layer">DESIGN</div>
  <div class="glass">
    <h2 class="text-4xl font-bold">Design is Emotion</h2>
    <p class="text-gray-400 mt-3">Every detail crafted like a product launch stage reveal.</p>
  </div>
</section>

<section id="s2">
  <div class="layer">MOTION</div>
  <div class="glass">
    <h2 class="text-4xl font-bold">Motion is Language</h2>
    <p class="text-gray-400 mt-3">Scroll becomes storytelling choreography.</p>
  </div>
</section>

<section id="s3">
  <div class="layer">BUILD</div>
  <div class="glass">
    <h2 class="text-4xl font-bold">Built Like a Product</h2>
    <p class="text-gray-400 mt-3">Not a website — a cinematic experience system.</p>
  </div>
</section>

<section>
  <div class="glass" style="text-align:center;max-width:600px">
    <h2 class="text-3xl font-bold">Let’s Create Something Legendary</h2>
    <p class="text-gray-400 mt-3">Gadiso — engineered for impact, motion, and presence.</p>
  </div>
</section>

<script>
gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);

const cursor=document.getElementById('cursor');
document.addEventListener('mousemove',(e)=>{
  cursor.style.left=e.clientX+'px';
  cursor.style.top=e.clientY+'px';
});

function flash(){
  gsap.to("#flash",{opacity:1,duration:0.2,yoyo:true,repeat:1});
}

// HERO
gsap.from(".hero-content",{opacity:0,y:80,duration:2,ease:"power4.out"});

// GLASS
gsap.utils.toArray(".glass").forEach(el=>{
  gsap.to(el,{scrollTrigger:{trigger:el,start:"top 80%"},opacity:1,y:0,duration:1.2});
});

// BLUR + SCROLL TO HOME FIX
function go(id){
  document.body.classList.add("blur-active");

  gsap.to(window,{
    duration:1.2,
    scrollTo:id,
    ease:"power2.inOut",
    onComplete:()=>{
      setTimeout(()=>{
        document.body.classList.remove("blur-active");
      },300);
    }
  });
}

// NAV CLICK
Array.from(document.querySelectorAll("nav a")).forEach(a=>{
  a.addEventListener("click",e=>{
    e.preventDefault();
    go(a.getAttribute("href"));
  });
});

// FLASH ON SCENES
["#s1","#s2","#s3"].forEach(id=>{
  ScrollTrigger.create({
    trigger:id,
    start:"top center",
    onEnter:flash,
    onEnterBack:flash
  });
});
</script>

</body>
</html>