<?php
declare(strict_types=1);

require_once ROOT . '/api/RBL/wda_detail_queries_RBL_api.php';

$wda   = null;
$opsi  = [];
$error = null;

try {
    $opsi    = rbl_filter_opsi();
    $filters = rbl_wda_detail_parse();
    $wda     = rbl_wda_detail_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Rebuild WDA details could not be loaded. Check the database connection in the backend settings.';
}

$tahunRingkas = $wda['filter']['f1'][0] ?? '';
$judul        = 'Rebuild WDA Details';
$css_tambahan = [
    aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css'),
    aset_url('css/rbl', ROOT . '/assets/css/RBL/detail_RBL.css'),
];
include ROOT . '/pages/_head.php';
?>
<div class="band warna b2s-band" style="--c:#2D6A5F">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url('proyek/rebuild', ['tahun' => $tahunRingkas])) ?>">&larr; Back to Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">RBL</span>
        <div>
          <h1>Work Duration Analysis</h1>
          <p>Work duration details and area list</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <a class="chip chip-link" href="<?= e(url('proyek/rebuild', ['tahun' => $tahunRingkas])) ?>">Summary</a>
        <a class="chip chip-link" href="<?= e(url('proyek/rebuild/hasil')) ?>">Pivot Results</a>
        <div class="b2s-tools">
          <button type="button" class="b2s-tool" id="wdaPrint" title="Export Excel" aria-label="Export Excel">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 9V3h12v6"></path>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8" rx="1"></rect>
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap b2s-detail rbl-detail" style="--c:#2D6A5F">
  <?php if ($error): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
  <?php else: ?>
    <?php include ROOT . '/pages/RBL/_wda_filter_RBL.php'; ?>
    <div id="wdaHasil" class="b2s-hasil">
      <?php include ROOT . '/pages/RBL/_wda_RBL.php'; ?>
    </div>
  <?php endif; ?>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('wdaForm');
  var hasil = document.getElementById('wdaHasil');
  if (!form || !hasil) return;

  var api   = <?= json_encode(url('api/rbl/wda')) ?>;
  var base  = <?= json_encode(url('proyek/rebuild/wda')) ?>;
  var timer = null;
  var ctrl  = null;

  function params() {
    var fd = new FormData(form);
    var p  = new URLSearchParams();
    fd.forEach(function (value, key) {
      if (value !== '') p.append(key, value);
    });
    return p;
  }

  function syncAktif() {
    form.querySelectorAll('.fgroup').forEach(function (group) {
      if (!group.querySelector('input[type=checkbox]')) return;
      var n = group.querySelectorAll('input[type=checkbox]:checked').length;
      group.classList.toggle('aktif', n > 0);
    });
  }

  function positionDropdown(group) {
    var options = group.querySelector('.foptions');
    if (!options) return;
    options.classList.remove('flip');
    var rect = options.getBoundingClientRect();
    if (rect.right > window.innerWidth - 12) options.classList.add('flip');
  }

  form.querySelectorAll('.fgroup').forEach(function (group) {
    group.addEventListener('toggle', function () {
      if (group.open) positionDropdown(group);
    });
  });

  function load() {
    var p   = params();
    var url = api + (p.toString() ? '?' + p.toString() : '');

    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    hasil.classList.add('is-loading');

    fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (json) {
        if (json.error) throw new Error(json.error);
        hasil.innerHTML = json.html;
        var q = p.toString();
        history.replaceState(null, '', base + (q ? '?' + q : ''));
      })
      .catch(function (err) {
        if (err.name !== 'AbortError') console.error(err);
      })
      .finally(function () {
        hasil.classList.remove('is-loading');
      });
  }

  function schedule() {
    syncAktif();
    clearTimeout(timer);
    timer = setTimeout(load, 250);
  }

  form.addEventListener('change', function (event) {
    if (event.target && event.target.matches('input[type=checkbox]')) schedule();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  var reset = document.getElementById('wdaReset');
  if (reset) {
    reset.addEventListener('click', function () {
      form.querySelectorAll('input[type=checkbox]').forEach(function (input) {
        input.checked = false;
      });
      syncAktif();
      load();
    });
  }

  var unduh = document.getElementById('wdaPrint');
  var exportUrl = <?= json_encode(url('api/rbl/export')) ?>;
  if (unduh) unduh.addEventListener('click', function () {
    var p = params();
    p.set('type', 'wda');
    window.location.href = exportUrl + '?' + p.toString();
  });
})();
</script>
<?php endif; ?>
