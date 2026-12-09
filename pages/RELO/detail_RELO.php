<?php
declare(strict_types=1);

require_once ROOT . '/api/RELO/queries_RELO_api.php';

$filters = [];
$opsi    = [];
$data    = null;
$error   = null;
$region  = (string) config('relokasi_jabar')['region'];

try {
    $filters = relo_parse_filters();
    $region  = (string) $filters['region'];
    $opsi    = relo_opsi_multi($filters);
    $data    = relo_detail_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Relocation data could not be loaded. Check the database connection in the backend settings.';
}

$judul  = $region . ' Relocation';
$tab    = 'summary';
$warna  = relo_region_warna($region);
$css_tambahan = [
    aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css'),
    aset_url('css/relo', ROOT . '/assets/css/RELO/detail_RELO.css'),
];
include ROOT . '/pages/_head.php';
?>
<div class="band warna relo-detail" style="--c:<?= e($warna) ?>">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url()) ?>">&larr; Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">RLO</span>
        <div>
          <h1><?= e($judul) ?></h1>
          <p>Backbone and Fishbone summary for the <?= e($region) ?> region</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <?php include ROOT . '/pages/RELO/_tabs_RELO.php'; ?>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap relo-detail" style="--c:<?= e($warna) ?>">
  <?php if ($error): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
  <?php else: ?>
  <form id="reloFilterForm" method="get" action="<?= e(url('proyek/relokasi')) ?>">
    <input type="hidden" name="region" value="<?= e($region) ?>">
    <div class="side-layout summary-layout">
      <aside class="side-panel">
        <?php include ROOT . '/pages/RELO/_filter_RELO.php'; ?>
      </aside>
      <div class="side-main">
        <div id="reloHasil" class="b2s-hasil">
          <?php include ROOT . '/pages/RELO/_hasil_RELO.php'; ?>
        </div>
      </div>
    </div>
  </form>
  <?php endif; ?>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('reloFilterForm');
  var hasil = document.getElementById('reloHasil');
  if (!form || !hasil) return;

  var api  = <?= json_encode(url('api/relo/detail')) ?>;
  var base = <?= json_encode(url('proyek/relokasi')) ?>;
  var ctrl = null;
  var timer = null;

  function params() {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (v, k) {
      if (String(v).trim() !== '') p.append(k, v);
    });
    // Tandai bahwa pilihan berasal dari pengguna agar default Status (tanpa 07/08) tidak dipakai lagi.
    p.set('filtered', '1');
    return p;
  }

  function load() {
    var p = params();
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    hasil.classList.add('is-loading');

    fetch(api + (p.toString() ? '?' + p.toString() : ''), {
      signal: ctrl.signal,
      headers: { 'X-Requested-With': 'fetch' }
    })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (json) {
        if (json.error) throw new Error(json.error);
        hasil.innerHTML = json.html;
        history.replaceState(null, '', base + (p.toString() ? '?' + p.toString() : ''));
      })
      .catch(function (err) {
        if (err.name !== 'AbortError') console.error(err);
      })
      .finally(function () {
        hasil.classList.remove('is-loading');
      });
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(load, 250);
  }

  // Dengarkan lewat form agar kontrol di sidebar dan fragmen hasil tetap aktif.
  form.addEventListener('change', function (event) {
    var input = event.target;
    if (input.matches('input[name="sumber"]')) {
      schedule();
      return;
    }
    if (input.matches('.fgroup input[type="checkbox"]')) {
      var group = input.closest('.fgroup');
      group.classList.toggle('aktif', !!group.querySelector('input:checked'));
      schedule();
    }
  });

  // Pilih satu nilai filter (menggantikan nilai lain pada grup yang sama).
  function setFilterValue(key, value) {
    if (!key || value === '') return;
    var group = form.querySelector('.fgroup[data-key="' + key + '"]');
    var boxes = form.querySelectorAll('input[type="checkbox"][name="' + key + '[]"]');
    var target = null;

    boxes.forEach(function (box) {
      box.checked = false;
      if (box.value === value) target = box;
    });

    if (!target && group) {
      var opsi = group.querySelector('.foptions');
      if (opsi) {
        var label = document.createElement('label');
        label.className = 'fopt';
        var input = document.createElement('input');
        input.type = 'checkbox';
        input.name = key + '[]';
        input.value = value;
        input.checked = true;
        var span = document.createElement('span');
        span.textContent = value === '__null__' ? 'NY Assign' : value;
        label.appendChild(input);
        label.appendChild(span);
        opsi.appendChild(label);
        target = input;
      }
    }

    if (target) target.checked = true;
    if (group) group.classList.add('aktif');
  }

  // Klik angka pada pivot: terapkan filter status dan/atau vendor.
  hasil.addEventListener('click', function (event) {
    var btn = event.target.closest ? event.target.closest('.pivot-btn') : null;
    if (!btn || !hasil.contains(btn)) return;

    var key       = btn.getAttribute('data-pivot-key') || '';
    var val       = btn.getAttribute('data-pivot-val') || '';
    var status    = btn.getAttribute('data-pivot-status') || '';
    var statusKey = btn.getAttribute('data-pivot-status-key') || 'status';

    if (key) setFilterValue(key, val);
    if (status) setFilterValue(statusKey, status);
    if (key || status) load();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  // Tombol Reset berupa tautan ke halaman tanpa parameter, sehingga kembali ke filter default.
})();
</script>
<?php endif; ?>