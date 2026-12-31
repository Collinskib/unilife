{{-- UniLife UI extras: skeleton shimmer, ⌘K palette, confetti, bell nudge,
     unseen story glow, pull-to-refresh, progress bar, toasts, coach marks,
     marquee dots + edge fade. Include once inside @auth layouts. --}}
<style>
/* Skeleton shimmer */
.uni-skel{position:relative;overflow:hidden;background:rgba(255,255,255,.06);border-radius:14px}
.uni-skel::after{content:'';position:absolute;inset:0;transform:translateX(-100%);
  background:linear-gradient(90deg,transparent,rgba(245,184,0,.14),transparent);
  animation:uni-skel 1.4s infinite}
@keyframes uni-skel{to{transform:translateX(100%)}}

/* Unseen story ring — slow rotating conic glow */
.storyopen.unseen>span:first-child{position:relative}
.storyopen.unseen>span:first-child::before{content:'';position:absolute;inset:-3px;border-radius:9999px;
  background:conic-gradient(from 0deg,#F5B800,#7fd4c1,#F5B800);animation:uni-spin 4s linear infinite;
  z-index:-1}
@keyframes uni-spin{to{transform:rotate(360deg)}}

/* Bell nudge — one-shot classes added by JS */
.uni-bell-nudge{animation:uni-bellonce .6s var(--ease-smooth)}
@keyframes uni-bellonce{0%,100%{transform:rotate(0)}20%{transform:rotate(-12deg)}45%{transform:rotate(10deg)}65%{transform:rotate(-6deg)}85%{transform:rotate(3deg)}}
.uni-bell-badge{animation:uni-badgeonce .6s var(--ease-spring)}
@keyframes uni-badgeonce{40%{transform:scale(1.35)}100%{transform:scale(1)}}

/* RSVP / play confetti burst */
.uni-confetti{position:fixed;width:7px;height:7px;border-radius:2px;pointer-events:none;z-index:9999;
  background:radial-gradient(circle,#F5B800,#c98f00);animation:uni-pop .45s ease-out forwards}
@keyframes uni-pop{to{transform:translate(var(--dx),var(--dy)) rotate(200deg) scale(.2);opacity:0}}

/* Gold page progress bar */
#uni-progress{position:fixed;top:0;left:0;height:2px;width:0;background:linear-gradient(90deg,#F5B800,#ffe18a);
  z-index:10000;transition:width .3s ease,opacity .3s;box-shadow:0 0 8px rgba(245,184,0,.6)}

/* Toasts */
#uni-toasts{position:fixed;bottom:20px;right:20px;z-index:10001;display:flex;flex-direction:column;gap:8px}
.uni-toast{background:#00302B;color:#f6f1e7;border:1px solid rgba(245,184,0,.35);border-radius:14px;
  padding:10px 16px;font-size:13px;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.4);
  animation:uni-toastin .25s ease-out;display:flex;align-items:center;gap:10px}
.uni-toast button{border:0;border-radius:99px;background:#F5B800;color:#0B3D3A;
  font-weight:800;font-size:11px;padding:4px 12px;cursor:pointer}
.uni-toast.out{opacity:0;transform:translateY(8px);transition:all .3s}
@keyframes uni-toastin{from{opacity:0;transform:translateY(10px)}}

/* Command palette */
#uni-palette{position:fixed;inset:0;z-index:10002;background:rgba(4,26,24,.6);backdrop-filter:blur(6px);
  display:none;align-items:flex-start;justify-content:center;padding-top:12vh}
#uni-palette.open{display:flex}
.uni-pal-box{width:min(560px,92vw);background:#0B3D3A;border:1px solid rgba(245,184,0,.3);border-radius:20px;
  box-shadow:0 30px 80px rgba(0,0,0,.5);overflow:hidden}
