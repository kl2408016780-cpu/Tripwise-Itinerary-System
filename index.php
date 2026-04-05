<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Plan Your Perfect Malaysian Journey</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;1,600&display=swap" rel="stylesheet">
    <style>
        :root { --teal:#40E0D0; --teal-dark:#0f9688; --muted:rgba(255,255,255,0.6); }
        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:#060e1c; color:#fff; overflow-x:hidden; }

        #bgCanvas { position:fixed; inset:0; z-index:0; pointer-events:none; }

        /* FLOAT CARDS */
        .float-cards { position:fixed; inset:0; z-index:1; pointer-events:none; overflow:hidden; }
        .float-card {
            position:absolute; border-radius:18px; overflow:hidden;
            box-shadow:0 20px 60px rgba(0,0,0,0.5);
            border:1px solid rgba(255,255,255,0.12);
            opacity:0;
            animation: floatIn 1.2s ease forwards, floatDrift 9s ease-in-out infinite;
        }
        .float-card img { width:100%; height:100%; object-fit:cover; display:block; }
        .float-card-label {
            position:absolute; bottom:0; left:0; right:0;
            padding:14px 12px 10px;
            background:linear-gradient(to top,rgba(0,0,0,0.85),transparent);
            font-size:11px; font-weight:700; letter-spacing:0.07em;
            text-transform:uppercase; color:white;
        }
        .fc1{width:175px;height:225px;top:13%;left:3.5%;animation-delay:0.2s,1.4s;}
        .fc2{width:155px;height:195px;top:56%;left:2.5%;animation-delay:0.5s,1.7s;animation-duration:1.2s,11s;}
        .fc3{width:195px;height:240px;top:9%;right:3.5%;animation-delay:0.3s,1.5s;animation-duration:1.2s,10s;}
        .fc4{width:155px;height:190px;top:57%;right:2.5%;animation-delay:0.7s,1.9s;animation-duration:1.2s,8.5s;}
        .fc5{width:138px;height:168px;top:32%;left:6.5%;animation-delay:1s,2.2s;animation-duration:1.2s,12s;}
        .fc6{width:142px;height:172px;top:30%;right:6.5%;animation-delay:0.9s,2.1s;animation-duration:1.2s,9.5s;}
        @keyframes floatIn{from{opacity:0;transform:translateY(28px) scale(0.92)}to{opacity:1;transform:translateY(0) scale(1)}}
        @keyframes floatDrift{0%,100%{transform:translateY(0) rotate(0deg)}33%{transform:translateY(-14px) rotate(0.7deg)}66%{transform:translateY(8px) rotate(-0.4deg)}}

        /* NAV */
        nav {
            position:fixed; top:0; left:0; right:0; z-index:100;
            padding:22px 52px;
            display:flex; align-items:center; justify-content:space-between;
            transition:all 0.4s;
        }
        nav.scrolled {
            background:rgba(6,14,28,0.88);
            backdrop-filter:blur(20px);
            padding:14px 52px;
            border-bottom:1px solid rgba(64,224,208,0.12);
        }
        .nav-logo { display:flex; align-items:center; gap:10px; text-decoration:none; }
        .nav-logo-icon {
            width:36px; height:36px; background:var(--teal); border-radius:10px;
            display:flex; align-items:center; justify-content:center; font-size:16px;
            box-shadow:0 4px 16px rgba(64,224,208,0.4);
        }
        .nav-logo-text { font-size:18px; font-weight:800; color:white; letter-spacing:-0.3px; }
        .nav-right { display:flex; align-items:center; gap:10px; }
        .btn-login {
            padding:10px 22px; border-radius:12px; text-decoration:none;
            font-size:14px; font-weight:600; color:rgba(255,255,255,0.8);
            border:1px solid rgba(255,255,255,0.15); transition:all 0.2s;
        }
        .btn-login:hover { color:white; background:rgba(255,255,255,0.08); border-color:rgba(255,255,255,0.35); }
        .btn-reg {
            padding:10px 22px; border-radius:12px; text-decoration:none;
            font-size:14px; font-weight:700; background:var(--teal); color:#06111f;
            box-shadow:0 4px 16px rgba(64,224,208,0.35); transition:all 0.2s;
        }
        .btn-reg:hover { background:#2bcfc0; transform:translateY(-1px); box-shadow:0 6px 22px rgba(64,224,208,0.5); }

        /* HERO */
        .hero {
            position:relative; z-index:10;
            min-height:100vh;
            display:flex; flex-direction:column; align-items:center; justify-content:center;
            text-align:center; padding:130px 24px 90px;
        }
        .hero-badge {
            display:inline-flex; align-items:center; gap:8px;
            background:rgba(64,224,208,0.1); border:1px solid rgba(64,224,208,0.28);
            border-radius:100px; padding:7px 18px;
            font-size:11px; font-weight:700; color:var(--teal);
            letter-spacing:0.07em; text-transform:uppercase;
            margin-bottom:28px;
            opacity:0; animation:fadeUp 0.8s ease 0.3s forwards;
        }
        .badge-dot { width:6px; height:6px; background:var(--teal); border-radius:50%; animation:blink 2s infinite; }
        .hero-title {
            font-family:'Playfair Display',serif;
            font-size:clamp(40px,7.5vw,86px);
            font-weight:700; line-height:1.08; letter-spacing:-1.5px;
            max-width:840px;
            opacity:0; animation:fadeUp 0.9s ease 0.5s forwards;
        }
        .hero-title em { font-style:italic; color:var(--teal); display:block; }
        .hero-sub {
            margin-top:22px; font-size:16px; color:var(--muted);
            max-width:460px; line-height:1.75;
            opacity:0; animation:fadeUp 0.9s ease 0.7s forwards;
        }
        .hero-cta {
            margin-top:44px; display:flex; gap:14px;
            align-items:center; flex-wrap:wrap; justify-content:center;
            opacity:0; animation:fadeUp 0.9s ease 0.9s forwards;
        }
        .btn-primary {
            padding:16px 36px; background:var(--teal); color:#06111f;
            border-radius:14px; text-decoration:none; font-size:15px; font-weight:800;
            box-shadow:0 8px 28px rgba(64,224,208,0.4);
            display:flex; align-items:center; gap:8px; transition:all 0.25s;
        }
        .btn-primary:hover { background:#2bcfc0; transform:translateY(-3px); box-shadow:0 14px 36px rgba(64,224,208,0.55); }
        .btn-ghost {
            padding:16px 30px; background:rgba(255,255,255,0.07);
            border:1.5px solid rgba(255,255,255,0.18); color:white;
            border-radius:14px; text-decoration:none; font-size:15px; font-weight:600;
            transition:all 0.25s;
        }
        .btn-ghost:hover { background:rgba(255,255,255,0.13); transform:translateY(-2px); }

        /* STATS */
        .hero-stats {
            margin-top:62px; display:flex; gap:40px; align-items:center;
            opacity:0; animation:fadeUp 0.9s ease 1.1s forwards;
        }
        .hstat { text-align:center; }
        .hstat-num { font-size:28px; font-weight:800; color:var(--teal); display:block; }
        .hstat-lbl { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:0.08em; margin-top:3px; }
        .hdivider { width:1px; height:42px; background:rgba(255,255,255,0.1); }

        /* SCROLL HINT */
        .scroll-hint {
            margin-top:64px; display:flex; flex-direction:column; align-items:center; gap:8px;
            opacity:0; animation:fadeUp 0.9s ease 1.3s forwards;
        }
        .scroll-hint span { font-size:10px; color:var(--muted); letter-spacing:0.12em; text-transform:uppercase; }
        .scroll-line { width:1px; height:42px; background:linear-gradient(to bottom,rgba(64,224,208,0.7),transparent); animation:linePulse 2s ease-in-out infinite; }

        /* FEATURES */
        .section { position:relative; z-index:10; padding:100px 52px; }
        .sec-inner { max-width:1100px; margin:0 auto; }
        .sec-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:var(--teal); margin-bottom:14px; }
        .sec-title { font-family:'Playfair Display',serif; font-size:clamp(28px,4vw,48px); font-weight:700; line-height:1.2; margin-bottom:14px; }
        .sec-sub { font-size:15px; color:var(--muted); max-width:460px; line-height:1.7; }

        .feat-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:52px; }
        .feat-card {
            background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
            border-radius:20px; padding:28px 24px; transition:all 0.3s; position:relative; overflow:hidden;
        }
        .feat-card::before {
            content:''; position:absolute; inset:0;
            background:linear-gradient(135deg,rgba(64,224,208,0.07),transparent);
            opacity:0; transition:opacity 0.3s;
        }
        .feat-card:hover { border-color:rgba(64,224,208,0.3); transform:translateY(-5px); box-shadow:0 16px 40px rgba(0,0,0,0.2); }
        .feat-card:hover::before { opacity:1; }
        .feat-icon {
            width:48px; height:48px; background:rgba(64,224,208,0.1); border-radius:13px;
            display:flex; align-items:center; justify-content:center; font-size:22px;
            margin-bottom:18px; border:1px solid rgba(64,224,208,0.2);
        }
        .feat-title { font-size:16px; font-weight:700; margin-bottom:8px; }
        .feat-desc { font-size:13px; color:var(--muted); line-height:1.65; }

        /* DEST STRIP */
        .strip { position:relative; z-index:10; padding:0 0 100px; }
        .strip-inner { max-width:1100px; margin:0 auto; padding:0 52px; margin-bottom:32px; }
        .strip-track {
            display:flex; gap:14px; margin-top:0;
            animation:trackScroll 35s linear infinite;
            width:max-content; padding:6px 0;
        }
        .strip-track:hover { animation-play-state:paused; }
        @keyframes trackScroll { from{transform:translateX(0)} to{transform:translateX(-50%)} }
        .dest-pill {
            display:flex; align-items:center; gap:10px;
            background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.09);
            border-radius:100px; padding:9px 18px 9px 9px; white-space:nowrap;
            text-decoration:none; transition:all 0.2s; cursor:pointer;
        }
        .dest-pill:hover { background:rgba(64,224,208,0.1); border-color:rgba(64,224,208,0.35); }
        .dest-pill img { width:32px; height:32px; border-radius:50%; object-fit:cover; }
        .dest-pill-name { font-size:13px; font-weight:600; color:white; }
        .dest-pill-state { font-size:10px; color:var(--muted); }

        /* CTA */
        .cta-section { position:relative; z-index:10; padding:0 52px 120px; }
        .cta-inner {
            max-width:1100px; margin:0 auto;
            background:linear-gradient(135deg,rgba(64,224,208,0.13),rgba(15,150,136,0.08));
            border:1px solid rgba(64,224,208,0.22); border-radius:28px;
            padding:68px 56px; text-align:center; position:relative; overflow:hidden;
        }
        .cta-inner::before {
            content:''; position:absolute; top:-80px; left:50%; transform:translateX(-50%);
            width:360px; height:360px;
            background:radial-gradient(circle,rgba(64,224,208,0.12),transparent 70%);
        }
        .cta-title { font-family:'Playfair Display',serif; font-size:clamp(26px,4vw,44px); font-weight:700; margin-bottom:14px; }
        .cta-sub { font-size:15px; color:var(--muted); margin-bottom:36px; }
        .btn-cta {
            display:inline-flex; align-items:center; gap:10px;
            padding:17px 42px; background:var(--teal); color:#06111f;
            border-radius:14px; text-decoration:none; font-size:16px; font-weight:800;
            box-shadow:0 8px 28px rgba(64,224,208,0.4); transition:all 0.25s;
        }
        .btn-cta:hover { background:#2bcfc0; transform:translateY(-3px); box-shadow:0 14px 36px rgba(64,224,208,0.55); }

        footer {
            position:relative; z-index:10; text-align:center;
            padding:28px; border-top:1px solid rgba(255,255,255,0.06);
            font-size:12px; color:rgba(255,255,255,0.28);
        }

        @keyframes fadeUp { from{opacity:0;transform:translateY(22px)} to{opacity:1;transform:translateY(0)} }
        @keyframes blink { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.4;transform:scale(1.5)} }
        @keyframes linePulse { 0%,100%{opacity:0.3;transform:scaleY(0.85)} 50%{opacity:1;transform:scaleY(1)} }

        .reveal { opacity:0; transform:translateY(28px); transition:opacity 0.7s ease, transform 0.7s ease; }
        .reveal.vis { opacity:1; transform:translateY(0); }
    </style>
