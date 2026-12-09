<?php
declare(strict_types=1);

require_once ROOT . '/api/B2S/summary_queries_B2S_api.php';

$filters = [];
$opsi    = [];
$data    = null;
$error   = null;

try {
    $opsi    = b2s_filter_opsi();
    $filters = b2s_parse_filters();
    [$chartYear, $chartMonth] = b2s_chart_filters($filters);
    $data    = b2s_summary_data($filters, $chartYear, $chartMonth);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Data B2S could not be loaded. Check the database connection in the backend settings.';
}

$tahunRingkas = $filters['f1'][0] ?? '';
$bulanRingkas = $filters['f2'][0] ?? '';
$judul        = 'Build To Suit';
$rute         = 'proyek/b2s';
$tab          = 'summary';
$css_tambahan = [aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css')];
include ROOT . '/pages/_head.php';
?>
<div class="band warna b2s-band" style="--c:#274060">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url('', ['tahun' => $tahunRingkas, 'bulan' => $bulanRingkas])) ?>">&larr; Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">B2S</span>
        <div>
          <h1>Build To Suit</h1>
          <p>Construction achievement details B2S</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <?php include ROOT . '/pages/B2S/_tabs_B2S.php'; ?>
        <?php $exportType = 'summary'; include ROOT . '/pages/B2S/_tools_B2S.php'; ?>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap b2s-detail" style="--c:#274060">
  <?php if ($error): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
  <?php else: ?>
    <form id="b2sFilterForm" method="get" action="<?= e(url('proyek/b2s')) ?>">
      <input type="hidden" name="filtered" value="1">
      <div class="side-layout summary-layout">
        <aside class="side-panel">
          <?php include ROOT . '/pages/B2S/_filter_B2S.php'; ?>
        </aside>
        <div class="side-main">
          <div id="b2sHasil" class="b2s-hasil">
            <?php include ROOT . '/pages/B2S/_hasil_B2S.php'; ?>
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
  var form  = document.getElementById('b2sFilterForm');
  var hasil = document.getElementById('b2sHasil');
  if (!form || !hasil) return;

  var api      = <?= json_encode(url('api/b2s/detail')) ?>;
  var chartApi = <?= json_encode(url('api/b2s/chart')) ?>;
  var anomali  = <?= json_encode(url('api/b2s/anomali')) ?>;
  var base     = <?= json_encode(url('proyek/b2s')) ?>;
  var drill    = <?= json_encode(url('proyek/b2s/hasil')) ?>;
  var timer    = null;
  var ctrl     = null;
  var chartCtrl = null;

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
      var checks = group.querySelectorAll('input[type=checkbox]');
      var radios = group.querySelectorAll('input[type=radio]');
      var aktif  = false;

      if (checks.length) {
        aktif = group.querySelectorAll('input[type=checkbox]:checked').length > 0;
      } else if (radios.length) {
        var checked = group.querySelector('input[type=radio]:checked');
        aktif = !!checked && checked.value !== radios[0].value;
      } else {
        return;
      }

      group.classList.toggle('aktif', aktif);
    });
  }

  function positionDropdown(group) {
    var options = group.querySelector('.foptions');
    if (!options) return;
    options.classList.remove('flip', 'up');
    var rect = options.getBoundingClientRect();
    if (rect.right > window.innerWidth - 8) {
      options.classList.add('flip');
    }
    if (rect.bottom > window.innerHeight - 8) {
      options.classList.add('up');
    }
  }

  function bindGroups() {
    form.querySelectorAll('details.fgroup').forEach(function (group) {
      if (group.dataset.terikat === '1') return;
      group.dataset.terikat = '1';
      group.addEventListener('toggle', function () {
        if (!group.open) return;
        var saudara = group.parentElement.querySelectorAll('details.fgroup[open]');
        saudara.forEach(function (other) {
          if (other !== group) other.open = false;
        });
        positionDropdown(group);
      });
    });
  }

  function tampilkanHasil(json) {
    hasil.innerHTML = json.html;
    bindGroups();
    syncAktif();
  }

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
        tampilkanHasil(json);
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

  function loadChart() {
    var p   = params();
    var url = chartApi + (p.toString() ? '?' + p.toString() : '');
    var area = document.getElementById('b2sChartArea');
    if (!area) return;

    if (chartCtrl) chartCtrl.abort();
    chartCtrl = new AbortController();
    area.classList.add('is-loading');

    fetch(url, { signal: chartCtrl.signal, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (json) {
        if (json.error) throw new Error(json.error);
        area.innerHTML = json.html;
        var q = p.toString();
        history.replaceState(null, '', base + (q ? '?' + q : ''));
      })
      .catch(function (err) {
        if (err.name !== 'AbortError') console.error(err);
      })
      .finally(function () {
        area.classList.remove('is-loading');
      });
  }

  function schedule() {
    syncAktif();
    clearTimeout(timer);
    timer = setTimeout(load, 250);
  }

  form.addEventListener('change', function (event) {
    var target = event.target;
    if (!target) return;

    if (target.matches('input[type=checkbox], input[type=radio], select')) {
      syncAktif();
      if (target.name && target.name.indexOf('chart_') === 0) {
        clearTimeout(timer);
        timer = setTimeout(loadChart, 250);
        return;
      }
      schedule();
    }
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  /* ---------- Klik sel pivot: buka halaman hasil di tab baru ---------- */
  document.addEventListener('click', function (event) {
    var btn = event.target && event.target.closest ? event.target.closest('.pivot-btn') : null;
    if (!btn || !hasil.contains(btn)) return;

    event.preventDefault();
    var p = params();
    p.set('filtered', '1');
    p.set('row_status', btn.getAttribute('data-drill-row') || 'ALL');
    p.set('group_col', btn.getAttribute('data-drill-col') || 'contractor_lm');

    if (btn.getAttribute('data-drill-col') !== 'ALL') {
      p.set('pivot_col', btn.getAttribute('data-drill-col'));
      p.set('pivot_val', btn.getAttribute('data-drill-val'));
    }

    window.open(drill + (p.toString() ? '?' + p.toString() : ''), '_blank');
  });

  var reset = document.getElementById('b2sReset');
  if (reset) {
    reset.addEventListener('click', function () {
      form.querySelectorAll('input[type=checkbox]').forEach(function (input) {
        input.checked = false;
      });
      form.querySelectorAll('input[type=radio]').forEach(function (input) {
        input.checked = input.value === 'final';
      });
      var filtered = form.querySelector('input[name=filtered]');
      if (filtered) filtered.value = '1';
      schedule();
    });
  }

  /* ---------- Expand chart ---------- */
  function setFullUi(active) {
    var section = document.querySelector('.b2s-chart-section');
    var btn     = document.getElementById('b2sChartFull');
    if (!section) return;

    section.classList.toggle('is-fullscreen', active);
    if (btn) {
      btn.textContent = active ? 'Collapse' : 'Expand';
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    }
  }

  function toggleChartFull() {
    var section = document.querySelector('.b2s-chart-section');
    if (!section) return;

    if (document.fullscreenElement) {
      if (document.exitFullscreen) {
        var keluar = document.exitFullscreen();
        if (keluar && keluar.catch) {
          keluar.catch(function () { setFullUi(false); });
        } else {
          setFullUi(false);
        }
      } else {
        setFullUi(false);
      }
      return;
    }

    if (section.requestFullscreen) {
      try {
        var masuk = section.requestFullscreen();
        if (masuk && masuk.then) {
          masuk.then(function () { setFullUi(true); })
               .catch(function () { setFullUi(false); });
        } else {
          setFullUi(true);
        }
      } catch (err) {
        setFullUi(false);
      }
    } else {
      setFullUi(!section.classList.contains('is-fullscreen'));
    }
  }

  document.addEventListener('fullscreenchange', function () {
    setFullUi(!!document.fullscreenElement);
  });

  document.addEventListener('click', function (event) {
    if (event.target && event.target.id === 'b2sChartFull') {
      toggleChartFull();
    }
  });

  /* ---------- Auto refresh 3 menit ---------- */
  setInterval(function () {
    if (document.hidden) return;
    if (form.querySelector('details.fgroup[open]')) return;
    if (document.activeElement && form.contains(document.activeElement)) return;
    load();
  }, 3 * 60 * 1000);

  bindGroups();
  syncAktif();
})();
</script>
<?php endif; ?>
<?php include ROOT . '/pages/B2S/_tools_js_B2S.php'; ?>