.uni-pal-input{width:100%;background:transparent;border:0;outline:0;color:#fff;font-size:16px;padding:16px 18px}
.uni-pal-input::placeholder{color:rgba(255,255,255,.4)}
.uni-pal-list{max-height:320px;overflow-y:auto;padding:6px}
.uni-pal-item{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;color:#e8f4f0;
  text-decoration:none;font-size:14px;cursor:pointer}
.uni-pal-item:hover,.uni-pal-item.sel{background:rgba(245,184,0,.12)}
.uni-pal-item .t{font-weight:700}.uni-pal-item .s{font-size:12px;color:rgba(255,255,255,.5)}
.uni-pal-item .ic{width:32px;height:32px;border-radius:10px;background:rgba(245,184,0,.15);
  display:grid;place-items:center;color:#F5B800;font-size:15px;flex-shrink:0}
.uni-pal-sec{font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;
  color:rgba(245,184,0,.7);padding:10px 12px 4px}

/* Coach marks */
.uni-coach{position:fixed;z-index:10003;background:#0B3D3A;border:1.5px solid #F5B800;border-radius:16px;
  padding:14px 16px;width:250px;color:#f6f1e7;box-shadow:0 20px 50px rgba(0,0,0,.5);
  animation:uni-toastin .25s ease-out}
.uni-coach::after{content:'';position:absolute;width:12px;height:12px;background:#0B3D3A;
  border-right:1.5px solid #F5B800;border-bottom:1.5px solid #F5B800;transform:rotate(45deg)}
.uni-coach .dots{display:flex;gap:5px;margin-top:8px}
.uni-coach .dots i{width:6px;height:6px;border-radius:99px;background:rgba(255,255,255,.25)}
.uni-coach .dots i.on{background:#F5B800}
.uni-coach .nav{display:flex;gap:8px;margin-top:10px;justify-content:flex-end}
.uni-coach .nav button{border:0;border-radius:99px;padding:6px 14px;font-weight:700;font-size:12px;cursor:pointer}
.uni-coach .skip{background:transparent;color:rgba(255,255,255,.6)}
.uni-coach .next{background:#F5B800;color:#0B3D3A}

/* Weekend marquee dots + edge fade */
.uni-marquee{mask-image:linear-gradient(to right,black 86%,transparent);-webkit-mask-image:linear-gradient(to right,black 86%,transparent)}
.uni-marquee-dots{display:flex;gap:6px;justify-content:center;margin-top:10px}
.uni-marquee-dots i{width:6px;height:6px;border-radius:99px;background:rgba(255,255,255,.2);transition:all .3s}
.uni-marquee-dots i.on{background:#F5B800;width:18px}

/* Countdown chip */
.uni-count{display:inline-flex;align-items:center;gap:4px;background:rgba(245,184,0,.15);
  border:1px solid rgba(245,184,0,.4);color:#735000;font-size:11px;font-weight:800;
  padding:2px 8px;border-radius:99px;text-transform:uppercase;letter-spacing:.04em}

/* Presence dot */
.uni-presence{position:absolute;bottom:-1px;right:-1px;width:14px;height:14px;border-radius:99px;
  border:2.5px solid #F6F1E7}
.uni-presence.online{background:#22c55e}
.uni-presence.today{background:#F5B800}

/* Pull-to-refresh */
#uni-ptr{position:fixed;top:-60px;left:50%;transform:translateX(-50%);z-index:10001;
  width:34px;height:34px;border-radius:99px;background:#0B3D3A;border:2px solid #F5B800;
  display:grid;place-items:center;color:#F5B800;font-size:15px;transition:top .2s}
#uni-ptr.show{top:14px}
#uni-ptr.spin{animation:uni-spin .8s linear infinite}

/* ── Motion tokens ─────────────────────────────────────────── */
:root{
  --ease-spring:cubic-bezier(.34,1.56,.64,1);
  --ease-smooth:cubic-bezier(.4,0,.2,1);
  --ease-out:cubic-bezier(.16,1,.3,1);
  --dur-fast:150ms;--dur-base:250ms;--dur-slow:400ms;
}

/* structural styles — always on (not motion-gated) */
.uni-tl{position:relative}
.uni-tl::before{content:'';position:absolute;left:15px;top:14px;bottom:14px;width:2px;
  background:linear-gradient(to bottom,rgba(245,184,0,.55),rgba(245,184,0,.15));border-radius:2px}
.uni-tl-item{position:relative;margin-bottom:10px}
.uni-tl-item:last-child{margin-bottom:0}
.uni-tl-item .uni-tl-dot{position:relative;z-index:1}

.uni-fab{position:fixed;right:1.25rem;bottom:1.25rem;z-index:45;width:56px;height:56px;border-radius:9999px;
  background:#F5B800;color:#0B3D3A;display:flex;align-items:center;justify-content:center;
  font-size:26px;font-weight:800;box-shadow:0 10px 28px rgba(245,184,0,.45),0 2px 8px rgba(0,43,37,.3);
  transition:transform .25s var(--ease-spring),box-shadow .25s;border:none;cursor:pointer}
@media(max-width:767px){.uni-fab{bottom:calc(5rem + env(safe-area-inset-bottom))}.uni-fab-menu{bottom:calc(9.25rem + env(safe-area-inset-bottom))}}
.uni-fab:hover{transform:scale(1.07)}
.uni-fab.open{transform:rotate(45deg)}
.uni-fab-menu{position:fixed;right:1.25rem;bottom:5.5rem;z-index:45;display:flex;flex-direction:column;gap:8px;
  opacity:0;transform:translateY(12px) scale(.95);pointer-events:none;transition:all .25s var(--ease-spring)}
.uni-fab-menu.open{opacity:1;transform:none;pointer-events:auto}
.uni-fab-menu a{display:flex;align-items:center;gap:8px;background:#0B3D3A;color:#F5B800;
  font-weight:700;font-size:13px;padding:10px 16px;border-radius:9999px;white-space:nowrap;
  border:1px solid rgba(255,255,255,.12);box-shadow:0 8px 22px rgba(0,43,37,.4);transition:transform .2s,background .2s}
.uni-fab-menu a:hover{transform:translateX(-4px);background:#115049}
@media(max-width:767px){.uni-fab{bottom:5.25rem}.uni-fab-menu{bottom:9.75rem}}

[data-tooltip]{position:relative}
[data-tooltip]:hover::after{content:attr(data-tooltip);position:absolute;bottom:calc(100% + 8px);left:50%;
  transform:translateX(-50%);background:#0B3D3A;border:1px solid rgba(255,255,255,.12);color:#fff;
  font-size:11px;font-weight:600;padding:4px 9px;border-radius:7px;white-space:nowrap;z-index:70;
  pointer-events:none;box-shadow:0 6px 16px rgba(0,43,37,.35)}

@media (prefers-reduced-motion:no-preference){
/* 1 — staggered card reveal */
.uni-reveal{animation:uni-rise var(--dur-slow) var(--ease-smooth) both;animation-delay:calc(var(--i,0)*60ms)}
@keyframes uni-rise{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}

/* 3 — gold underline draw-in (JS adds .in on scroll) */
.uni-draw{transform:scaleX(0);transform-origin:left;transition:transform .5s var(--ease-smooth)}
.uni-draw.in{transform:scaleX(1)}

/* 4 — right-rail cascade */
.uni-rail>*{animation:uni-railin .45s var(--ease-out) both}
.uni-rail>*:nth-child(2){animation-delay:80ms}
.uni-rail>*:nth-child(3){animation-delay:160ms}
.uni-rail>*:nth-child(4){animation-delay:240ms}
.uni-rail>*:nth-child(5){animation-delay:320ms}
.uni-rail>*:nth-child(n+6){animation-delay:400ms}
@keyframes uni-railin{from{opacity:0;transform:translateX(24px)}to{opacity:1;transform:none}}

/* 2 — hero parallax + swoosh rock + breathing glow */
.uni-hero-img{transition:transform .6s var(--ease-smooth);will-change:transform}
.uni-hero-swoosh{animation:uni-rock 5s ease-in-out infinite alternate;transform-origin:center}
@keyframes uni-rock{from{transform:rotate(-5deg)}to{transform:rotate(1deg)}}
.uni-hero-particles i{position:absolute;width:5px;height:5px;border-radius:99px;background:#F5B800;
  opacity:0;animation:uni-drift var(--pd,18s) linear infinite;animation-delay:var(--pdel,0s)}
@keyframes uni-drift{0%{transform:translateY(0);opacity:0}12%{opacity:.3}85%{opacity:.25}100%{transform:translateY(-140px);opacity:0}}

/* 6 — RSVP button pop + glow */
.uni-btn-pop{animation:uni-btnpop .5s var(--ease-smooth)}
@keyframes uni-btnpop{30%{transform:scale(1.06)}60%{transform:scale(.97)}100%{transform:scale(1)}}
.uni-btn-glow{animation:uni-glow .6s ease-out}
@keyframes uni-glow{0%{box-shadow:0 0 0 0 rgba(245,184,0,.4)}100%{box-shadow:0 0 0 10px rgba(245,184,0,0)}}

/* 7 — save bookmark spring */
.uni-save-pop svg{animation:uni-savepop .45s var(--ease-spring);transform-origin:center}
@keyframes uni-savepop{40%{transform:scale(1.3) rotate(-8deg)}70%{transform:scale(.94) rotate(2deg)}100%{transform:scale(1) rotate(0)}}

/* 8 — weekend ring pulse + card flash */
.uni-ring-pulse{position:fixed;width:44px;height:44px;margin:-22px 0 0 -22px;border-radius:99px;
  border:2.5px solid #F5B800;pointer-events:none;z-index:9999;animation:uni-ringp .6s var(--ease-out) forwards}
@keyframes uni-ringp{from{transform:scale(.6);opacity:.8}to{transform:scale(1.5);opacity:0}}
.uni-card-flash{animation:uni-cardflash .7s ease-out}
@keyframes uni-cardflash{0%,100%{box-shadow:0 8px 22px rgba(0,43,37,.35)}30%{box-shadow:0 0 0 3px rgba(245,184,0,.6),0 8px 22px rgba(0,43,37,.35)}}

/* 9 — follow heart two-beat pop */
.uni-heart-pop{animation:uni-heartpop .5s var(--ease-spring)}
@keyframes uni-heartpop{30%{transform:scale(1.25)}55%{transform:scale(1)}75%{transform:scale(1.15)}100%{transform:scale(1)}}

/* 10 — active chip shimmer sweep */
.uni-chip-sweep{position:relative;overflow:hidden}
.uni-chip-sweep::after{content:'';position:absolute;inset:0;transform:translateX(-100%);
  background:linear-gradient(100deg,transparent,rgba(245,184,0,.35),transparent);
  animation:uni-chipshine 1.6s var(--ease-smooth)}
@keyframes uni-chipshine{to{transform:translateX(100%)}}

/* 11 — input focus bloom */
.uni-bloom{transition:box-shadow var(--dur-base) var(--ease-smooth)}
.uni-bloom:focus-within{box-shadow:0 0 0 2px rgba(245,184,0,.55),0 0 0 6px rgba(245,184,0,.12)}

/* 12 — dropdown spring unfold */
.uni-pop{animation:uni-popin .18s var(--ease-out)}
@keyframes uni-popin{from{opacity:0;transform:translateY(-6px) scale(.97)}to{opacity:1;transform:none}}

/* 13 — sidebar collapse logo squish */
.uni-logo-squish{animation:uni-squish .22s var(--ease-smooth)}
@keyframes uni-squish{40%{transform:scaleX(.88) scaleY(1.06)}100%{transform:scale(1)}}

/* 14 — bell one-shot wiggle */
.uni-bell-anim{animation:uni-bellonce .6s var(--ease-smooth)}
@keyframes uni-bellonce{0%,100%{transform:rotate(0)}20%{transform:rotate(-12deg)}45%{transform:rotate(10deg)}65%{transform:rotate(-6deg)}85%{transform:rotate(3deg)}}
.uni-badge-anim{animation:uni-badgeonce .6s var(--ease-spring)}
@keyframes uni-badgeonce{40%{transform:scale(1.35)}100%{transform:scale(1)}}

/* 15 — diagonal gold shimmer on skeletons */
.uni-skel::after{background:linear-gradient(105deg,transparent 40%,rgba(245,184,0,.1) 50%,transparent 60%);
  animation:uni-skel 1.6s infinite}
@keyframes uni-skel{from{transform:translateX(-100%)}to{transform:translateX(100%)}}

/* 17 — toast gold progress line */
.uni-toast{position:relative;overflow:hidden}
.uni-toast::after{content:'';position:absolute;left:0;bottom:0;height:2px;width:100%;
  background:linear-gradient(90deg,#F5B800,transparent);transform-origin:left;
  animation:uni-toastbar var(--tms,4.2s) linear forwards}
@keyframes uni-toastbar{from{transform:scaleX(1)}to{transform:scaleX(0)}}
.uni-toast button:hover{text-decoration:underline}

/* 18 — flash slide-down + collapse */
.uni-flash{animation:uni-flashin .45s var(--ease-spring)}
@keyframes uni-flashin{from{opacity:0;transform:translateY(-16px)}60%{transform:translateY(2px)}to{opacity:1;transform:none}}

/* 19 — empty-state bob + glow */
.uni-bob{animation:uni-bob 3s ease-in-out infinite}
@keyframes uni-bob{50%{transform:translateY(-6px)}}
.uni-glowpulse{animation:uni-glowpulse 2.5s ease-in-out infinite alternate}
@keyframes uni-glowpulse{from{opacity:.15}to{opacity:.3}}

/* 20 — countdown chip settle */
.uni-count{animation:uni-countin .4s var(--ease-out)}
@keyframes uni-countin{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}

/* 21 — sidebar campus art light sweep */
.uni-art-sweep{overflow:hidden}
.uni-art-sweep::after{content:'';position:absolute;inset:-20%;
  background:linear-gradient(115deg,transparent 42%,rgba(245,184,0,.14) 50%,transparent 58%);
  animation:uni-artlight 8s ease-in-out infinite;opacity:.5}
@keyframes uni-artlight{0%,55%{transform:translateX(-60%)}85%,100%{transform:translateX(60%)}}

/* 22 — hero radial glow breathing (applied to page wrapper)
   background-size animation forces a full-page repaint every frame —
   desktop only, it makes mobile scroll janky */
@media(min-width:768px){
  .uni-glow-breathe{animation:uni-breathe 12s ease-in-out infinite alternate}
}
@keyframes uni-breathe{from{background-size:100% 100%}to{background-size:104% 104%}}

/* 23 — mobile-only guard for particles is handled in JS (matchMedia) */

/* people page — applied-filter gold flash */
.uni-filter-flash{animation:uni-filterflash .7s var(--ease-smooth)}
@keyframes uni-filterflash{0%{box-shadow:0 0 0 0 rgba(245,184,0,.45)}100%{box-shadow:0 0 0 10px rgba(245,184,0,0)}}

}

@media(prefers-reduced-motion:reduce){
  .uni-skel::after,.storyopen.unseen>span:first-child::before,.uni-bell-nudge,.uni-bell-badge,
  #uni-ptr.spin,.uni-reveal,.uni-rail>*,.uni-hero-swoosh,.uni-hero-particles i,.uni-btn-pop,
  .uni-btn-glow,.uni-save-pop svg,.uni-ring-pulse,.uni-card-flash,.uni-heart-pop,.uni-chip-sweep::after,
  .uni-pop,.uni-logo-squish,.uni-bell-anim,.uni-badge-anim,.uni-flash,.uni-bob,.uni-glowpulse,
  .uni-count,.uni-art-sweep::after,.uni-glow-breathe,.uni-marquee-track,.uni-tl::before,
  .uni-fab,.uni-fab-menu,.uni-fab-menu a{transition:none!important;animation:none!important}
  .uni-draw{transform:none}
}
</style>

<script>
(function boot(){
  'use strict';
  if(!document.body){document.addEventListener('DOMContentLoaded',boot,{once:true});return}
  var $=function(s,c){return (c||document).querySelector(s)};
  var $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};

  /* Gold progress bar on internal navigation */
  var bar=document.createElement('div');bar.id='uni-progress';document.body.appendChild(bar);
  var shown=false;
  function startBar(){if(shown)return;shown=true;bar.style.opacity='1';bar.style.width='70%'}
  function doneBar(){bar.style.width='100%';setTimeout(function(){bar.style.opacity='0';bar.style.width='0';shown=false},250)}
  document.addEventListener('click',function(e){
    var a=e.target.closest&&e.target.closest('a[href]');if(!a)return;
    var h=a.getAttribute('href');if(!h||h[0]==='#'||h.indexOf('mailto')===0)return;
    try{var u=new URL(h,location.href);if(u.origin===location.origin)startBar()}catch(_){}
  },true);
  window.addEventListener('pageshow',doneBar);window.addEventListener('load',doneBar);

  /* Skeleton shimmer on the events grid for first paint */
  var grid=document.getElementById('uni-events-grid');
  if(grid&&!grid.dataset.noSkel&&!sessionStorage.getItem('uni-skel-done')){
    var skelWrap=document.createElement('div');
    for(var i=0;i<4;i++){
      var d=document.createElement('div');d.className='uni-skel';d.style.height='210px';skelWrap.appendChild(d);
    }
    grid.style.opacity='0';grid.parentNode.insertBefore(skelWrap,grid);
    setTimeout(function(){skelWrap.remove();grid.style.transition='opacity .4s';grid.style.opacity='1'},650);
    sessionStorage.setItem('uni-skel-done','1');
  }

  /* Confetti burst on RSVP / Add-to-weekend / play submits */
  document.addEventListener('submit',function(e){
    var f=e.target;if(!f||!f.action)return;
    if(!/\/(rsvp|play|save)/.test(f.action))return;
    var btn=f.querySelector('button[type=submit],button:not([type])');if(!btn)return;
    var r=btn.getBoundingClientRect(),cx=r.left+r.width/2,cy=r.top+r.height/2;
    for(var i=0;i<12;i++){
      var p=document.createElement('i');p.className='uni-confetti';
      var a=(Math.PI*2*i)/12+(Math.random()*.5),d=28+Math.random()*26;
      p.style.left=cx+'px';p.style.top=cy+'px';
      p.style.setProperty('--dx',Math.cos(a)*d+'px');p.style.setProperty('--dy',Math.sin(a)*d+'px');
      document.body.appendChild(p);setTimeout(function(el){return function(){el.remove()}}(p),480);
    }
  },true);

  /* Bell nudge */
  var bellBadge=document.querySelector('.uni-bell-badge');
  if(bellBadge){bellBadge.classList.add('uni-bell-badge');var bell=bellBadge.closest('a');if(bell)bell.classList.add('uni-bell-nudge');}

  /* Unseen story glow via localStorage */
  var seen={};try{seen=JSON.parse(localStorage.getItem('uni-stories-seen')||'{}')}catch(_){}
  function markStory(id){seen[id]=1;try{localStorage.setItem('uni-stories-seen',JSON.stringify(seen))}catch(_){}}
  $$('.storyopen').forEach(function(b){if(!seen[b.dataset.id])b.classList.add('unseen');
    b.addEventListener('click',function(){markStory(b.dataset.id);b.classList.remove('unseen')},true);});

  /* Count-up on pulse numbers */
  $$('.uni-count-num').forEach(function(el){
    var target=parseInt(el.dataset.count||'0',10);if(!target)return;
    var t0=null,dur=900;
    function tick(ts){if(!t0)t0=ts;var p=Math.min((ts-t0)/dur,1);
      el.textContent=Math.round(target*(1-Math.pow(1-p,3))).toLocaleString();
      if(p<1)requestAnimationFrame(tick)}
    requestAnimationFrame(tick);
  });

  /* Toast helper — uniToast(msg, {label, onClick, ms}) */
  var toastWrap=document.createElement('div');toastWrap.id='uni-toasts';document.body.appendChild(toastWrap);
  window.uniToast=function(msg,opts){
    opts=opts||{};
    var t=document.createElement('div');t.className='uni-toast';
    var txt=document.createElement('span');txt.textContent=msg;t.appendChild(txt);
    if(opts.label&&opts.onClick){
      var b=document.createElement('button');b.type='button';b.textContent=opts.label;
      b.onclick=function(){opts.onClick();t.remove()};t.appendChild(b);
    }
    toastWrap.appendChild(t);
    setTimeout(function(){t.classList.add('out');setTimeout(function(){t.remove()},320)},opts.ms||4200);
  };

  /* AJAX toggle actions (rsvp / save / play / follow) → toast + undo */
  function postToggle(url,entries){
    var fd=new FormData();entries.forEach(function(kv){fd.append(kv[0],kv[1])});
    return fetch(url,{method:'POST',body:fd,credentials:'same-origin',
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d}})});
  }
  function toastMsgFor(f,d){
    var a=f.action,type=((f.querySelector('input[name=type]')||{}).value)||'';
    if(/rsvp/.test(a))return type==='interested'?(d.active?'Marked as interested':'Removed from interested'):(d.active?'You\'re going 🎉':'Removed — not going');
    if(/\/play/.test(a))return d.active?'Added to your weekend':'Removed from weekend';
    if(/save/.test(a))return d.active?'Saved for later':'Removed from saved';
    if(/follow/.test(a))return d.active?'Following':'Unfollowed';
    return 'Done ✓';
  }
  document.addEventListener('submit',function(e){
    var f=e.target;if(!f||!f.action||!/\/(rsvp|save|play|follow)/.test(f.action))return;
    e.preventDefault();
    if(f.dataset.pending==='1')return;
    var btn=f.querySelector('button[type=submit],button:not([type])');
    f.dataset.pending='1';
    if(btn){btn.disabled=true;btn.setAttribute('aria-busy','true')}
    function resetPending(){
      delete f.dataset.pending;
      if(btn){btn.disabled=false;btn.removeAttribute('aria-busy')}
    }
    var entries=Array.from(new FormData(f).entries());
    postToggle(f.action,entries).then(function(res){
      if(!res.ok||res.d.ok===false){resetPending();window.uniToast((res.d&&res.d.error)||'Something went wrong');return}
      sessionStorage.setItem('uni-pending-toast',JSON.stringify({
        msg:toastMsgFor(f,res.d),url:f.action,entries:entries,ts:Date.now()
      }));
      setTimeout(function(){location.reload()},520); // let the button micro-anim play
    }).catch(function(){resetPending();f.submit()});
  },true);

  /* Restore pending toast after reload, with Undo */
  try{
    var pend=JSON.parse(sessionStorage.getItem('uni-pending-toast')||'null');
    if(pend&&pend.msg&&Date.now()-pend.ts<20000){
      sessionStorage.removeItem('uni-pending-toast');
      window.uniToast(pend.msg,{label:pend.url?'Undo':null,ms:6000,onClick:pend.url?function(){
        postToggle(pend.url,pend.entries).then(function(){
          sessionStorage.setItem('uni-pending-toast',JSON.stringify({msg:'Undone ✓',ts:Date.now()}));
          location.reload();
        }).catch(function(){});
      }:null});
    }else if(pend)sessionStorage.removeItem('uni-pending-toast');
  }catch(_){}

  /* Pull-to-refresh (mobile) */
  var ptr=document.createElement('div');ptr.id='uni-ptr';ptr.textContent='↓';document.body.appendChild(ptr);
  var startY=0,pulling=false;
  function ptrBlocked(e){
    if(document.body.classList.contains('overflow-hidden'))return true; // drawer/modal open — page can't scroll anyway
    var t=e.target;
    if(t&&t.closest){
      if(t.closest('.uni-mobile-drawer,.uni-pop,[role=dialog]'))return true;
      var scroller=t.closest('.overflow-y-auto,.overflow-auto,.overflow-y-scroll');
      if(scroller&&scroller!==document.scrollingElement)return true; // inner scroll region owns the gesture
    }
    return false;
  }
  window.addEventListener('touchstart',function(e){
    if(window.scrollY<=0&&!ptrBlocked(e)){startY=e.touches[0].clientY;pulling=true}
    else pulling=false;
  },{passive:true});
  window.addEventListener('touchmove',function(e){
    if(!pulling)return;
    if(ptrBlocked(e)){pulling=false;ptr.classList.remove('show','spin');return}
    var dy=e.touches[0].clientY-startY;
    if(dy>50&&window.scrollY<=0){ptr.classList.add('show');ptr.style.top=Math.min(dy-20,60)+'px';if(dy>90)ptr.classList.add('spin')}
    else ptr.classList.remove('show','spin');
  },{passive:true});
  window.addEventListener('touchend',function(){if(ptr.classList.contains('spin')){ptr.classList.remove('spin');ptr.classList.add('show');location.reload()}else{ptr.classList.remove('show','spin')}pulling=false});

  /* Weekend marquee dots */
  var dots=document.getElementById('uni-marquee-dots');
  if(dots){var di=0,dis=$$('i',dots);setInterval(function(){di=(di+1)%dis.length;dis.forEach(function(d,i){d.classList.toggle('on',i===di)})},3800)}

  /* Command palette (⌘K / Ctrl+K) */
  var pal=document.createElement('div');pal.id='uni-palette';
  pal.innerHTML='<div class="uni-pal-box"><input class="uni-pal-input" id="uni-pal-q" placeholder="Search events, people, listings… (Esc to close)" autocomplete="off">'+
    '<div class="uni-pal-list" id="uni-pal-list"></div></div>';
  document.body.appendChild(pal);
  var pq=pal.querySelector('#uni-pal-q'),pl=pal.querySelector('#uni-pal-list'),pOpen=false,selIdx=0,items=[];
  var ACTIONS=[
    ['＋ Create Event','/events/create','✎'],['My Plans','/plans','🗓'],['Marketplace','/sell','🛍️'],
    ['Services','/sell?type=service','🧰'],['Housing','/sell?type=housing','🏠'],['Messages','/messages','💬'],
    ['People','/people','👥'],['Study','/study','📚'],['Notifications','/notifications','🔔'],['Venues','/venues','📍']
  ];
  function esc(s){return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
  function render(){
    var q=pq.value.trim().toLowerCase();items=[];pl.innerHTML='';selIdx=0;
    if(!q){
      pl.innerHTML='<div class="uni-pal-sec">Quick actions</div>';
      ACTIONS.forEach(function(a){pl.insertAdjacentHTML('beforeend','<a class="uni-pal-item" href="'+a[1]+'"><span class="ic">'+a[2]+'</span><span class="t">'+a[0]+'</span></a>')});
      return;
    }
    var shown=ACTIONS.filter(function(a){return a[0].toLowerCase().indexOf(q)>-1}).slice(0,3);
    if(shown.length){pl.insertAdjacentHTML('beforeend','<div class="uni-pal-sec">Actions</div>');
      shown.forEach(function(a){items.push(a[1]);pl.insertAdjacentHTML('beforeend','<a class="uni-pal-item" href="'+a[1]+'"><span class="ic">'+a[2]+'</span><span class="t">'+a[0]+'</span></a>')});}
    pl.insertAdjacentHTML('beforeend','<div class="uni-pal-sec" id="uni-pal-loading">Searching…</div>');
    fetch('/search/suggest?q='+encodeURIComponent(q),{headers:{'Accept':'application/json'},credentials:'same-origin'})
      .then(function(r){return r.json()}).then(function(d){
        var loading=document.getElementById('uni-pal-loading');if(loading)loading.remove();
        var groups=[['🎉','Events',d.events||[]],['👤','People',d.people||[]],['🛍️','Listings',d.listings||[]]];
        var any=false;
        groups.forEach(function(g){
          if(!g[2].length)return;any=true;
          pl.insertAdjacentHTML('beforeend','<div class="uni-pal-sec">'+g[0]+' '+g[1]+'</div>');
          g[2].slice(0,4).forEach(function(r){
            items.push(r.url);
            pl.insertAdjacentHTML('beforeend','<a class="uni-pal-item" href="'+r.url+'"><span class="t">'+esc(r.name)+'</span><span class="s">'+esc(r.sub)+'</span></a>');
          });
        });
        if(!any)pl.insertAdjacentHTML('beforeend','<div class="uni-pal-sec">No results</div>');
      }).catch(function(){var l=document.getElementById('uni-pal-loading');if(l)l.textContent='Search unavailable'});
  }
  var deb;pq.addEventListener('input',function(){clearTimeout(deb);deb=setTimeout(render,250)});
  pq.addEventListener('keydown',function(e){
    if(e.key==='ArrowDown'){e.preventDefault();selIdx=Math.min(selIdx+1,items.length-1);syncSel()}
    if(e.key==='ArrowUp'){e.preventDefault();selIdx=Math.max(selIdx-1,0);syncSel()}
    if(e.key==='Enter'){var links=$$('.uni-pal-item',pl);if(links[selIdx])location.href=links[selIdx].href}
  });
  function syncSel(){$$('.uni-pal-item',pl).forEach(function(el,i){el.classList.toggle('sel',i===selIdx)})}
  function togglePal(force){pOpen=force!==undefined?force:!pOpen;pal.classList.toggle('open',pOpen);if(pOpen){pq.value='';render();setTimeout(function(){pq.focus()},30)}else pq.blur()}
  document.addEventListener('keydown',function(e){
    if((e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==='k'){e.preventDefault();togglePal()}
    if(e.key==='Escape'&&pOpen)togglePal(false);
    if(e.key==='/'&&document.activeElement.tagName!=='INPUT'&&!pOpen){e.preventDefault();togglePal(true)}
  });
  pal.addEventListener('click',function(e){if(e.target===pal)togglePal(false)});

  /* ── Motion layer ─────────────────────────────────────────── */
  var fine=window.matchMedia&&matchMedia('(pointer:fine)').matches;
  var calm=window.matchMedia&&matchMedia('(prefers-reduced-motion:reduce)').matches;

  /* 3 — gold underline draw-in on scroll */
  var drawIO=('IntersectionObserver' in window)?new IntersectionObserver(function(es){
    es.forEach(function(en){if(en.isIntersecting){en.target.classList.add('in');drawIO.unobserve(en.target)}});
  },{threshold:.4}):null;
  $$('.uni-draw').forEach(function(el){drawIO?drawIO.observe(el):el.classList.add('in')});

  /* 2/23 — hero parallax + drifting particles (fine pointers only) */
  var hero=document.querySelector('[data-hero]');
  if(hero&&fine&&!calm){
    var himg=hero.querySelector('.uni-hero-img');
    hero.addEventListener('mousemove',function(e){
      if(!himg)return;var r=hero.getBoundingClientRect();
      var dx=(e.clientX-r.left)/r.width-.5,dy=(e.clientY-r.top)/r.height-.5;
      himg.style.transform='translate('+(-dx*10)+'px,'+(-dy*6)+'px) scale(1.02)';
    });
    hero.addEventListener('mouseleave',function(){if(himg)himg.style.transform=''});
    var pc=document.createElement('div');pc.className='uni-hero-particles';pc.style.cssText='position:absolute;inset:0;overflow:hidden;pointer-events:none';
    for(var pi=0;pi<7;pi++){
      var dot=document.createElement('i');
      dot.style.left=(8+Math.random()*84)+'%';dot.style.top=(30+Math.random()*60)+'%';
      dot.style.setProperty('--pd',(15+Math.random()*10)+'s');dot.style.setProperty('--pdel',(-Math.random()*20)+'s');
      pc.appendChild(dot);
    }
    hero.appendChild(pc);
  }

  /* 6–9 — button micro-animations on toggle submits (delay reload so they play) */
  document.addEventListener('submit',function(e){
    var f=e.target;if(!f||!f.action||!/(\/(rsvp|save|play|follow))|(\/posts\/\d+\/like)|(\/study\/(answers\/\d+\/(up|down)vote|questions\/\d+\/(like|close)))/.test(f.action))return;
    var btn=f.querySelector('button[type=submit],button:not([type])');if(!btn)return;
    var a=f.action,type=((f.querySelector('input[name=type]')||{}).value)||'';
    if(/rsvp/.test(a)&&type==='going'){btn.classList.add('uni-btn-pop','uni-btn-glow')}
    if(/save/.test(a)){f.classList.add('uni-save-pop')}
    if(/follow|like/.test(a)){btn.classList.add('uni-heart-pop')}
    if(/(up|down)vote/.test(a)){btn.classList.add('uni-btn-pop')}
    if(/\/play/.test(a)){
      var r=btn.getBoundingClientRect(),ring=document.createElement('i');ring.className='uni-ring-pulse';
      ring.style.left=(r.left+r.width/2)+'px';ring.style.top=(r.top+r.height/2)+'px';
      document.body.appendChild(ring);setTimeout(function(){ring.remove()},650);
      var card=f.closest('article,div.rounded-\\[18px\\],.group');if(card)card.classList.add('uni-card-flash');
    }
  },true);

  /* 13 — sidebar logo squish on collapse toggle */
  var aside=document.querySelector('aside');
  if(aside){
    var logo=aside.querySelector('a .text-uni-gold');
    new MutationObserver(function(){
      if(logo){logo.classList.remove('uni-logo-squish');void logo.offsetWidth;logo.classList.add('uni-logo-squish')}
    }).observe(aside,{attributes:true,attributeFilter:['class']});
  }

  /* Coach marks — first visit on dashboard */
  if(!localStorage.getItem('uni-coach-done')&&document.querySelector('[data-coach="hero"]')){
    var steps=[
      ['[data-coach="hero"]','Welcome to UniLife — everything on your campus, one place.'],
      ['[data-coach="filters"]','Filter events by search, category and campus scope.'],
      ['[data-coach="weekend"]','Add events to your weekend play — they auto-scroll when there are many.'],
      ['[data-coach="create"]','Create your own event for classmates to join.']
    ],ci=0,coach=null;
    function place(){
      var el=document.querySelector(steps[ci][0]);if(!el||!coach){coach&&coach.remove();return}
      var r=el.getBoundingClientRect(),below=r.bottom+8>innerHeight-140;
      coach.style.left=Math.max(8,Math.min(innerWidth-270,r.left))+'px';
      coach.style.top=(below?r.top-140:r.bottom+10)+'px';
      coach.querySelector('.txt').textContent=steps[ci][1];
      coach.querySelectorAll('.dots i').forEach(function(d,i){d.classList.toggle('on',i===ci)});
      coach.querySelector('.next').textContent=ci===steps.length-1?'Done':'Next';
    }
    function show(){
      coach=document.createElement('div');coach.className='uni-coach';
      coach.innerHTML='<div class="txt"></div><div class="dots">'+steps.map(function(){return'<i></i>'}).join('')+'</div>'+
        '<div class="nav"><button class="skip">Skip</button><button class="next"></button></div>';
      coach.querySelector('.next').onclick=function(){ci++;if(ci>=steps.length){localStorage.setItem('uni-coach-done','1');coach.remove()}else place()};
      coach.querySelector('.skip').onclick=function(){localStorage.setItem('uni-coach-done','1');coach.remove()};
      document.body.appendChild(coach);place();
    }
    setTimeout(show,1200);window.addEventListener('resize',place);
  }

  /* FAB + expandable menu */
  document.addEventListener('click',function(e){
    var fab=e.target.closest('.uni-fab');
    if(fab){
      e.preventDefault();
      fab.classList.toggle('open');
      var m=document.getElementById(fab.dataset.menu||'');
      if(m)m.classList.toggle('open');
      return;
    }
    if(!e.target.closest('.uni-fab-menu')){
      $$('.uni-fab.open').forEach(function(f){f.classList.remove('open')});
      $$('.uni-fab-menu.open').forEach(function(m){m.classList.remove('open')});
    }
  });
})();
</script>
