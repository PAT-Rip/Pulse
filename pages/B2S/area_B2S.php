<?php
declare(strict_types=1);

require_once ROOT . '/api/B2S/area_queries_B2S_api.php';

$filters = b2s_area_parse_filters();
$hasil   = ['mode' => 'idle', 'total' => 0];
$error   = null;

try {
    $hasil = b2s_area_hasil($filters);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Data detail area could not be loaded. Check the database connection in the backend settings.';
}

$judul        = 'Detail Area B2S';
$tab          = 'area';
$css_tambahan = [aset_url('css/b2s', ROOT . '/assets/css/B2S/detail_B2S.css')];
include ROOT . '/pages/_head.php';
?>
<div class="band warna b2s-band" style="--c:#274060">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url()) ?>">&larr; Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar">B2S</span>
        <div>
          <h1>Detail Area</h1>
          <p>Construction details per area Build To Suit</p>
        </div>
      </div>
      <div class="b2s-hero-actions">
        <?php include ROOT . '/pages/B2S/_tabs_B2S.php'; ?>
        <?php include ROOT . '/pages/B2S/_tools_B2S.php'; ?>
      </div>
    </div>
  </div>
</div>
<main class="cards-wrap wrap b2s-detail b2s-area-page" style="--c:#274060">
  <div class="side-layout">
    <aside class="side-panel">
      <?php include ROOT . '/pages/B2S/_area_filter_B2S.php'; ?>
    </aside>
    <div class="side-main">
      <?php if ($error): ?>
        <p class="notice" role="alert"><?= e($error) ?></p>
      <?php else: ?>
        <div id="b2sAreaHasil" class="b2s-hasil">
          <?php include ROOT . '/pages/B2S/_area_hasil_B2S.php'; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
<?php if (!$error): ?>
<script>
(function () {
  var form  = document.getElementById('b2sAreaForm');
  var hasil = document.getElementById('b2sAreaHasil');
  if (!form || !hasil) return;

  var api    = <?= json_encode(url('api/b2s/area')) ?>;
  var opsi   = <?= json_encode(url('api/b2s/area/opsi')) ?>;
  var base   = <?= json_encode(url('proyek/b2s/area')) ?>;
  var ctrl   = null;
  var timer  = null;

  function params() {
    var p = new URLSearchParams();
    form.querySelectorAll('.ac-text').forEach(function (input) {
      var nilai = input.value.trim();
      if (nilai !== '') p.append(input.name, nilai);
    });
    return p;
  }

  function tandaiField(field) {
    var input = field.querySelector('.ac-text');
    field.classList.toggle('terisi', !!input && input.value !== '');
  }

  function bindSelect() {
    hasil.querySelectorAll('[data-pilih-area]').forEach(function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();

        var id    = link.getAttribute('data-cluster-id') || '';
        var field = form.querySelector('.ac-field[data-field="cluster_id"]');
        if (!field) return;

        var input = field.querySelector('.ac-text');
        var clear = field.querySelector('.ac-clear');
        input.value = id;
        if (clear) clear.hidden = id === '';

        form.querySelectorAll('.ac-text').forEach(function (other) {
          if (other.name === 'cluster_id') return;
          other.value = '';
          var tombol = other.closest('.ac-field').querySelector('.ac-clear');
          if (tombol) tombol.hidden = true;
        });
        form.querySelectorAll('.ac-field').forEach(tandaiField);

        load();
      });
    });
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
        hasil.innerHTML = json.html;
        history.replaceState(null, '', base + (p.toString() ? '?' + p.toString() : ''));
        bindSelect();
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
      if (items[index].scrollIntoView) {
        items[index].scrollIntoView({ block: 'nearest' });
      }
    }

    function sinkron() {
      if (clear) clear.hidden = input.value === '';
      tandaiField(field);
    }

    function pilih(item) {
      input.value = item.value;
      sinkron();
      tutup();
      schedule();
    }

    function cari(q) {
      if (req) req.abort();
      req = new AbortController();

      var p = new URLSearchParams({ field: name, q: q });
      form.querySelectorAll('.ac-text').forEach(function (other) {
        var nilai = other.value.trim();
        if (other.name !== name && nilai !== '') p.append(other.name, nilai);
      });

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
            tombol.addEventListener('mouseenter', function () {
              setAktif(index);
            });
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

      if (event.key === 'Tab') {
        tutup();
      }
    });

    input.addEventListener('input', function () {
      sinkron();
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
        sinkron();
        tutup();
        input.focus();
        schedule();
      });
    }

    document.addEventListener('click', function (event) {
      if (!field.contains(event.target)) tutup();
    });

    sinkron();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    load();
  });

  var reset = document.getElementById('b2sAreaReset');
  if (reset) {
    reset.addEventListener('click', function () {
      form.querySelectorAll('.ac-text').forEach(function (input) {
        input.value = '';
      });
      form.querySelectorAll('.ac-clear').forEach(function (tombol) {
        tombol.hidden = true;
      });
      form.querySelectorAll('.ac-field').forEach(tandaiField);
      form.querySelectorAll('.ac-menu').forEach(function (menu) {
        menu.hidden = true;
        menu.innerHTML = '';
      });
      load();
    });
  }

  bindSelect();
})();
</script>
<?php endif; ?>
<?php include ROOT . '/pages/B2S/_tools_js_B2S.php'; ?>
