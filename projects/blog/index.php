<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RoadShow Blog System</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{background:#020617}
.glass{backdrop-filter:blur(14px);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08)}
</style>
</head>
<body class="text-white font-sans">

<header class="flex justify-between items-center px-8 py-5">
<h1 class="text-2xl font-bold text-orange-400">🚗 RoadShow</h1>
<button onclick="showAdmin()" class="glass px-4 py-2 rounded-xl">Admin</button>
</header>

<!-- CREATE POST PANEL -->
<div id="adminPanel" class="hidden px-6 py-4">
  <div class="glass p-4 rounded-2xl max-w-xl mx-auto">
    <h2 class="text-xl mb-3">Create Post</h2>
    <input id="title" placeholder="Title" class="w-full p-2 mb-2 rounded text-black">
    <input id="image" placeholder="Image URL" class="w-full p-2 mb-2 rounded text-black">
    <textarea id="content" placeholder="Content" class="w-full p-2 mb-2 rounded text-black"></textarea>
    <button onclick="addPost()" class="bg-orange-500 px-4 py-2 rounded">Publish</button>
  </div>
</div>

<!-- BLOG LIST -->
<section class="px-6 py-8">
  <div id="posts" class="grid md:grid-cols-3 gap-6"></div>
</section>

<!-- MODAL -->
<div id="modal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center">
  <div class="glass p-6 rounded-2xl max-w-2xl">
    <h2 id="modalTitle" class="text-2xl mb-2"></h2>
    <img id="modalImage" class="rounded mb-3">
    <p id="modalContent" class="text-gray-300"></p>
    <button onclick="closeModal()" class="mt-4 bg-orange-500 px-4 py-2 rounded">Close</button>
  </div>
</div>

<script>
function showAdmin(){
  document.getElementById('adminPanel').classList.toggle('hidden')
}

function getPosts(){
  return JSON.parse(localStorage.getItem('posts')||'[]')
}

function savePosts(posts){
  localStorage.setItem('posts',JSON.stringify(posts))
}

// ✅ PRE-FILLED PREMIUM POSTS
function seedPosts(){
  const existing = getPosts()
  if(existing.length > 0) return

  const defaultPosts = [
    {
      title: "Tesla Model S Road Trip Experience",
      image: "https://source.unsplash.com/600x400/?tesla,car",
      content: "Driving the Tesla Model S across California was nothing short of breathtaking. From instant torque to autopilot convenience, this EV transforms road trips into a futuristic experience. Charging stops are quick, and the silence of electric driving adds a new level of comfort."
    },
    {
      title: "Top 5 Luxury SUVs in 2026",
      image: "https://source.unsplash.com/600x400/?luxury,suv",
      content: "Luxury SUVs in 2026 are redefining comfort and performance. From the Range Rover to the BMW X7, these vehicles combine power, tech, and elegance. Expect massage seats, AI driving assistance, and ultra-premium interiors."
    },
    {
      title: "Ultimate Cross-Country Road Trip Guide",
      image: "https://source.unsplash.com/600x400/?roadtrip,highway",
      content: "Planning a cross-country road trip? Start with route planning, budget fuel costs, pack essentials, and always have backup stops. The journey is just as important as the destination."
    },
    {
      title: "Are Electric Cars the Future?",
      image: "https://source.unsplash.com/600x400/?electric,car",
      content: "Electric vehicles are rapidly taking over the automotive world. With governments pushing for greener energy and companies investing billions, EVs are no longer the future — they are the present."
    },
    {
      title: "Best Budget Cars for New Drivers",
      image: "https://source.unsplash.com/600x400/?compact,car",
      content: "If you're a new driver, reliability and affordability matter most. Cars like the Honda Civic and Toyota Corolla remain top picks thanks to their durability and low maintenance costs."
    }
  ]

  savePosts(defaultPosts)
}

function addPost(){
  const title=document.getElementById('title').value
  const image=document.getElementById('image').value
  const content=document.getElementById('content').value

  const posts=getPosts()
  posts.unshift({title,image,content})
  savePosts(posts)
  renderPosts()
}

function renderPosts(){
  const container=document.getElementById('posts')
  container.innerHTML=''

  getPosts().forEach((post,i)=>{
    container.innerHTML+=`
      <div class="glass p-4 rounded-2xl hover:scale-105 transition cursor-pointer" onclick="openPost(${i})">
        <img src="${post.image}" class="rounded-xl mb-3">
        <h4 class="text-lg font-semibold">${post.title}</h4>
      </div>
    `
  })
}

function openPost(i){
  const post=getPosts()[i]
  document.getElementById('modalTitle').innerText=post.title
  document.getElementById('modalImage').src=post.image
  document.getElementById('modalContent').innerText=post.content
  document.getElementById('modal').classList.remove('hidden')
}

function closeModal(){
  document.getElementById('modal').classList.add('hidden')
}

// INIT
seedPosts()
renderPosts()
</script>

</body>
</html>