</head>
<body>

<canvas id="bgCanvas"></canvas>

<!-- FLOATING CARDS -->
<div class="float-cards">
    <div class="float-card fc1"><img src="https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=400&q=80" alt=""><div class="float-card-label">📍 Langkawi</div></div>
    <div class="float-card fc2"><img src="https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=400&q=80" alt=""><div class="float-card-label">📍 Penang</div></div>
    <div class="float-card fc3"><img src="https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=400&q=80" alt=""><div class="float-card-label">📍 Kuala Lumpur</div></div>
    <div class="float-card fc4"><img src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=400&q=80" alt=""><div class="float-card-label">📍 Sabah</div></div>
    <div class="float-card fc5"><img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&q=80" alt=""><div class="float-card-label">📍 Perhentian</div></div>
    <div class="float-card fc6"><img src="https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=400&q=80" alt=""><div class="float-card-label">📍 Cameron Highlands</div></div>
</div>

<!-- NAV -->
<nav id="mainNav">
    <a href="index.php" class="nav-logo">
        <div class="nav-logo-icon">✈</div>
        <span class="nav-logo-text">TripWise</span>
    </a>
    <div class="nav-right">
        <a href="login.php" class="btn-login">Login</a>
        <a href="register.php" class="btn-reg">Get Started</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-badge"><div class="badge-dot"></div> Malaysia's Travel Planner</div>
    <h1 class="hero-title">
        Your Next<br>
        <em>Malaysian Adventure</em><br>
        Starts Here.
    </h1>
    <p class="hero-sub">Build beautiful itineraries, track your budget and explore the best of Malaysia — all in one place.</p>
    <div class="hero-cta">
        <a href="register.php" class="btn-primary">Start Planning Free</a>
        <a href="login.php" class="btn-ghost">Already have account</a>
    </div>
    <div class="hero-stats">
        <div class="hstat"><span class="hstat-num">16</span><div class="hstat-lbl">States</div></div>
        <div class="hdivider"></div>
        <div class="hstat"><span class="hstat-num">50+</span><div class="hstat-lbl">Destinations</div></div>
        <div class="hdivider"></div>
        <div class="hstat"><span class="hstat-num">Free</span><div class="hstat-lbl">Forever</div></div>
    </div>
    <div class="scroll-hint">
        <span>Explore</span>
        <div class="scroll-line"></div>
    </div>
