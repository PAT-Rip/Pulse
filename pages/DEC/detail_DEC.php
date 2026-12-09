<?php
declare(strict_types=1);

require_once ROOT . '/api/DEC/queries_DEC_api.php';

$filters = [];
$opsi    = [];
$data    = null;
$error   = null;

try {
    $filters = dec_parse_filters();
    $opsi    = dec_opsi_multi($filters);
    $data    = dec_detail_data($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Data Decarbonization could not be loaded. Check the database connection in the backend settings.';
}

$judul  = 'Decarbonization';
$tab    = 'summary';
$warna  = (string) (config('tipe')['decarbonization']['warna'] ?? '#4B4A82');
$css_tambahan = [
    aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css'),
    aset_url('css/dec', ROOT . '/assets/css/DEC/detail_DEC.css'),
];
include ROOT . '/pages/_head.php';
?>
<div class="band warna dec-detail" style="--c:<?= e($warna) ?>">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url()) ?>">&larr; Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">DEC</span>
        <div>
          <h1>Decarbonization</h1>
          <p>WO and construction status details for Decarbonization</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <?php include ROOT . '/pages/DEC/_tabs_DEC.php'; ?>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap dec-detail" style="--c:<?= e($warna) ?>">
  <?php if ($error): ?>
    <p class="notice" role="alert"><?= e($error) ?></p>
  <?php else: ?>
  <form id="decFilterForm" method="get" action="<?= e(url('proyek/decarbonization')) ?>">
    <div class="side-layout summary-layout">
      <aside class="side-panel">
        <?php include ROOT . '/pages/DEC/_filter_DEC.php'; ?>
      </aside>
      <div class="side-main">
        <div id="decHasil" class="b2s-hasil">
          <?php include ROOT . '/pages/DEC/_hasil_DEC.php'; ?>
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
  var form  = document.getElementById('decFilterForm');
  var hasil = document.getElementById('decHasil');
  if (!form || !hasil) return;

  var api  = <?= json_encode(url('api/dec/detail')) ?>;
  var opsi = <?= json_encode(url('api/dec/opsi')) ?>;
  var base = <?= json_encode(url('proyek/decarbonization')) ?>;
  var ctrl = null;
  var timer = null;

  function params() {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (v, k) {
      if (String(v).trim() !== '') p.append(k, v);
    });
    // Tandai bahwa pilihan berasal dari pengguna agar default General status (tanpa 08. Drop) tidak dipakai lagi.
    p.set('filtered', '1');
    return p;
  }

  function tandaiField(field) {
    var input = field.querySelector('.ac-text');
    field.classList.toggle('terisi', !!input && input.value !== '');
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

  form.querySelectorAll('.ac-field').forEach(function (field) {
    var input = field.querySelector('.ac-text');
    var menu  = field.querySelector('.ac-menu');
    var clear = field.querySelector('.ac-clear');
    var name  = field.dataset.field;
    var req   = null;
    var jeda  = null;
    var aktif = -1;
    var sorotPertama = false;

    function tutup() {
      menu.hidden = true;
      menu.innerHTML = '';
      aktif = -1;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
    }

    function setAktif(index) {
      var items = menu.querySelectorAll('.ac-item');
      if (!items.length) return;
      if (index < 0) index = items.length - 1;
      if (index >= items.length) index = 0;
      for (var i = 0; i < items.length; i++) {
        items[i].classList.toggle('aktif', i === index);
        items[i].setAttribute('aria-selected', i === index ? 'true' : 'false');
      }
      aktif = index;
      input.setAttribute('aria-activedescendant', items[index].id);
      if (items[index].scrollIntoView) items[index].scrollIntoView({ block: 'nearest' });
    }

    function pilih(item) {
      input.value = item.value;
      if (clear) clear.hidden = false;
      tandaiField(field);
      tutup();
      schedule();
    }

    function cari(q) {
      if (req) req.abort();
      req = new AbortController();

      var p = params();
      p.delete(name);
      p.set('field', name);
      p.set('q', q);

      fetch(opsi + '?' + p.toString(), { signal: req.signal })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json.error) throw new Error(json.error);
          menu.innerHTML = '';
          aktif = -1;
          input.removeAttribute('aria-activedescendant');

          if (!json.items || !json.items.length) {
            menu.innerHTML = '<div class="ac-empty">No suggestions.</div>';
            menu.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            sorotPertama = false;
            return;
          }

          json.items.forEach(function (item, index) {
            var tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'ac-item';
            tombol.id = menu.id + '_' + index;
            tombol.setAttribute('role', 'option');
            tombol.setAttribute('aria-selected', 'false');
            tombol.dataset.value = item.value;
            tombol.textContent = item.label;
            tombol.addEventListener('mouseenter', function () { setAktif(index); });
            tombol.addEventListener('mousedown', function (event) {
              event.preventDefault();
              pilih(item);
            });
            menu.appendChild(tombol);
          });

          menu.hidden = false;
          input.setAttribute('aria-expanded', 'true');
          if (sorotPertama) {
            setAktif(0);
            sorotPertama = false;
          }
        })
        .catch(function (err) {
          if (err.name !== 'AbortError') console.error(err);
        });
    }

    input.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (menu.hidden || !menu.querySelector('.ac-item')) {
          sorotPertama = true;
          cari(input.value.trim());
        } else {
          setAktif(aktif + 1);
        }
        return;
      }
      if (event.key === 'ArrowUp') {
        if (menu.hidden || !menu.querySelector('.ac-item')) return;
        event.preventDefault();
        setAktif(aktif - 1);
        return;
      }
      if (event.key === 'Enter' && !menu.hidden && aktif >= 0) {
        var item = menu.querySelectorAll('.ac-item')[aktif];
        if (item) {
          event.preventDefault();
          pilih({ value: item.dataset.value });
        }
        return;
      }
      if (event.key === 'Escape' && !menu.hidden) {
        event.preventDefault();
        tutup();
        return;
      }
      if (event.key === 'Tab') tutup();
    });

    input.addEventListener('input', function () {
      if (clear) clear.hidden = input.value === '';
      tandaiField(field);
      clearTimeout(jeda);
      jeda = setTimeout(function () { cari(input.value.trim()); }, 200);
    });

    input.addEventListener('focus', function () {
      if (!menu.hidden) return;
      cari(input.value.trim());
    });

    if (clear) {
      clear.addEventListener('click', function () {
        input.value = '';
        clear.hidden = true;
        tandaiField(field);
        tutup();
        input.focus();
        schedule();
      });
    }

    document.addEventListener('click', function (event) {
      if (!field.contains(event.target)) tutup();
    });

    tandaiField(field);
  });

  form.querySelectorAll('.fgroup input[type="checkbox"]').forEach(function (input) {
    input.addEventListener('change', function () {
      var group = input.closest('.fgroup');
      group.classList.toggle('aktif', !!group.querySelector('input:checked'));
      schedule();
    });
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
        span.textContent = value;
        label.appendChild(input);
        label.appendChild(span);
        opsi.appendChild(label);
        target = input;
      }
    }

    if (target) target.checked = true;
    if (group) group.classList.add('aktif');
  }

  // Klik angka pada pivot: terapkan filter status dan/atau dimensi kolom.
  hasil.addEventListener('click', function (event) {
    var btn = event.target.closest ? event.target.closest('.pivot-btn') : null;
    if (!btn || !hasil.contains(btn)) return;

    var key       = btn.getAttribute('data-pivot-key') || '';
    var val       = btn.getAttribute('data-pivot-val') || '';
    var status    = btn.getAttribute('data-pivot-status') || '';
    var statusKey = btn.getAttribute('data-pivot-status-key') || 'general_status';

    if (key) setFilterValue(key, val);
    if (status) setFilterValue(statusKey, status);
    if (key || status) load();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  var reset = document.getElementById('decReset');
  if (reset) {
    reset.addEventListener('click', function () {
      // Kembali ke filter default (General status tanpa 08. Drop).
      window.location.href = base;
    });
  }
})();
</script>
<?php endif; ?>