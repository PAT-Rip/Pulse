<button type="button" class="to-top" id="to-top" aria-label="Back to top" title="Back to top">
  <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 16V4M4.5 9.5L10 4l5.5 5.5"/></svg>
</button>
<script>
(function () {
  var btn = document.getElementById('to-top');
  if (!btn) { return; }
  var ambang = 320;
  function atur() {
    btn.classList.toggle('tampil', (window.pageYOffset || document.documentElement.scrollTop) > ambang);
  }
  window.addEventListener('scroll', atur, { passive: true });
  btn.addEventListener('click', function () {
    var pelan = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    window.scrollTo({ top: 0, behavior: pelan ? 'smooth' : 'auto' });
  });
  atur();
})();
</script>
<script>
// Filter dropdown (details.fgroup): membuka satu grup menutup grup lain dalam panel yang sama.
(function () {
  document.addEventListener('toggle', function (event) {
    var g = event.target;
    if (!g || !g.matches || !g.matches('details.fgroup') || !g.open) { return; }
    var scope = g.closest('.filter-panel, .side-panel') || g.parentElement;
    if (!scope) { return; }
    scope.querySelectorAll('details.fgroup[open]').forEach(function (other) {
      if (other !== g) { other.open = false; }
    });
  }, true);
})();
</script>
<script>
// Tooltip nilai bar chart (RBL & B2S): tampil langsung saat hover/fokus pada .b2s-bar[data-tip].
// Memakai event delegation, jadi tetap bekerja setelah chart dirender ulang lewat fetch.
(function () {
  var tip = null;

  function ada() {
    if (!tip) {
      tip = document.createElement('div');
      tip.className = 'chart-tip';
      tip.setAttribute('role', 'tooltip');
      tip.hidden = true;
    }
    // Saat chart fullscreen, hanya elemen fullscreen yang tampil, jadi tooltip ikut ke sana.
    var induk = document.fullscreenElement || document.body;
    if (tip.parentNode !== induk) { induk.appendChild(tip); }
    return tip;
  }

  function tampil(el) {
    var teks = el.getAttribute('data-tip');
    if (!teks) { return; }
    var t = ada();
    t.textContent = teks;
    t.hidden = false;

    var r = el.getBoundingClientRect();
    var w = t.offsetWidth;
    var h = t.offsetHeight;
    var kiri = r.left + r.width / 2 - w / 2;
    kiri = Math.max(8, Math.min(kiri, window.innerWidth - w - 8));
    var atas = r.top - h - 8;
    if (atas < 8) { atas = r.bottom + 8; }
    t.style.left = kiri + 'px';
    t.style.top = atas + 'px';
  }

  function sembunyi() {
    if (tip) { tip.hidden = true; }
  }

  function cari(event) {
    var n = event.target;
    return n && n.closest ? n.closest('.b2s-bar[data-tip]') : null;
  }

  document.addEventListener('mouseover', function (event) {
    var el = cari(event);
    if (el) { tampil(el); } else { sembunyi(); }
  });
  document.addEventListener('focusin', function (event) {
    var el = cari(event);
    if (el) { tampil(el); }
  });
  document.addEventListener('focusout', sembunyi);
  document.addEventListener('scroll', sembunyi, true);
  window.addEventListener('resize', sembunyi);
})();
</script>
</body>
</html>
