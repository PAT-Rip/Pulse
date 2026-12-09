<?php
declare(strict_types=1);

require_once ROOT . '/api/RELO/area_queries_RELO_api.php';

$filters = [];
$hasil   = ['mode' => 'idle', 'total' => 0, 'baris' => []];
$error   = null;
$region  = (string) config('relokasi_jabar')['region'];

try {
    $filters = relo_area_parse_filters();
    $region  = (string) $filters['region'];
    $hasil   = relo_area_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Relocation area data could not be loaded. Check the database connection in the backend settings.';
}

$judul    = $region . ' Relocation Area Details';
$tab      = 'area';
$warna    = relo_region_warna($region);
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
          <h1>Detail Area</h1>
          <p><?= e($region) ?> Relocation project area details</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <?php include ROOT . '/pages/RELO/_tabs_RELO.php'; ?>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap relo-detail relo-area" style="--c:<?= e($warna) ?>">
  <?php if ($error): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
  <?php else: ?>
    <div class="side-layout">
      <aside class="side-panel">
        <?php include ROOT . '/pages/RELO/_area_filter_RELO.php'; ?>
      </aside>
      <div class="side-main">
        <div id="reloAreaHasil" class="b2s-hasil">
          <?php include ROOT . '/pages/RELO/_area_hasil_RELO.php'; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('reloAreaForm');
  var hasil = document.getElementById('reloAreaHasil');
  if (!form || !hasil) return;

  var api     = <?= json_encode(url('api/relo/area')) ?>;
  var apiOpsi = <?= json_encode(url('api/relo/area/opsi')) ?>;
  var base    = <?= json_encode(url('proyek/relokasi/area')) ?>;
  var exact   = form.querySelector('input[name="exact"]');
  var kotak   = [];
  var ctrl    = null;
  var sebelum = null;

  function params() {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (v, k) {
      if (String(v).trim() !== '') p.append(k, v);
    });
    return p;
  }

  function syncSemua() {
    kotak.forEach(function (k) { k.sync(); });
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

  function snapshot() {
    var s = {};
    kotak.forEach(function (k) { s[k.field] = k.input.value; });
    return s;
  }

  function pulihkan(s) {
    kotak.forEach(function (k) { k.input.value = s ? (s[k.field] || '') : ''; });
    exact.value = '';
    syncSemua();
  }

  // Combobox: saran muncul saat mengetik atau fokus; memilih saran langsung memuat hasil.
  form.querySelectorAll('.ac-field').forEach(function (box) {
    var field = box.getAttribute('data-field');
    var input = box.querySelector('.ac-text');
    var clear = box.querySelector('.ac-clear');
    var menu  = box.querySelector('.ac-menu');
    var timer = null;
    var cari  = null;

    function tutup() {
      menu.hidden = true;
      input.setAttribute('aria-expanded', 'false');
    }

    function sync() {
      box.classList.toggle('terisi', input.value !== '');
      clear.hidden = input.value === '';
    }

    function ambil() {
      if (cari) cari.abort();
      cari = new AbortController();
      var p = params();
      p.delete('exact');
      p.set('field', field);
      p.set('q', input.value.trim());

      fetch(apiOpsi + '?' + p.toString(), { signal: cari.signal })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          var items = json.items || [];
          menu.innerHTML = '';
          if (!items.length) { tutup(); return; }
          items.forEach(function (it) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'ac-item';
            b.setAttribute('role', 'option');
            b.textContent = it.label;
            b.addEventListener('mousedown', function (ev) {
              ev.preventDefault();
              input.value = it.value;
              exact.value = '';
              sync();
              tutup();
              load();
            });
            menu.appendChild(b);
          });
          menu.hidden = false;
          input.setAttribute('aria-expanded', 'true');
        })
        .catch(function (err) {
          if (err.name !== 'AbortError') console.error(err);
        });
    }

    input.addEventListener('input', function () {
      exact.value = '';
      sync();
      clearTimeout(timer);
      timer = setTimeout(ambil, 200);
    });
    input.addEventListener('focus', ambil);
    input.addEventListener('blur', function () { setTimeout(tutup, 120); });
    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') tutup();
    });
    clear.addEventListener('click', function () {
      input.value = '';
      exact.value = '';
      sync();
      tutup();
      load();
    });

    kotak.push({ field: field, input: input, sync: sync });
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    load();
  });

  var reset = document.getElementById('reloAreaReset');
  if (reset) {
    reset.addEventListener('click', function () {
      sebelum = null;
      pulihkan(null);
      load();
    });
  }

  // "View" dan "Back" ada di fragmen hasil, jadi memakai delegasi.
  hasil.addEventListener('click', function (ev) {
    var pilih = ev.target.closest('[data-pilih-area]');
    if (pilih) {
      ev.preventDefault();
      sebelum = snapshot();
      kotak.forEach(function (k) {
        k.input.value = k.field === 'wo_id' ? (pilih.getAttribute('data-wo-id') || '') : '';
      });
      exact.value = '1';
      syncSemua();
      load();
      return;
    }

    var kembali = ev.target.closest('[data-kembali-area]');
    if (kembali) {
      ev.preventDefault();
      pulihkan(sebelum);
      sebelum = null;
      load();
    }
  });
})();
</script>
<?php endif; ?>