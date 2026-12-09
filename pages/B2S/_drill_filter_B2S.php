<?php
/** @var array $hasil */

$f     = $hasil['filter'];
$opsi  = $hasil['opsi_tanggal'];
$kunci = ['f1', 'f2', 'f3', 'f4', 'f5', 'f6', 'f7', 'f8', 'f9', 'f10', 'f11', 'f12', 'f13', 'f14', 'f15'];
?>
<section class="filter-panel drill-filter-panel" aria-label="Pivot result filter B2S">
  <form id="drillForm" method="get" action="<?= e(url($hasil['rute'])) ?>">
    <input type="hidden" name="filtered" value="1">

    <?php foreach ($kunci as $k): ?>
      <?php foreach (($f[$k] ?? []) as $v): ?>
        <input type="hidden" name="<?= e($k) ?>[]" value="<?= e($v) ?>">
      <?php endforeach; ?>
    <?php endforeach; ?>
    <input type="hidden" name="f16" value="<?= e($f['f16'] ?? 'final') ?>">
    <input type="hidden" name="row_status" value="<?= e($f['row_status']) ?>">
    <input type="hidden" name="group_col" value="<?= e($f['group_col']) ?>">
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <?php foreach ($f['pivot'] as $kolom => $nilai): ?>
      <input type="hidden" name="pivot_col[]" value="<?= e($kolom) ?>" data-pivot-pair>
      <input type="hidden" name="pivot_val[]" value="<?= e($nilai) ?>" data-pivot-pair>
    <?php endforeach; ?>

    <div class="filter-head">
      <div>
        <h2>Result date filter</h2>
        <p>This filter affects the pivot, area list, and civil works on this page.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="drillResetDate">Reset date</button>
        <noscript><button type="submit" class="btn-apply">Apply</button></noscript>
      </div>
    </div>

    <div class="filter-grid drill-date-grid">
      <?php foreach ($opsi as $k => $info):
          $aktif = $f['tanggal'][$k] ?? [];
      ?>
      <details class="fgroup<?= $aktif ? ' aktif' : '' ?>" data-key="<?= e($k) ?>">
        <summary>
          <span class="flabel"><?= e($info['label']) ?></span>
        </summary>
        <div class="foptions">
          <?php if (!$info['nilai']): ?>
            <p class="fempty">No dates for this filter.</p>
          <?php endif; ?>
          <?php foreach ($info['nilai'] as $iso):
              $on = in_array($iso, $aktif, true);
          ?>
          <label class="fopt">
            <input type="checkbox" name="<?= e($k) ?>[]" value="<?= e($iso) ?>"<?= $on ? ' checked' : '' ?>>
            <span><?= e(b2s_hasil_tanggal_label($iso)) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </details>
      <?php endforeach; ?>
    </div>
  </form>
</section>