</section>

<!-- FEATURES -->
<section class="section">
    <div class="sec-inner">
        <div class="reveal">
            <div class="sec-label">✦ What TripWise Offers</div>
            <h2 class="sec-title">Everything your trip needs,<br>in one place.</h2>
            <p class="sec-sub">From planning to packing — TripWise covers every step of your Malaysian journey.</p>
        </div>
        <div class="feat-grid">
            <div class="feat-card reveal"><div class="feat-icon">🗺</div><div class="feat-title">Itinerary Builder</div><div class="feat-desc">Plan day-by-day activities with time slots, locations and notes — no more messy spreadsheets.</div></div>
            <div class="feat-card reveal"><div class="feat-icon">💰</div><div class="feat-title">Budget Tracker</div><div class="feat-desc">Set your budget, log expenses in real time, and always know exactly how much you've spent.</div></div>
            <div class="feat-card reveal"><div class="feat-icon">👥</div><div class="feat-title">Trip Collaboration</div><div class="feat-desc">Invite friends via email and plan your trip together — everyone stays on the same page.</div></div>
            <div class="feat-card reveal"><div class="feat-icon">🎒</div><div class="feat-title">Packing Checklist</div><div class="feat-desc">Never forget sunscreen again — build the perfect packing list and tick items as you go.</div></div>
            <div class="feat-card reveal"><div class="feat-icon">🧭</div><div class="feat-title">Explore Malaysia</div><div class="feat-desc">Browse curated guides for every state — attractions, must-eat food, travel tips and budget breakdowns.</div></div>
            <div class="feat-card reveal"><div class="feat-icon">❤️</div><div class="feat-title">Save Favourites</div><div class="feat-desc">Heart destinations you love and revisit them anytime in your personal saved collection.</div></div>
        </div>
    </div>
