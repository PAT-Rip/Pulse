<?php
declare(strict_types=1);

require_once ROOT . '/api/RBL/kpi_detail_queries_RBL_api.php';

$kpi   = null;
$opsi  = [];
$error = null;

try {
    $opsi    = rbl_filter_opsi();
    $filters = rbl_kpi_detail_parse();
    $kpi     = rbl_kpi_detail_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Rebuild KPI details could not be loaded. Check the database connection in the backend settings.';
}

$tahunRingkas = $kpi['filter']['f1'][0] ?? '';
$sumberLabel  = ($kpi['source'] ?? 'lm') === 'fd' ? 'Feeder' : 'Lastmile';
$judul        = 'Rebuild KPI Details ' . $sumberLabel;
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
          <h1>Key Performance Indicators</h1>
          <p>KPI pivot details <?= e($sumberLabel) ?> per milestone and month</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <a class="chip chip-link" href="<?= e(url('proyek/rebuild', ['tahun' => $tahunRingkas])) ?>">Summary</a>
        <a class="chip chip-link" href="<?= e(url('proyek/rebuild/hasil')) ?>">Pivot Results</a>
        <div class="b2s-tools">
          <button type="button" class="b2s-tool" id="kpiPrint" title="Export Excel" aria-label="Export Excel">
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
    <?php include ROOT . '/pages/RBL/_kpi_filter_RBL.php'; ?>
    <div id="kpiHasil" class="b2s-hasil">
      <?php include ROOT . '/pages/RBL/_kpi_RBL.php'; ?>
    </div>
  <?php endif; ?>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('kpiForm');
  var hasil = document.getElementById('kpiHasil');
  if (!form || !hasil) return;

  var api   = <?= json_encode(url('api/rbl/kpi')) ?>;
  var base  = <?= json_encode(url('proyek/rebuild/kpi')) ?>;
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

  var reset = document.getElementById('kpiReset');
  if (reset) {
    reset.addEventListener('click', function () {
      form.querySelectorAll('input[type=checkbox]').forEach(function (input) {
        input.checked = false;
      });
      syncAktif();
      load();
    });
  }

  var unduh = document.getElementById('kpiPrint');
  var exportUrl = <?= json_encode(url('api/rbl/export')) ?>;
  if (unduh) unduh.addEventListener('click', function () {
    var p = params();
    p.set('type', 'kpi');
    window.location.href = exportUrl + '?' + p.toString();
  });
})();
</script>
<?php endif; ?>
