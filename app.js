(function () {
  var els = document.querySelectorAll('[data-r]');
  if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); }
  else {
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } });
    }, { threshold: 0.12 });
    els.forEach(function (e) { io.observe(e); });
  }
  var bar = document.getElementById('prog'), up = document.getElementById('up');
  function onScroll() {
    var h = document.documentElement, m = h.scrollHeight - h.clientHeight;
    if (bar) bar.style.transform = 'scaleX(' + (m > 0 ? h.scrollTop / m : 0) + ')';
    if (up) up.classList.toggle('show', h.scrollTop > 600);
  }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  if (up) up.addEventListener('click', function () { scrollTo({ top: 0, behavior: 'smooth' }); });
  var secs = document.querySelectorAll('section[id^="cat-"]'), links = document.querySelectorAll('.chips a[href*="#cat-"]');
  if (secs.length && links.length && 'IntersectionObserver' in window) {
    var spy = new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (!x.isIntersecting) return;
        links.forEach(function (a) { a.classList.toggle('on', a.getAttribute('href').split('#')[1] === x.target.id); });
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    secs.forEach(function (sc) { spy.observe(sc); });
  }
})();
