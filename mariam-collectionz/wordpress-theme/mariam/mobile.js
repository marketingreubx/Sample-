/* Mariam Collectionz: mobile layer */
(function () {
  var mq = window.matchMedia('(max-width:1000px)');

  /* category sheet */
  var sh = document.getElementById('msheet'), ov = document.getElementById('msheetOv'), btn = document.getElementById('mtabCat');
  if (sh && ov && btn) {
    var open = function (on) {
      sh.classList.toggle('on', on); sh.setAttribute('aria-hidden', on ? 'false' : 'true'); btn.setAttribute('aria-expanded', on ? 'true' : 'false');
      document.body.classList.toggle('msheet-open', on);
      if (on) { ov.hidden = false; requestAnimationFrame(function () { ov.classList.add('on'); }); }
      else { ov.classList.remove('on'); setTimeout(function () { if (!sh.classList.contains('on')) ov.hidden = true; }, 300); }
    };
    btn.addEventListener('click', function () { open(!sh.classList.contains('on')); });
    ov.addEventListener('click', function () { open(false); });
    sh.querySelector('.msheet-x').addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') open(false); });
    var y0 = null;
    sh.addEventListener('touchstart', function (e) { y0 = sh.scrollTop <= 0 ? e.touches[0].clientY : null; }, { passive: true });
    sh.addEventListener('touchend', function (e) { if (y0 !== null && e.changedTouches[0].clientY - y0 > 70) open(false); y0 = null; }, { passive: true });
  }

  /* sticky buy bar */
  var bar = document.getElementById('mbuy'), form = document.querySelector('form.cart'), main = form && form.querySelector('.single_add_to_cart_button');
  if (bar && main && 'IntersectionObserver' in window) {
    var sz = document.getElementById('mbuySz');
    new IntersectionObserver(function (en) {
      var show = mq.matches && !en[0].isIntersecting;
      bar.classList.toggle('on', show); bar.setAttribute('aria-hidden', show ? 'false' : 'true');
      document.body.classList.toggle('mbuy-on', show);
    }, { rootMargin: '0px 0px -70px 0px' }).observe(main);
    form.addEventListener('change', function (e) { if (e.target.name === 'mc_size' && sz) sz.textContent = 'Size ' + e.target.value; });
    document.getElementById('mbuyBtn').addEventListener('click', function () {
      var pick = form.querySelector('input[name="mc_size"]');
      if (pick && !form.querySelector('input[name="mc_size"]:checked')) {
        var s = form.querySelector('.mc-sizes'), err = document.getElementById('sizeerr');
        s.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (err) err.textContent = 'Please choose your size first.';
        s.classList.remove('nudge'); void s.offsetWidth; s.classList.add('nudge');
        return;
      }
      main.click();
    });
  }

  /* keep the active chip in view */
  var chip = document.querySelector('.mchips .on');
  if (chip && chip.parentNode.scrollTo) chip.parentNode.scrollTo({ left: chip.offsetLeft - 16 });
})();

/* hide the chat button while scrolling down, bring it back on scroll up */
(function () {
  var y = scrollY, t = 0;
  addEventListener('scroll', function () {
    if (t) return;
    t = requestAnimationFrame(function () {
      var d = scrollY - y;
      if (Math.abs(d) > 12) { document.body.classList.toggle('mdown', d > 0 && scrollY > 300 && !document.body.classList.contains('mcai-open')); y = scrollY; }
      document.body.classList.toggle('mscrolled', scrollY > 520);
      t = 0;
    });
  }, { passive: true });
})();

/* Best Sellers arrows */
(function () {
  var r = document.getElementById('bsRail'); if (!r) return;
  document.querySelectorAll('.bs-ar').forEach(function (b) {
    b.addEventListener('click', function () { r.scrollBy({ left: (+b.dataset.d) * r.clientWidth * .75, behavior: 'smooth' }); });
  });
})();
/* How ordering works: reveal steps on scroll (phone) */
(function(){var L=document.querySelectorAll('.mc-how ol.mc-flow>li');if(!L.length||!('IntersectionObserver' in window)||!matchMedia('(max-width:700px)').matches)return;
document.documentElement.classList.add('flow-js');
var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('on');o.unobserve(e.target)}})},{rootMargin:'0px 0px -22% 0px'});
L.forEach(function(li){o.observe(li)})})();