</section>

<!-- DESTINATIONS STRIP -->
<div class="strip">
    <div class="strip-inner reveal">
        <div class="sec-label">✦ Where Will You Go?</div>
        <h2 class="sec-title" style="font-size:clamp(24px,3vw,38px)">From rainforests to city skylines.</h2>
    </div>
    <div style="overflow:hidden; padding:8px 0; margin-top:28px;">
        <div class="strip-track">
            <?php
            $dests = [
                ['Langkawi','Kedah','https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=80&q=80'],
                ['George Town','Pulau Pinang','https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=80&q=80'],
                ['Kuala Lumpur','W.P. KL','https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=80&q=80'],
                ['Mount Kinabalu','Sabah','https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=80&q=80'],
                ['Cameron Highlands','Pahang','https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=80&q=80'],
                ['Malacca City','Melaka','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=80&q=80'],
                ['Perhentian Islands','Terengganu','https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=80&q=80'],
                ['Kuching','Sarawak','https://images.unsplash.com/photo-1448375240586-882707db888b?w=80&q=80'],
                ['Ipoh','Perak','https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=80&q=80'],
            ];
            $all = array_merge($dests,$dests);
            foreach($all as $d):
            ?>
            <a href="register.php" class="dest-pill">
                <img src="<?=$d[2]?>" alt="<?=$d[0]?>">
                <div><div class="dest-pill-name"><?=$d[0]?></div><div class="dest-pill-state"><?=$d[1]?></div></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- CTA -->
