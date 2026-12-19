(function () {
  // Scroll-reveal animation
  var els = [].slice.call(document.querySelectorAll('.reveal'));
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: 0.1 });
    els.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
  } else { els.forEach(function (el) { el.classList.add('in'); }); }

  // Dark mode toggle
  var tt = document.getElementById('themeToggle');
  function setIcon(t) { if (tt) tt.innerHTML = '<i class="bi ' + (t === 'dark' ? 'bi-sun' : 'bi-moon-stars') + '"></i>'; }
  setIcon(document.documentElement.getAttribute('data-bs-theme'));
  if (tt) tt.addEventListener('click', function () {
    var n = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', n);
    try { localStorage.setItem('theme', n); } catch (e) {}
    setIcon(n);
  });

  // Back to top
  var tp = document.getElementById('toTop');
  if (tp) {
    window.addEventListener('scroll', function () { tp.classList.toggle('show', window.scrollY > 400); });
    tp.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  // Gallery lightbox with next/prev, keyboard, swipe and WhatsApp share
  var items = [].slice.call(document.querySelectorAll('[data-lb]')), m = document.getElementById('lb');
  if (items.length && m && window.bootstrap) {
    var modal = bootstrap.Modal.getOrCreateInstance(m), img = document.getElementById('lbImg'), cap = document.getElementById('lbCap'),
        cnt = document.getElementById('lbCount'), wa = document.getElementById('lbWa'), cur = 0, sx = 0;
    function show(i) {
      cur = (i + items.length) % items.length; var it = items[cur];
      img.src = it.dataset.src; cap.textContent = it.dataset.caption || ''; cnt.textContent = (cur + 1) + ' / ' + items.length;
      wa.href = 'https://wa.me/?text=' + encodeURIComponent((it.dataset.caption || 'Photo') + ' ' + new URL(it.dataset.src, location.href).href);
    }
    items.forEach(function (it, i) { it.addEventListener('click', function (e) { e.preventDefault(); show(i); modal.show(); }); });
    document.getElementById('lbPrev').addEventListener('click', function () { show(cur - 1); });
    document.getElementById('lbNext').addEventListener('click', function () { show(cur + 1); });
    document.addEventListener('keydown', function (e) {
      if (!m.classList.contains('show')) return;
      if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1);
    });
    m.addEventListener('touchstart', function (e) { sx = e.changedTouches[0].clientX; }, { passive: true });
    m.addEventListener('touchend', function (e) { var d = e.changedTouches[0].clientX - sx; if (Math.abs(d) > 50) show(cur + (d < 0 ? 1 : -1)); }, { passive: true });
  }
})();
