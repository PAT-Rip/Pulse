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
</body>
</html>