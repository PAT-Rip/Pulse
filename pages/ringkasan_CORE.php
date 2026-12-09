<?php
$error = null; $tahunList = $bulanList = $tipe = []; $tahun = $bulan = '';
try {
    $tahunList = opsi_tahun();
    $tahun     = pilih_tahun($tahunList);
    $bulanList = opsi_bulan($tahun);
    $bulan     = pilih_bulan($bulanList);
    $tipe      = data_ringkasan($tahun, $bulan);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Data could not be loaded. Check the database connection in the backend settings.';
    if (config('debug')) {   // hanya saat debug: tampilkan penyebab asli
        $error .= ' [' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . ']';
    }
}
$judul = 'Summary';
$rute  = '';
include ROOT . '/pages/_head.php';
?>
<div class="band">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body"><?php include ROOT . '/pages/_filter_CORE.php'; ?></div>
</div>
<main class="cards-wrap">
  <?php if ($error): ?><p class="notice" role="alert"><?= e($error) ?></p><?php endif; ?>

  <div class="cards" id="cardsGrid">
    <?php foreach ($tipe as $t):
        if (($t['nama'] ?? '') === 'Not configured') continue;
        $tertaut = !empty($t['aktif']) && ($t['siap'] ?? true);
        $tag     = $tertaut ? 'a' : 'div';
        $params  = !empty($t['semua_periode'])
            ? []
            : ['tahun' => $tahun, 'bulan' => $bulan];
        $params  = array_merge($params, (array) ($t['query'] ?? []));
        $href    = $tertaut ? ' href="' . e(url('proyek/' . $t['kode'], $params)) . '"' : '';
        $cardKey = (string) ($t['kode'] ?? $t['singkatan'] ?? $t['nama']);
        $cardQ   = (array) ($t['query'] ?? []);
        if (!empty($cardQ['region'])) $cardKey .= '|' . (string) $cardQ['region'];
    ?>
    <<?= $tag ?> class="card<?= $t['aktif'] ? '' : ' nonaktif' ?>" data-card-key="<?= e($cardKey) ?>" style="--c:<?= e($t['aktif'] ? $t['warna'] : '#6b7280') ?>"<?= $href ?>>
      <div class="card-head">
        <span class="judul"><span class="badge"><?= e($t['singkatan']) ?></span><span class="judul-nama" title="<?= e($t['nama']) ?>"><?= e($t['nama']) ?></span></span>
        <?php if ($tertaut): ?><span class="aksi">Details &rarr;</span><?php endif; ?>
      </div>
      <div class="card-body">
        <?= ring_svg($t['aktif'] ? $t['persen'] : 0.0) ?>
        <?php if ($t['aktif']): ?>
          <div class="nilai"><?= angka($t['achievement']) ?><small> / <?= angka($t['target']) ?></small></div>
          <?php if (($t['basis'] ?? '') !== ''): ?><div class="label">Based on <?= e($t['basis']) ?></div><?php endif; ?>
        <?php else: ?>
          <div class="label">Not connected</div>
        <?php endif; ?>
      </div>
    </<?= $tag ?>>
    <?php endforeach; ?>
  </div>
  <p class="notice cards-empty" id="cardsEmpty" style="display:none">No cards selected.</p>
</main>
<script>
(function () {
  var all    = document.getElementById('cardsFilterAll');
  var items  = Array.prototype.slice.call(document.querySelectorAll('.cards-filter-item'));
  var cards  = Array.prototype.slice.call(document.querySelectorAll('[data-card-key]'));
  var count  = document.getElementById('cardsFilterCount');
  var empty  = document.getElementById('cardsEmpty');
  var group  = document.getElementById('cardsFilterGroup');
  if (!all || !items.length) return;

  function selected() {
    var s = [];
    items.forEach(function (cb) { if (cb.checked) s.push(cb.value); });
    return s;
  }

  function apply() {
    var sel = selected();
    var showAll = sel.length === items.length;
    cards.forEach(function (card) {
      var key = card.getAttribute('data-card-key');
      var on  = showAll ? true : sel.indexOf(key) !== -1;
      card.style.display = on ? '' : 'none';
    });
    all.checked = sel.length === items.length;
    all.indeterminate = sel.length > 0 && sel.length < items.length;
    if (count) count.textContent = (sel.length === items.length) ? 'All' : (sel.length + ' / ' + items.length);
    if (group) group.classList.toggle('aktif', sel.length < items.length);
    if (empty) empty.style.display = sel.length === 0 ? '' : 'none';
  }

  all.addEventListener('change', function () {
    var on = all.checked;
    items.forEach(function (cb) { cb.checked = on; });
    apply();
  });

  items.forEach(function (cb) {
    cb.addEventListener('change', function () {
      apply();
    });
  });

  apply();
})();
</script>
<?php include ROOT . '/pages/_foot.php'; ?>