<div class="cta-section">
    <div class="cta-inner reveal">
        <h2 class="cta-title">Ready for your next adventure? ✈</h2>
        <p class="cta-sub">Join TripWise and start building your perfect Malaysian itinerary today — it's completely free.</p>
        <a href="register.php" class="btn-cta">🗺 Create Your Free Account</a>
    </div>
</div>

<footer>© 2025 TripWise · Universiti Poly-Tech Malaysia Final Year Project · Made with ❤ in Malaysia</footer>

<script>
// CANVAS BACKGROUND
const canvas = document.getElementById('bgCanvas');
const ctx = canvas.getContext('2d');
let W, H, stars = [], t = 0;

function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
resize(); window.addEventListener('resize', resize);

for(let i=0;i<140;i++) stars.push({
    x:Math.random(), y:Math.random(),
    r:Math.random()*1.4+0.2,
    tw:Math.random()*Math.PI*2,
    ts:Math.random()*0.035+0.008,
    op:Math.random()*0.5+0.15
});

let shoot=null, sTimer=0;

function draw(){
    ctx.clearRect(0,0,W,H);

    // bg gradient
    const bg = ctx.createLinearGradient(0,0,0,H);
    bg.addColorStop(0,'#040c1a'); bg.addColorStop(0.5,'#060e1e'); bg.addColorStop(1,'#071220');
    ctx.fillStyle=bg; ctx.fillRect(0,0,W,H);

    // aurora blobs
    [[0.2,0.3,0.42,'rgba(64,224,208,0.07)',0.0008],
     [0.78,0.45,0.48,'rgba(15,150,136,0.055)',0.0006],
     [0.5,0.72,0.38,'rgba(64,224,208,0.045)',0.001]].forEach(([bx,by,br,col,sp],i)=>{
        const x=(bx+Math.sin(t*sp+i)*0.14)*W;
        const y=(by+Math.cos(t*sp*0.7+i)*0.11)*H;
        const r=br*Math.max(W,H);
        const g=ctx.createRadialGradient(x,y,0,x,y,r);
        g.addColorStop(0,col); g.addColorStop(1,'transparent');
        ctx.fillStyle=g; ctx.fillRect(0,0,W,H);
    });

    // grid
    ctx.strokeStyle='rgba(64,224,208,0.022)'; ctx.lineWidth=1;
    for(let x=0;x<W;x+=90){ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x,H);ctx.stroke();}
    for(let y=0;y<H;y+=90){ctx.beginPath();ctx.moveTo(0,y);ctx.lineTo(W,y);ctx.stroke();}

    // stars
    stars.forEach(s=>{
        s.tw+=s.ts;
        const a=s.op*(0.55+0.45*Math.sin(s.tw));
        ctx.beginPath(); ctx.arc(s.x*W,s.y*H,s.r,0,Math.PI*2);
        ctx.fillStyle=`rgba(255,255,255,${a})`; ctx.fill();
    });

    // shooting star
    sTimer++;
    if(sTimer>220 && Math.random()<0.007){
        shoot={x:Math.random()*0.55, y:Math.random()*0.38, len:0, max:100+Math.random()*90};
        sTimer=0;
    }
    if(shoot){
        const px=shoot.x*W, py=shoot.y*H;
        ctx.save(); ctx.translate(px,py); ctx.rotate(Math.PI/4);
        const sg=ctx.createLinearGradient(0,0,shoot.len,0);
        sg.addColorStop(0,'rgba(64,224,208,0)');
        sg.addColorStop(0.5,'rgba(64,224,208,0.65)');
        sg.addColorStop(1,'rgba(255,255,255,0.95)');
        ctx.strokeStyle=sg; ctx.lineWidth=1.5;
        ctx.beginPath(); ctx.moveTo(0,0); ctx.lineTo(shoot.len,0); ctx.stroke();
        ctx.restore();
        shoot.len+=9; shoot.x+=0.0045; shoot.y+=0.0045;
        if(shoot.len>shoot.max) shoot=null;
    }
    t++; requestAnimationFrame(draw);
}
draw();

// NAV scroll
const nav=document.getElementById('mainNav');
window.addEventListener('scroll',()=>nav.classList.toggle('scrolled',scrollY>40));

// Scroll reveal
const obs=new IntersectionObserver(entries=>{
    entries.forEach((e,i)=>{ if(e.isIntersecting) setTimeout(()=>e.target.classList.add('vis'),i*80); });
},{threshold:0.1});
document.querySelectorAll('.reveal').forEach(el=>obs.observe(el));

// Mouse parallax on float cards
document.addEventListener('mousemove',e=>{
    const mx=(e.clientX/innerWidth-0.5)*2, my=(e.clientY/innerHeight-0.5)*2;
    document.querySelectorAll('.float-card').forEach((c,i)=>{
        const d=(i%3+1)*7;
        c.style.transform=`translate(${mx*d}px,${my*d}px)`;
    });
});
</script>
</body>
</html>