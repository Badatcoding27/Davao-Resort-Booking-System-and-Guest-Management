<?php // footer.php ?>
<footer class="footer">
  <div class="footer-inner">
    <div>
      <div class="footer-brand">DavaoLux</div>
      <p class="footer-tagline">Curated luxury escapes in Davao City. Discover premium resorts for unforgettable experiences.</p>
    </div>
    <div>
      <div class="footer-heading">Explore</div>
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <a href="<?= SITE_URL ?>/resorts.php">Browse Resorts</a>
      <?php if (isGuest()): ?>
      <a href="<?= SITE_URL ?>/booking.php">Book Now</a>
      <a href="<?= SITE_URL ?>/my_bookings.php">My Bookings</a>
      <?php endif; ?>
      <?php if (isOwner()): ?><a href="<?= SITE_URL ?>/owner/index.php">Owner Dashboard</a><?php endif; ?>
      <?php if (isAdmin()): ?><a href="<?= SITE_URL ?>/admin/index.php">Admin Dashboard</a><?php endif; ?>
    </div>
    <div>
      <div class="footer-heading">Destinations</div>
      <span>Toril, Davao City</span>
      <span>Lanang, Davao City</span>
      <span>Panacan, Davao City</span>
      <span>Poblacion, Davao City</span>
      <span>Buhangin, Davao City</span>
    </div>
    <div>
      <div class="footer-heading">Contact</div>
      <span>hello@davaolux.ph</span>
      <span>+63 82 123 4567</span>
      <span>Davao City, Philippines</span>
    </div>
  </div>
  <div class="footer-copy">© <?= date('Y') ?> DavaoLux — Premium Resort Bookings</div>
</footer>
<script>
/* === DavaoLux JS Effects === */
function showToast(msg,type,dur){type=type||'success';dur=dur||3800;var c=document.getElementById('toast-container');if(!c)return;var t=document.createElement('div');t.className='toast toast-'+type;t.innerHTML='<span>'+msg+'</span><button onclick="this.parentElement.remove()" style="background:none;border:none;color:rgba(255,255,255,.4);cursor:pointer;font-size:18px;padding:0 0 0 8px">&times;</button>';c.appendChild(t);setTimeout(function(){t.style.animation='slideOutRight .3s ease forwards';setTimeout(function(){t.remove();},300);},dur);}

/* Scroll reveal */
var obs=new IntersectionObserver(function(entries){entries.forEach(function(e){if(e.isIntersecting){e.target.style.opacity='1';e.target.style.transform='translateY(0) scale(1)';obs.unobserve(e.target);}});},{threshold:.08,rootMargin:'0px 0px -40px 0px'});
document.querySelectorAll('.resort-card,.why-card,.stat-card,.card').forEach(function(el,i){el.style.cssText+='opacity:0;transform:translateY(24px) scale(.98);transition:opacity .5s ease '+(i*55)+'ms,transform .5s cubic-bezier(.34,1.2,.64,1) '+(i*55)+'ms;';obs.observe(el);});

/* Navbar shadow on scroll */
(function(){var nav=document.querySelector('.navbar');if(!nav)return;window.addEventListener('scroll',function(){nav.style.boxShadow=window.scrollY>80?'0 4px 32px rgba(0,0,0,.6)':'';},{passive:true});})();

/* Cursor glow */
(function(){
    if (window.innerWidth < 768) return; // Disable on mobile
    var g=document.createElement('div');
    g.style.cssText='position:fixed;width:320px;height:320px;border-radius:50%;background:radial-gradient(circle,rgba(45,212,191,.04) 0%,transparent 70%);pointer-events:none !important;z-index:0;transform:translate(-50%,-50%);transition:left .15s ease,top .15s ease;';
    document.body.appendChild(g);
    document.addEventListener('mousemove',function(e){
        g.style.left=e.clientX+'px';
        g.style.top=e.clientY+'px';
    });
})();

/* Flash auto-dismiss */
document.querySelectorAll('.flash').forEach(function(f){setTimeout(function(){f.style.transition='opacity .5s,max-height .5s,padding .5s';f.style.opacity='0';setTimeout(function(){f.remove();},500);},4000);});

/* Number counters */
var cobs=new IntersectionObserver(function(entries){entries.forEach(function(e){if(e.isIntersecting&&!e.target.dataset.counted){e.target.dataset.counted='1';var raw=e.target.textContent.trim(),num=parseFloat(raw.replace(/[^0-9.]/g,'')),suf=raw.replace(/[0-9.]/g,'');if(!num)return;var dur=1600,start=performance.now(),isF=num%1!==0;function step(now){var p=Math.min((now-start)/dur,1),ease=1-Math.pow(1-p,4),v=isF?(num*ease).toFixed(1):Math.round(num*ease);e.target.textContent=v+suf;if(p<1)requestAnimationFrame(step);}requestAnimationFrame(step);}});},{threshold:.5});
document.querySelectorAll('.hero-stat-num,.stat-num').forEach(function(el){cobs.observe(el);});

/* Table row stagger */
document.querySelectorAll('.data-table tbody tr').forEach(function(tr,i){tr.style.cssText+='opacity:0;transform:translateX(-10px);animation:rowIn .3s ease '+(i*35)+'ms forwards;';});
var trs=document.createElement('style');trs.textContent='@keyframes rowIn{to{opacity:1;transform:translateX(0)}}';document.head.appendChild(trs);

/* Typing effect */
(function(){var em=document.querySelector('.hero h1 em');if(!em)return;var words=['Davao Escape','Luxury Retreat','City Oasis','Premium Stay'];var wi=0,ci=0,del=false;var cur=document.createElement('span');cur.style.cssText='display:inline-block;width:3px;height:.8em;background:var(--teal);margin-left:3px;vertical-align:middle;border-radius:2px;animation:blink .7s step-end infinite;';var bs=document.createElement('style');bs.textContent='@keyframes blink{0%,100%{opacity:1}50%{opacity:0}}';document.head.appendChild(bs);em.parentNode.insertBefore(cur,em.nextSibling);function type(){var w=words[wi];if(!del){em.textContent=w.slice(0,++ci);if(ci===w.length){del=true;setTimeout(type,1800);return;}}else{em.textContent=w.slice(0,--ci);if(ci===0){del=false;wi=(wi+1)%words.length;}}setTimeout(type,del?50:90);}setTimeout(type,1000);})();

/* Hero particles */
(function(){var c=document.getElementById('particles');if(!c)return;for(var i=0;i<18;i++){var p=document.createElement('div');p.className='hero-particle';var size=Math.random()*60+20;p.style.cssText='width:'+size+'px;height:'+size+'px;left:'+Math.random()*100+'%;animation-duration:'+(Math.random()*12+8)+'s;animation-delay:'+(Math.random()*8)+'s;opacity:'+(Math.random()*.3+.05);c.appendChild(p);}})();
</script>
</body>
</html>
