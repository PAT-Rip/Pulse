<?php
declare(strict_types=1);

require_once ROOT . '/api/RBL/hasil_queries_RBL_api.php';

$hasil = null;
$error = null;

try {
    $filters = rbl_hasil_parse_filters();
    $hasil   = rbl_hasil_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Rebuild pivot result data could not be loaded. Check the database connection in the backend settings.';
}

$tahunRingkas = $filters['f1'][0] ?? '';
$bulanRingkas = $filters['f2'][0] ?? '';
$judul        = 'Rebuild Pivot Results';
$css_tambahan = [
    aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css'),
    aset_url('css/rbl', ROOT . '/assets/css/RBL/detail_RBL.css'),
];
include ROOT . '/pages/_head.php';
?>
<div class="band warna b2s-band" style="--c:#2D6A5F">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url('proyek/rebuild', ['tahun' => $tahunRingkas, 'bulan' => $bulanRingkas])) ?>">&larr; Back to Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">RBL</span>
        <div>
          <h1>Pivot Results</h1>
          <p>Detail hasil drill-down Rebuild</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <a class="chip chip-link" href="<?= e(url('proyek/rebuild', ['tahun' => $tahunRingkas, 'bulan' => $bulanRingkas])) ?>">Summary</a>
        <div class="b2s-tools">
          <button type="button" class="b2s-tool" id="drillPrint" title="Export Excel" aria-label="Export Excel">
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
    <div class="side-layout drill-layout">
      <aside class="side-panel">
        <?php include ROOT . '/pages/RBL/_drill_filter_RBL.php'; ?>
      </aside>
      <div class="side-main">
        <div id="drillHasil" class="b2s-hasil">
          <?php include ROOT . '/pages/RBL/_drill_RBL.php'; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('drillForm');
  var hasil = document.getElementById('drillHasil');
  if (!form || !hasil) return;

  var api   = <?= json_encode(url('api/rbl/hasil')) ?>;
  var base  = <?= json_encode(url('proyek/rebuild/hasil')) ?>;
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

  function setRow(row) {
    var input = form.querySelector('input[name=row_status]');
    if (!input) return;
    input.value = (row === 'ALL' || row === 'TOTAL' || !row) ? '' : row;
  }

  function clearPivots() {
    form.querySelectorAll('[data-pivot-pair]').forEach(function (el) {
      el.remove();
    });
  }

  function setPivot(kolom, nilai) {
    var cols = form.querySelectorAll('input[name="pivot_col[]"]');
    for (var i = 0; i < cols.length; i++) {
      if (cols[i].value !== kolom) continue;

      var val = cols[i].nextElementSibling;
      if (val && val.name === 'pivot_val[]' && val.value === nilai) {
        cols[i].remove();
        val.remove();
        return;
      }

      if (val && val.name === 'pivot_val[]') {
        val.value = nilai;
        return;
      }
    }

    var c = document.createElement('input');
    c.type = 'hidden';
    c.name = 'pivot_col[]';
    c.value = kolom;
    c.setAttribute('data-pivot-pair', '');

    var v = document.createElement('input');
    v.type = 'hidden';
    v.name = 'pivot_val[]';
    v.value = nilai;
    v.setAttribute('data-pivot-pair', '');

    form.appendChild(c);
    form.appendChild(v);
  }

  function load() {
    var p = params();
    var u = api + (p.toString() ? '?' + p.toString() : '');

    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    hasil.classList.add('is-loading');

    fetch(u, { signal: ctrl.signal, headers: { 'X-Requested-With': 'fetch' } })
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
    clearTimeout(timer);
    timer = setTimeout(load, 250);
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

  form.addEventListener('change', function (event) {
    var input = event.target;
    if (!input || !input.matches('input[type=checkbox]')) return;

    var group = input.closest('.fgroup');
    if (group) {
      var jumlah = group.querySelectorAll('input[type=checkbox]:checked').length;
      group.classList.toggle('aktif', jumlah > 0);
    }

    schedule();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  form.addEventListener('click', function (event) {
    if (event.target && event.target.id === 'drillResetDate') {
      form.querySelectorAll('.drill-date-grid input[type=checkbox]').forEach(function (input) {
        input.checked = false;
      });
      form.querySelectorAll('.drill-date-grid .fgroup').forEach(function (group) {
        group.classList.remove('aktif');
      });
      load();
    }
  });

  hasil.addEventListener('click', function (event) {
    var target = event.target;
    if (!target) return;

    if (target.id === 'drillClearPivot') {
      event.preventDefault();
      setRow('ALL');
      clearPivots();
      load();
      return;
    }

    var sortBtn = target.closest ? target.closest('.sort-btn') : null;
    if (sortBtn) {
      event.preventDefault();
      var sortInput = form.querySelector('input[name=sort]');
      var dirInput  = form.querySelector('input[name=dir]');
      if (sortInput) sortInput.value = sortBtn.getAttribute('data-sort') || 'week';
      if (dirInput) dirInput.value = sortBtn.getAttribute('data-dir') || 'desc';
      load();
      return;
    }

    var btn = target.closest ? target.closest('.pivot-btn') : null;
    if (!btn) return;

    event.preventDefault();
    var row = btn.getAttribute('data-drill-row') || 'ALL';
    var col = btn.getAttribute('data-drill-col') || 'ALL';
    var val = btn.getAttribute('data-drill-val') || 'ALL';

    setRow(row);

    if (col === 'ALL') {
      clearPivots();
    } else {
      setPivot(col, val);
    }

    load();
  });

  var unduh = document.getElementById('drillPrint');
  var exportUrl = <?= json_encode(url('api/rbl/export')) ?>;
  if (unduh) {
    unduh.addEventListener('click', function () {
      var p = params();
      p.set('type', 'hasil');
      window.location.href = exportUrl + '?' + p.toString();
    });
  }
})();
</script>
<?php endif; ?>
